<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Daily Pato Ndogo loans: the loan totals must match the installments, and
 * installments start when the member receives the money.
 */
class PatoNdogoLoanTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;
    private User $member;
    private Sacco $sacco;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $this->sacco = Sacco::forceCreate(['name' => 'SACCO A', 'code' => 'TA0001', 'status' => 'active']);
        $this->admin = $this->makeUser('admin');
        $this->member = $this->makeUser('member');
    }

    /** Duration, installment, total and surplus for 100 000 CDF. */
    public static function roundedAmounts(): array
    {
        return [
            '30 days' => [30, 3700, 111000, 1000, 'surplus'],
            '45 days' => [45, 2600, 117000, 2000, 'surplus'],
            '60 days, already round' => [60, 2000, 120000, 0, 'none'],
        ];
    }

    #[DataProvider('roundedAmounts')]
    public function test_blank_adjusted_amount_is_rounded_up_everywhere(
        int $days, float $installment, float $total, float $surplus, string $type
    ): void {
        $loan = $this->approve($this->makeLoan(), ['duration_value' => $days]);

        $this->assertSame('approved', $loan->status);
        $this->assertEquals($installment, $loan->monthly_repayment);
        $this->assertEquals($installment, $loan->adjusted_daily_amount);
        $this->assertEquals($total, $loan->total_repayable);
        $this->assertEquals($total, $loan->repayments->sum('effective_amount_due'));
        $this->assertEquals($surplus, $loan->total_surplus_amount);
        $this->assertSame($type, $loan->surplus_type);
    }

    public function test_round_theoretical_amount_is_not_pushed_to_the_next_hundred(): void
    {
        // Every one of these is exactly a multiple of 100 per day.
        foreach ([30000 => 1100, 90000 => 3300, 150000 => 5500, 210000 => 7700, 330000 => 12100] as $amount => $daily) {
            $loan = $this->approve($this->makeLoan(['amount_applied' => $amount]), ['amount_approved' => $amount]);
            $this->assertEquals($daily, $loan->adjusted_daily_amount, "Loan of {$amount}");
            $this->assertSame('none', $loan->surplus_type);
        }
    }

    public function test_surplus_is_computed_by_the_server(): void
    {
        $loan = $this->approve($this->makeLoan(), [
            'adjusted_daily_amount' => 4000,
            'total_surplus_amount' => 999999,
            'surplus_type' => 'shortfall',
        ]);

        $this->assertEquals(120000, $loan->total_repayable);
        $this->assertEquals(10000, $loan->total_surplus_amount);
        $this->assertSame('surplus', $loan->surplus_type);
    }

    public function test_adjusted_amount_below_the_theoretical_amount_is_refused(): void
    {
        $loan = $this->makeLoan();
        $this->approve($loan, ['adjusted_daily_amount' => 3000]);

        $this->assertNotNull(session('error'));
        $this->assertSame('verified', $loan->fresh()->status);
        $this->assertSame(0, $loan->repayments()->count());
    }

    public function test_theoretical_amount_as_displayed_is_accepted(): void
    {
        $loan = $this->approve($this->makeLoan(), ['adjusted_daily_amount' => '3666.67']);

        $this->assertSame('approved', $loan->status);
        $this->assertEquals(110000.10, $loan->total_repayable);
        $this->assertSame('none', $loan->surplus_type);
        $this->assertEquals(0, $loan->total_surplus_amount);
    }

    public static function changedTerms(): array
    {
        return [
            'smaller amount' => [['amount_approved' => 50000]],
            'longer duration' => [['duration_value' => 60]],
        ];
    }

    #[DataProvider('changedTerms')]
    public function test_adjusted_amount_of_the_application_is_refused_when_terms_change(array $change): void
    {
        $loan = $this->makeLoan(['adjusted_daily_amount' => 3700, 'duration_value' => 30]);
        $this->approve($loan, $change + ['adjusted_daily_amount' => 3700]);

        $this->assertNotNull(session('error'));
        $this->assertSame('verified', $loan->fresh()->status);
    }

    public function test_adjusted_amount_of_the_application_is_kept_when_still_right(): void
    {
        $same = $this->makeLoan(['adjusted_daily_amount' => 4000, 'duration_value' => 30]);
        $this->assertSame('approved', $this->approve($same, ['adjusted_daily_amount' => 4000])->status);

        // 99 000 CDF still rounds up to 3 700 per day.
        $close = $this->makeLoan(['adjusted_daily_amount' => 3700, 'duration_value' => 30]);
        $this->assertSame('approved', $this->approve($close, [
            'amount_approved' => 99000, 'adjusted_daily_amount' => 3700,
        ])->status);
    }

    public static function frequencies(): array
    {
        return [
            'daily' => ['daily', 'pato_ndogo', '2026-03-12', '2026-03-14'],
            'weekly' => ['weekly', 'flat_rate', '2026-03-18', '2026-04-01'],
            'monthly' => ['monthly', 'french', '2026-04-11', '2026-06-11'],
        ];
    }

    #[DataProvider('frequencies')]
    public function test_installments_start_at_disbursement(string $frequency, string $method, string $first, string $last): void
    {
        $this->travelTo('2026-03-01 10:00:00');
        $loan = $this->approve($this->makeLoan(), [
            'repayment_frequency' => $frequency, 'amortization_method' => $method, 'duration_value' => 3,
        ]);
        $ids = $loan->repayments->pluck('id')->all();
        $amounts = $loan->repayments->pluck('amount_due')->all();
        // Older versions saved penalties on installments before disbursement.
        $loan->repayments()->first()->update(['penalty_amount' => 2000]);

        $this->travelTo('2026-03-11 10:00:00');
        $this->disburse($loan);
        $loan = $loan->fresh();
        $rows = $loan->repayments()->orderBy('installment_number')->get();

        $this->assertSame('disbursed', $loan->status);
        $this->assertSame($first, $rows->first()->due_date->toDateString());
        $this->assertSame($last, $rows->last()->due_date->toDateString());
        $this->assertSame($first, $loan->first_payment_date->toDateString());
        $this->assertSame($last, $loan->maturity_date->toDateString());
        $this->assertCount(0, $rows->filter->is_overdue);
        $this->assertEquals(0, $rows->sum('penalty_amount'));
        $this->assertSame($ids, $rows->pluck('id')->all());
        $this->assertSame($amounts, $rows->pluck('amount_due')->all());
    }

    public function test_disbursement_keeps_payments_already_recorded(): void
    {
        $loan = $this->approve($this->makeLoan());
        $paid = $loan->repayments()->first();
        $paid->update(['amount_paid' => 3700, 'total_paid' => 3700, 'status' => 'paid']);

        $this->travel(10)->days();
        $this->disburse($loan);

        $this->assertEquals(3700, $paid->fresh()->amount_paid);
        $this->assertSame('paid', $paid->fresh()->status);
    }

    public function test_disbursement_creates_a_missing_schedule(): void
    {
        $loan = $this->makeLoan([
            'status' => 'approved', 'amount_approved' => 100000, 'interest_rate' => 10,
            'duration_value' => 30, 'repayment_frequency' => 'daily',
            'amortization_method' => 'pato_ndogo', 'adjusted_daily_amount' => 3700,
        ]);
        $this->disburse($loan);

        $this->assertSame(30, $loan->repayments()->count());
        $this->assertSame(today()->addDay()->toDateString(), $loan->fresh()->first_payment_date->toDateString());
    }

    public function test_approval_page_opens(): void
    {
        $this->makeLoan(['adjusted_daily_amount' => 3700, 'duration_value' => 30]);
        $this->actingAs($this->admin)->get('/admin/loans/verified')->assertOk()->assertSee('roundedDailyAmount');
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

    private function makeLoan(array $attributes = []): LoanApplication
    {
        return LoanApplication::forceCreate($attributes + [
            'user_id' => $this->member->id,
            'sacco_id' => $this->sacco->id,
            'amount_applied' => 100000,
            'status' => 'verified',
        ]);
    }

    private function approve(LoanApplication $loan, array $data = []): LoanApplication
    {
        $this->actingAs($this->admin)->post("/admin/loans/{$loan->id}/approve", $data + [
            'amount_approved' => 100000,
            'interest_rate' => 10,
            'duration_value' => 30,
            'repayment_frequency' => 'daily',
            'amortization_method' => 'pato_ndogo',
        ])->assertRedirect()->assertSessionHasNoErrors();

        return $loan->fresh();
    }

    private function disburse(LoanApplication $loan): void
    {
        $this->actingAs($this->admin)
            ->post("/admin/loans/{$loan->id}/disburse", ['disbursement_method' => 'cash'])
            ->assertRedirect()->assertSessionMissing('error');
    }
}
