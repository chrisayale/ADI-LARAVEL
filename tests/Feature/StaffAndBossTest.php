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
        return $more + ['name' => 'Jean Agent', 'phone_number' => $phone, 'address' => 'Goma', 'national_id' => "ID{$phone}", 'status' => 'active', 'next_of_kin_name' => 'Paul',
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
}
