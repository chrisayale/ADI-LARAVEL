<?php

namespace Tests\Feature;

use App\Models\AvecCycle;
use App\Models\AvecEntry;
use App\Models\Sacco;
use App\Models\Tontine;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** An FC works with the services it chose: tontine, AVEC, loans, savings. */
class GroupServicesTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $sacco;
    private array $people = [];

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-01-05 10:00:00');
        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member', 'boss'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->sacco = $this->sacco('Umoja', '091111', ['tontine', 'avec']);
        foreach (['admin', 'treasurer', 'collector', 'boss'] as $role) {
            $this->people[$role] = $this->person($role, $this->sacco, $role);
        }
        foreach (range(1, 4) as $i) {
            $this->people[$i] = $this->person("Membre {$i}", $this->sacco, 'member');
        }
    }

    private function sacco(string $name, string $code, array $services): Sacco
    {
        return Sacco::create(['name' => $name, 'code' => $code, 'status' => 'active', 'settings' => ['services' => $services]]);
    }

    private function person(string $name, Sacco $sacco, string $role): User
    {
        return User::forceCreate(['name' => $name, 'email' => str_replace(' ', '', $name) . $sacco->id . '@example.test', 'password' => bcrypt('x'), 'status' => 'active', 'sacco_id' => $sacco->id])->assignRole($role);
    }

    private function as(string|int $who): static
    {
        return $this->actingAs($this->people[$who]);
    }

    /** No key without a translation on the page */
    private function page(string $url)
    {
        $response = $this->get($url)->assertOk();
        $this->assertDoesNotMatchRegularExpression('/>\s*(av|tn|fs|gr)_[a-z_]+/', $response->getContent());

        return $response;
    }

    private function cycle(array $rules = []): AvecCycle
    {
        $this->as('admin')->post('/avec', $rules + [
            'name' => 'Tujenge', 'currency' => 'CDF', 'meeting_days' => 7, 'starts_on' => '2026-01-05', 'ends_on' => '2026-12-31', 'share_price' => 1000, 'max_shares' => 5,
            'social_contribution' => 200, 'loan_multiple' => 3, 'max_loan_months' => 3, 'first_loan_meeting' => 2, 'monthly_fee' => 5, 'late_fee' => 10, 'fines' => ['late' => 100],
            'members' => array_map(fn ($i) => $this->people[$i]->id, [1, 2, 3]),
        ])->assertRedirect()->assertSessionHasNoErrors();

        return AvecCycle::latest('id')->first();
    }

    /** Opens a meeting; $shares by member number */
    private function meeting(AvecCycle $cycle, string $day, array $shares, int $social = 1): string
    {
        Carbon::setTestNow("{$day} 10:00:00");
        $this->post("/avec/{$cycle->id}/meetings", ['held_on' => $day])->assertRedirect()->assertSessionHasNoErrors();
        $url = "/avec/{$cycle->id}/meetings/{$cycle->openMeeting()->id}";
        $this->put("{$url}/sheet", ['lines' => $this->lines($cycle, $shares, $social)])->assertRedirect()->assertSessionHasNoErrors();

        return $url;
    }

    private function lines(AvecCycle $cycle, array $shares, int $social = 1): array
    {
        return $cycle->members()->whereNull('left_on')->get()->mapWithKeys(fn ($member) => [$member->id => ['presence' => 'present', 'social' => $social, 'shares' => $shares[$member->number] ?? 0]])->all();
    }

    private function closeIt(AvecCycle $cycle, string $url): void
    {
        $this->post("{$url}/close", ['credit' => $cycle->balance('credit'), 'social' => $cycle->balance('social')])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function id(AvecCycle $cycle, int $number): int
    {
        return $cycle->members()->where('number', $number)->value('id');
    }

    // ---------- the choice and what it changes

    public function test_only_the_chosen_services_are_shown_and_open(): void
    {
        $closed = ['admin' => ['/admin/loans', '/admin/savings', '/admin/payments/collect'], 'treasurer' => ['/treasurer/savings/create'], 'collector' => ['/collector/payments/collect', '/collector/savings/create'],
            1 => ['/member/loans/apply', '/member/savings']];
        foreach ($closed as $who => $urls) {
            foreach ($urls as $url) {
                $this->as($who)->get($url)->assertForbidden();
            }
        }
        foreach (['admin' => '/admin/dashboard', 'treasurer' => '/treasurer/dashboard', 'collector' => '/collector/dashboard', 1 => '/member/dashboard'] as $who => $url) {
            $page = $this->as($who)->page($url)->assertSee('Aucun cycle ouvert')->assertSee('Aucune tontine en cours');
            foreach (['/loans', '/savings', '/payments/collect'] as $link) {
                $page->assertDontSee($link . '"', false);
            }
        }

        // Loans only: neither savings, AVEC nor tontine
        $this->sacco->update(['settings' => ['services' => ['credit']]]);
        \App\Support\TenantContext::set($this->sacco->fresh());
        $page = $this->actingAs($this->people['admin']->fresh())->page('/admin/dashboard')->assertSee('/admin/loans', false)->assertDontSee('/admin/savings"', false)->assertDontSee('/avec"', false)->assertDontSee('/tontines"', false);
        $this->get('/admin/loans')->assertOk();
        $this->get('/avec')->assertForbidden();
        $this->get('/tontines')->assertForbidden();
        foreach (['treasurer' => '/treasurer/dashboard', 'collector' => '/collector/dashboard', 1 => '/member/dashboard'] as $who => $url) {
            $this->actingAs($this->people[$who]->fresh())->page($url);
        }
    }

    /** Nobody is led to a closed page, whatever the FC chose. */
    public function test_every_link_of_the_menu_and_of_the_home_page_opens(): void
    {
        $homes = ['admin' => '/admin/dashboard', 'treasurer' => '/treasurer/dashboard', 'collector' => '/collector/dashboard', 'boss' => '/boss/dashboard', 1 => '/member/dashboard'];
        $wrong = [];
        foreach ([['tontine'], ['avec'], ['credit'], ['savings'], ['tontine', 'credit'], ['tontine', 'avec', 'credit', 'savings']] as $services) {
            $this->sacco->update(['settings' => ['services' => $services]]);
            foreach ($homes as $who => $home) {
                $this->actingAs($this->people[$who]->fresh());
                preg_match_all('/<a [^>]*href="' . preg_quote(url('/'), '/') . '(\/[^"#]*)/', $this->page($home)->getContent(), $links);
                $this->assertNotEmpty($links[1]);
                foreach (array_unique($links[1]) as $link) {
                    $status = $this->get(html_entity_decode($link))->getStatusCode();
                    if (! in_array($status, [200, 302], true)) {
                        $wrong[] = implode('+', $services) . " / {$who}: {$link} {$status}";
                    }
                }
            }
        }
        $this->assertSame([], $wrong);
    }

    public function test_an_fc_created_before_the_choice_keeps_savings_and_loans(): void
    {
        $old = Sacco::create(['name' => 'Ancien', 'code' => '093333', 'status' => 'active']);
        $this->assertSame(['credit', 'savings'], $old->services());
        $this->actingAs($this->person('Chef', $old, 'admin'));
        $this->get('/admin/loans')->assertOk();
        $this->get('/admin/savings')->assertOk();
        $this->get('/avec')->assertForbidden();
    }

    public function test_the_super_admin_chooses_and_cannot_remove_a_service_in_use(): void
    {
        $this->cycle();
        $super = User::forceCreate(['name' => 'Super', 'email' => 's@example.test', 'password' => bcrypt('x'), 'status' => 'active'])->assignRole('super_admin');
        $url = "/super-admin/sacos/{$this->sacco->id}";
        $form = ['name' => 'Umoja', 'primary_currency' => 'CDF', 'secondary_currency' => 'CDF', 'status' => 'active'];

        $this->actingAs($super)->get("{$url}/edit")->assertOk()->assertSee('value="avec" checked', false)->assertDontSee('value="credit" checked', false);
        $this->put($url, $form)->assertSessionHasErrors('services');
        $this->put($url, $form + ['services' => ['banque']])->assertSessionHasErrors();
        $this->put($url, $form + ['services' => ['tontine']])->assertSessionHasErrors('services');
        $this->put($url, $form + ['services' => ['avec', 'credit']])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(['avec', 'credit'], $this->sacco->fresh()->services());
        $this->get($url)->assertOk()->assertSee('AVEC · Crédit');
    }

    // ---------- AVEC

    public function test_a_whole_avec_cycle(): void
    {
        $this->as('admin')->page('/avec/create')->assertSee('Membre 1');
        $cycle = $this->cycle();
        $this->page("/avec/{$cycle->id}")->assertSee('recommande entre 15 et 25');

        // Meeting 1: 5 + 3 + 2 shares
        $url = $this->meeting($cycle, '2026-01-05', [1 => 5, 2 => 3, 3 => 2]);
        $this->assertEquals([10000, 600], [$cycle->balance('credit'), $cycle->balance('social')]);
        $this->put("{$url}/sheet", ['lines' => $this->lines($cycle, [1 => 6])])->assertSessionHasErrors('rule');
        $this->post("{$url}/lend", ['member_id' => $this->id($cycle, 1), 'amount' => 1000, 'months' => 1])->assertSessionHasErrors('rule'); // too early
        $this->page($url);
        $this->post("{$url}/close", ['credit' => 9900, 'social' => 600])->assertSessionHasErrors('rule'); // unexplained
        $this->closeIt($cycle, $url);
        $this->put("{$url}/sheet", ['lines' => $this->lines($cycle, [1 => 1])])->assertSessionHasErrors('rule'); // closed

        // Meeting 2: a loan of 6000 over 2 months costs 600
        $url = $this->meeting($cycle, '2026-01-12', [1 => 0, 2 => 0, 3 => 0]);
        $lend = fn (int $number, float $amount, int $months) => $this->post("{$url}/lend", ['member_id' => $this->id($cycle, $number), 'amount' => $amount, 'months' => $months]);
        $lend(3, 6001, 2)->assertSessionHasErrors('rule'); // over three times the savings
        $lend(3, 6000, 2)->assertRedirect()->assertSessionHasNoErrors();
        $lend(3, 100, 1)->assertSessionHasErrors('rule'); // one loan at a time
        $lend(1, 5000, 1)->assertSessionHasErrors('rule'); // only 4000 left
        $loan = $cycle->loans()->sole();
        $this->assertEquals([600, 6600, '2026-03-12'], [$loan->fee, $loan->balance(), $loan->due_on->format('Y-m-d')]);
        $this->post("{$url}/withdraw", ['member_id' => $this->id($cycle, 3), 'shares' => 1])->assertSessionHasErrors('rule'); // has a loan
        $this->post("{$url}/withdraw", ['member_id' => $this->id($cycle, 2), 'shares' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->delete("{$url}/entries/" . AvecEntry::where('type', 'withdrawal')->sole()->id)->assertRedirect()->assertSessionHasNoErrors();
        $this->post("{$url}/fine", ['member_id' => $this->id($cycle, 2), 'amount' => 100, 'reason' => 'Retard'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post("{$url}/grant", ['member_id' => $this->id($cycle, 2), 'amount' => 5000, 'reason' => 'Soins'])->assertSessionHasErrors('rule'); // social fund too small
        $this->post("{$url}/grant", ['member_id' => $this->id($cycle, 2), 'amount' => 500, 'reason' => 'Soins'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals([4100, 700], [$cycle->balance('credit'), $cycle->balance('social')]);
        $this->page($url)->assertSee('Soins');
        $this->closeIt($cycle, $url);

        // Repaid a full month early: the fee of that month is given back
        $url = $this->meeting($cycle, '2026-02-02', []);
        $this->page($url)->assertSee('Remise pour remboursement anticipé');
        $this->post("{$url}/repay", ['loan_id' => $loan->id, 'amount' => 6600])->assertSessionHasErrors('rule');
        $this->post("{$url}/repay", ['loan_id' => $loan->id, 'amount' => 6300])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertNotNull($loan->fresh()->closed_on);
        $this->closeIt($cycle, $url);
        $this->assertEquals(10400, $cycle->balance('credit'));

        // 10400 for 10 shares: 1040 each, rounded down to 100
        $this->page("/avec/{$cycle->id}/closing?unit=100")->assertSee('Une part vaut 1 040 CDF', false);
        $close = ['unit' => 100, 'with_social' => 0, 'rest' => 'credit', 'sure' => 1];
        $this->post("/avec/{$cycle->id}/closing", $close + ['expected' => 1])->assertSessionHasErrors('rule');
        $this->post("/avec/{$cycle->id}/closing", $close + ['expected' => 10300])->assertRedirect()->assertSessionHasNoErrors();
        $cycle->refresh();
        $this->assertSame('closed', $cycle->status);
        $this->assertEquals([1 => 5200, 2 => 3100, 3 => 2000], AvecEntry::where('type', 'payout')->with('member')->get()->mapWithKeys(fn ($entry) => [$entry->member->number => (int) -$entry->amount])->all());
        $this->assertEquals(100, $cycle->balance('credit'));
        $this->page("/avec/{$cycle->id}")->assertSee('Ouvrir le cycle suivant');
        $this->as(1)->page('/member/avec')->assertSee('Tujenge');

        // Next cycle: the money left is carried over and any number of shares may be put back once
        $this->as('admin')->page("/avec/create?previous={$cycle->id}")->assertSee('Report du cycle terminé');
        $next = $this->cycle(['previous' => $cycle->id, 'starts_on' => '2026-02-03', 'ends_on' => '2027-01-31']);
        $this->assertSame([2, 100.0, 0.0], [$next->number, (float) $next->balance('credit'), (float) $cycle->balance('credit')]);
        $this->assertEquals(1300, $next->balance('social'));
        $url = $this->meeting($next, '2026-02-03', [1 => 40]);
        $this->closeIt($next, $url);
        $this->post("/avec/{$next->id}/meetings", ['held_on' => '2026-02-03'])->assertSessionHasErrors('rule');
    }

    public function test_a_late_loan_costs_more_and_is_taken_from_the_shares(): void
    {
        $cycle = $this->cycle();
        $this->closeIt($cycle, $this->meeting($cycle, '2026-01-05', [1 => 5, 2 => 5, 3 => 1]));
        $url = $this->meeting($cycle, '2026-01-12', []);
        $this->post("{$url}/lend", ['member_id' => $this->id($cycle, 3), 'amount' => 3000, 'months' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->closeIt($cycle, $url);

        // Due on 12 February; one day late counts as a month: 10 % of 3150
        $url = $this->meeting($cycle, '2026-02-13', []);
        $loan = $cycle->loans()->sole();
        $this->assertEquals([1, 315, 3465], [$loan->late_periods, $loan->late_fees, $loan->balance()]);
        $this->page($url)->assertSee('Amende de retard comprise');
        $this->post("{$url}/leave", ['member_id' => $this->id($cycle, 3)])->assertSessionHasErrors('rule'); // owes more than their share
        $this->post("{$url}/leave", ['member_id' => $this->id($cycle, 2)])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals(3000, $cycle->balance('credit'));
        $this->closeIt($cycle, $url);
        $this->as(3)->page('/member/avec')->assertSee('reste');

        // 3000 in the bag, one share cancelled, 2465 lost, 5 shares left
        $this->as('admin')->page("/avec/{$cycle->id}/closing")->assertSee('Cette perte est supportée');
        $this->post("/avec/{$cycle->id}/closing", ['unit' => 1, 'with_social' => 0, 'rest' => 'social', 'sure' => 1, 'expected' => 3000])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals([2465, 600], [$loan->fresh()->lost, $cycle->fresh()->share_value]);
        $this->assertEquals(0, $cycle->balance('credit'));
    }

    public function test_the_rules_of_an_avec_are_printed_to_be_signed(): void
    {
        $cycle = $this->cycle(['loan_rules' => "École d'abord\n<b>Santé</b>"]);
        $cycle->members()->where('number', 2)->first()->update(['role' => 'president']);
        $cycle->members()->where('number', 3)->first()->update(['left_on' => '2026-01-05']);
        $this->page("/avec/{$cycle->id}")->assertSee("/avec/{$cycle->id}/rules");

        foreach (['admin', 'treasurer'] as $role) {
            $file = $this->as($role)->get("/avec/{$cycle->id}/rules")->assertOk()->assertHeader('Content-Type', 'application/pdf');
            $this->assertStringStartsWith('%PDF', $file->getContent());
        }
        $this->as('collector')->get("/avec/{$cycle->id}/rules")->assertForbidden();
        $this->as(1)->get("/avec/{$cycle->id}/rules")->assertForbidden();
        $this->actingAs($this->person('ailleurs', $this->sacco('Autre', '092222', ['avec']), 'admin'))->get("/avec/{$cycle->id}/rules")->assertNotFound();

        $this->as('admin');
        $text = fn () => str_replace("\u{a0}", ' ', view('avec.rules-pdf', (new \App\Support\AvecRulesPdf($cycle->fresh()))->data())->render());
        $html = $text();
        // 3 shares of 1 000 allow 9 000; 5 % for 3 months is 1 350
        foreach (['<b>1 000 CDF</b>', 'pour 9 000 CDF sur 3 mois, les frais sont de 1 350 CDF et le membre rembourse 10 350 CDF', '10 % du solde restant', '<b>200 CDF</b>', 'Retard à la réunion', '100 CDF', 'Membre 2', '&lt;b&gt;Santé&lt;/b&gt;', 'Décès d&#039;un membre'] as $part) {
            $this->assertStringContainsString($part, $html);
        }
        foreach (['Membre 3', 'Oubli des règles', 'Autres règles', 'peut en acheter plus'] as $part) {
            $this->assertStringNotContainsString($part, $html);
        }

        $cycle->update(['monthly_fee' => 0, 'late_fee' => 0, 'social_contribution' => 0, 'rules' => null]);
        $html = $text();
        foreach (['pas de frais de service', 'pas d&#039;amende pour un crédit', 'pas de fonds social', 'Aucune amende de réunion'] as $part) {
            $this->assertStringContainsString($part, $html);
        }
        $this->get("/avec/{$cycle->id}/rules")->assertOk();
    }

    public function test_the_committee_is_limited_and_only_the_administrator_decides(): void
    {
        $cycle = $this->cycle();
        [$a, $b, $c] = [$this->id($cycle, 1), $this->id($cycle, 2), $this->id($cycle, 3)];
        $this->put("/avec/{$cycle->id}/roles", ['roles' => [$a => 'president', $b => 'president']])->assertSessionHasErrors('rule');
        $this->put("/avec/{$cycle->id}/roles", ['roles' => [$a => 'president', $b => 'key', $c => '']])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('key', $cycle->members()->find($b)->role);

        $this->as('treasurer')->page("/avec/{$cycle->id}");
        $this->get('/avec/create')->assertForbidden();
        $this->get("/avec/{$cycle->id}/closing")->assertForbidden();
        $this->as(1)->get("/avec/{$cycle->id}")->assertForbidden();

        // Another FC never sees it
        $other = $this->sacco('Faida', '092222', ['avec', 'tontine']);
        \App\Support\TenantContext::set($other);
        $this->actingAs($this->person('Voisin', $other, 'admin'));
        $this->get("/avec/{$cycle->id}")->assertNotFound();
        $this->post('/avec', ['name' => 'X', 'members' => [$this->people[1]->id, $this->people[2]->id]])->assertSessionHasErrors();
        $this->assertSame(1, AvecCycle::allSaccos()->count());
    }

    // ---------- tontine

    public function test_a_whole_tontine(): void
    {
        $this->as('admin')->page('/tontines/create');
        $this->post('/tontines', ['name' => 'Likelemba', 'currency' => 'USD', 'amount' => 10, 'late_fine' => 1, 'frequency' => 'weekly', 'starts_on' => '2026-01-05', 'receiver_pays' => 1, 'needs_project' => 0,
            'members' => [$this->people[1]->id, $this->people[2]->id, $this->people[3]->id]])->assertRedirect()->assertSessionHasNoErrors();
        $tontine = Tontine::sole();
        $url = "/tontines/{$tontine->id}";
        $lines = fn (array $positions) => array_map(fn (int $position) => ['position' => $position], $positions);
        $ids = $tontine->members()->orderBy('position')->pluck('id')->all();
        $this->page($url)->assertSee('Tirer au sort');
        $this->post("{$url}/pay", ['round' => 1, 'members' => $ids])->assertSessionHasErrors('rule'); // not started
        $this->put($url, ['decided_by' => 'agreement', 'lines' => $lines([$ids[0] => 1, $ids[1] => 1, $ids[2] => 2])])->assertSessionHasErrors('rule');
        $this->put($url, ['then' => 'draw', 'lines' => $lines([$ids[0] => 1, $ids[1] => 2, $ids[2] => 3])])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals([1, 2, 3], $tontine->members()->pluck('position')->sort()->values()->all());
        $this->assertSame('draw', $tontine->fresh()->decided_by);
        $start = ['then' => 'start', 'decided_by' => 'agreement', 'lines' => $lines([$ids[0] => 1, $ids[1] => 2, $ids[2] => 3])];
        $this->put($url, $start)->assertRedirect()->assertSessionHasNoErrors();
        $this->put($url, ['then' => 'draw'] + $start)->assertSessionHasErrors('rule');

        // Two of three paid: the pot is given only once this is confirmed; the third one follows
        $this->as('treasurer')->post("{$url}/pay", ['round' => 1, 'members' => [$ids[0], $ids[1]]])->assertRedirect()->assertSessionHasNoErrors();
        $this->post("{$url}/pay", ['round' => 1, 'members' => [$ids[0]]]);
        $this->assertSame(2, $tontine->entries()->where('type', 'payment')->count());
        $this->page($url)->assertSee('Il manque');
        $this->post("{$url}/payout", ['round' => 1, 'expected' => 20])->assertSessionHasErrors('rule');
        $this->post("{$url}/payout", ['round' => 1, 'expected' => 20, 'incomplete' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->delete("{$url}/entries/" . $tontine->entries()->where('type', 'payment')->first()->id)->assertSessionHasErrors('rule');
        Carbon::setTestNow('2026-01-07 10:00:00');
        $this->post("{$url}/pay", ['round' => 1, 'members' => [$ids[2]], 'fine' => 1])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertEquals([10, 1], [$tontine->rounds()->first()->left, $tontine->rounds()->first()->fines]);
        $this->post("{$url}/payout", ['round' => 1, 'expected' => 10])->assertRedirect()->assertSessionHasNoErrors();

        foreach ([2, 3] as $round) {
            $this->post("{$url}/pay", ['round' => $round, 'members' => $ids])->assertRedirect()->assertSessionHasNoErrors();
            $this->post("{$url}/payout", ['round' => $round, 'expected' => 30])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame('finished', $tontine->fresh()->status);
        $this->page($url);
        $this->as(2)->page('/member/tontines')->assertSee('Likelemba')->assertSee('Votre tour est le n° 2');
        $this->as(4)->page('/member/tontines')->assertDontSee('Likelemba');
        $this->get($url)->assertForbidden();
        $this->as('boss')->get('/boss/dashboard')->assertOk();
    }

    private function tontine(array $rules, array $people): Tontine
    {
        $this->as('admin')->post('/tontines', $rules + ['name' => 'Moziki', 'currency' => 'USD', 'amount' => 10, 'late_fine' => 0, 'frequency' => 'weekly', 'starts_on' => '2026-01-05', 'receiver_pays' => 1, 'needs_project' => 0,
            'members' => array_map(fn ($i) => $this->people[$i]->id, $people)])->assertRedirect()->assertSessionHasNoErrors();

        return Tontine::latest('id')->first();
    }

    /** The people, by number, in the order of their rounds */
    private function turns(Tontine $tontine): array
    {
        return $tontine->members()->get()->map(fn ($member) => collect($this->people)->search(fn ($person) => $person->id === $member->user_id))->all();
    }

    private function prepared(Tontine $tontine, array $more = []): array
    {
        return $tontine->members()->get()->mapWithKeys(fn ($member) => [$member->id => ($more[collect($this->people)->search(fn ($person) => $person->id === $member->user_id)] ?? []) + ['position' => $member->position]])->all();
    }

    public function test_a_tontine_is_prepared_with_the_rules_of_a_good_likelemba(): void
    {
        $tontine = $this->tontine(['needs_project' => 1], [1, 2, 3]);
        $url = "/tontines/{$tontine->id}";

        // The unknown member is last, whether the order is typed or drawn
        $this->put($url, ['decided_by' => 'organiser', 'lines' => $this->prepared($tontine, [1 => ['newcomer' => 1]])])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([2, 3, 1], $this->turns($tontine));
        foreach (range(1, 6) as $ignored) {
            $this->put($url, ['then' => 'draw', 'lines' => $this->prepared($tontine, [1 => ['newcomer' => 1]])])->assertSessionHasNoErrors();
            $this->assertSame(1, $this->turns($tontine)[2]);
        }

        // An order changed by hand cannot be presented as a draw
        $swapped = $this->prepared($tontine, [1 => ['newcomer' => 1]]);
        [$a, $b] = array_keys($swapped);
        $swapped[$a]['position'] = 2;
        $swapped[$b]['position'] = 1;
        $this->put($url, ['decided_by' => 'draw', 'lines' => $swapped])->assertSessionHasErrors('rule');
        $this->put($url, ['lines' => $swapped])->assertSessionHasErrors('decided_by');

        // Everyone says what the money is for
        $projects = [1 => ['newcomer' => 1, 'project' => 'Machine à coudre', 'kind' => 'economic'], 2 => ['project' => 'Frais scolaires', 'kind' => 'social']];
        $this->put($url, ['then' => 'start', 'decided_by' => 'draw', 'lines' => $this->prepared($tontine, $projects)])->assertSessionHasErrors(['rule' => 'Il manque le projet de : Membre 3.']);
        $this->assertSame('draft', $tontine->fresh()->status);
        $this->put($url, ['then' => 'start', 'decided_by' => 'draw', 'lines' => $this->prepared($tontine, $projects + [3 => ['project' => 'Kiosque']])])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('running', $tontine->fresh()->status);

        $member = $tontine->members()->where('user_id', $this->people[1]->id)->first();
        $this->as('treasurer')->put("{$url}/projects", ['states' => [$member->id => 'started']])->assertRedirect()->assertSessionHasNoErrors();
        $this->page($url)->assertSee('Machine à coudre')->assertSee('Tirage au sort');
        $this->as(1)->page('/member/tontines')->assertSee('Votre projet : Machine à coudre (Commencé)')->assertSee('Tirage au sort');
        $this->put("{$url}/projects", ['states' => [$member->id => 'done']])->assertForbidden();
    }

    public function test_the_receiver_may_not_pay_and_debts_are_shown(): void
    {
        $tontine = $this->tontine(['receiver_pays' => 0], [1, 2, 3]);
        $url = "/tontines/{$tontine->id}";
        $this->put($url, ['then' => 'start', 'decided_by' => 'agreement', 'lines' => $this->prepared($tontine)])->assertSessionHasNoErrors();
        $ids = $tontine->members()->pluck('id')->all();
        $this->post("{$url}/pay", ['round' => 1, 'members' => $ids])->assertSessionHasNoErrors();
        $this->assertSame(2, $tontine->entries()->count());
        $this->post("{$url}/payout", ['round' => 1, 'expected' => 20])->assertRedirect()->assertSessionHasNoErrors();

        // The first one received, then stops paying
        Carbon::setTestNow('2026-01-13 10:00:00');
        $this->post("{$url}/pay", ['round' => 2, 'members' => [$ids[2]]]);
        $standing = $tontine->fresh()->standing();
        $this->assertEquals([0, 20, 10, 1], [$standing[$ids[0]]->paid, $standing[$ids[0]]->received, $standing[$ids[0]]->owed, $standing[$ids[0]]->overdue]);
        $this->assertEquals([0, 0], [$standing[$ids[1]]->overdue, $standing[$ids[1]]->late]);
        $this->assertEquals([0, 1], [$standing[$ids[2]]->overdue, $standing[$ids[2]]->late]);
        $this->page($url)->assertSee('A déjà reçu la cagnotte');
        $this->as(1)->page('/member/tontines')->assertSee('Vous êtes en retard de 10')->assertSee('Rien à payer');

        // The FC sees it when it prepares another tontine
        $other = $this->tontine([], [1, 2, 4]);
        $this->page("/tontines/{$other->id}")->assertSee('1 retard dans une autre tontine')->assertSee('Toujours à jour');
    }

    public function test_the_next_cycle_is_fair_to_the_last_ones(): void
    {
        $finish = function (Tontine $tontine) {
            $url = "/tontines/{$tontine->id}";
            $this->put($url, ['then' => 'start', 'decided_by' => $tontine->decided_by ?? 'agreement', 'lines' => $this->prepared($tontine)])->assertRedirect()->assertSessionHasNoErrors();
            $ids = $tontine->members()->pluck('id')->all();
            foreach (array_keys($ids) as $i) {
                $this->post("{$url}/pay", ['round' => $i + 1, 'members' => $ids]);
                $this->post("{$url}/payout", ['round' => $i + 1, 'expected' => 10 * count($ids)])->assertSessionHasNoErrors();
            }
            $this->assertSame('finished', $tontine->fresh()->status);
            $this->page($url)->assertSee('Cycle suivant');

            return $url;
        };
        $first = $this->tontine([], [1, 2, 3]);
        $this->post("/tontines/{$first->id}/renew", ['rotation' => 'reverse', 'starts_on' => '2026-02-02'])->assertSessionHasErrors('rule'); // not finished
        $url = $finish($first);
        $this->as('treasurer')->post("{$url}/renew", ['rotation' => 'reverse', 'starts_on' => '2026-02-02'])->assertForbidden();
        $this->as('admin')->post("{$url}/renew", ['rotation' => 'reverse', 'starts_on' => '2026-02-02'])->assertRedirect()->assertSessionHasNoErrors();
        $this->post("{$url}/renew", ['rotation' => 'reverse', 'starts_on' => '2026-02-02'])->assertSessionHasErrors('rule');
        $second = $first->fresh()->next;
        $this->assertSame([3, 2, 1], $this->turns($second));
        $this->assertSame([2, 'draft', 'rotation'], [$second->cycle, $second->status, $second->decided_by]);

        $second = $second->fresh();
        $url = $finish($second);
        $this->people[2]->update(['status' => 'inactive']);
        $this->post("{$url}/renew", ['rotation' => 'shift', 'starts_on' => '2026-03-02'])->assertRedirect()->assertSessionHasNoErrors();
        $third = $second->fresh()->next;
        $this->assertSame([1, 3], $this->turns($third));

        // Someone new joins: last, and marked as such
        $this->put("/tontines/{$third->id}/members", ['members' => [$this->people[1]->id, $this->people[3]->id, $this->people[4]->id]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([1, 3, 4], $this->turns($third));
        $this->assertSame([false, false, true], $third->members()->get()->map(fn ($member) => (bool) $member->newcomer)->all());
        $this->page("/tontines/{$third->id}");
        $this->put("/tontines/{$third->id}/members", ['members' => [$this->people[3]->id, $this->people[4]->id]])->assertSessionHasNoErrors();
        $this->assertSame([1, 2], $third->members()->pluck('position')->all());

        $stranger = $this->person('Autre', $this->sacco('Ailleurs', '092222', ['tontine']), 'member');
        $this->put("/tontines/{$third->id}/members", ['members' => [$this->people[3]->id, $stranger->id]])->assertStatus(422);
    }

    public function test_a_member_may_hold_several_hands(): void
    {
        $ids = array_map(fn ($i) => $this->people[$i]->id, [1, 2, 3]);
        $tontine = $this->tontine(['needs_project' => 1, 'hands' => [$ids[0] => 2]], [1, 2]);
        $url = "/tontines/{$tontine->id}";
        $this->assertSame([1, 2, 1], $this->turns($tontine));
        $this->put("{$url}/members", ['members' => $ids, 'hands' => [$ids[0] => 11]])->assertSessionHasErrors('hands.' . $ids[0]);
        $this->put("{$url}/members", ['members' => $ids, 'hands' => [$ids[0] => 3, $ids[1] => 2, $ids[2] => 1]])->assertSessionHasNoErrors();
        $this->assertSame([1, 2, 1, 3, 2, 1], $this->turns($tontine));
        $this->put("{$url}/members", ['members' => [$ids[0], $ids[1]], 'hands' => [$ids[0] => 2]])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([1, 2, 1], $this->turns($tontine));
        $this->page($url)->assertSee('Membre 1 (main 2)')->assertDontSee('Membre 2 (main');

        // An unknown person is last with all their hands; one project per person is enough
        $hands = $tontine->members()->pluck('id')->all();
        $lines = [$hands[0] => ['position' => 1, 'newcomer' => 1, 'project' => 'Kiosque'], $hands[1] => ['position' => 2], $hands[2] => ['position' => 3]];
        $this->put($url, ['then' => 'start', 'decided_by' => 'agreement', 'lines' => $lines])->assertSessionHasErrors(['rule' => 'Il manque le projet de : Membre 2.']);
        $lines[$hands[1]]['project'] = 'Moulin';
        $this->put($url, ['then' => 'start', 'decided_by' => 'agreement', 'lines' => $lines])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([2, 1, 1], $this->turns($tontine));

        // Two contributions per round, two pots
        $hands = $tontine->members()->pluck('id')->all();
        $this->post("{$url}/pay", ['round' => 1, 'members' => [$hands[0], $hands[1]]])->assertSessionHasNoErrors();
        Carbon::setTestNow('2026-01-06 10:00:00');
        $this->as(1)->page('/member/tontines')->assertSee('Vous avez 2 mains')->assertSee('Votre tour est le n° 2')->assertSee('Votre tour est le n° 3')->assertSee('En retard : 10 USD');
        $this->as('admin')->post("{$url}/pay", ['round' => 1, 'members' => $hands])->assertSessionHasNoErrors();
        foreach ([1, 2, 3] as $round) {
            $this->post("{$url}/pay", ['round' => $round, 'members' => $hands]);
            $this->post("{$url}/payout", ['round' => $round, 'expected' => 30])->assertRedirect()->assertSessionHasNoErrors();
        }
        $this->assertSame('finished', $tontine->fresh()->status);
        $own = $tontine->standing()->filter(fn ($line) => $line->member->user_id === $this->people[1]->id);
        $this->assertEquals([60, 60], [$own->sum('paid'), $own->sum('received')]);
        $this->page($url);
        $this->as(1)->page('/member/tontines')->assertDontSee('En retard');

        // The hands are kept in the next cycle; one person alone is not a tontine
        $this->as('admin')->post("{$url}/renew", ['rotation' => 'reverse', 'starts_on' => '2026-02-02'])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame([1, 1, 2], $this->turns($tontine->fresh()->next));
        $this->people[2]->update(['status' => 'inactive']);
        $tontine->fresh()->next->delete();
        $this->post("{$url}/renew", ['rotation' => 'reverse', 'starts_on' => '2026-02-02'])->assertSessionHasErrors('rule');
    }
}
