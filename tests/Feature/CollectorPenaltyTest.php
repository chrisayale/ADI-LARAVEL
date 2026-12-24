<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/**
 * Late penalties apply by themselves, also after a partial payment. A collector
 * can collect them and add a note, but never cancel them.
 */
class CollectorPenaltyTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const COLLECT = '/collector/payments/process';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();

        // One installment of 5,000 due today, then two later ones
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 2000, 'repayment_frequency' => 'daily'])->save();
        $this->loan->repayments()->update(['amount_due' => 5000]);
        $this->loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->toDateString()]);
        $this->loan->repayments()->where('installment_number', '>', 1)->update(['due_date' => today()->addDays(10)->toDateString()]);
    }

    public function test_unpaid_installment_gets_the_penalty_the_next_day(): void
    {
        $this->assertSummary(paid: 0, remaining: 15000, penalties: 0);

        $this->travel(1)->days();
        $this->assertSummary(paid: 0, remaining: 15000, penalties: 2000);

        $this->travel(1)->days();
        $this->assertSummary(paid: 0, remaining: 15000, penalties: 4000);
    }

    public function test_partial_payment_does_not_prevent_the_penalty(): void
    {
        $this->pay('collector', self::COLLECT, 3000, [1])->assertSessionMissing('error');
        $this->assertSummary(paid: 3000, remaining: 12000, penalties: 0);

        $this->travel(1)->days();
        $this->assertSummary(paid: 3000, remaining: 12000, penalties: 2000);

        // The screen shows the 3,000 already paid, not 3,000 minus the penalty
        $this->screen()->assertSeeInOrder(['3,000.00', '12,000.00', '2,000.00', '14,000.00'])->assertDontSee('>1,000.00<', false);

        $this->pay('collector', self::COLLECT, 4000, [1])->assertSessionMissing('error');
        $this->assertSame('paid', $this->installments()[0]->status);
        $this->assertStringContainsString('2,000.00', PaymentTransaction::latest('id')->first()->notes);
        $this->assertSummary(paid: 5000, remaining: 10000, penalties: 0);
    }

    public function test_penalty_left_by_the_office_stays_due_and_can_be_collected(): void
    {
        $this->travel(1)->days();
        foreach (['admin' => '/admin/payments/process', 'treasurer' => '/treasurer/repayments/process'] as $role => $uri) {
            $this->pay($role, $uri, 2500, [1])->assertSessionMissing('error');
        }
        $this->assertSame('paid', $this->installments()[0]->status);

        // It no longer grows, but it is not cancelled either
        $this->travel(3)->days();
        $this->assertSummary(paid: 5000, remaining: 10000, penalties: 2000);
        $this->screen()->assertSee('value="' . $this->installments()[0]->id . '"', false);

        $this->pay('collector', self::COLLECT, 500, [1])->assertSessionMissing('error');
        $this->assertSame('paid', $this->installments()[0]->status);
        $this->assertSummary(paid: 5000, remaining: 10000, penalties: 1500);

        $this->pay('collector', self::COLLECT, 1500, [1])->assertSessionMissing('error');
        $this->pay('collector', self::COLLECT, 100, [1])->assertSessionHas('error');
        $this->assertSummary(paid: 5000, remaining: 10000, penalties: 0);
    }

    public function test_client_with_only_penalties_left_is_still_listed(): void
    {
        $this->travel(1)->days();
        $this->pay('admin', '/admin/payments/process', 15000, [1, 2, 3])->assertSessionMissing('error');
        $this->assertSame('completed', $this->loan->fresh()->status);

        $this->screen()->assertSee('2,000.00')->assertSee('repayment-checkbox loan-' . $this->loan->id, false);
        $this->get('/collector/payments/collect')->assertOk()->assertSee('TST-member')->assertSee('2,000.00');

        $this->pay('collector', self::COLLECT, 2000, [1])->assertSessionMissing('error');
        $this->get('/collector/payments/collect')->assertOk()->assertDontSee('TST-member');
    }

    public function test_collector_can_note_a_penalty_but_not_cancel_it(): void
    {
        $this->travel(1)->days();
        $this->note(['penalty_note' => 'Client malade', 'penalty_amount' => 0, 'status' => 'paid'])->assertSessionHas('success');
        $this->note(['penalty_note' => 'Promet de payer lundi'])->assertSessionHas('success');

        $installment = $this->installments()[0];
        $this->assertStringContainsString('Client malade', $installment->notes);
        $this->assertStringContainsString('Promet de payer lundi', $installment->notes);
        $this->assertStringContainsString('Test collector', $installment->notes);
        $this->assertSame('pending', $installment->status);
        $this->assertSummary(paid: 0, remaining: 15000, penalties: 2000);
        $this->screen()->assertSee('Client malade');

        $this->pay('collector', self::COLLECT, 100, [1], ['penalty_amount' => 0])->assertSessionMissing('error');
        $this->assertSummary(paid: 0, remaining: 15000, penalties: 1900);
    }

    public function test_note_needs_a_penalty_and_a_client_of_the_zone(): void
    {
        $this->note(['penalty_note' => 'Rien'])->assertSessionHas('error');

        $this->travel(1)->days();
        $zone = Zone::forceCreate(['sacco_id' => $this->loan->sacco_id, 'name' => 'Zone B', 'code' => 'ZB']);
        $this->users['member']->forceFill(['zone_id' => $zone->id])->save();
        $this->note(['penalty_note' => 'Hors zone'])->assertForbidden();

        $this->assertNull($this->installments()[0]->notes);
    }

    public function test_every_collector_screen_shows_the_same_figures(): void
    {
        $this->pay('collector', self::COLLECT, 3000, [1]);
        $this->travel(1)->days();

        $figures = ['3,000.00', '12,000.00', '2,000.00', '14,000.00'];
        $this->get('/collector/payments/collect')->assertOk()->assertSeeInOrder($figures);
        $this->get('/collector/members/' . $this->users['member']->id)->assertOk()->assertSeeInOrder($figures);
    }

    private function note(array $data)
    {
        return $this->actingAs($this->users['collector'])
            ->post('/collector/payments/installments/' . $this->installments()[0]->id . '/penalty-note', $data);
    }

    private function screen()
    {
        return $this->actingAs($this->users['collector'])->get('/collector/payments/collect?search=TST-member')->assertOk();
    }

    private function assertSummary(float $paid, float $remaining, float $penalties): void
    {
        $this->assertEquals(
            ['paid' => $paid, 'remaining' => $remaining, 'penalties' => $penalties, 'total' => $remaining + $penalties],
            $this->loan->fresh('repayments')->collectionSummary()
        );
    }
}
