<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Support\TenantContext;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * The BelongsToSacco global scope: every tenant model query, including
 * route model binding, is limited to the current SACCO.
 */
class SaccoScopeTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $saccoA;
    private Sacco $saccoB;
    private User $adminA;
    private User $memberA;
    private User $memberB;
    private int $userCounter = 0;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->saccoA = Sacco::forceCreate(['name' => 'SACCO A', 'code' => 'TA0001', 'status' => 'active']);
        $this->saccoB = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);

        $this->adminA = $this->makeUser($this->saccoA, 'admin');
        $this->memberA = $this->makeUser($this->saccoA, 'member');
        $this->memberB = $this->makeUser($this->saccoB, 'member');
    }

    // -------------------------------------------------- Route model binding
    // Each of these is the FIRST request of its test, like a real request in
    // production, so no tenant context can linger from a previous request.

    public function test_admin_cannot_open_savings_transaction_of_another_sacco(): void
    {
        $txB = $this->makeDeposit($this->memberB, 500, 'pending');

        $this->actingAs($this->adminA)->get("/admin/savings/{$txB->id}")->assertNotFound();
    }

    public function test_admin_cannot_approve_savings_transaction_of_another_sacco(): void
    {
        $txB = $this->makeDeposit($this->memberB, 500, 'pending');

        $this->actingAs($this->adminA)->post("/admin/savings/{$txB->id}/approve")->assertNotFound();

        $this->assertDatabaseHas('savings_transactions', ['id' => $txB->id, 'status' => 'pending']);
    }

    public function test_admin_cannot_open_loan_of_another_sacco(): void
    {
        $loanB = $this->makeLoan($this->memberB);

        $this->actingAs($this->adminA)->get("/admin/loans/{$loanB->id}")->assertNotFound();
    }

    public function test_admin_can_still_open_savings_transaction_of_own_sacco(): void
    {
        $txA = $this->makeDeposit($this->memberA, 500, 'pending');

        $this->actingAs($this->adminA)->get("/admin/savings/{$txA->id}")->assertOk();
    }

    // -------------------------------------------------- Listings

    public function test_admin_savings_list_only_contains_own_sacco(): void
    {
        $this->makeDeposit($this->memberA, 100);
        $this->makeDeposit($this->memberB, 9999);

        $response = $this->actingAs($this->adminA)->get('/admin/savings');

        $response->assertOk();
        $response->assertViewHas('transactions', function ($txs) {
            $items = collect($txs instanceof Paginator ? $txs->items() : $txs);

            return $items->count() === 1 && $items->first()->sacco_id === $this->saccoA->id;
        });
    }

    // -------------------------------------------------- Scope behaviour

    public function test_scope_filters_by_current_sacco_and_is_open_without_context(): void
    {
        $this->makeDeposit($this->memberA, 100);
        $this->makeDeposit($this->memberB, 200);

        TenantContext::set($this->saccoA);
        $this->assertSame([$this->saccoA->id], SavingsTransaction::pluck('sacco_id')->all());

        TenantContext::denyAll();
        $this->assertSame(0, SavingsTransaction::count());

        // Console, queue, or super admin without a selected SACCO
        TenantContext::clear();
        $this->assertSame(2, SavingsTransaction::count());

        // Explicit cross-SACCO access
        TenantContext::set($this->saccoA);
        $this->assertSame(2, SavingsTransaction::allSaccos()->count());
    }

    public function test_generated_numbers_stay_unique_across_saccos(): void
    {
        TenantContext::set($this->saccoA);
        $loanA = $this->makeLoan($this->memberA);
        $txA = $this->makeDeposit($this->memberA, 100);

        TenantContext::set($this->saccoB);
        $loanB = $this->makeLoan($this->memberB);
        $txB = $this->makeDeposit($this->memberB, 100);

        $this->assertNotSame($loanA->application_number, $loanB->application_number);
        $this->assertNotSame($txA->transaction_number, $txB->transaction_number);
    }

    // -------------------------------------------------- Helpers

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

    private function makeLoan(User $member): LoanApplication
    {
        return LoanApplication::forceCreate([
            'user_id' => $member->id,
            'sacco_id' => $member->sacco_id,
            'amount_applied' => 100,
            'status' => 'pending',
        ]);
    }

    private function makeDeposit(User $member, float $amount, string $status = 'approved'): SavingsTransaction
    {
        return SavingsTransaction::forceCreate([
            'user_id' => $member->id,
            'sacco_id' => $member->sacco_id,
            'amount' => $amount,
            'transaction_type' => 'deposit',
            'transaction_date' => now()->toDateString(),
            'recorded_by' => $member->id,
            'balance_after' => $amount,
            'status' => $status,
        ]);
    }
}
