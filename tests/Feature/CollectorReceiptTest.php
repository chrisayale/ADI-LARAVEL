<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The member reads on the receipt what the payment covered and what is left. */
class CollectorReceiptTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const COLLECT = '/collector/payments/process';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(today()->setTime(14, 35));
        $this->createSaccoWithLoan();

        // Two days late on the first of three installments of 5,000: 4,000 of penalties
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 2000, 'repayment_frequency' => 'daily'])->save();
        $this->loan->repayments()->update(['amount_due' => 5000, 'due_date' => today()->addDays(10)->toDateString()]);
        $this->loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->subDays(2)->toDateString()]);
    }

    private function collect(float $amount, array $numbers = [1], array $extra = []): PaymentTransaction
    {
        $this->pay('collector', self::COLLECT, $amount, $numbers, $extra)->assertSessionMissing('error')->assertSessionHasNoErrors();
        $payment = PaymentTransaction::latest('id')->firstOrFail();
        $covered = array_sum(array_column($payment->details['installments'], 'amount')) + $payment->details['penalty'];
        $this->assertEqualsWithDelta($amount, $covered, 0.001);

        return $payment;
    }

    private function receipt(PaymentTransaction $payment)
    {
        return $this->actingAs($this->users['collector'])->get("/collector/payments/receipt/{$payment->id}")->assertOk();
    }

    public function test_it_separates_the_penalty_from_the_installments(): void
    {
        $payment = $this->collect(11000, [1], ['notes' => 'Remis au marché']);

        $page = $this->receipt($payment)->assertSeeInOrder([
            '11 000 CDF', '14:35', $this->loan->application_number, 'Espèces',
            'Échéance 1', 'Entièrement payée', '5 000 CDF', 'Échéance 2', 'Payée en partie', '2 000 CDF', 'Pénalités de retard', '4 000 CDF', '11 000 CDF',
            'Reste à payer', '8 000 CDF', 'Total restant', '8 000 CDF', 'Remis au marché',
        ])->assertDontSee('Capital payé')->assertDontSee('00:00')->assertDontSee('Dont 4,000.00');
        $this->assertDoesNotMatchRegularExpression('/\b(rp_|my_activity)/', strip_tags($page->getContent()));
    }

    public function test_an_old_receipt_does_not_change_after_the_next_payment(): void
    {
        $first = $this->collect(3000);
        $before = $first->details;
        $this->assertSame([], $before['installments']);
        $this->assertEquals(['penalty' => 3000, 'left' => 16000], ['penalty' => $before['penalty'], 'left' => $before['left']['total']]);

        $last = $this->collect(16000, [1, 2, 3]);
        $this->assertSame('completed', $this->loan->fresh()->status);
        $this->receipt($last)->assertSee('ce crédit est entièrement payé');

        $this->assertEquals($before, $first->fresh()->details);
        $this->receipt($first)->assertSee('16 000 CDF')->assertDontSee('entièrement payé.');
    }

    public function test_every_offered_payment_method_is_accepted_and_named(): void
    {
        foreach (['cash' => 'Espèces', 'mpesa' => 'M-Pesa', 'airtel_money' => 'Airtel Money', 'bank_transfer' => 'Virement bancaire', 'cheque' => 'Chèque'] as $method => $name) {
            $this->receipt($this->collect(100, [1], ['payment_method' => $method]))->assertSee("<dd>{$name}</dd>", false);
        }
    }

    public function test_a_payment_without_details_still_opens_and_stays_private(): void
    {
        $payment = $this->collect(500);
        $payment->update(['details' => null]);
        $this->receipt($payment)->assertSee('500 CDF')->assertDontSee('Reste à payer');

        $this->actingAs($this->users['member'])->get("/collector/payments/receipt/{$payment->id}")->assertForbidden();
    }
}
