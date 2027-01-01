<?php

namespace Tests\Feature;

use App\Models\MemberNotification;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** New staff receive their access, collectors hear about their zones, the boss gets the report of the evening. */
class StaffAndBossTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private Zone $zone;

    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.url' => 'http://whatsapp.test', 'whatsapp.token' => 'a-long-secret-shared-by-the-two-programs']);
        Http::preventStrayRequests();
        Http::fake(fn () => Http::response(['state' => 'connected']));
        $this->createSaccoWithLoan();
        $this->zone = Zone::allSaccos()->where('name', 'Zone A')->sole();
    }

    private function form(string $phone, array $more = []): array
    {
        return $more + ['activity' => 'Couture', 'name' => 'Jean Agent', 'phone_number' => $phone, 'address' => 'Goma', 'national_id' => "ID{$phone}", 'status' => 'active', 'next_of_kin_name' => 'Paul',
            'next_of_kin_phone' => '+243970000099', 'next_of_kin_relationship' => 'Frère', 'auth_method' => 'pin', 'pin' => '7391', 'pin_confirmation' => '7391'];
    }

    private function bodies(User $user): array
    {
        return WhatsAppMessage::where('user_id', $user->id)->orderBy('id')->pluck('body')->all();
    }

    private function boss(?Sacco $sacco = null, string $phone = '+243970000080'): User
    {
        return User::forceCreate(['name' => 'Le Patron', 'email' => uniqid() . '@example.test', 'password' => bcrypt('secret123'), 'phone_number' => $phone, 'status' => 'active',
            'sacco_id' => $sacco?->id ?? $this->users['admin']->sacco_id])->assignRole('boss');
    }

    private function saving(float $amount, string $type = 'deposit', string $status = 'approved'): void
    {
        SavingsTransaction::forceCreate(['transaction_number' => uniqid('SAV-'), 'user_id' => $this->users['member']->id, 'sacco_id' => $this->users['member']->sacco_id, 'amount' => $amount,
            'transaction_type' => $type, 'status' => $status, 'transaction_date' => today(), 'recorded_by' => $this->users['collector']->id, 'balance_after' => 0]);
    }

    public function test_a_new_collector_receives_the_access_and_chooses_a_code_once(): void
    {
        $this->actingAs($this->users['admin'])->post('/admin/collectors', $this->form('+243970000071', ['zones' => [$this->zone->id]]))->assertSessionHasNoErrors();
        $collector = User::where('phone_number', '+243970000071')->sole();
        [$body] = $this->bodies($collector);
        foreach (['*Collecteur*', '+243970000071', $collector->email, 'Zone A', 'Chaque matin'] as $text) {
            $this->assertStringContainsString($text, $body);
        }
        $this->assertStringNotContainsString('7391', preg_replace('~https?://\S+~', '', $body)); // the signature may hold any digits
        $this->assertDoesNotMatchRegularExpression('/wa_|:(role|url|login|link|work|days)\b/', $body);

        preg_match('~https?://\S+/access\?\S+~', $body, $found);
        $link = $found[0];
        auth()->logout();
        $this->get($link)->assertOk()->assertSee('Jean Agent')->assertDontSee('ac_');
        $this->get(str_replace("user={$collector->id}", "user={$this->users['admin']->id}", $link))->assertForbidden();
        $this->post($link, ['secret' => '12', 'secret_confirmation' => '12'])->assertSessionHasErrors('secret');
        $this->post($link, ['secret' => '4826', 'secret_confirmation' => '4826'])->assertRedirect('/login');
        $this->get($link)->assertForbidden()->assertSee('plus valable');
        $this->post($link, ['secret' => '1111', 'secret_confirmation' => '1111'])->assertForbidden();

        $this->post('/login', ['email' => '0970000071', 'password' => '4826'])->assertRedirect(route('collector.dashboard'));
    }

    public function test_the_link_expires_and_dies_with_the_account(): void
    {
        $boss = $this->boss();
        $link = \App\Services\StaffAccess::link($boss);
        $this->get($link)->assertOk();
        $boss->update(['status' => 'suspended']);
        $this->get($link)->assertForbidden();
        $boss->update(['status' => 'active']);
        $this->travel(73)->hours();
        $this->get($link)->assertForbidden();
    }

    public function test_treasurers_and_bosses_are_created_and_told_and_only_when_active(): void
    {
        $this->actingAs($this->users['admin'])->get('/admin/users/create')->assertOk()->assertSee('value="boss"', false)->assertDontSee('bs_');
        foreach (['treasurer' => ['+243970000072', '*Trésorier*'], 'boss' => ['+243970000073', '*Boss*']] as $role => [$phone, $label]) {
            $this->actingAs($this->users['admin'])->post('/admin/users', $this->form($phone, ['role' => $role]))->assertSessionHasNoErrors()->assertRedirect('/admin/users');
            $user = User::where('phone_number', $phone)->sole();
            $this->assertTrue($user->hasRole($role));
            $this->assertSame($this->users['admin']->sacco_id, $user->sacco_id);
            $this->assertStringContainsString($label, $this->bodies($user)[0]);
        }
        $this->get('/admin/users?role=boss')->assertOk()->assertSee('Boss');
        $this->get("/admin/users/{$user->id}/edit")->assertOk();
        $this->get("/admin/users/{$user->id}")->assertOk();

        $this->post('/admin/users', $this->form('+243970000074', ['role' => 'boss', 'status' => 'pending']))->assertSessionHasNoErrors();
        $later = User::where('phone_number', '+243970000074')->sole();
        $this->assertSame([], $this->bodies($later));
        $this->post("/admin/users/{$later->id}/toggle-status");
        $this->assertCount(1, $this->bodies($later));
        $this->post('/admin/users', $this->form('+243970000075', ['role' => 'admin']))->assertSessionHasErrors('role');
    }

    public function test_a_collector_hears_about_the_zones_given_and_taken_away(): void
    {
        $collector = $this->users['collector'];
        $collector->forceFill(['phone_number' => '+243970000061'])->save();
        $new = Zone::forceCreate(['sacco_id' => $collector->sacco_id, 'name' => 'Zone B', 'code' => 'ZB']);
        $url = collect(app('router')->getRoutes())->first(fn ($route) => str_ends_with($route->getActionName(), 'CollectorController@assignZones'));
        $url = route($url->getName(), $collector);

        $this->actingAs($this->users['admin'])->post($url, ['zones' => [$this->zone->id, $new->id]])->assertSessionHas('success');
        $this->post($url, ['zones' => [$this->zone->id, $new->id]]); // nothing changed
        $this->assertCount(1, $this->bodies($collector));
        $body = $this->bodies($collector)[0];
        $this->assertStringContainsString('Nouvelle affectation : *Zone B*', $body);
        $this->assertStringContainsString('Zone A (1 membres)', $body);
        $this->assertSame(1, MemberNotification::where('user_id', $collector->id)->count());

        $this->post($url, ['zones' => []]);
        $this->assertStringContainsString('plus chargé(e) de : Zone A, Zone B', $this->bodies($collector)[1]);
        $this->assertStringContainsString('Aucune zone', $this->bodies($collector)[1]);
    }

    public function test_the_boss_gets_one_consolidated_report_every_evening(): void
    {
        $boss = $this->boss();
        $other = $this->boss(Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active']), '+243970000081');
        $this->saving(5000);
        $this->saving(1200, 'deposit', 'pending');
        $this->saving(900, 'deposit', 'rejected');
        $this->saving(2000, 'withdrawal');
        $this->pay('admin', '/admin/payments/process', 3700, [1])->assertSessionHasNoErrors()->assertRedirect();

        $this->artisan('whatsapp:evening')->assertSuccessful();
        $this->artisan('whatsapp:evening')->assertSuccessful();
        $this->assertCount(1, $this->bodies($boss));
        $body = $this->bodies($boss)[0];
        foreach (['Rapport du soir', 'SACCO A', 'Dépôts : 6 200 CDF (2)', 'Remboursements : 3 700 CDF (1)', 'Total : *9 900 CDF*', 'Retraits : 2 000 CDF (1)', 'Solde du jour : 7 900 CDF',
            'en attente de validation : 1 200 CDF (1)', 'Test collector : 6 200 CDF (2)', 'Test admin : 3 700 CDF (1)', 'Zone A : encaissé 9 900 CDF', 'Membres actifs : 1', 'Épargne totale : 3 000 CDF', 'Épargnes à valider : 1'] as $text) {
            $this->assertStringContainsString($text, $body);
        }
        $this->assertDoesNotMatchRegularExpression('/wa_|:[a-z_]+\b/', $body);

        // A day without activity is reported too, and nothing comes from another SACCO
        $empty = $this->bodies($other)[0];
        $this->assertStringContainsString('SACCO Z', $empty);
        $this->assertStringContainsString('Solde du jour : 0 CDF', $empty);
        $this->assertStringNotContainsString('9 900', $empty);

        $this->travel(1)->days();
        $this->artisan('whatsapp:evening');
        $this->assertCount(2, $this->bodies($boss));
        $this->assertStringContainsString('Solde du jour : 0 CDF', $this->bodies($boss)[1]);
    }

    public function test_money_typed_late_counts_on_the_day_it_was_paid(): void
    {
        $boss = $this->boss();
        $this->saving(1000);
        $this->pay('admin', '/admin/payments/process', 3700, [1])->assertSessionHasNoErrors();
        \App\Models\PaymentTransaction::allSaccos()->sole()->update(['payment_date' => today()->subDay()]);
        $this->saving(2500);
        SavingsTransaction::allSaccos()->latest('id')->first()->update(['transaction_date' => today()->subDay()]);

        $this->artisan('whatsapp:evening')->assertSuccessful();
        $body = $this->bodies($boss)[0];
        foreach (['Dépôts : 1 000 CDF (1)', 'Remboursements : 0 CDF (0)', 'Solde du jour : 1 000 CDF', 'Saisi ce jour pour une autre date, non compté ici : 6 200 CDF (2)', 'Zone A : encaissé 1 000 CDF'] as $text) {
            $this->assertStringContainsString($text, $body);
        }

        $report = fn (string $date) => $this->actingAs($boss)->get("/boss/dashboard?date={$date}")->assertOk()->assertDontSee('bs_');
        $this->assertSame(6200.0, $report(today()->subDay()->format('Y-m-d'))->assertDontSee('Saisi ce jour')->viewData('report')['in']);
        $this->assertSame(1000.0, $report(today()->format('Y-m-d'))->assertSee('Saisi ce jour pour une autre date')->viewData('report')['in']);
    }

    public function test_the_staff_is_told_once_the_day_after_the_last_date(): void
    {
        $boss = $this->boss();
        $stranger = $this->boss(Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active']), '+243970000081');
        foreach (['collector' => 61, 'treasurer' => 62, 'admin' => 63] as $role => $end) {
            $this->users[$role]->forceFill(['phone_number' => "+2439700000{$end}"])->save();
        }
        $elsewhere = User::forceCreate(['name' => 'Ailleurs', 'email' => 'z@example.test', 'password' => 'x', 'phone_number' => '+243970000065', 'status' => 'active', 'sacco_id' => $boss->sacco_id])->assignRole('collector');
        $elsewhere->zones()->attach(Zone::forceCreate(['sacco_id' => $boss->sacco_id, 'name' => 'Zone B', 'code' => 'ZB'])->id);
        $this->loan->forceFill(['maturity_date' => today()->addDays(3), 'apply_late_penalty' => true, 'late_penalty_amount' => 500, 'repayment_frequency' => 'daily'])->save();

        $this->travel(3)->days();
        $this->artisan('whatsapp:period-over')->assertSuccessful();
        $this->assertSame([], $this->bodies($boss), 'the last day is not over');

        $this->travel(1)->days();
        $this->artisan('whatsapp:period-over')->assertSuccessful();
        $this->artisan('whatsapp:period-over')->assertSuccessful();
        foreach ([$boss, $this->users['admin'], $this->users['treasurer'], $this->users['collector']] as $person) {
            $this->assertCount(1, $this->bodies($person));
            foreach (['Période de remboursement dépassée', 'Crédits non soldés : *1*', 'Test member', 'Reste du crédit : 11 100 CDF', 'Amendes : 1 500 CDF', 'Total à payer : 12 600 CDF'] as $text) {
                $this->assertStringContainsString($text, $this->bodies($person)[0]);
            }
        }
        $this->assertSame([], [...$this->bodies($stranger), ...$this->bodies($elsewhere)]);

        $this->travel(1)->days();
        $this->artisan('whatsapp:period-over');
        $this->assertCount(1, $this->bodies($boss));
    }

    public function test_the_boss_reads_the_same_figures_and_changes_nothing(): void
    {
        $boss = $this->boss();
        $this->saving(5000);
        $this->post('/login', ['email' => '0970000080', 'password' => 'secret123'])->assertRedirect(route('boss.dashboard'));
        $this->get('/dashboard')->assertRedirect(route('boss.dashboard'));
        $this->get('/boss/dashboard')->assertOk()->assertSee('SACCO A')->assertSee('5 000 CDF')->assertSee('Test collector')->assertDontSee('bs_');
        $this->get('/boss/dashboard?date=' . today()->subDay()->format('Y-m-d'))->assertOk()->assertSee('Aucun encaissement');
        $this->get('/boss/dashboard?date=' . today()->addDay()->format('Y-m-d'))->assertSessionHasErrors('date');
        $this->get('/profile')->assertOk();
        foreach (['/admin/dashboard', '/admin/users', '/treasurer/dashboard', '/collector/dashboard', '/super-admin/whatsapp'] as $page) {
            $this->get($page)->assertForbidden();
        }
        $this->actingAs($this->users['collector'])->get('/boss/dashboard')->assertForbidden();
    }

    /** A second collector in zone A, and one in zone B. */
    private function twoZones(): array
    {
        $this->users['collector']->forceFill(['phone_number' => '+243970000061'])->save();
        $zone = Zone::forceCreate(['sacco_id' => $this->zone->sacco_id, 'name' => 'Zone B', 'code' => 'ZB']);
        $other = User::forceCreate(['name' => 'Autre Collecteur', 'email' => 'autre@example.test', 'password' => bcrypt('x'), 'phone_number' => '+243970000062', 'status' => 'active',
            'sacco_id' => $this->zone->sacco_id])->assignRole('collector');
        $other->zones()->attach($zone->id);

        return [$zone, $other];
    }

    public function test_collectors_hear_about_new_members_of_their_zone_only(): void
    {
        [$zone, $other] = $this->twoZones();
        $collector = $this->users['collector'];
        $this->actingAs($this->users['admin'])->post('/admin/users', $this->form('+243970000090', ['role' => 'member', 'zone_id' => $this->zone->id, 'name' => 'Neema Bahati']))->assertSessionHasNoErrors();
        $member = User::where('phone_number', '+243970000090')->sole();

        $this->assertCount(1, $this->bodies($collector));
        foreach (['Nouveau membre dans votre zone', 'Zone A', 'Neema Bahati', $member->membership_number, '+243970000090', 'Goma'] as $text) {
            $this->assertStringContainsString($text, $this->bodies($collector)[0]);
        }
        $this->assertDoesNotMatchRegularExpression('/wa_|:[a-z]+\b/', $this->bodies($collector)[0]);
        $this->assertSame([], $this->bodies($other));

        // Closed and opened again: nothing new. Moved: the other collector is told
        $member->update(['status' => 'inactive']);
        $this->travel(1)->days();
        $member->fresh()->update(['status' => 'active']);
        $member->fresh()->update(['address' => 'Bukavu']);
        $this->assertCount(1, $this->bodies($collector));
        $member->fresh()->update(['zone_id' => $zone->id]);
        $this->assertCount(1, $this->bodies($collector));
        $this->assertCount(1, $this->bodies($other));
        $this->assertStringNotContainsString('Crédit en cours', $this->bodies($other)[0]);

        // The member of the running loan moves too: what is left is written
        $this->users['member']->fresh()->update(['zone_id' => $zone->id]);
        $this->assertStringContainsString('reste à payer : *11 100 CDF*', $this->bodies($other)[1]);

        // An account that waits is announced when it opens
        $this->actingAs($this->users['admin'])->post('/admin/users', $this->form('+243970000091', ['role' => 'member', 'zone_id' => $zone->id, 'status' => 'pending']))->assertSessionHasNoErrors();
        $this->assertCount(2, $this->bodies($other));
        User::where('phone_number', '+243970000091')->sole()->update(['status' => 'active']);
        $this->assertCount(3, $this->bodies($other));

        // The collector who adds a member already knows
        $this->actingAs($other)->post('/collector/members', ['activity' => 'Couture', 'name' => 'Jeanne', 'phone_number' => '+243970000092', 'zone_id' => $zone->id, 'auth_method' => 'pin', 'pin' => '7391', 'pin_confirmation' => '7391'])->assertSessionHas('success');
        $this->assertCount(3, $this->bodies($other));
    }

    public function test_a_request_from_whatsapp_accepted_in_a_zone_is_announced_once(): void
    {
        $this->twoZones();
        $user = User::forceCreate(['name' => 'Aline Furaha', 'email' => 'aline@example.test', 'password' => bcrypt('x'), 'phone_number' => '+243970000093', 'requested_from' => '+243970000093', 'status' => 'pending', 'sacco_id' => $this->zone->sacco_id]);
        $this->actingAs($this->users['admin'])->put("/admin/users/{$user->id}", $this->form('+243970000093', ['name' => 'Aline Furaha', 'email' => 'aline@example.test', 'zone_id' => $this->zone->id]))->assertSessionHasNoErrors();
        $this->assertCount(1, $this->bodies($this->users['collector']));
        $this->assertStringContainsString('Aline Furaha', $this->bodies($this->users['collector'])[0]);
    }

    public function test_collectors_hear_about_a_new_loan_when_the_money_is_given(): void
    {
        [, $other] = $this->twoZones();
        $collector = $this->users['collector'];
        $loan = \App\Models\LoanApplication::forceCreate(['user_id' => $this->users['member']->id, 'sacco_id' => $this->zone->sacco_id, 'amount_applied' => 100000, 'status' => 'verified',
            'amortization_method' => 'pato_ndogo', 'repayment_frequency' => 'daily', 'duration_value' => 30, 'interest_rate' => 10]);
        $this->actingAs($this->users['admin'])->post("/admin/loans/{$loan->id}/approve", ['amount_approved' => 100000, 'interest_rate' => 10, 'duration_value' => 30, 'repayment_frequency' => 'daily',
            'amortization_method' => 'pato_ndogo', 'adjusted_daily_amount' => 3700, 'apply_late_penalty' => 1, 'late_penalty_amount' => 2000])->assertSessionMissing('error')->assertSessionHasNoErrors();
        $this->assertSame([], $this->bodies($collector), 'nothing to collect yet');

        $this->post(route('admin.loans.disburse', $loan))->assertSessionHas('success');
        $this->post(route('admin.loans.disburse', $loan));
        $this->assertCount(1, $this->bodies($collector));
        $body = $this->bodies($collector)[0];
        foreach (['Nouveau crédit dans votre zone', 'Zone A', $loan->fresh()->application_number, 'Montant reçu : 100 000 CDF', '30 de *3 700 CDF*', 'Premier paiement : *' . today()->addDay()->format('d/m/Y') . '*',
            'Dernier paiement : ' . today()->addDays(30)->format('d/m/Y'), '*111 000 CDF*'] as $text) {
            $this->assertStringContainsString($text, $body);
        }
        $this->assertDoesNotMatchRegularExpression('/wa_|:[a-z]+\b/', $body);
        $this->assertSame([], $this->bodies($other));
    }

    private function write(string $text, string $phone): string
    {
        auth()->logout();

        return $this->withToken('a-long-secret-shared-by-the-two-programs')->postJson('/internal/whatsapp', ['id' => uniqid('', true), 'from' => $phone, 'text' => $text])->assertOk()->json('reply');
    }

    public function test_the_boss_writes_rapport_and_gets_the_figures_of_the_moment(): void
    {
        $boss = $this->boss();
        $this->boss(Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active']), '+243970000081');
        $this->saving(5000);
        $report = $this->write('Rapport', '+243970000080');
        foreach (['Rapport du ' . today()->format('d/m/Y') . ' à ', 'SACCO A', 'Dépôts : 5 000 CDF (1)', 'Zone A : encaissé 5 000 CDF', 'Épargne totale'] as $text) {
            $this->assertStringContainsString($text, $report);
        }
        $this->assertDoesNotMatchRegularExpression('/wa_|:[a-z_]+\b/', $report);
        $this->assertStringNotContainsString('Rapport du soir', $report);

        // As often as asked, with the new figures, and each boss sees one SACCO
        $this->saving(1000);
        $this->assertStringContainsString('Dépôts : 6 000 CDF (2)', $this->write(' RAPPORT ! ', '+243970000080'));
        $other = $this->write('rapport', '+243970000081');
        $this->assertStringContainsString('SACCO Z', $other);
        $this->assertStringNotContainsString('6 000', $other);

        // The report of the evening still goes out
        $this->artisan('whatsapp:evening');
        $this->assertCount(1, $this->bodies($boss));

        // Any other message keeps its answer, which tells the word
        foreach (['Bonjour', 'ok', 'mon rapport svp'] as $text) {
            $answer = $this->write($text, '+243970000080');
            $this->assertStringNotContainsString('Dépôts', $answer);
            $this->assertStringContainsString('Écrivez *RAPPORT*', $answer);
        }
    }

    public function test_only_an_active_boss_gets_the_report(): void
    {
        $this->users['collector']->forceFill(['phone_number' => '+243970000061'])->save();
        $this->users['member']->forceFill(['phone_number' => '+243970000001'])->save();
        $boss = $this->boss();
        $boss->update(['status' => 'suspended']);
        foreach (['+243970000061', '+243970000001', '+243970000080', '+243970000055'] as $phone) {
            $answer = $this->write('rapport', $phone);
            $this->assertNotSame('', $answer);
            $this->assertStringNotContainsString('Dépôts', $answer);
            $this->assertStringNotContainsString('RAPPORT', $answer);
        }

        // A boss who is also a member keeps the menu of members
        $boss->update(['status' => 'active', 'phone_number' => '+243970000001']);
        $this->assertStringContainsString('Mon épargne', $this->write('Bonjour', '+243970000001'));
        $this->assertStringContainsString('Dépôts', $this->write('rapport', '+243970000001'));
    }

    public function test_the_number_of_a_deleted_or_foreign_agent_is_never_given_again(): void
    {
        $number = 100;
        $hire = function (string $page, array $more) use (&$number) {
            $phone = '+243970000' . ++$number;
            $this->actingAs($this->users['admin'])->post($page, $this->form($phone, $more))->assertSessionHasNoErrors()->assertSessionHas('success');

            return User::where('phone_number', $phone)->sole();
        };
        $collector = fn () => $hire('/admin/collectors', ['zones' => [$this->zone->id]]);
        $staff = fn (string $role) => $hire('/admin/users', ['role' => $role]);
        $year = date('Y');

        // As happened: three collectors, and the last two are deleted
        $collector();
        $collector()->delete();
        $collector()->delete();
        $this->assertSame("COL-{$year}-0004", $collector()->employee_id);

        // A collector of another SACCO, then bosses and treasurers who share the same series
        User::forceCreate(['name' => 'Loin', 'email' => 'loin@example.test', 'password' => 'x', 'status' => 'active', 'employee_id' => "COL-{$year}-0009",
            'sacco_id' => Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active'])->id])->assignRole('collector');
        $this->assertSame("COL-{$year}-0010", $collector()->employee_id);
        $ids = [$staff('treasurer')->employee_id, $staff('boss')->employee_id, $staff('treasurer')->employee_id, $staff('collector')->employee_id];
        $this->assertCount(4, array_unique($ids));
    }

    public function test_someone_who_works_for_a_sacco_is_never_asked_to_join_or_create_one(): void
    {
        $phones = ['collector' => '+243970000061', 'treasurer' => '+243970000062', 'admin' => '+243970000063'];
        foreach ($phones as $role => $phone) {
            $this->users[$role]->forceFill(['name' => 'Nathalie Agent', 'phone_number' => $phone])->save();
        }
        $this->boss();
        $names = ['collector' => 'Collecteur', 'treasurer' => 'Trésorier', 'admin' => 'Administrateur', 'boss' => 'Boss'];
        foreach ($phones + ['boss' => '+243970000080'] as $role => $phone) {
            // Even with the numbers and the words of that menu
            foreach (['Bonjour', '1', '2', '8', 'devenir membre', 'créer un sacco', 'ok'] as $text) {
                $answer = $this->write($text, $phone);
                $this->assertStringContainsString("Votre compte *{$names[$role]}* est ouvert chez *SACCO A*", $answer);
                $this->assertStringContainsString('/login', $answer);
                $this->assertDoesNotMatchRegularExpression('/Devenir membre|Créer une FC|aucune FC|wa_|:(name|role|sacco|url)\b/', $answer);
            }
        }

        // A closed account still exists
        $this->users['collector']->update(['status' => 'suspended']);
        $answer = $this->write('Bonjour', $phones['collector']);
        $this->assertStringContainsString('n\'est pas actif', $answer);
        $this->assertStringNotContainsString('Devenir membre', $answer);

        // Someone without any account keeps the menu
        $this->assertStringContainsString('Devenir membre', $this->write('Bonjour', '+243970000055'));
    }
}
