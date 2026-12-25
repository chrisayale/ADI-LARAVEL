<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Queries that behave differently on SQLite (local) and PostgreSQL (production).
 * To run on PostgreSQL, set DB_CONNECTION, DB_HOST, DB_DATABASE... in the environment.
 */
class DatabasePortabilityTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $sacco;
    private User $admin;
    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->sacco = Sacco::forceCreate(['name' => 'SACCO A', 'code' => 'TA0001', 'status' => 'active']);
        $this->admin = $this->makeUser('admin');
        $this->member = $this->makeUser('member');

        foreach ([['deposit', 5000], ['deposit', 3000], ['withdrawal', 1000]] as $i => [$type, $amount]) {
            SavingsTransaction::forceCreate([
                'transaction_number' => "TXN-TEST-{$i}",
                'user_id' => $this->member->id,
                'sacco_id' => $this->sacco->id,
                'amount' => $amount,
                'transaction_type' => $type,
                'transaction_date' => today(),
                'recorded_by' => $this->admin->id,
                'status' => 'approved',
                'balance_after' => 0,
            ]);
        }
    }

    public function test_monthly_savings_totals(): void
    {
        $dashboard = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->viewData('months');
        $this->assertCount(now()->month, $dashboard);
        $this->assertEquals([8000, 1000], [end($dashboard)['deposits'], end($dashboard)['withdrawals']]);
        $this->assertEquals([8000, 1000], [array_sum(array_column($dashboard, 'deposits')), array_sum(array_column($dashboard, 'withdrawals'))]);

        $this->actingAs($this->admin)->get('/admin/reports/financial-summary')->assertOk();
        $this->actingAs($this->admin)
            ->get("/admin/savings/member-summary?user_id={$this->member->id}")
            ->assertOk()->assertJsonFragment(['current_balance' => '7,000.00']);

        $savings = $this->actingAs($this->member)->get('/member/savings')->assertOk()->viewData('monthlyData');
        $this->assertMonthlyTotals($savings);
    }

    public function test_loan_can_be_approved_without_late_penalty(): void
    {
        $loan = LoanApplication::forceCreate([
            'user_id' => $this->member->id,
            'sacco_id' => $this->sacco->id,
            'amount_applied' => 100000,
            'status' => 'verified',
        ]);
        $this->actingAs($this->admin)->post("/admin/loans/{$loan->id}/approve", [
            'amount_approved' => 100000,
            'interest_rate' => 10,
            'duration_value' => 30,
            'repayment_frequency' => 'daily',
            'amortization_method' => 'pato_ndogo',
            'adjusted_daily_amount' => 3700,
            'apply_late_penalty' => 0,
        ])->assertRedirect();

        $this->assertSame('approved', $loan->fresh()->status);
        $this->assertFalse($loan->fresh()->apply_late_penalty);
    }

    public function test_demo_users_are_not_created_in_production(): void
    {
        $before = User::count();
        $this->app['env'] = 'production';
        $this->artisan('db:seed', ['--class' => RolePermissionSeeder::class, '--force' => true])->assertSuccessful();
        $this->app['env'] = 'testing';

        $this->assertSame($before, User::count());
        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('approve loans'));
    }

    private function assertMonthlyTotals($months): void
    {
        $this->assertCount(1, $months);
        $this->assertEquals(now()->month, $months[0]->month);
        $this->assertEquals(now()->year, $months[0]->year);
        $this->assertEquals(8000, $months[0]->deposits);
        $this->assertEquals(1000, $months[0]->withdrawals);
    }

    private function makeUser(string $role): User
    {
        $user = User::forceCreate([
            'name' => "Test {$role}",
            'email' => "{$role}@example.test",
            'password' => bcrypt('secret'),
            'sacco_id' => $this->sacco->id,
            'status' => 'active',
            'membership_number' => "TST-{$role}",
        ]);
        $user->assignRole($role);

        return $user;
    }
}
