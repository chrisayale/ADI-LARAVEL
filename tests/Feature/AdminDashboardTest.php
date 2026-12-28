<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $sacco;
    private User $admin;
    private int $counter = 0;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-06-15 10:00:00');
        foreach (['admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->sacco = Sacco::forceCreate(['name' => 'Tujenge', 'code' => 'TA0001', 'status' => 'active']);
        $this->admin = $this->user('admin', $this->sacco);
    }

    private function user(string $role, Sacco $sacco): User
    {
        $n = ++$this->counter;
        $user = User::forceCreate(['name' => ucfirst($role) . " Numero{$n}", 'email' => "{$role}{$n}@example.test", 'password' => bcrypt('secret-123'),
            'sacco_id' => $sacco->id, 'status' => 'active']);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function saving(User $member, float $amount, string $type, string $date, string $status = 'approved'): void
    {
        SavingsTransaction::forceCreate(['user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => $amount, 'transaction_type' => $type,
            'transaction_date' => $date, 'recorded_by' => $member->id, 'balance_after' => 0, 'status' => $status]);
    }

    /** @param array $installments [[due date, status, already paid], ...] of 10,000 each */
    private function loan(User $member, string $status, array $installments = []): LoanApplication
    {
        $loan = LoanApplication::forceCreate(['user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount_applied' => 50000, 'status' => $status,
            'amount_approved' => 50000, 'approved_at' => now(), 'disbursed_at' => now(), 'repayment_frequency' => 'weekly', 'apply_late_penalty' => true, 'late_penalty_amount' => 500]);
        foreach ($installments as $i => [$date, $state, $paid]) {
            LoanRepayment::forceCreate(['repayment_number' => "REP-{$loan->id}-{$i}", 'loan_application_id' => $loan->id, 'sacco_id' => $member->sacco_id,
                'installment_number' => $i + 1, 'amount_due' => 10000, 'amount_paid' => $paid, 'total_paid' => $paid, 'due_date' => $date, 'status' => $state]);
        }

        return $loan;
    }

    public function test_the_figures_are_right_and_limited_to_the_sacco(): void
    {
        $member = $this->user('member', $this->sacco);
        $this->saving($member, 80000, 'deposit', '2026-02-10');
        $this->saving($member, 30000, 'withdrawal', '2026-03-10');
        $this->saving($member, 20000, 'deposit', '2025-12-10');
        $this->saving($member, 5000, 'deposit', '2026-06-10', 'pending');
        // Late since June 5: 10,000 + 6,000 already due, one penalty of 2 weeks for the whole loan; 10,000 due later
        $late = $this->loan($member, 'disbursed', [['2026-06-05', 'overdue', 0], ['2026-06-12', 'partial', 4000], ['2026-06-20', 'pending', 0]]);
        $this->loan($member, 'disbursed', [['2026-06-01', 'paid', 10000], ['2026-06-15', 'pending', 0]]);
        foreach (['pending', 'pending', 'verified', 'approved', 'rejected'] as $status) {
            $this->loan($member, $status);
        }

        // Another SACCO must change nothing
        $other = $this->user('member', Sacco::forceCreate(['name' => 'Autre', 'code' => 'TB0001', 'status' => 'active']));
        $this->saving($other, 999000, 'deposit', '2026-02-10');
        $this->loan($other, 'disbursed', [['2026-01-01', 'pending', 0]]);
        $this->loan($other, 'pending');

        $page = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
            ->assertViewHas('totalSavings', 70000.0)
            ->assertViewHas('outstanding', 36000.0)
            ->assertViewHas('memberCount', 1)
            ->assertViewHas('lateCount', 1)
            ->assertViewHas('todo', ['pending' => 2, 'verified' => 1, 'approved' => 1, 'savings' => 1, 'follow' => 1])
            ->assertSee('17 000 CDF')->assertDontSee('999');

        $this->assertDoesNotMatchRegularExpression('/\b(ad|db|ul|cl|zn|lo|sv|ph)_[a-z]+/', strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $page->getContent())));
        $this->assertSame([$late->id], $page->viewData('lateLoans')->pluck('id')->all());
        $this->assertSame(10, $page->viewData('lateLoans')[0]->late_days);
        $months = $page->viewData('months');
        // Twelve months, so that the chart does not start again from nothing in January
        $this->assertCount(12, $months);
        $this->assertSame([20000.0, 80000.0, 30000.0], [$months[5]['deposits'], $months[7]['deposits'], $months[8]['withdrawals']]);
        $this->assertEquals(100000, $months->sum('deposits'));

        // Delays and installments: 26,000 left on the loan late for 10 days, 10,000 on the other
        $this->assertEquals([26000, 1, 26000], [$page->viewData('lateLeft'), $page->viewData('ages')['month']->loans, $page->viewData('ages')['month']->left]);
        $this->assertSame([0, 0], [$page->viewData('ages')['week']->loans, $page->viewData('ages')['more']->loans]);
        $this->assertSame([['2026-06-15', 1, 10000.0], ['2026-06-20', 1, 10000.0]], $page->viewData('week')->map(fn ($day) => [$day->day->toDateString(), $day->installments, $day->left])->all());
        $this->assertEquals((object) ['asked' => 40000.0, 'paid' => 14000.0, 'part' => 35], $page->viewData('month'));
    }

    public function test_the_money_is_counted_by_period_and_by_person(): void
    {
        $member = $this->user('member', $this->sacco);
        $far = $this->user('member', Sacco::forceCreate(['name' => 'Autre', 'code' => 'TB0001', 'status' => 'active']));
        [$first, $second] = [$this->user('collector', $this->sacco), $this->user('collector', $this->sacco)];
        $pay = fn (User $from, User $by, float $amount, string $date, string $status = 'completed') => PaymentTransaction::forceCreate(['transaction_number' => uniqid('T'), 'receipt_number' => uniqid('R'), 'user_id' => $from->id, 'sacco_id' => $from->sacco_id,
            'amount' => $amount, 'payment_type' => 'loan_repayment', 'payment_method' => 'cash', 'payment_date' => $date, 'recorded_by' => $by->id, 'status' => $status]);
        $pay($member, $first, 3000, '2026-06-15');
        $pay($member, $first, 2000, '2026-06-01');
        $pay($member, $second, 9000, '2026-06-02');
        $pay($member, $second, 700, '2026-05-31');
        $pay($member, $second, 8000, '2026-06-02', 'pending');
        $pay($far, $second, 99000, '2026-06-15');
        $this->saving($member, 1000, 'deposit', '2026-06-15');
        $this->saving($member, 400, 'withdrawal', '2026-05-01');
        $this->loan($member, 'disbursed'); // 50,000 today

        $page = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
        $flows = $page->viewData('flows');
        $this->assertEquals([3000, 1000, 50000, -46000], [$flows['today']['repaid'], $flows['today']['saved'], $flows['today']['lent'], $flows['today']['net']]);
        $this->assertEquals([14000, -35000], [$flows['month']['repaid'], $flows['month']['net']]);
        $this->assertEquals([700, 400, 300], [$flows['before']['repaid'], $flows['before']['withdrawn'], $flows['before']['net']]);
        $this->assertEquals([[$second->id, 9000, 0], [$first->id, 5000, 3000], [$member->id, 1000, 1000]], $page->viewData('team')->map(fn ($line) => [$line->person->id, $line->month, $line->today])->all());
        $this->assertEquals([50000, 14000], [$page->viewData('months')->last()['lent'], $page->viewData('months')->last()['repaid']]);
        $this->assertCount(6, $page->viewData('operations')); // the one not completed and the other SACCO are left out
    }

    public function test_the_accounts_to_complete_are_counted(): void
    {
        $zone = Zone::forceCreate(['name' => 'Virunga', 'code' => 'VIR', 'sacco_id' => $this->sacco->id]);
        $this->user('member', $this->sacco)->forceFill(['phone_number' => '+243970000001', 'zone_id' => $zone->id])->save();
        $this->user('member', $this->sacco)->forceFill(['phone_number' => ''])->save();
        $page = $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()->assertSee('1 sur 2');
        $this->assertSame(['all' => 2, 'zone' => 1, 'phone' => 1, 'pin' => 0], $page->viewData('accounts'));
        $this->assertSame(1, $page->viewData('zones')->sole()->figures->members);
    }

    public function test_a_new_sacco_is_guided_through_its_first_steps(): void
    {
        $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk()
            ->assertViewHas('setup', ['zone', 'collector', 'treasurer', 'member'])
            ->assertSee('Pour commencer')->assertDontSee('savings-chart');

        foreach (['collector', 'treasurer', 'member'] as $role) {
            $this->user($role, $this->sacco);
        }
        Zone::forceCreate(['name' => 'Virunga', 'code' => 'VIR', 'sacco_id' => $this->sacco->id]);
        $this->get('/admin/dashboard')->assertViewHas('setup', [])->assertDontSee('Pour commencer');
    }

    public function test_every_link_of_the_page_opens(): void
    {
        $member = $this->user('member', $this->sacco);
        $this->saving($member, 1000, 'deposit', '2026-06-01', 'pending');
        $this->loan($member, 'disbursed', [['2026-06-05', 'pending', 0]]);
        foreach (['pending', 'under_verification', 'verified', 'approved', 'completed', 'defaulted'] as $status) {
            $this->loan($member, $status);
        }
        $html = $this->actingAs($this->admin)->get('/admin/dashboard')->getContent();
        preg_match_all('#<a\s[^>]*href="(' . preg_quote(url('/'), '#') . '[^"]*)"#', $html, $found);
        $links = array_filter(array_unique($found[1]), fn ($link) => ! str_contains($link, '/lang/'));

        $this->assertGreaterThan(25, count($links));
        foreach ($links as $link) {
            $this->assertSame(200, $this->followingRedirects()->get(html_entity_decode($link))->status(), $link);
        }
    }

    public function test_the_repaid_loans_page_shows_the_day_of_the_last_payment(): void
    {
        $loan = $this->loan($this->user('member', $this->sacco), 'completed', [['2026-05-01', 'paid', 10000], ['2026-05-08', 'paid', 10000]]);
        $loan->repayments()->where('installment_number', 1)->update(['paid_date' => '2026-05-02']);
        $loan->repayments()->where('installment_number', 2)->update(['paid_date' => '2026-05-09']);

        $this->actingAs($this->admin)->get('/admin/loans/completed')->assertOk()->assertSee('09 mai 2026');
    }

    public function test_the_profile_page_opens_for_every_role(): void
    {
        $member = $this->user('member', $this->sacco);
        $treasurer = $this->user('treasurer', $this->sacco);
        foreach (['disbursed', 'defaulted', 'under_verification'] as $status) {
            $this->loan($member, $status)->forceFill(['treasurer_id' => $treasurer->id])->save();
        }

        $stats = fn (User $user) => $this->actingAs($user)->get('/profile')->assertOk()->viewData('figures');
        $this->assertSame(2, $stats($this->admin)['active_loans']);
        $this->assertSame([3, 1], [$stats($treasurer)['assigned_loans'], $stats($treasurer)['pending_verification']]);
        $this->assertSame(0, $stats($this->user('collector', $this->sacco))['members_in_zones']); // no zone yet
        $this->assertSame(2, $stats($member)['active_loans']);
    }

    public function test_the_member_page_shows_the_latest_savings(): void
    {
        $member = $this->user('member', $this->sacco);
        $this->saving($member, 12500, 'withdrawal', '2026-06-10');

        $this->actingAs($this->admin)->get("/admin/users/{$member->id}")->assertOk()
            ->assertSee('− 12 500 CDF')
            ->assertSee(SavingsTransaction::allSaccos()->first()->transaction_number);
    }
}
