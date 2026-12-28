<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanDocument;
use App\Models\LoanGuarantor;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The pages of the treasurer: only their own loans, requests and operations. */
class TreasurerPagesTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const PAGES = ['dashboard', 'repayments/collect', 'repayments', 'repayments/assigned', 'loans/assigned', 'loans/repayments',
        'savings/transactions', 'savings/deposits', 'savings/withdrawals', 'savings/create', 'verifications/pending', 'verifications/verified'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->withoutVite();
    }

    private function page(string $page, array $query = [])
    {
        $answer = $this->actingAs($this->users['treasurer'])->get("/treasurer/{$page}?" . http_build_query($query))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/\b(tz|cp|pc|ph|sv|sn|la|lo|mb|ls|msg)_[a-z_]+\b/', strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $answer->getContent())));

        return $answer;
    }

    private function request(array $values = []): LoanApplication
    {
        $loan = $this->createLoan();
        $loan->repayments()->delete();
        $loan->forceFill($values + ['status' => 'under_verification', 'amount_applied' => 12345, 'disbursed_at' => null, 'assigned_at' => now()->subDays(3), 'verified_at' => null])->save();

        return $loan;
    }

    private function saving(string $type, float $amount, string $by = 'treasurer', array $more = []): SavingsTransaction
    {
        return SavingsTransaction::forceCreate($more + ['transaction_number' => 'SAV-' . uniqid(), 'receipt_number' => 'RCT-' . uniqid(), 'user_id' => $this->users['member']->id, 'sacco_id' => $this->users['member']->sacco_id,
            'amount' => $amount, 'transaction_type' => $type, 'transaction_date' => today(), 'recorded_by' => $this->users[$by]->id, 'status' => 'approved', 'balance_after' => $amount]);
    }

    public function test_every_page_opens_in_both_languages_with_strange_filters(): void
    {
        $request = $this->request(['has_collateral' => true]);
        $saving = $this->saving('deposit', 5000);
        foreach (['fr', 'en'] as $locale) {
            $this->withSession(['locale' => $locale]);
            foreach ([...self::PAGES, "loans/{$this->loan->id}/repayments", "verifications/{$request->id}", "savings/{$saving->id}"] as $page) {
                $this->page($page);
                $this->page($page, ['search' => ['x'], 'state' => ['a'], 'step' => ['b'], 'status' => ['c'], 'type' => ['d'], 'date_from' => 'zz', 'date_to' => ['q'], 'payment_method' => ['m'], 'user_id' => ['1']]);
            }
        }
    }

    public function test_the_lists_only_hold_what_this_treasurer_recorded(): void
    {
        $this->saving('deposit', 7000);
        $this->saving('withdrawal', 1000);
        $this->saving('deposit', 98765, 'admin');
        $this->pay('treasurer', '/treasurer/repayments/process', 1500, [1])->assertSessionMissing('error');
        $this->pay('admin', '/admin/payments/process', 2222, [2])->assertSessionMissing('error');

        $savings = $this->page('savings/transactions')->assertDontSee('98 765');
        $this->assertEquals(['sv_balance' => 6000, 'ad_deposits' => 7000, 'ad_withdrawals' => 1000], $savings->viewData('figures'));
        $this->assertSame(1, $this->page('savings/deposits')->viewData('transactions')->total());

        $payments = $this->page('repayments')->assertDontSee('2 222');
        $this->assertEquals(1500, $payments->viewData('sum'));

        $day = $this->page('dashboard')->viewData('today');
        $this->assertEquals([1500, 7000, 1000, 0, 7500], array_values($day));

        // The office still sees everything
        $this->assertSame(3, $this->actingAs($this->users['admin'])->get('/admin/savings')->assertOk()->viewData('transactions')->total());
        $this->assertEquals(3722, $this->get('/admin/payments/history')->assertOk()->viewData('sum'));
    }

    public function test_a_search_with_several_members_lets_the_treasurer_choose(): void
    {
        $twin = User::forceCreate(['name' => 'Test MEMBER twin', 'email' => 'twin@example.test', 'password' => 'x', 'sacco_id' => $this->loan->sacco_id, 'status' => 'active', 'membership_number' => 'TST-twin']);
        $twin->assignRole('member');

        $page = $this->page('repayments/collect', ['search' => 'test member'])->assertSee('TST-twin')->assertSee('TST-member');
        $this->assertNull($page->viewData('member'));
        $this->page('repayments/collect', ['user_id' => $this->users['member']->id])->assertSee('name="loan_id"', false)->assertSee("adjusted_amounts[{$this->installments()[0]->id}]", false);
    }

    public function test_a_loan_in_default_can_still_be_paid_but_not_the_loan_of_someone_else(): void
    {
        $this->loan->update(['status' => 'defaulted']);
        $this->assertCount(1, $this->page('repayments/collect', ['user_id' => $this->users['member']->id])->viewData('loans'));

        $this->loan->forceFill(['treasurer_id' => $this->users['admin']->id])->save();
        $this->assertCount(0, $this->page('repayments/collect', ['user_id' => $this->users['member']->id])->viewData('loans'));
        $this->page('loans/assigned')->assertDontSee($this->loan->application_number);
        $this->get("/treasurer/loans/{$this->loan->id}/repayments")->assertForbidden();
    }

    public function test_the_loans_are_sorted_by_state(): void
    {
        $this->assertSame(1, $this->page('loans/assigned')->viewData('counts')['on_track']);
        $this->installments()[0]->forceFill(['due_date' => today()->subDays(4)])->save();

        $page = $this->page('loans/assigned', ['state' => 'late', 'search' => 'TEST MEM'])->assertSee($this->loan->application_number);
        $this->assertSame(['all' => 1, 'late' => 1, 'on_track' => 0, 'approved' => 0, 'completed' => 0], $page->viewData('counts'));
        $this->assertEquals(3700, $page->viewData('owed')['due']);
        $this->page('loans/assigned', ['state' => 'completed'])->assertDontSee($this->loan->application_number);
        $this->assertCount(1, $this->page('dashboard')->viewData('due'));
    }

    public function test_only_what_the_request_contains_has_to_be_confirmed(): void
    {
        $bare = $this->request(['has_collateral' => false, 'amortization_method' => 'flat_rate']);
        $this->page("verifications/{$bare->id}")->assertDontSee('name="guarantors_verified"', false)->assertDontSee('name="collateral_verified"', false);
        $this->post("/treasurer/verifications/{$bare->id}/verify", ['verification_notes' => 'Vu sur place'])->assertSessionHasNoErrors();
        $this->assertSame('verified', $bare->fresh()->status);
        $this->page("verifications/{$bare->id}")->assertDontSee('id="verification_notes"', false);
        $this->page('verifications/verified')->assertSee('Vu sur place');

        $full = $this->request(['has_collateral' => true]);
        $people = collect(['approved', 'rejected'])->map(fn ($name) => LoanGuarantor::forceCreate(['loan_application_id' => $full->id, 'sacco_id' => $full->sacco_id, 'name' => "Garant {$name}", 'phone' => '0970000001', 'id_number' => $name, 'status' => 'pending']));
        $this->post("/treasurer/verifications/{$full->id}/verify", ['verification_notes' => 'ok', 'guarantors_verified' => '0'])->assertSessionHasErrors(['guarantors_verified', 'collateral_verified']);
        $this->assertSame('under_verification', $full->fresh()->status);

        // A guarantor refused alone stays refused
        $this->page("verifications/{$full->id}")->assertSee('tz-check');
        $this->postJson("/treasurer/verifications/guarantor/{$people[1]->id}/verify", ['status' => 'rejected'])->assertOk();
        $this->post("/treasurer/verifications/{$full->id}/verify", ['verification_notes' => 'ok', 'guarantors_verified' => '1', 'collateral_verified' => '1'])->assertSessionHasNoErrors();
        $this->assertSame(['approved', 'rejected'], $people->map(fn ($person) => $person->fresh()->status)->all());
        $this->postJson("/treasurer/verifications/guarantor/{$people[0]->id}/verify", ['status' => 'rejected'])->assertUnprocessable();
    }

    public function test_a_request_can_be_sent_back_with_its_reason(): void
    {
        $loan = $this->request();
        $this->page('verifications/pending', ['search' => 'TEST MEM'])->assertSee($loan->application_number);
        $this->post("/treasurer/verifications/{$loan->id}/reject", ['rejection_reason' => 'Garant injoignable'])->assertSessionHas('success');

        $this->assertSame(['pending', null, 'Renvoyée par le trésorier : Garant injoignable'], [$loan->fresh()->status, $loan->fresh()->treasurer_id, $loan->fresh()->verification_notes]);
        $this->get("/treasurer/verifications/{$loan->id}")->assertForbidden();
    }

    public function test_a_saving_is_recorded_from_the_shared_form(): void
    {
        $this->page('savings/create', ['user_id' => $this->users['member']->id])->assertDontSee('name="status"', false);
        $this->post('/treasurer/savings/store', ['user_id' => $this->users['member']->id, 'transaction_type' => 'deposit', 'amount' => 4000, 'transaction_date' => today()->toDateString()])->assertSessionHasNoErrors();
        $saving = SavingsTransaction::sole();
        $this->assertSame('approved', $saving->status);
        $this->page("savings/{$saving->id}")->assertSee($saving->receipt_number);
        $this->assertSame(0, PaymentTransaction::count());
    }
}
