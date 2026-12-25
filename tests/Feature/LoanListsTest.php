<?php

namespace Tests\Feature;

use App\Models\DefaulterTracking;
use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The lists of loans of the administrator, one per step. */
class LoanListsTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const PAGES = ['', '/pending', '/under-verification', '/verified', '/approved', '/disbursed', '/completed', '/defaulters'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan(); // disbursed, three installments of 3,700, the first one due tomorrow
        $this->loan->forceFill(['amount_approved' => 10000, 'approved_at' => now(), 'disbursed_at' => now(), 'repayment_frequency' => 'daily'])->save();
    }

    private function page(string $page, array $query = [])
    {
        $response = $this->actingAs($this->users['admin'])->get("/admin/loans{$page}?" . http_build_query($query))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/\b(la|lo|ad|sd)_[a-z]/', strip_tags($response->getContent()), "a text is missing on {$page}");

        return $response;
    }

    private function request(string $status, float $amount, array $more = []): LoanApplication
    {
        return LoanApplication::forceCreate(['user_id' => $this->users['member']->id, 'sacco_id' => $this->users['member']->sacco_id, 'amount_applied' => $amount, 'status' => $status, ...$more]);
    }

    private function makeLate(LoanApplication $loan, int $days): void
    {
        $loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->subDays($days)->toDateString()]);
    }

    public function test_every_page_opens_empty_full_and_filtered_in_both_languages(): void
    {
        $steps = ['pending', 'under_verification', 'verified', 'approved', 'completed', 'defaulted'];
        foreach ($steps as $step) {
            $this->request($step, 5000, ['amount_approved' => 5000]);
        }
        $this->makeLate($this->loan, 4);
        foreach (['fr', 'en'] as $language) {
            $this->get("/lang/{$language}");
            foreach (self::PAGES as $page) {
                $this->page($page)->assertSee('Test member');
                foreach (['today', 'week', 'month', 'quarter', 'year'] as $period) {
                    $this->page($page, ['date_range' => $period, 'search' => 'TEST MEM']);
                }
                $this->page($page, ['search' => 'nobody'])->assertDontSee('Test member');
                $this->page($page, ['search' => ['x'], 'status' => ['y'], 'date_range' => 'z', 'treasurer_id' => 'q', 'assigned_to' => ['a']]);
            }
        }

        LoanApplication::query()->forceDelete();
        foreach (self::PAGES as $page) {
            $this->page($page)->assertDontSee('<table', false);
        }
    }

    public function test_the_granted_loans_show_what_is_repaid_and_left(): void
    {
        $this->pay('treasurer', '/treasurer/repayments/process', 3700, [1])->assertSessionMissing('error');
        $this->request('approved', 50000, ['amount_approved' => 40000, 'approved_at' => now()]);
        $this->request('pending', 999);

        $page = $this->page('')->assertSee('7 400 CDF')->assertSee('3 700 CDF')->assertSee('--part: 33%', false);
        $this->assertSame([10000.0, 3700.0, 7400.0], [$page->viewData('lent'), $page->viewData('repaid'), $page->viewData('left')]);
        $this->assertSame(2, $page->viewData('loans')->total()); // the request is not a loan yet
        $this->assertSame(1, $this->page('', ['status' => 'approved'])->viewData('loans')->total());

        $page = $this->page('/disbursed');
        $this->assertSame([1, 0, 3700.0, 7400.0], [$page->viewData('count'), $page->viewData('lateCount'), $page->viewData('repaid'), $page->viewData('left')]);
    }

    public function test_the_adjusted_amount_is_what_the_member_pays(): void
    {
        $approved = $this->createLoan();
        $approved->forceFill(['status' => 'approved', 'amount_approved' => 10000, 'approved_at' => now(), 'amortization_method' => 'pato_ndogo', 'adjusted_daily_amount' => 4000, 'monthly_repayment' => 3700, 'repayment_frequency' => 'daily'])->save();
        $approved->repayments()->update(['adjusted_amount' => 4000]);

        $page = $this->page('/approved')->assertSee('4 000 CDF')->assertSee('12 000 CDF')->assertSee('3 fois, Quotidien')->assertSee(route('admin.loans.disburse', $approved));
        $this->assertSame([10000.0, 2000.0], [$page->viewData('amount'), $page->viewData('interest')]);
    }

    public function test_the_requests_waiting_show_the_longest_wait(): void
    {
        $old = $this->request('pending', 1000, ['created_at' => now()->subDays(12)]);
        $this->request('pending', 3000);
        $page = $this->page('/pending')->assertSee('12 jours')->assertSee(route('admin.loans.assign-treasurer', $old));
        $this->assertSame([2, 4000.0, 12], [$page->viewData('count'), $page->viewData('amount'), $page->viewData('oldestDays')]);
        $this->assertTrue($page->viewData('loans')->first()->is($old));

        $this->post("/admin/loans/{$old->id}/assign-treasurer", ['treasurer_id' => $this->users['treasurer']->id])->assertSessionHasNoErrors();
        $this->page('/under-verification', ['treasurer_id' => $this->users['treasurer']->id])->assertSee($old->application_number);
        $this->page('/under-verification', ['treasurer_id' => $this->users['admin']->id])->assertDontSee($old->application_number);
    }

    public function test_the_decision_windows_are_on_the_page_of_verified_requests(): void
    {
        $loan = $this->request('verified', 20000, ['verified_at' => now(), 'verified_by' => $this->users['treasurer']->id]);
        $html = $this->page('/verified')->assertSee('Test treasurer')->getContent();
        foreach (["data-bs-target=\"#approveModal{$loan->id}\"", "id=\"approveModal{$loan->id}\"", "data-bs-target=\"#rejectModal{$loan->id}\"", "id=\"rejectModal{$loan->id}\"", 'roundedDailyAmount'] as $part) {
            $this->assertStringContainsString($part, $html);
        }
        $this->assertStringStartsWith('<!DOCTYPE html>', ltrim($html));

        $this->post("/admin/loans/{$loan->id}/reject", ['rejection_reason' => 'Dossier incomplet'])->assertRedirect('/admin/loans/applications');
        $this->assertSame('rejected', $loan->fresh()->status);
    }

    public function test_late_loans_are_listed_without_any_manual_step(): void
    {
        $this->page('/defaulters')->assertSee('Aucun membre en retard');
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 2000])->save();
        $this->makeLate($this->loan, 5);
        $second = $this->createLoan();
        $second->forceFill(['amount_approved' => 10000, 'disbursed_at' => now()])->save();
        $this->makeLate($second, 9);

        $page = $this->page('/defaulters')->assertSee('+ pénalités : 10 000 CDF')->assertSee('Pas encore suivi');
        $this->assertSame([2, 7400.0, 9, 2], [$page->viewData('count'), $page->viewData('amount'), $page->viewData('oldestDays'), $page->viewData('withoutFollowUp')]);
        $this->assertSame([$second->id, $this->loan->id], $page->viewData('loans')->pluck('id')->all());
        $this->assertSame(0, DefaulterTracking::count(), 'reading the page writes nothing');

        // The menu and the disbursed page agree
        $this->assertMatchesRegularExpression('/bg-danger">\s*2\s*</', $page->getContent());
        $this->assertSame(2, $this->page('/disbursed', ['repayment_status' => 'overdue'])->viewData('loans')->total());
        $this->assertSame(0, $this->page('/disbursed', ['repayment_status' => 'on_track'])->viewData('loans')->total());
    }

    public function test_a_late_loan_is_followed_step_by_step(): void
    {
        $url = "/admin/loans/{$this->loan->id}/follow-up";
        $this->actingAs($this->users['admin'])->post($url, ['follow_up_notes' => 'x'])->assertSessionHas('error');

        $this->makeLate($this->loan, 5);
        $this->post($url, [])->assertSessionHasErrors('follow_up_notes');
        $this->post($url, ['follow_up_notes' => 'Paiera vendredi', 'next_follow_up' => today()->addDays(3)->toDateString()])->assertSessionHas('success');
        $this->post("{$url}/assign", ['assigned_to' => $this->users['treasurer']->id])->assertSessionHas('success');

        $tracking = DefaulterTracking::sole();
        $this->assertSame(['follow_up_1', 5, '3700.00', $this->users['treasurer']->id], [$tracking->status, (int) $tracking->days_overdue, $tracking->amount_overdue, $tracking->assigned_to]);
        $this->page('/defaulters', ['status' => 'follow_up_1', 'assigned_to' => $this->users['treasurer']->id])->assertSee('Paiera vendredi')->assertSee('Test treasurer');
        $this->page('/defaulters', ['status' => 'new'])->assertDontSee('Paiera vendredi');

        $csv = $this->get('/admin/loans/export-report?type=defaulters&status=follow_up_1')->streamedContent();
        $this->assertStringContainsString($this->loan->application_number, $csv);
        $this->assertStringNotContainsString($this->loan->application_number, $this->get('/admin/loans/export-report?type=defaulters&status=new')->streamedContent());

        // The collector still sees the loan as before: its status did not change
        $this->assertSame('disbursed', $this->loan->fresh()->status);
    }

    public function test_the_loans_of_another_sacco_stay_out(): void
    {
        $this->makeLate($this->loan, 5);
        $sacco = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);
        $other = User::forceCreate(['name' => 'Admin B', 'email' => 'b@example.test', 'password' => bcrypt('x'), 'status' => 'active', 'sacco_id' => $sacco->id])->assignRole('admin');
        $this->actingAs($other);
        foreach (self::PAGES as $page) {
            $this->get("/admin/loans{$page}")->assertOk()->assertDontSee('Test member');
        }
        $this->post("/admin/loans/{$this->loan->id}/follow-up", ['follow_up_notes' => 'x'])->assertNotFound();
        $this->assertSame(0, DefaulterTracking::withoutGlobalScopes()->count());
    }
}
