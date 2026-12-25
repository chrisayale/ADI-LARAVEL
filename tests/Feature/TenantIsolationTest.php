<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * An admin must only ever see the data of their own SACCO.
 */
class TenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $saccoA;
    private Sacco $saccoB;
    private User $adminA;
    private int $userCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // Layouts call hasRole() for every role, so they must all exist.
        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->saccoA = Sacco::forceCreate(['name' => 'SACCO A', 'code' => 'TA0001', 'status' => 'active']);
        $this->saccoB = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);

        $this->adminA = $this->makeUser($this->saccoA, 'admin');

        // SACCO A: 2 members, 1 pending loan, 1 deposit of 1 000
        $this->seedSacco($this->saccoA, members: 2, pendingLoans: 1, deposit: 1000);
        // SACCO B: 5 members, 3 pending loans, 1 deposit of 50 000 — must stay invisible to admin A
        $this->seedSacco($this->saccoB, members: 5, pendingLoans: 3, deposit: 50000);
    }

    public function test_admin_dashboard_only_counts_own_sacco(): void
    {
        $response = $this->actingAs($this->adminA)->get('/admin/dashboard');

        $response->assertOk();
        // Members only: the administrator is not one of them
        $response->assertViewHas('memberCount', 2);
        $response->assertViewHas('todo', ['pending' => 1]);
        $response->assertViewHas('totalSavings', fn ($v) => (float) $v === 1000.0);
        $response->assertViewHas('recentLoans', fn ($loans) => $loans->every(
            fn ($loan) => $loan->sacco_id === $this->saccoA->id
        ));
    }

    public function test_savings_report_only_lists_own_sacco_transactions(): void
    {
        $response = $this->actingAs($this->adminA)->get('/admin/reports/savings');

        $response->assertOk();
        $response->assertViewHas('transactions', fn ($txs) => $txs->count() === 1
            && $txs->first()->sacco_id === $this->saccoA->id);
        $response->assertViewHas('members', fn ($members) => $members->count() === 2);
    }

    public function test_loans_report_only_lists_own_sacco_loans(): void
    {
        $response = $this->actingAs($this->adminA)->get('/admin/reports/loans');

        $response->assertOk();
        $response->assertViewHas('loans', fn ($loans) => $loans->count() === 1
            && $loans->first()->sacco_id === $this->saccoA->id);
    }

    public function test_financial_summary_only_counts_own_sacco(): void
    {
        $response = $this->actingAs($this->adminA)->get('/admin/reports/financial-summary');

        $response->assertOk();
        $response->assertViewHas('totals', fn ($totals) => $totals['total_members'] === 2
            && (float) $totals['total_deposits'] === 1000.0);
    }

    public function test_admin_without_sacco_sees_no_data(): void
    {
        $orphanAdmin = $this->makeUser(null, 'admin');

        $response = $this->actingAs($orphanAdmin)->get('/admin/dashboard');

        $response->assertOk();
        $response->assertViewHas('memberCount', 0);
        $response->assertViewHas('todo', []);
        $response->assertViewHas('totalSavings', 0.0);
        $response->assertViewHas('recentLoans', fn ($loans) => $loans->isEmpty());
    }

    public function test_removed_backdoor_and_debug_routes_are_gone(): void
    {
        foreach (['/quick-admin', '/debug-requests', '/debug-insert', '/test-route'] as $uri) {
            $this->get($uri)->assertNotFound();
        }
        $this->post('/test-csrf-debug')->assertNotFound();

        $this->assertDatabaseMissing('users', ['email' => 'admin@sacco.com']);
        $this->assertDatabaseMissing('request_sacos', ['name' => 'Debug Test']);
    }

    private function makeUser(?Sacco $sacco, string $role): User
    {
        $n = ++$this->userCounter;

        $user = User::forceCreate([
            'name' => "{$role} {$n}",
            'email' => "{$role}{$n}@example.test",
            'password' => bcrypt('secret'),
            'sacco_id' => $sacco?->id,
            'status' => 'active',
        ]);
        $user->assignRole($role);

        return $user;
    }

    private function seedSacco(Sacco $sacco, int $members, int $pendingLoans, float $deposit): void
    {
        $users = collect(range(1, $members))->map(fn () => $this->makeUser($sacco, 'member'));

        foreach (range(1, $pendingLoans) as $i) {
            LoanApplication::forceCreate([
                'user_id' => $users->first()->id,
                'sacco_id' => $sacco->id,
                'amount_applied' => 100,
                'status' => 'pending',
            ]);
        }

        SavingsTransaction::forceCreate([
            'user_id' => $users->first()->id,
            'sacco_id' => $sacco->id,
            'amount' => $deposit,
            'transaction_type' => 'deposit',
            'transaction_date' => now()->toDateString(),
            'recorded_by' => $users->first()->id,
            'balance_after' => $deposit,
            'status' => 'approved',
        ]);
    }
}
