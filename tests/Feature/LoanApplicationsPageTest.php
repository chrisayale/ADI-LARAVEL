<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The list of loan requests of the administrator. */
class LoanApplicationsPageTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan(); // one disbursed loan of 10,000
    }

    private function request(string $status, float $amount, ?User $user = null, array $more = []): LoanApplication
    {
        $user ??= $this->users['member'];

        return LoanApplication::forceCreate(['user_id' => $user->id, 'sacco_id' => $user->sacco_id, 'amount_applied' => $amount, 'status' => $status, ...$more]);
    }

    private function page(array $query = [])
    {
        $page = $this->actingAs($this->users['admin'])->get('/admin/loans/applications?' . http_build_query($query))->assertOk();
        $this->assertDoesNotMatchRegularExpression('/\b(la|ad|sd)_[a-z]/', strip_tags($page->getContent()), 'a text is missing');

        return $page;
    }

    public function test_the_figures_match_the_requests_of_the_sacco_only(): void
    {
        $this->request('pending', 20000);
        $this->request('pending', 5000);
        $this->request('under_verification', 1000);
        $this->request('rejected', 300);
        $sacco = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);
        $other = User::forceCreate(['name' => 'Autre Personne', 'email' => 'o@example.test', 'password' => bcrypt('x'), 'status' => 'active', 'sacco_id' => $sacco->id]);
        $this->request('pending', 999999, $other);

        $page = $this->page()->assertSee('36 300')->assertDontSee('Autre Personne');
        $this->assertEquals(['pending' => 2, 'under_verification' => 1, 'rejected' => 1, 'disbursed' => 1], $page->viewData('counts')->sortKeys()->all());
        $this->assertSame(5, $page->viewData('applications')->total());

        // A tab changes the list, not the figures
        $page = $this->page(['status' => 'pending'])->assertSee('36 300');
        $this->assertSame(2, $page->viewData('applications')->total());
        $this->assertSame(5, $this->page(['status' => 'invented'])->viewData('applications')->total());
    }

    public function test_search_and_period_change_the_figures_too(): void
    {
        $jean = User::forceCreate(['name' => 'Jean Mukendi', 'email' => 'j@example.test', 'password' => bcrypt('x'), 'status' => 'active', 'sacco_id' => $this->users['member']->sacco_id, 'phone_number' => '+243970000007', 'membership_number' => 'MEM-7']);
        $loan = $this->request('pending', 700, $jean, ['created_at' => now()->subYears(2)]);

        foreach (['mukendi', 'mem-7', '970000007', strtolower($loan->application_number)] as $search) {
            $page = $this->page(['search' => $search]);
            $this->assertSame([1, 700.0], [$page->viewData('applications')->total(), $page->viewData('totalAmount')], $search);
        }
        $this->assertSame(1, $this->page(['date_range' => 'year'])->viewData('applications')->total());
        $this->page(['search' => 'personne'])->assertSee('Aucune demande ne correspond');
        $this->page(['search' => ['x'], 'date_range' => ['y'], 'status' => ['z']]);
    }

    public function test_every_step_offers_its_action(): void
    {
        $pending = $this->request('pending', 100);
        $approved = $this->request('approved', 100, null, ['amount_approved' => 80]);
        $this->page(['status' => 'pending'])->assertSee(route('admin.loans.assign-treasurer', $pending))->assertDontSee('/disburse"', false);
        $this->page(['status' => 'approved'])->assertSee(route('admin.loans.disburse', $approved))->assertSee('Approuvé : 80 CDF');

        $this->users['member']->delete();
        $this->page()->assertSee('Test member');
    }

    public function test_long_lists_have_pages_and_an_empty_sacco_a_message(): void
    {
        foreach (range(1, 16) as $i) {
            $this->request('pending', 100);
        }
        $this->page(['status' => 'pending'])->assertSee('1 à 15 sur 16')->assertSee('status=pending&amp;page=2', false);
        $this->page(['status' => 'pending', 'page' => 2])->assertSee('16 à 16 sur 16');

        LoanApplication::query()->forceDelete();
        $this->page()->assertSee('Aucune demande de prêt pour le moment');
    }

    public function test_no_view_has_a_broken_closing_tag(): void
    {
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'), \FilesystemIterator::SKIP_DOTS)) as $file) {
            $this->assertDoesNotMatchRegularExpression('/<\/[a-z0-9]+\}/', file_get_contents($file), $file);
        }
    }
}
