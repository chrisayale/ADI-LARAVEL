<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The pages and the forms of members, staff, collectors and zones. */
class PersonAndZonePagesTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private Zone $zone;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->zone = Zone::allSaccos()->where('name', 'Zone A')->sole();
        $this->actingAs($this->users['admin']);
    }

    private function form(array $more = []): array
    {
        return $more + ['activity' => 'Couture', 'name' => 'Jean Agent', 'phone_number' => '0970 000 071', 'address' => 'Goma', 'national_id' => 'ID-71', 'status' => 'active', 'next_of_kin_name' => 'Paul',
            'next_of_kin_phone' => '0970000099', 'next_of_kin_relationship' => 'Frère', 'auth_method' => 'pin', 'pin' => '7391', 'pin_confirmation' => '7391'];
    }

    private function page(string $url)
    {
        $page = $this->get($url)->assertOk();
        $this->assertDoesNotMatchRegularExpression('/>\s*(ul|la|lo|sd|cl|zn|zs|pn|ph|sv|rt|ad|pf|pe|dt|fm)_[a-z_]+\s*</', $page->getContent(), $url);
        $this->assertStringNotContainsString('href="#"', strstr($page->getContent(), '<div class="sd">'), $url);

        return $page;
    }

    public function test_the_page_of_a_member_shows_the_money_and_what_is_missing(): void
    {
        $member = $this->users['member'];
        $this->installments()[0]->update(['amount_paid' => 700, 'status' => 'partial', 'due_date' => today()->subDays(3)]);
        SavingsTransaction::forceCreate(['transaction_number' => 'SAV-1', 'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => 5000, 'transaction_type' => 'deposit', 'transaction_date' => today(), 'recorded_by' => $member->id, 'status' => 'approved', 'balance_after' => 5000]);
        $member->update(['phone_number' => null]);

        $page = $this->page("/admin/users/{$member->id}")->assertSee(__('lo_late_since', ['count' => 3]))->assertSee('SAV-1')->assertSee("edit#phone_number", false)
            ->assertSee(route('admin.payments.collect', ['user_id' => $member->id]), false);
        $this->assertSame([[5000.0, 'CDF'], [10400.0, 'CDF'], [700.0, 'CDF'], 1], array_values($page->viewData('figures')));
        // A member with a running loan cannot be deleted: no button that only refuses
        $this->assertFalse($page->viewData('canDelete'));
    }

    public function test_the_page_of_a_collector_counts_the_money_received_from_members(): void
    {
        $collector = $this->users['collector'];
        $member = $this->users['member'];
        foreach ([[1000, 'deposit', 'approved'], [300, 'deposit', 'pending'], [200, 'withdrawal', 'approved']] as [$amount, $type, $status]) {
            SavingsTransaction::forceCreate(['transaction_number' => uniqid('S'), 'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => $amount, 'transaction_type' => $type, 'transaction_date' => today(), 'recorded_by' => $collector->id, 'status' => $status, 'balance_after' => 0]);
        }
        PaymentTransaction::forceCreate(['transaction_number' => 'T1', 'receipt_number' => 'R1', 'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => 2500, 'payment_type' => 'loan_repayment', 'payment_method' => 'cash', 'payment_date' => today()->subYear(), 'recorded_by' => $collector->id, 'status' => 'completed']);

        $page = $this->page("/admin/collectors/{$collector->id}")->assertSee($member->name)->assertSee('Zone A')->assertDontSee('>loan_repayment<', false);
        $this->assertSame([[1000.0, 'CDF'], [1000.0, 'CDF'], [3500.0, 'CDF']], array_slice(array_values($page->viewData('figures')), 0, 3));
        $this->assertSame([6, 1000.0, 4], [$page->viewData('months')->count(), $page->viewData('months')->last()['saved'], $page->viewData('operations')->count()]);
        $this->get("/admin/collectors/{$member->id}")->assertRedirect('/admin/collectors');
    }

    public function test_every_page_opens_for_every_role(): void
    {
        foreach (['treasurer', 'collector', 'admin', 'member'] as $role) {
            $this->page("/admin/users/{$this->users[$role]->id}");
        }
        $this->get("/admin/users/{$this->users['collector']->id}/edit")->assertRedirect("/admin/collectors/{$this->users['collector']->id}/edit");
        foreach (['users/create', 'collectors/create', 'zones/create', "zones/{$this->zone->id}", "zones/{$this->zone->id}/edit", "collectors/{$this->users['collector']->id}/edit", "users/{$this->users['member']->id}/edit", "users/{$this->users['treasurer']->id}/edit", 'users/phones'] as $url) {
            $this->page("/admin/{$url}");
        }
    }

    public function test_only_the_fields_of_the_role_can_be_sent(): void
    {
        $html = $this->page('/admin/users/create')->getContent();
        // Each name once: a hidden field can no longer replace the one that was filled in, nor block the form
        foreach (['employee_id', 'position', 'employment_date', 'membership_number', 'pin', 'password'] as $name) {
            $this->assertSame(1, substr_count($html, "name=\"{$name}\""), $name);
        }
        $this->assertStringContainsString('data-way="pin" hidden disabled', preg_replace('/\s+/', ' ', $html));
        $this->assertStringContainsString('data-for="collector treasurer" hidden disabled', $html);
    }

    public function test_accounts_are_created_with_what_was_filled_in(): void
    {
        $this->post('/admin/users', $this->form(['role' => 'treasurer', 'position' => 'Caissière']))->assertSessionHasNoErrors()->assertRedirect('/admin/users');
        $treasurer = User::where('national_id', 'ID-71')->sole();
        $this->assertSame(['Caissière', '+243970000071', '+243970000099', 'jean.agent@adi-digital.cd'], [$treasurer->position, $treasurer->phone_number, $treasurer->next_of_kin_phone, $treasurer->email]);
        $this->assertStringStartsWith('EMP-', $treasurer->employee_id);

        $this->post('/admin/users', $this->form(['role' => 'collector', 'national_id' => 'ID-72', 'zones' => [$this->zone->id]]))->assertSessionHasNoErrors();
        $this->assertSame(['Zone A'], User::where('national_id', 'ID-72')->sole()->zones->pluck('name')->all());

        // Every error at once, and the secret never comes back
        $this->from('/admin/users/create')->followingRedirects()->post('/admin/users', $this->form(['role' => 'member', 'name' => '', 'phone_number' => '123', 'pin_confirmation' => '1111']))
            ->assertOk()->assertSee('id="name-error"', false)->assertSee(__('pn_phone_wrong'))->assertSee('id="pin-error"', false)->assertDontSee('7391');
    }

    public function test_a_closed_zone_is_kept_when_the_person_is_changed(): void
    {
        $member = $this->users['member'];
        $member->update(['zone_id' => $this->zone->id]);
        $collector = $this->users['collector'];
        $collector->zones()->syncWithoutDetaching([$this->zone->id]);
        $this->zone->update(['is_active' => false]);

        $this->assertStringContainsString("<option value=\"{$this->zone->id}\" selected", $this->page("/admin/users/{$member->id}/edit")->getContent());
        $this->assertMatchesRegularExpression("/name=\"zones\\[\\]\" value=\"{$this->zone->id}\"\s+checked/", $this->page("/admin/collectors/{$collector->id}/edit")->getContent());
        $this->assertStringNotContainsString("<option value=\"{$this->zone->id}\"", $this->page('/admin/users/create')->getContent());
    }

    public function test_nobody_is_locked_out_by_changing_the_way_to_sign_in(): void
    {
        $member = $this->users['member'];
        $member->update(['pin_code' => bcrypt('4826')]);
        $form = $this->form(['auth_method' => 'password', 'pin' => null, 'pin_confirmation' => null]);

        $this->put("/admin/users/{$member->id}", $form)->assertSessionHasErrors('password');
        $this->assertNotNull($member->fresh()->pin_code);
        $email = $member->email;
        $this->put("/admin/users/{$member->id}", ['auth_method' => 'pin'] + $form)->assertSessionHasNoErrors();
        $this->assertSame([true, $email, '+243970000071'], [password_verify('4826', $member->fresh()->pin_code), $member->fresh()->email, $member->fresh()->phone_number]);
    }

    public function test_a_zone_can_be_closed_and_shows_its_members(): void
    {
        $this->users['member']->update(['zone_id' => $this->zone->id]);
        $this->installments()[0]->update(['due_date' => today()->subDays(2)]);
        $page = $this->page("/admin/zones/{$this->zone->id}")->assertSee($this->users['member']->name)->assertSee(__('lo_late_since', ['count' => 2]));
        $this->assertSame([1, 1], [$page->viewData('figures')->members, $page->viewData('figures')->late]);

        $this->put("/admin/zones/{$this->zone->id}", ['name' => 'Zone A', 'code' => 'za', 'is_active' => '0'])->assertSessionHasNoErrors();
        $this->assertSame([false, 'ZA'], [$this->zone->fresh()->is_active, $this->zone->fresh()->code]);
        $this->post('/admin/zones', ['name' => 'Marché Kahembe', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['MAR', true], [Zone::where('name', 'Marché Kahembe')->sole()->code, Zone::where('name', 'Marché Kahembe')->sole()->is_active]);

        $far = Zone::forceCreate(['sacco_id' => Sacco::forceCreate(['name' => 'Autre', 'code' => 'AU0001', 'status' => 'active'])->id, 'name' => 'Loin', 'code' => 'LO']);
        $this->get("/admin/zones/{$far->id}")->assertNotFound();
        $this->post('/admin/users', $this->form(['role' => 'collector', 'zones' => [$far->id]]))->assertSessionHasErrors('zones.0');
    }
}
