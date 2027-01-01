<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/**
 * A late loan pays one penalty per day (or started week or month), however many of
 * its installments are late. No day is counted twice, and none is lost.
 */
class OnePenaltyPerLoanTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const COLLECTOR = '/collector/payments/process';
    private const ADMIN = '/admin/payments/process';

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-01 10:00:00');
        $this->createSaccoWithLoan(); // three installments of 3,700, due on June 2, 3 and 4
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 2000, 'repayment_frequency' => 'daily'])->save();
    }

    private function due(array $dates): void
    {
        foreach ($dates as $i => $date) {
            $this->loan->repayments()->where('installment_number', $i + 1)->update(['due_date' => $date]);
        }
    }

    private function penalties(): array
    {
        $loan = $this->loan->fresh();

        return $this->installments()->map(fn ($repayment) => $repayment->setRelation('loanApplication', $loan)->charged_penalty)->all();
    }

    public function test_a_day_counts_once_whatever_the_number_of_late_installments(): void
    {
        foreach (['2026-06-02' => 0, '2026-06-03' => 2000, '2026-06-04' => 4000, '2026-06-05' => 6000, '2026-06-12' => 20000] as $day => $total) {
            $this->travelTo("$day 18:00:00");
            $this->assertEquals([$total, 0, 0], $this->penalties(), $day);
            $this->assertEquals($total, $this->loan->fresh('repayments')->collectionSummary()['penalties'], $day);
        }

        // Every screen gives the same total
        $search = '?search=TST-member';
        $this->actingAs($this->users['collector'])->get("/collector/payments/collect$search")->assertOk()->assertSee('20 000')->assertSee('31 100');
        $this->actingAs($this->users['admin'])->getJson("/admin/payments/loan-repayments?loan_id={$this->loan->id}")->assertJsonPath('total_penalties', 20000);
        $this->actingAs($this->users['treasurer'])->getJson(route('treasurer.repayments.get-loan-repayments', ['loan_id' => $this->loan->id]))->assertJsonPath('total_penalties', 20000);
    }

    public function test_the_next_installment_carries_on_from_the_payment(): void
    {
        // Late from June 3 to June 7: 5 days, then the first installment is paid
        $this->travelTo('2026-06-07 10:00:00');
        $this->pay('collector', self::COLLECTOR, 13700, [1])->assertSessionMissing('error');
        $this->assertSame('paid', $this->installments()[0]->status);
        $this->assertEquals([10000, 0, 0], $this->penalties());

        $this->travelTo('2026-06-10 10:00:00');
        $this->assertEquals([10000, 6000, 0], $this->penalties());

        // The days of an installment paid by the office also count once
        $this->pay('admin', self::ADMIN, 3700, [2])->assertSessionMissing('error');
        $this->travelTo('2026-06-12 10:00:00');
        $this->assertEquals([10000, 6000, 4000], $this->penalties()); // June 3 to 12: 10 days
        $this->assertEquals(10000, $this->loan->fresh('repayments')->collectionSummary()['penalties']);
    }

    public function test_paying_a_later_installment_first_does_not_help(): void
    {
        $this->travelTo('2026-06-07 10:00:00');
        $this->pay('collector', self::COLLECTOR, 3700, [2])->assertSessionMissing('error');

        $this->travelTo('2026-06-10 10:00:00');
        $this->assertEquals([16000, 0, 0], $this->penalties());
    }

    public function test_a_loan_back_on_time_starts_again_from_zero(): void
    {
        $this->due(['2026-06-02', '2026-06-20', '2026-06-21']);
        $this->travelTo('2026-06-04 10:00:00');
        $this->pay('collector', self::COLLECTOR, 7700, [1])->assertSessionMissing('error');

        $this->travelTo('2026-06-20 10:00:00');
        $this->assertEquals([4000, 0, 0], $this->penalties());
        $this->travelTo('2026-06-23 10:00:00');
        $this->assertEquals([4000, 6000, 0], $this->penalties());
    }

    public function test_paying_everything_at_once_costs_the_total_shown(): void
    {
        $this->travelTo('2026-06-07 10:00:00');
        $total = $this->loan->fresh('repayments')->collectionSummary()['total'];
        $this->assertEquals(3 * 3700 + 5 * 2000, $total);

        $this->pay('collector', self::COLLECTOR, $total + 1, [1, 2, 3])->assertSessionHas('error');
        $this->pay('collector', self::COLLECTOR, $total, [1, 2, 3])->assertSessionMissing('error');
        $this->assertSame('completed', $this->loan->fresh()->status);
        $this->assertEquals(10000, PaymentTransaction::latest('id')->first()->details['penalty']);

        $this->travelTo('2026-07-07 10:00:00');
        $this->assertEquals(0, $this->loan->fresh('repayments')->collectionSummary()['total']);
    }

    public function test_started_weeks_and_months_are_not_counted_twice_after_a_payment(): void
    {
        foreach (['weekly' => 7, 'monthly' => 30] as $frequency => $days) {
            $this->loan->forceFill(['repayment_frequency' => $frequency])->save();
            $this->loan->repayments()->update(['status' => 'pending', 'paid_date' => null, 'penalty_amount' => 0, 'amount_paid' => 0, 'total_paid' => 0]);
            $this->due(['2026-06-02', '2026-06-03', '2026-12-01']);

            // Paid on the third late day: one started period
            $this->travelTo('2026-06-05 10:00:00');
            $this->assertEquals([2000, 0, 0], $this->penalties(), $frequency);
            $this->pay('collector', self::COLLECTOR, 5700, [1])->assertSessionMissing('error');

            // Still inside that same period, then in the next one
            $this->travelTo(now()->setDate(2026, 6, 2)->addDays($days));
            $this->assertEquals([2000, 0, 0], $this->penalties(), $frequency);
            $this->travel(1)->days();
            $this->assertEquals([2000, 2000, 0], $this->penalties(), $frequency);
        }
    }

    public function test_a_daily_loan_is_never_charged_more_than_thirty_days(): void
    {
        foreach (['2026-07-02' => 60000, '2026-07-03' => 60000, '2026-09-30' => 60000] as $day => $total) { // late since June 2
            $this->travelTo("$day 18:00:00");
            $this->assertEquals([$total, 0, 0], $this->penalties(), $day);
        }
        $this->travelTo('2026-07-01 18:00:00');
        $this->assertEquals([58000, 0, 0], $this->penalties());

        // The days already charged on a paid installment are part of the thirty
        $this->travelTo('2026-06-12 10:00:00');
        $this->pay('collector', self::COLLECTOR, 23700, [1])->assertSessionMissing('error');
        $this->assertEquals([20000, 0, 0], $this->penalties());
        $this->travelTo('2026-09-30 10:00:00');
        $this->assertEquals([20000, 40000, 0], $this->penalties());

        $total = $this->loan->fresh('repayments')->collectionSummary()['total'];
        $this->assertEquals(2 * 3700 + 40000, $total);
        $this->pay('collector', self::COLLECTOR, $total, [2, 3])->assertSessionMissing('error');
        $this->assertSame('completed', $this->loan->fresh()->status);
    }

    public function test_weekly_and_monthly_loans_keep_their_penalties(): void
    {
        $this->loan->forceFill(['repayment_frequency' => 'weekly'])->save();
        $this->travelTo('2027-06-01 10:00:00');
        $this->assertEquals([2000 * 52, 0, 0], $this->penalties());
    }

    public function test_a_loan_past_its_last_date_is_marked_on_the_pages(): void
    {
        $this->loan->forceFill(['maturity_date' => '2026-06-04'])->save();
        $pages = ['admin' => ['/admin/loans/defaulters', '/admin/loans/disbursed', '/admin/loans/dashboard', "/admin/loans/{$this->loan->id}"],
            'collector' => ['/collector/dashboard', '/collector/payments/collect'], 'treasurer' => ['/treasurer/dashboard', '/treasurer/loans/assigned']];
        foreach (['2026-06-04' => false, '2026-06-09' => true] as $day => $over) {
            $this->travelTo("$day 10:00:00");
            foreach ($pages as $role => $urls) {
                foreach ($urls as $url) {
                    $page = $this->actingAs($this->users[$role])->get($url)->assertOk()->assertDontSee('lo_past_end');
                    $over ? $page->assertSee('Période dépassée, 5 j') : $page->assertDontSee('Période dépassée');
                }
            }
        }
    }

    public function test_a_treasurer_cannot_add_a_second_penalty_to_a_late_loan(): void
    {
        $this->travelTo('2026-06-07 10:00:00');
        $this->pay('treasurer', '/treasurer/repayments/process', 3700, [2], ['penalty_amount' => 9000])->assertSessionMissing('error');
        $this->assertEquals([10000, 0, 0], $this->penalties());
    }
}
