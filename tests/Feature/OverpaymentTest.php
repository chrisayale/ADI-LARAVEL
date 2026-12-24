<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Money paid above the selected installments is carried over to the other
 * installments of the loan, and never exceeds what is left to pay.
 */
class OverpaymentTest extends TestCase
{
    use RefreshDatabase;

    private array $users = [];
    private LoanApplication $loan;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $sacco = Sacco::forceCreate(['name' => 'SACCO A', 'code' => 'TA0001', 'status' => 'active']);
        $zone = Zone::forceCreate(['sacco_id' => $sacco->id, 'name' => 'Zone A', 'code' => 'ZA']);

        foreach (['member', 'admin', 'treasurer', 'collector'] as $role) {
            $this->users[$role] = User::forceCreate([
                'name' => "Test {$role}",
                'email' => "{$role}@example.test",
                'password' => bcrypt('secret'),
                'sacco_id' => $sacco->id,
                'zone_id' => $zone->id,
                'status' => 'active',
                'membership_number' => "TST-{$role}",
            ]);
            $this->users[$role]->assignRole($role);
        }
        $this->users['collector']->zones()->attach($zone->id);

        $this->loan = $this->createLoan();
    }

    public static function paymentRoutes(): array
    {
        return [
            'admin' => ['admin', '/admin/payments/process', '/admin/payments/collect'],
            'collector' => ['collector', '/collector/payments/process', '/collector/payments/collect'],
            'treasurer' => ['treasurer', '/treasurer/repayments/process', '/treasurer/repayments/collect'],
        ];
    }

    #[DataProvider('paymentRoutes')]
    public function test_excess_is_carried_over_to_the_next_installment(string $role, string $uri): void
    {
        $this->pay($role, $uri, 5000, [1])->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->assertPaid([3700, 1300, 0]);
        $this->assertSame(['paid', 'partial', 'pending'], $this->installments()->pluck('status')->all());
        $this->assertEquals(5000, PaymentTransaction::sole()->amount);
        $this->assertStringContainsString('1,300.00', PaymentTransaction::sole()->notes);
    }

    #[DataProvider('paymentRoutes')]
    public function test_excess_goes_to_the_oldest_unpaid_installment_first(string $role, string $uri): void
    {
        $this->pay($role, $uri, 8000, [2])->assertSessionMissing('error');

        $this->assertPaid([3700, 3700, 600]);
    }

    #[DataProvider('paymentRoutes')]
    public function test_whole_loan_can_be_paid_from_one_installment(string $role, string $uri): void
    {
        $this->pay($role, $uri, 11100, [1])->assertSessionMissing('error');

        $this->assertPaid([3700, 3700, 3700]);
        $this->assertSame('completed', $this->loan->fresh()->status);
    }

    #[DataProvider('paymentRoutes')]
    public function test_payment_above_the_loan_balance_is_refused(string $role, string $uri): void
    {
        $this->pay($role, $uri, 5000, [1])->assertSessionMissing('error');
        $this->pay($role, $uri, 6100.01, [2])->assertSessionHas('error');

        $this->assertSame(1, PaymentTransaction::count());
        $this->assertPaid([3700, 1300, 0]);

        $this->pay($role, $uri, 6100, [2])->assertSessionMissing('error');
        $this->assertPaid([3700, 3700, 3700]);
    }

    #[DataProvider('paymentRoutes')]
    public function test_installments_of_two_loans_are_refused(string $role, string $uri): void
    {
        $other = $this->createLoan();
        $ids = [$this->installments()[0]->id, $other->repayments()->first()->id];

        $this->pay($role, $uri, 7400, [1], ['repayment_ids' => $ids])->assertSessionHas('error');

        $this->assertSame(0, PaymentTransaction::count());
        $this->assertPaid([0, 0, 0]);
    }

    #[DataProvider('paymentRoutes')]
    public function test_exact_payment_adds_no_note(string $role, string $uri): void
    {
        $this->pay($role, $uri, 3700, [1])->assertSessionMissing('error');

        $this->assertPaid([3700, 0, 0]);
        $this->assertNull(PaymentTransaction::sole()->notes);
    }

    /** Collectors cash late penalties first: only what is left after them is an excess. */
    public function test_collector_excess_is_counted_after_penalties(): void
    {
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 100, 'repayment_frequency' => 'daily'])->save();
        $this->installments()[0]->forceFill(['due_date' => now()->subDays(2)->toDateString()])->save();

        $uri = self::paymentRoutes()['collector'][1];
        $this->pay('collector', $uri, 11300.01, [1])->assertSessionHas('error');
        $this->pay('collector', $uri, 5000, [1])->assertSessionMissing('error');

        $this->assertPaid([3700, 1100, 0]);
        $this->assertEquals(3900, $this->installments()[0]->total_paid);
    }

    #[DataProvider('paymentRoutes')]
    public function test_receipt_opens_after_the_payment_and_shows_the_excess(string $role, string $uri): void
    {
        $receipt = $this->pay($role, $uri, 5000, [1])->headers->get('Location');

        $this->get($receipt)->assertOk()->assertSee('1,300.00');
    }

    #[DataProvider('paymentRoutes')]
    public function test_payment_screen_opens(string $role, string $uri, string $screen): void
    {
        $response = $this->actingAs($this->users[$role])->get($screen . '?search=TST-member');

        $response->assertOk()->assertSee('overpaymentHint')->assertSee('repayment-checkbox loan-' . $this->loan->id, false);
    }

    private function createLoan(): LoanApplication
    {
        $loan = LoanApplication::forceCreate([
            'user_id' => $this->users['member']->id,
            'sacco_id' => $this->users['member']->sacco_id,
            'treasurer_id' => $this->users['treasurer']->id,
            'amount_applied' => 10000,
            'apply_late_penalty' => false,
            'status' => 'disbursed',
        ]);

        foreach ([1, 2, 3] as $number) {
            LoanRepayment::forceCreate([
                'repayment_number' => "REP-{$loan->id}-{$number}",
                'loan_application_id' => $loan->id,
                'sacco_id' => $loan->sacco_id,
                'installment_number' => $number,
                'amount_due' => 3700,
                'due_date' => now()->addDays($number)->toDateString(),
                'status' => 'pending',
            ]);
        }

        return $loan;
    }

    private function installments()
    {
        return $this->loan->repayments()->orderBy('installment_number')->get();
    }

    private function assertPaid(array $amounts): void
    {
        $this->assertEquals($amounts, $this->installments()->map(fn ($repayment) => (float) $repayment->amount_paid)->all());
    }

    private function pay(string $role, string $uri, float $amount, array $numbers, array $extra = [])
    {
        return $this->actingAs($this->users[$role])->post($uri, [
            'user_id' => $this->users['member']->id,
            'loan_id' => $this->loan->id,
            'repayment_ids' => $this->installments()->whereIn('installment_number', $numbers)->pluck('id')->all(),
            'amount' => $amount,
            'payment_method' => 'cash',
            ...$extra,
        ]);
    }
}
