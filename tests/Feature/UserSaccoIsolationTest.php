<?php

namespace Tests\Feature;

use App\Models\MemberNotification;
use App\Models\Sacco;
use App\Models\User;
use App\Services\SaccoOfficialAccountService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The administrator of a SACCO only reaches and creates users of that SACCO. */
class UserSaccoIsolationTest extends TestCase
{
    use CreatesLoanWithUsers;
    use RefreshDatabase;

    private User $newAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $sacco = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0002', 'status' => 'active']);
        [$this->newAdmin] = SaccoOfficialAccountService::create($sacco);
        $this->actingAs($this->newAdmin);
    }

    private function userForm(array $changes = []): array
    {
        return $changes + [
            'activity' => 'Couture', 'name' => 'Nouveau Membre', 'phone_number' => '+243990000009', 'address' => 'Bukavu',
            'national_id' => 'NID-9', 'next_of_kin_name' => 'Proche', 'next_of_kin_phone' => '+243990000008',
            'next_of_kin_relationship' => 'Parent', 'role' => 'member', 'status' => 'active',
            'auth_method' => 'password', 'password' => 'motdepasse9', 'password_confirmation' => 'motdepasse9',
        ];
    }

    public function test_pages_do_not_list_users_of_another_sacco(): void
    {
        foreach (['/admin/users', '/admin/users?search=member', '/admin/loans/create',
            '/admin/savings/create', '/admin/payments/history', '/notifications/create'] as $url) {
            $this->get($url)->assertOk()->assertDontSee('Test member')->assertDontSee('member@example.test');
        }
        $this->get('/admin/payments?search=TST-member')->assertDontSee('Test member');
    }

    public function test_users_of_another_sacco_and_super_admins_cannot_be_opened_or_changed(): void
    {
        $superAdmin = User::forceCreate([
            'name' => 'Super', 'email' => 'super@example.test', 'password' => bcrypt('secret'),
            'status' => 'active', 'sacco_id' => $this->newAdmin->sacco_id,
        ]);
        $superAdmin->assignRole('super_admin');

        foreach ([$this->users['member'], $this->users['admin'], $superAdmin] as $user) {
            $this->get("/admin/users/{$user->id}")->assertNotFound();
            $this->get("/admin/users/{$user->id}/edit")->assertNotFound();
            $this->put("/admin/users/{$user->id}", $this->userForm(['email' => 'pirate@example.test']))->assertNotFound();
            $this->post("/admin/users/{$user->id}/toggle-status")->assertNotFound();
            $this->delete("/admin/users/{$user->id}")->assertNotFound();
            $this->assertSame([$user->email, 'active'], [$user->fresh()->email, $user->fresh()->status]);
        }
        $this->get('/admin/users')->assertDontSee('super@example.test');
        $this->get("/admin/collectors/{$this->users['collector']->id}")->assertNotFound();
    }

    public function test_a_created_user_belongs_to_the_sacco_of_the_admin(): void
    {
        foreach (['member', 'treasurer', 'collector'] as $number => $role) {
            $this->post('/admin/users', $this->userForm(['role' => $role, 'national_id' => "NID-{$number}"]))
                ->assertSessionHasNoErrors();
            $user = User::where('national_id', "NID-{$number}")->firstOrFail();
            $this->assertSame($this->newAdmin->sacco_id, $user->sacco_id);
            $this->get("/admin/users/{$user->id}")->assertOk();
        }
        $this->assertFalse(Sacco::where('name', 'KANZANZA FINANCE')->exists());
    }

    public function test_messages_only_reach_the_sacco_of_the_admin(): void
    {
        $this->post('/admin/users', $this->userForm());
        $own = User::where('national_id', 'NID-9')->firstOrFail();
        $message = ['title' => 'Avis', 'message' => 'Bonjour', 'type' => 'admin_message'];

        $this->post('/notifications/send', $message + ['recipient_type' => 'all'])->assertSessionMissing('error');
        $this->post('/notifications/send', $message + ['recipient_type' => 'role', 'role' => 'member'])->assertSessionMissing('error');
        $this->post('/notifications/send', $message + ['recipient_type' => 'specific', 'recipients' => [$this->users['member']->id]])
            ->assertSessionHasErrors('recipients.0');

        $sent = MemberNotification::withoutGlobalScopes()->where('title', 'Avis')->get();
        $this->assertSame([$this->newAdmin->id, $own->id, $own->id], $sent->pluck('user_id')->sort()->values()->all());
        $this->assertSame([$own->sacco_id], $sent->pluck('sacco_id')->unique()->values()->all());
    }

    public function test_an_admin_still_manages_the_users_of_their_own_sacco(): void
    {
        $member = $this->users['member'];
        $this->actingAs($this->users['admin']);

        $this->get('/admin/users')->assertOk()->assertSee('member@example.test');
        $this->get("/admin/users/{$member->id}")->assertOk();
        $this->get("/admin/users/{$member->id}/edit")->assertOk();
        $this->post("/admin/users/{$member->id}/toggle-status")->assertRedirect();
        $this->assertSame('inactive', $member->fresh()->status);
    }

    public function test_the_default_sacco_is_the_first_one_and_no_other_is_created(): void
    {
        $default = Sacco::orderBy('id')->firstOrFail();
        $default->update(['name' => 'Kaz Finance']);
        $saccos = Sacco::count();

        $loan = [
            'amount_applied' => 100000, 'purpose' => 'Commerce', 'loan_type' => 'normal',
            'guarantors' => [['name' => 'Garant', 'phone' => '+243990000007', 'id_number' => 'G1', 'phone_number' => '+243990000007']],
        ];
        $this->actingAs($this->users['member'])->post(route('member.loans.store'), $loan)->assertSessionHasNoErrors();
        $this->assertSame($this->users['member']->sacco_id, \App\Models\LoanApplication::withoutGlobalScopes()->where('purpose', 'Commerce')->firstOrFail()->sacco_id);

        $this->assertSame('Kaz Finance', Sacco::default()->name);
        $this->assertSame($saccos, Sacco::count());
    }
}
