<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** A treasurer may raise an installment, but never reduce what the member owes. */
class TreasurerAdjustmentTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
    }

    public function test_treasurer_cannot_reduce_an_installment(): void
    {
        $this->adjust(3000, 3000)->assertSessionHas('error');
        $this->adjust(0, 3700)->assertSessionHas('error');

        $this->assertSame(0, PaymentTransaction::count());
        $this->assertEquals(3700, $this->installments()[0]->effective_amount_due);
    }

    public function test_pato_ndogo_installment_cannot_go_back_to_the_theoretical_amount(): void
    {
        $this->makePatoNdogo();

        $this->adjust(3666.67, 3666.67)->assertSessionHas('error');

        $this->assertSame(0, PaymentTransaction::count());
        $this->assertEquals(3700, $this->installments()[0]->effective_amount_due);
    }

    public function test_treasurer_can_raise_an_installment_then_undo_it(): void
    {
        $this->makePatoNdogo();

        $this->adjust(4000, 1000)->assertSessionMissing('error');
        $this->assertEquals(4000, $this->installments()[0]->effective_amount_due);
        $this->assertEquals(333.33, $this->installments()[0]->difference_amount);

        $this->adjust(3700, 2700)->assertSessionMissing('error');
        $this->assertEquals(3700, $this->installments()[0]->effective_amount_due);
        $this->assertSame('paid', $this->installments()[0]->status);
    }

    public function test_amount_cannot_go_below_what_is_already_paid(): void
    {
        $this->adjust(4500, 4000)->assertSessionMissing('error');
        $this->adjust(3900, 100)->assertSessionHas('error');

        $this->assertEquals(4500, $this->installments()[0]->effective_amount_due);
    }

    public function test_unchanged_reduced_installment_can_still_be_paid(): void
    {
        $this->installments()[0]->forceFill(['adjusted_amount' => 3500])->save();

        $this->adjust(3500, 3500)->assertSessionMissing('error');

        $this->assertSame('paid', $this->installments()[0]->status);
    }

    private function makePatoNdogo(): void
    {
        $this->loan->forceFill([
            'amortization_method' => 'pato_ndogo',
            'repayment_frequency' => 'daily',
            'adjusted_daily_amount' => 3700,
        ])->save();
        $this->loan->repayments()->update(['amount_due' => 3666.67, 'adjusted_amount' => 3700]);
    }

    private function adjust(float $adjusted, float $paid)
    {
        $id = $this->installments()[0]->id;

        return $this->pay('treasurer', '/treasurer/repayments/process', $paid, [1], ['adjusted_amounts' => [$id => $adjusted]]);
    }
}
