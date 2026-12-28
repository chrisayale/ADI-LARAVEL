<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use App\Services\LoanPenaltyService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Pages must show today's late penalties without writing them to the database.
 * Only processing a payment saves them.
 */
class PenaltyDisplayTest extends TestCase
{
    use RefreshDatabase;

    // 40 days late on a monthly loan = 2 periods started x 500.
    private const EXPECTED_PENALTY = 1000.0;

    private User $member;
    private User $admin;
    private User $treasurer;
    private User $collector;
    private LoanApplication $loan;
    private LoanRepayment $repayment;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo('2026-06-15 10:00:00');

        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $sacco = Sacco::forceCreate(['name' => 'SACCO A', 'code' => 'TA0001', 'status' => 'active']);
        $zone = Zone::forceCreate(['sacco_id' => $sacco->id, 'name' => 'Zone A', 'code' => 'ZA']);

        foreach (['member', 'admin', 'treasurer', 'collector'] as $role) {
            $this->{$role} = User::forceCreate([
                'name' => "Test {$role}",
                'email' => "{$role}@example.test",
                'password' => bcrypt('secret'),
                'sacco_id' => $sacco->id,
                'status' => 'active',
                'membership_number' => "TST-{$role}",
            ]);
            $this->{$role}->assignRole($role);
        }
        $this->member->forceFill(['zone_id' => $zone->id])->save();
        $this->collector->zones()->attach($zone->id);

        $this->loan = LoanApplication::forceCreate([
            'user_id' => $this->member->id,
            'sacco_id' => $sacco->id,
            'treasurer_id' => $this->treasurer->id,
            'amount_applied' => 10000,
            'amount_approved' => 10000,
            'interest_rate' => 10,
            'monthly_repayment' => 10000,
            'repayment_frequency' => 'monthly',
            'apply_late_penalty' => true,
            'late_penalty_amount' => 500,
            'status' => 'disbursed',
        ]);
        $this->repayment = LoanRepayment::forceCreate([
            'repayment_number' => 'REP-TEST-1',
            'loan_application_id' => $this->loan->id,
            'sacco_id' => $sacco->id,
            'installment_number' => 1,
            'amount_due' => 10000,
            'due_date' => now()->subDays(40)->toDateString(),
            'status' => 'pending',
        ]);
    }

    public function test_collector_pages_show_current_penalty_without_saving_it(): void
    {
        $collect = $this->viewWithoutWriting($this->collector, "/collector/payments/collect?search={$this->member->membership_number}");
        $this->assertEquals(self::EXPECTED_PENALTY, $collect->viewData('owed')['penalties']);
        $this->assertEquals(self::EXPECTED_PENALTY, $collect->viewData('loans')->first()->repayments->sum('penalty_amount'));

        $list = $this->viewWithoutWriting($this->collector, '/collector/payments/collect');
        $this->assertEquals(self::EXPECTED_PENALTY, $list->viewData('clients')->sole()->penalties);

        $index = $this->viewWithoutWriting($this->collector, '/collector/members');
        $this->assertEquals(11000, $index->viewData('members')->first()->owed->total);

        $show = $this->viewWithoutWriting($this->collector, "/collector/members/{$this->member->id}");
        $this->assertEquals(11000, $show->viewData('owed')['total']);
    }

    public function test_collector_lookups_do_not_save_the_penalty(): void
    {
        $this->viewWithoutWriting($this->collector, "/collector/payments/get-member-details?member_id={$this->member->id}");

        $writes = $this->recordRepaymentWrites();
        $this->actingAs($this->collector)
            ->postJson('/collector/payments/find-member-qr', ['qr_code' => $this->member->membership_number])
            ->assertOk();
        $this->assertSame([], $writes->getArrayCopy());
    }

    public function test_admin_pages_show_current_penalty_without_saving_it(): void
    {
        $json = $this->viewWithoutWriting($this->admin, "/admin/payments/loan-repayments?loan_id={$this->loan->id}");
        $this->assertEquals(self::EXPECTED_PENALTY, $json->json('total_penalties'));
        $this->assertArrayNotHasKey('loan_application', $json->json('repayments.0'));

        $show = $this->viewWithoutWriting($this->admin, "/admin/loans/{$this->loan->id}");
        $this->assertEquals(self::EXPECTED_PENALTY, $show->viewData('loan')->repayments->sum('penalty_amount'));
    }

    public function test_treasurer_pages_show_current_penalty_without_saving_it(): void
    {
        $json = $this->viewWithoutWriting($this->treasurer, route('treasurer.repayments.get-loan-repayments', ['loan_id' => $this->loan->id]));
        $this->assertEquals(self::EXPECTED_PENALTY, $json->json('total_penalties'));

        $collect = $this->viewWithoutWriting($this->treasurer, route('treasurer.repayments.collect', ['search' => $this->member->membership_number]));
        $this->assertEquals(self::EXPECTED_PENALTY, $collect->viewData('loans')->first()->repayments->sum('penalty_amount'));

        $schedule = $this->viewWithoutWriting($this->treasurer, route('treasurer.repayments.loan-repayments', $this->loan));
        $this->assertEquals(self::EXPECTED_PENALTY, $schedule->viewData('loan')->repayments->sum('penalty_amount'));
    }

    public function test_processing_a_payment_still_saves_the_penalty(): void
    {
        $this->actingAs($this->collector)->post('/collector/payments/process', [
            'user_id' => $this->member->id,
            'repayment_ids' => [$this->repayment->id],
            'amount' => 2000,
            'payment_method' => 'cash',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('payment_transactions', ['user_id' => $this->member->id, 'amount' => 2000]);
        $this->assertEquals(self::EXPECTED_PENALTY, $this->repayment->fresh()->penalty_amount);
    }

    public function test_daily_penalty_counts_whole_days_whatever_the_time(): void
    {
        $this->loan->update(['repayment_frequency' => 'daily']);
        $this->repayment->update(['due_date' => '2026-06-10']);

        $expected = [
            '2026-06-10 18:00:00' => 0,    // due today: not late yet
            '2026-06-11 00:00:01' => 500,
            '2026-06-12 08:00:00' => 1000,
            '2026-06-12 18:00:00' => 1000, // same day, same amount
            '2026-06-12 23:59:59' => 1000,
        ];

        foreach ($expected as $now => $penalty) {
            $this->travelTo($now);
            $this->assertEquals($penalty, LoanPenaltyService::calculatePenalty($this->repayment->fresh()), $now);
        }
    }

    public function test_weekly_and_monthly_penalties_count_started_periods(): void
    {
        $this->repayment->update(['due_date' => '2026-06-10']);

        $expected = [
            'weekly' => [
                '2026-06-10 18:00:00' => 0,    // due today: not late yet
                '2026-06-11 10:00:00' => 500,
                '2026-06-17 18:00:00' => 500,  // day 7: still the first week
                '2026-06-18 10:00:00' => 1000,
            ],
            'monthly' => [
                '2026-06-10 18:00:00' => 0,
                '2026-06-11 10:00:00' => 500,
                '2026-07-10 18:00:00' => 500,  // day 30: still the first month
                '2026-07-11 10:00:00' => 1000,
            ],
        ];

        foreach ($expected as $frequency => $dates) {
            $this->loan->update(['repayment_frequency' => $frequency]);
            foreach ($dates as $now => $penalty) {
                $this->travelTo($now);
                $this->assertEquals($penalty, LoanPenaltyService::calculatePenalty($this->repayment->fresh()), "{$frequency} {$now}");
            }
        }
    }

    public function test_installment_is_overdue_only_from_the_day_after_the_due_date(): void
    {
        $this->repayment->update(['due_date' => '2026-06-10']);

        foreach (['2026-06-10 18:00:00' => false, '2026-06-11 08:00:00' => true] as $now => $overdue) {
            $this->travelTo($now);
            $count = $overdue ? 1 : 0;

            $this->assertSame($overdue, $this->repayment->fresh()->is_overdue, $now);
            $this->assertSame($overdue, $this->loan->fresh()->is_overdue, $now);
            $this->assertSame($count, $this->loan->overdueRepayments()->count(), $now);
            $this->assertSame($count, LoanRepayment::overdue()->count(), $now);

            $this->actingAs($this->admin)
                ->getJson("/admin/payments/loan-repayments?loan_id={$this->loan->id}")
                ->assertOk()
                ->assertJsonPath('overdue_count', $count);

            $pages = [
                [$this->member, "/member/loans/{$this->loan->id}/schedule", '<tr class="ls-late"'],
                [$this->treasurer, route('treasurer.repayments.collect', ['search' => $this->member->membership_number]), '<span class="ul-late"'],
                [$this->treasurer, route('treasurer.repayments.loan-repayments', $this->loan), '<tr class="ls-late"'],
                [$this->collector, "/collector/members/{$this->member->id}", '<tr class="ls-late"'],
            ];
            foreach ($pages as [$user, $uri, $mark]) {
                $html = $this->actingAs($user)->get($uri)->assertOk()->getContent();
                $this->assertSame($overdue, str_contains($html, $mark), "{$now} {$uri}");
            }

            // An installment due today is still upcoming on the member dashboard.
            $upcoming = $this->actingAs($this->member)->get('/member/dashboard')->assertOk()->viewData('upcomingRepayments');
            $this->assertCount($overdue ? 0 : 1, $upcoming, $now);
            $this->assertCount($count, $this->get('/member/dashboard')->viewData('lateRepayments'), $now);
        }
    }

    public function test_loan_days_overdue_is_a_positive_whole_number(): void
    {
        $this->repayment->update(['due_date' => '2026-06-10']);

        foreach (['2026-06-10 18:00:00' => 0, '2026-06-11 08:00:00' => 1, '2026-06-20 18:00:00' => 10] as $now => $days) {
            $this->travelTo($now);
            $this->assertSame($days, $this->loan->fresh()->days_overdue, $now);
        }
    }

    /** Open a page and check that it neither fails nor writes to loan_repayments. */
    private function viewWithoutWriting(User $user, string $uri)
    {
        $writes = $this->recordRepaymentWrites();

        $response = $this->actingAs($user)->get($uri);

        $response->assertOk();
        $this->assertSame([], $writes->getArrayCopy(), "{$uri} wrote to loan_repayments.");
        $this->assertEquals(0, $this->repayment->fresh()->penalty_amount);

        return $response;
    }

    private function recordRepaymentWrites(): \ArrayObject
    {
        $writes = new \ArrayObject();
        DB::listen(function ($query) use ($writes) {
            if (preg_match('/^\s*(insert|update|delete)\b.*loan_repayments/is', $query->sql)) {
                $writes->append($query->sql);
            }
        });

        return $writes;
    }
}
