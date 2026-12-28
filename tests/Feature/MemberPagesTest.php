<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanDocument;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The pages of a member: only their own money, with exact amounts and late installments. */
class MemberPagesTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        // Three installments of 5,000; the first is three days late
        $this->loan->repayments()->update(['amount_due' => 5000, 'due_date' => today()->addDays(10)->toDateString()]);
        $this->loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->subDays(3)->toDateString()]);
        $this->loan->forceFill(['amount_approved' => 12000, 'repayment_frequency' => 'daily'])->save();
        $this->actingAs($this->users['member']);
    }

    public function test_the_dashboard_shows_late_installments_first(): void
    {
        $this->saving(9000);
        $this->saving(1500, ['transaction_type' => 'withdrawal']);
        $this->saving(7000, ['status' => 'pending']);
        $this->saving(400, ['transaction_type' => 'withdrawal', 'status' => 'pending']);
        $this->pay('collector', '/collector/payments/process', 2000, [1])->assertSessionMissing('error');

        $page = $this->actingAs($this->users['member'])->get('/member/dashboard')->assertOk()->assertSee('3 000 CDF')->assertSee('Test collector');
        $this->assertSame([7500.0, 7000.0], [$page->viewData('balance'), $page->viewData('waiting')]);
        $this->assertSame([2000.0, 13000.0, 3000.0, 3], [$page->viewData('owed')['paid'], $page->viewData('owed')['remaining'], $page->viewData('owed')['due'], $page->viewData('owed')['late_days']]);
        $this->assertSame([1, 2], [$page->viewData('lateRepayments')->count(), $page->viewData('upcomingRepayments')->count()]);
        $this->assertCount(5, $page->viewData('movements'));
        $this->assertTrue($page->viewData('movements')->contains('kind', 'pn_repayment'));
    }

    public function test_the_penalty_of_a_late_loan_is_shown_everywhere(): void
    {
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 500])->save();

        foreach (['dashboard', 'loans/my-loans', "loans/{$this->loan->id}", "loans/{$this->loan->id}/schedule"] as $page) {
            $owed = $this->get("/member/$page")->assertOk()->viewData('owed');
            $this->assertSame([15000.0, 1500.0, 16500.0, 6500.0], [$owed['remaining'], $owed['penalties'], $owed['total'], $owed['due']], $page);
        }
        $this->assertEquals(0, $this->loan->repayments()->sum('penalty_amount'));
    }

    public function test_a_loan_in_default_stays_in_my_loans(): void
    {
        $this->loan->update(['status' => 'defaulted']);

        $page = $this->get('/member/loans/my-loans')->assertOk()->assertSee($this->loan->application_number);
        $this->assertSame(12000.0, $page->viewData('lent'));
        $this->assertSame(15000.0, $page->viewData('owed')['remaining']);
    }

    public function test_a_loan_waiting_for_the_money_owes_nothing(): void
    {
        $this->loan->update(['status' => 'approved']);

        $this->assertEquals(0, $this->get('/member/dashboard')->assertOk()->assertSee(__('mb_no_debt'))->viewData('owed')['total']);
        $page = $this->get('/member/loans/my-loans')->assertOk()->assertSee(__('mb_say_approved', ['amount' => '12 000']));
        $this->assertEquals([0, 0], [$page->viewData('lent'), $page->viewData('owed')['total']]);
        $this->get("/member/loans/{$this->loan->id}")->assertOk()->assertSee(__('mb_say_approved', ['amount' => '12 000']));
        $this->get("/member/loans/{$this->loan->id}/schedule")->assertOk()->assertSee(__('mb_say_approved', ['amount' => '12 000']))->assertDontSee(__('mb_due_today'));
    }

    public function test_every_status_has_its_place_in_my_requests(): void
    {
        $this->loan->forceDelete();
        $tabs = ['pending' => 'waiting', 'under_verification' => 'waiting', 'verified' => 'waiting', 'approved' => 'approved', 'disbursed' => 'granted', 'completed' => 'granted', 'defaulted' => 'granted', 'rejected' => 'rejected'];
        foreach ($tabs as $status => $tab) {
            $this->createLoan()->update(['status' => $status, 'rejection_reason' => $status === 'rejected' ? 'Garant injoignable' : null]);
        }

        $page = $this->get('/member/loans/applications')->assertOk()->assertSee('Garant injoignable')->assertDontSee('mb_');
        $this->assertEquals(['all' => 8, 'waiting' => 3, 'approved' => 1, 'granted' => 3, 'rejected' => 1], $page->viewData('counts'));
        foreach (array_unique($tabs) as $tab) {
            $this->assertSame($page->viewData('counts')[$tab], $this->get("/member/loans/applications?status=$tab")->assertOk()->viewData('applications')->total());
        }
        $this->get('/member/loans/applications?status[]=x')->assertOk();
        LoanApplication::all()->each(fn ($loan) => $this->get("/member/loans/$loan->id")->assertOk()->assertDontSee('mb_'));
    }

    public function test_savings_totals_follow_the_date_of_the_operation(): void
    {
        $this->saving(9000, ['transaction_date' => '2026-02-10', 'transaction_number' => 'SAV-ALPHA']);
        $this->saving(1500, ['transaction_type' => 'withdrawal', 'transaction_date' => '2026-02-20']);
        $this->saving(4000, ['transaction_date' => '2026-03-01']);
        $this->saving(7000, ['transaction_date' => '2026-02-15', 'status' => 'pending']);

        $page = $this->get('/member/savings/transactions?date_from=2026-02-01&date_to=2026-02-28')->assertOk()->assertDontSee('4 000 CDF');
        $this->assertSame(['deposits' => 9000.0, 'withdrawals' => 1500.0, 'net' => 7500.0], $page->viewData('totals'));
        $this->assertEquals(['all' => 3, 'deposit' => 2, 'withdrawal' => 1], $page->viewData('counts'));
        $this->assertSame(1, $this->get('/member/savings/transactions?type=withdrawal')->viewData('transactions')->total());
        $this->assertSame(1, $this->get('/member/savings/transactions?search=sav-alpha')->viewData('transactions')->total());
        $this->get('/member/savings/transactions?date_from=x&type[]=1&search[]=2')->assertOk();

        $index = $this->get('/member/savings')->assertOk();
        $this->assertSame([11500.0, 13000.0, 1], [$index->viewData('balance'), $index->viewData('all')['deposits'], $index->viewData('pending')->count()]);
    }

    public function test_a_request_gets_the_terms_of_the_sacco_and_its_papers(): void
    {
        Storage::fake('public');
        $this->get('/member/loans/apply')->assertOk()->assertSee('guarantors[0][name]', false)->assertDontSee('member_search')->assertDontSee('apply_late_penalty');

        $this->post('/member/loans/store', $this->request([
            'interest_rate' => 1, 'apply_late_penalty' => 0, 'late_penalty_amount' => 1,
            'documents' => [UploadedFile::fake()->create('carte.pdf', 20, 'application/pdf')], 'document_categories' => ['guarantor_id'], 'document_guarantor' => ['guarantor_0'],
        ]))->assertSessionHasNoErrors()->assertSessionHas('success')->assertRedirect(route('member.loans.applications'));

        $loan = LoanApplication::latest('id')->first();
        $this->assertEquals([10, 3666.67, 3700], [$loan->interest_rate, $loan->theoretical_daily_amount, $loan->adjusted_daily_amount]);
        // The penalty is decided by the office
        $this->assertEquals([true, 2000], [$loan->fresh()->apply_late_penalty, $loan->fresh()->late_penalty_amount]);
        $document = LoanDocument::sole();
        $this->assertSame(['guarantor_id', $loan->guarantors()->sole()->id], [$document->category, $document->guarantor_id]);
        Storage::disk('public')->assertExists($document->file_path);
    }

    public function test_a_payment_below_the_exact_amount_is_refused(): void
    {
        $this->post('/member/loans/store', $this->request(['adjusted_daily_amount' => 100]))->assertSessionHasErrors('adjusted_daily_amount');
        $this->assertSame(1, LoanApplication::count());
    }

    public function test_a_whatsapp_request_is_finished_with_the_form(): void
    {
        $this->loan->forceFill(['status' => 'pending', 'incomplete' => true, 'amount_applied' => 80000, 'amortization_method' => 'pato_ndogo', 'duration_value' => 60, 'interest_rate' => 20, 'theoretical_daily_amount' => 1600])->save();

        $this->get('/member/loans/apply')->assertOk()->assertSee(__('mb_started', ['number' => $this->loan->application_number]))->assertSee('value="80000"', false)->assertSee('value="60"', false)->assertDontSee(__('lf_files_again'));
        $this->get('/member/loans/applications')->assertOk()->assertSee(__('mb_incomplete'));
        $this->post('/member/loans/store', $this->request(['amount_applied' => 80000, 'duration_value' => 60, 'adjusted_daily_amount' => 1600]))->assertSessionHas('success');

        $loan = LoanApplication::sole();
        $this->assertEquals([$this->loan->id, false, 1600], [$loan->id, $loan->incomplete, $loan->adjusted_daily_amount]);
    }

    public function test_the_member_does_not_see_the_staff_who_handled_the_loan(): void
    {
        $this->loan->forceFill(['verified_at' => now(), 'verified_by' => $this->users['treasurer']->id, 'approved_at' => now(), 'approved_by' => $this->users['admin']->id])->save();

        $this->get("/member/loans/{$this->loan->id}")->assertOk()->assertSee(__('ls_verified'))->assertDontSee('Test treasurer')->assertDontSee('Test admin');
        $this->actingAs($this->users['admin'])->get("/admin/loans/{$this->loan->id}")->assertOk()->assertSee('Test treasurer')->assertSee('Test admin');
    }

    public function test_a_new_member_has_clear_empty_pages(): void
    {
        $new = User::forceCreate(['name' => 'Nouveau', 'email' => 'new@example.test', 'password' => 'x', 'status' => 'active', 'sacco_id' => $this->loan->sacco_id, 'membership_number' => 'TST-new']);
        $new->assignRole('member');
        $this->actingAs($new);

        foreach (['dashboard', 'savings', 'savings/transactions', 'loans/apply', 'loans/applications', 'loans/my-loans'] as $page) {
            $this->get("/member/$page")->assertOk()->assertDontSee('mb_')->assertDontSee($this->loan->application_number);
        }
    }

    private function request(array $changes = []): array
    {
        return $changes + [
            'amount_applied' => 100000, 'purpose' => 'Commerce', 'repayment_frequency' => 'daily', 'duration_value' => 30, 'amortization_method' => 'pato_ndogo', 'interest_rate' => 10,
            'guarantors' => [['name' => 'Garant', 'phone' => '0970000055', 'id_number' => 'G1']],
        ];
    }

    private function saving(float $amount, array $changes = []): SavingsTransaction
    {
        static $number = 0;

        return SavingsTransaction::forceCreate($changes + [
            'transaction_number' => 'SAV-T-' . ++$number, 'user_id' => $this->users['member']->id, 'sacco_id' => $this->loan->sacco_id, 'amount' => $amount,
            'transaction_type' => 'deposit', 'transaction_date' => today(), 'recorded_by' => $this->users['collector']->id, 'status' => 'approved', 'balance_after' => 0,
        ]);
    }
}
