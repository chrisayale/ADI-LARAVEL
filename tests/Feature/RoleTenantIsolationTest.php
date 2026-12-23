<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Contracts\Pagination\Paginator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Treasurers, collectors and members must never reach data that belongs to
 * another SACCO (or, for members, to another member).
 */
class RoleTenantIsolationTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $saccoA;
    private Sacco $saccoB;
    private User $memberA;
    private User $memberB;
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

        $this->memberA = $this->makeUser($this->saccoA, 'member');
        $this->memberB = $this->makeUser($this->saccoB, 'member');
    }

    // ---------------------------------------------------------------- Treasurer

    public function test_treasurer_cannot_view_savings_transaction_recorded_by_another_treasurer(): void
    {
        $treasurerA = $this->makeUser($this->saccoA, 'treasurer');
        $treasurerB = $this->makeUser($this->saccoB, 'treasurer');
        $txB = $this->makeDeposit($this->memberB, recordedBy: $treasurerB, amount: 500);

        // 404 (hidden by the SACCO scope) or 403 (controller check): both deny access.
        foreach (["/treasurer/savings/{$txB->id}", "/treasurer/savings/{$txB->id}/print-receipt"] as $uri) {
            $this->assertContains($this->actingAs($treasurerA)->get($uri)->status(), [403, 404], $uri);
        }
    }

    public function test_treasurer_cannot_open_loan_verification_not_assigned_to_them(): void
    {
        $treasurerA = $this->makeUser($this->saccoA, 'treasurer');
        $treasurerB = $this->makeUser($this->saccoB, 'treasurer');
        $loanB = $this->makeLoan($this->memberB, ['status' => 'under_verification', 'treasurer_id' => $treasurerB->id]);

        // 404 (hidden by the SACCO scope) or 403 (controller check): both deny access.
        $this->assertContains($this->actingAs($treasurerA)->get("/treasurer/verifications/{$loanB->id}")->status(), [403, 404]);
    }

    public function test_treasurer_cannot_look_up_member_of_another_sacco(): void
    {
        $treasurerA = $this->makeUser($this->saccoA, 'treasurer');
        $this->makeDeposit($this->memberB, recordedBy: $this->memberB, amount: 50000);

        $response = $this->actingAs($treasurerA)
            ->getJson('/treasurer/savings/get-member-details?user_id=' . $this->memberB->id);

        $this->assertContains($response->status(), [403, 404],
            'A treasurer of SACCO A received the details and balance of a member of SACCO B.');
    }

    public function test_treasurer_cannot_record_savings_for_member_of_another_sacco(): void
    {
        $treasurerA = $this->makeUser($this->saccoA, 'treasurer');

        $this->actingAs($treasurerA)->post('/treasurer/savings/store', [
            'user_id' => $this->memberB->id,
            'sacco_id' => $this->saccoB->id,
            'transaction_type' => 'deposit',
            'amount' => 1000,
            'transaction_date' => now()->toDateString(),
        ]);

        $this->assertDatabaseMissing('savings_transactions', ['user_id' => $this->memberB->id]);
    }

    public function test_treasurer_can_still_record_savings_for_own_sacco_member(): void
    {
        $treasurerA = $this->makeUser($this->saccoA, 'treasurer');

        $this->actingAs($treasurerA)->post('/treasurer/savings/store', [
            'user_id' => $this->memberA->id,
            'sacco_id' => $this->saccoB->id, // forged value must be ignored
            'transaction_type' => 'deposit',
            'amount' => 1000,
            'transaction_date' => now()->toDateString(),
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('savings_transactions', [
            'user_id' => $this->memberA->id,
            'sacco_id' => $this->saccoA->id,
            'amount' => 1000,
        ]);
    }

    // ---------------------------------------------------------------- Admin

    public function test_admin_cannot_record_savings_for_member_of_another_sacco(): void
    {
        $adminA = $this->makeUser($this->saccoA, 'admin');

        $this->actingAs($adminA)->post('/admin/savings', [
            'user_id' => $this->memberB->id,
            'sacco_id' => $this->saccoB->id,
            'transaction_type' => 'deposit',
            'amount' => 1000,
            'transaction_date' => now()->toDateString(),
            'status' => 'approved',
        ]);

        $this->assertDatabaseMissing('savings_transactions', ['user_id' => $this->memberB->id]);
    }

    public function test_admin_can_still_record_savings_for_own_sacco_member(): void
    {
        $adminA = $this->makeUser($this->saccoA, 'admin');

        $this->actingAs($adminA)->post('/admin/savings', [
            'user_id' => $this->memberA->id,
            'sacco_id' => $this->saccoB->id, // forged value must be ignored
            'transaction_type' => 'deposit',
            'amount' => 1000,
            'transaction_date' => now()->toDateString(),
            'status' => 'approved',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('savings_transactions', [
            'user_id' => $this->memberA->id,
            'sacco_id' => $this->saccoA->id,
        ]);
    }

    // ---------------------------------------------------------------- Collector

    public function test_collector_member_list_only_contains_members_of_own_zones(): void
    {
        [$collectorA] = $this->makeCollectorWithZone($this->saccoA, $this->memberA);

        $response = $this->actingAs($collectorA)->get('/collector/members');

        $response->assertOk();
        $response->assertViewHas('members', fn ($members) => collect(
            $members instanceof Paginator ? $members->items() : $members
        )->pluck('id')->all() === [$this->memberA->id]);
    }

    public function test_collector_cannot_view_member_of_another_sacco(): void
    {
        [$collectorA] = $this->makeCollectorWithZone($this->saccoA, $this->memberA);

        $this->actingAs($collectorA)->get("/collector/members/{$this->memberB->id}")->assertForbidden();
    }

    public function test_collector_qr_search_does_not_find_member_of_another_sacco(): void
    {
        [$collectorA] = $this->makeCollectorWithZone($this->saccoA, $this->memberA);

        $this->actingAs($collectorA)
            ->postJson('/collector/payments/find-member-qr', ['qr_code' => $this->memberB->membership_number])
            ->assertNotFound();
    }

    public function test_collector_cannot_record_savings_for_member_of_another_sacco(): void
    {
        [$collectorA] = $this->makeCollectorWithZone($this->saccoA, $this->memberA);

        $this->actingAs($collectorA)->post('/collector/savings/store', [
            'user_id' => $this->memberB->id,
            'transaction_type' => 'deposit',
            'amount' => 1000,
            'payment_method' => 'cash',
        ]);

        $this->assertDatabaseMissing('savings_transactions', ['user_id' => $this->memberB->id]);
    }

    // ---------------------------------------------------------------- Member

    public function test_member_cannot_view_another_members_loan_or_schedule(): void
    {
        $otherMemberSameSacco = $this->makeUser($this->saccoA, 'member');
        $loan = $this->makeLoan($otherMemberSameSacco, ['status' => 'pending']);

        $this->actingAs($this->memberA)->get("/member/loans/{$loan->id}")->assertForbidden();
        $this->actingAs($this->memberA)->get("/member/loans/{$loan->id}/schedule")->assertForbidden();
    }

    public function test_member_loan_pages_load_and_only_list_own_loans(): void
    {
        $this->makeLoan($this->memberA, ['status' => 'disbursed']);
        $this->makeLoan($this->makeUser($this->saccoA, 'member'), ['status' => 'disbursed']);

        $applications = $this->actingAs($this->memberA)->get('/member/loans/applications');
        $applications->assertOk();
        $applications->assertViewHas('applications', fn ($loans) => $loans->total() === 1
            && $loans->first()->user_id === $this->memberA->id);

        $myLoans = $this->actingAs($this->memberA)->get('/member/loans/my-loans');
        $myLoans->assertOk();
        $myLoans->assertViewHas('loans', fn ($loans) => $loans->total() === 1
            && $loans->first()->user_id === $this->memberA->id);
    }

    public function test_member_savings_history_only_contains_own_transactions(): void
    {
        $this->makeDeposit($this->memberA, recordedBy: $this->memberA, amount: 100);
        $this->makeDeposit($this->memberB, recordedBy: $this->memberB, amount: 9999);

        $response = $this->actingAs($this->memberA)->get('/member/savings/transactions');

        $response->assertOk();
        $response->assertViewHas('transactions', fn ($txs) => collect(
            $txs instanceof Paginator ? $txs->items() : $txs
        )->every(fn ($tx) => $tx->user_id === $this->memberA->id)
            && collect($txs instanceof Paginator ? $txs->items() : $txs)->count() === 1);
    }

    // ---------------------------------------------------------------- Helpers

    private function makeUser(?Sacco $sacco, string $role, array $attributes = []): User
    {
        $n = ++$this->userCounter;

        $user = User::forceCreate(array_merge([
            'name' => "{$role} {$n}",
            'email' => "{$role}{$n}@example.test",
            'password' => bcrypt('secret'),
            'sacco_id' => $sacco?->id,
            'status' => 'active',
            'membership_number' => sprintf('TST%05d', $n),
        ], $attributes));
        $user->assignRole($role);

        return $user;
    }

    /** @return array{0: User, 1: Zone} */
    private function makeCollectorWithZone(Sacco $sacco, User ...$members): array
    {
        $zone = Zone::forceCreate(['sacco_id' => $sacco->id, 'name' => 'Zone ' . $sacco->code, 'code' => 'Z' . $sacco->code]);
        $collector = $this->makeUser($sacco, 'collector');
        $collector->zones()->attach($zone->id);

        foreach ($members as $member) {
            $member->forceFill(['zone_id' => $zone->id])->save();
        }

        return [$collector, $zone];
    }

    private function makeLoan(User $member, array $attributes = []): LoanApplication
    {
        return LoanApplication::forceCreate(array_merge([
            'user_id' => $member->id,
            'sacco_id' => $member->sacco_id,
            'amount_applied' => 100,
            'status' => 'pending',
        ], $attributes));
    }

    private function makeDeposit(User $member, User $recordedBy, float $amount): SavingsTransaction
    {
        return SavingsTransaction::forceCreate([
            'user_id' => $member->id,
            'sacco_id' => $member->sacco_id,
            'amount' => $amount,
            'transaction_type' => 'deposit',
            'transaction_date' => now()->toDateString(),
            'recorded_by' => $recordedBy->id,
            'balance_after' => $amount,
            'status' => 'approved',
        ]);
    }
}
