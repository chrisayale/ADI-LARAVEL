<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** Payments, savings and reports, for the admin of a SACCO. */
class AdminMoneyPagesTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private User $far;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-15 10:00:00');
        $this->createSaccoWithLoan();
        $this->users['member']->update(['name' => 'ALINE KASO', 'phone_number' => '+243970000001', 'membership_number' => 'MEM-2026-00002']);
        $this->loan->forceFill(['amount_approved' => 10000, 'disbursed_at' => now()])->save();
        $other = Sacco::forceCreate(['name' => 'Autre', 'code' => 'AU0001', 'status' => 'active']);
        $this->far = $this->person('ALINE LOIN', ['sacco_id' => $other->id]);

        foreach ([$this->users['member'], $this->far] as $member) {
            $this->saving($member, 5000, 'deposit');
            $this->saving($member, 1000, 'withdrawal');
            $this->saving($member, 700, 'deposit', 'pending');
            $this->saving($member, 2000, 'deposit', 'approved', '2026-11-30');
            PaymentTransaction::forceCreate(['transaction_number' => uniqid('T'), 'receipt_number' => uniqid('RCT-'), 'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => 1200, 'payment_type' => 'loan_repayment',
                'payment_method' => 'mobile_money', 'reference_number' => 'REF-9', 'payment_date' => today(), 'recorded_by' => $member->id, 'status' => 'completed']);
        }
        $this->actingAs($this->users['admin']);
    }

    private function person(string $name, array $more = []): User
    {
        return User::forceCreate($more + ['name' => $name, 'email' => uniqid() . '@example.test', 'password' => 'x', 'status' => 'active', 'sacco_id' => $this->users['admin']->sacco_id, 'membership_number' => uniqid('MEM-')])->assignRole('member');
    }

    private function saving(User $user, float $amount, string $type, string $status = 'approved', ?string $date = null): SavingsTransaction
    {
        return SavingsTransaction::forceCreate(['transaction_number' => uniqid('SAV-'), 'user_id' => $user->id, 'sacco_id' => $user->sacco_id, 'amount' => $amount, 'transaction_type' => $type,
            'transaction_date' => $date ?? today(), 'recorded_by' => $user->id, 'status' => $status, 'balance_after' => 4000]);
    }

    private function page(string $route, array $query = [])
    {
        $page = $this->get(route("admin.{$route}", $query))->assertOk()->assertDontSee('ALINE LOIN');
        $this->assertDoesNotMatchRegularExpression('/>\s*(ul|la|lo|sd|cl|zn|wa|ms|pc|ph|sv|sn|rt|ad|lf)_[a-z_]+\s*</', $page->getContent(), $route);

        return $page;
    }

    public function test_the_member_is_found_by_name_number_phone_or_card(): void
    {
        foreach (['payments.collect', 'savings.create'] as $route) {
            foreach (['aline', '#MEM-2026-00002', 'mem-2026-00002', '0970000001'] as $search) {
                $this->assertSame('ALINE KASO', $this->page($route, ['search' => $search])->viewData('member')?->name, "{$route} {$search}");
            }
            $this->page($route, ['search' => 'personne'])->assertSee('personne');
            $this->assertNull($this->page($route, ['user_id' => $this->far->id])->viewData('member'));
        }

        // Never choose between two people of the same name
        $this->person('ALINE TEMEKE');
        $page = $this->page('payments.collect', ['search' => 'aline'])->assertSee('ALINE TEMEKE')->assertSee(__('ms_several'));
        $this->assertNull($page->viewData('member'));
        $this->get('/admin/payments/collect?search[]=a&user_id[]=1')->assertOk();
    }

    public function test_the_page_to_collect_shows_who_must_pay_today(): void
    {
        $page = $this->page('payments.collect');
        $this->assertSame([1200.0, 1, 0.0, 0], [$page->viewData('receivedToday'), $page->viewData('paymentsToday'), $page->viewData('expected'), $page->viewData('dueCount')]);

        $this->installments()[0]->update(['due_date' => today()->subDays(3), 'amount_paid' => 700]);
        $this->installments()[1]->update(['due_date' => today()]);
        $page = $this->page('payments.collect')->assertSee('6 700 CDF')->assertSee(__('lo_late_since', ['count' => 3]));
        $this->assertSame([6700.0, 1], [$page->viewData('expected'), $page->viewData('dueCount')]);

        // What is late and due today is ticked, ready to record
        $page = $this->page('payments.collect', ['user_id' => $this->users['member']->id])->assertSee('10 400');
        $this->assertSame(2, substr_count($page->getContent(), ' checked>'));

        // A loan in default still has to be repaid
        $this->loan->forceFill(['status' => 'defaulted'])->save();
        $this->assertCount(1, $this->page('payments.collect', ['search' => 'aline'])->viewData('loans'));
    }

    public function test_the_payment_history_adds_up_what_is_listed(): void
    {
        $page = $this->page('payments.history')->assertSee('REF-9');
        $this->assertSame([1200.0, 1200.0, 1200.0, 1], [$page->viewData('today'), $page->viewData('month'), $page->viewData('sum'), $page->viewData('transactions')->total()]);
        $this->assertSame(0, $this->page('payments.history', ['payment_method' => 'cash'])->viewData('transactions')->total());
        $this->assertSame(1, $this->page('payments.history', ['search' => 'ref-9', 'date_from' => '2026-12-15', 'date_to' => '2026-12-15'])->viewData('transactions')->total());
        $this->assertSame(0, $this->page('payments.history', ['date_to' => '2026-12-14'])->viewData('transactions')->total());
        $this->get('/admin/payments/history?date_from=hier&search[]=a')->assertOk();
    }

    public function test_the_three_savings_lists_show_their_own_figures(): void
    {
        $page = $this->page('savings.index');
        $this->assertSame(['sv_balance' => 6000.0, 'ad_deposits' => 7000.0, 'ad_withdrawals' => 1000.0], $page->viewData('figures'));
        $this->assertSame([4, 1], [$page->viewData('transactions')->total(), $page->viewData('waiting')]);

        $page = $this->page('savings.deposits');
        $this->assertSame(['sv_total' => 7000.0, 'sv_month' => 5000.0, 'sv_today' => 5000.0], $page->viewData('figures'));
        $this->assertSame(3, $page->viewData('transactions')->total());
        $this->assertSame(1, $this->page('savings.withdrawals')->viewData('transactions')->total());

        $waiting = $this->page('savings.index', ['status' => 'pending', 'search' => 'KASO aline'])->viewData('transactions');
        $this->assertSame([1, 700.0], [$waiting->total(), (float) $waiting->first()->amount]);
        $this->assertSame(1, $this->page('savings.index', ['type' => 'withdrawal'])->viewData('transactions')->total());
        $this->assertSame(1, $this->page('savings.index', ['date_to' => '2026-11-30'])->viewData('transactions')->total());
    }

    public function test_the_form_shows_the_real_balance_and_records_a_deposit(): void
    {
        $this->assertSame(6000.0, $this->page('savings.create', ['user_id' => $this->users['member']->id])->assertSee('6 000 CDF')->viewData('balance'));
        $this->post(route('admin.savings.store'), ['user_id' => $this->users['member']->id, 'transaction_type' => 'deposit', 'amount' => 500, 'transaction_date' => '2026-12-15', 'status' => 'approved'])->assertSessionHasNoErrors();
        $this->assertSame(6500.0, (float) $this->users['member']->total_savings);
    }

    public function test_the_reports_count_the_last_day_and_partial_payments(): void
    {
        $page = $this->page('reports.savings');
        $this->assertSame(['deposits' => 5000.0, 'withdrawals' => 1000.0, 'pending' => 700.0], $page->viewData('summary'));
        $this->assertSame(7000.0, $this->page('reports.savings', ['date_from' => '2026-01-01'])->viewData('summary')['deposits']);

        $this->installments()[0]->update(['amount_paid' => 700, 'status' => 'partial', 'due_date' => today()->subDay()]);
        $page = $this->page('reports.loans', ['date_from' => '2026-12-15', 'date_to' => '2026-12-15']);
        $this->assertSame(['asked' => 10000.0, 'granted' => 10000.0, 'repaid' => 700.0, 'left' => 10400.0, 'late' => 1], $page->viewData('summary'));
        $this->assertCount(0, $this->page('reports.loans', ['status' => 'rejected'])->viewData('loans'));
        $this->get(route('admin.reports.loans', ['date_from' => '2026-12-15', 'date_to' => '2026-12-01']))->assertRedirect()->assertSessionHasErrors('date_to');
    }

    public function test_the_financial_summary_follows_the_money(): void
    {
        $page = $this->page('reports.financial-summary');
        $december = $page->viewData('months')->last();
        $this->assertSame([5000.0, 1000.0, 10000.0, 1200.0, -4800.0], [$december['deposits'], $december['withdrawals'], $december['lent'], $december['repaid'], $december['net']]);
        $this->assertSame([6000.0, 11100.0, 1], [$page->viewData('totals')['savings'], $page->viewData('totals')['left'], $page->viewData('totals')['running']]);
        $this->assertSame(0, (int) $this->page('reports.financial-summary', ['year' => '2025'])->viewData('totals')['total_deposits']);
        $this->assertSame(2026, $this->page('reports.financial-summary', ['year' => 'x'])->viewData('year'));
    }

    public function test_the_excel_files_hold_the_rows_of_this_sacco_only(): void
    {
        $this->users['member']->update(['name' => '=ALINE']);
        foreach (['savings' => 5, 'loans' => 2, 'financial-summary' => 13] as $report => $lines) {
            $response = $this->get(route("admin.reports.{$report}", ['format' => 'csv']))->assertOk()->assertDownload();
            $file = $response->streamedContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $file);
            $this->assertStringNotContainsString('LOIN', $file);
            $this->assertSame($report === 'savings' ? 4 : $lines, substr_count($file, "\n"), $report);
            if ($report !== 'financial-summary') {
                $this->assertStringContainsString("'=ALINE", $file);
            }
        }
    }
}
