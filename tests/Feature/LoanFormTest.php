<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The form with which an administrator records a loan request. */
class LoanFormTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->actingAs($this->users['admin']);
    }

    private function send(array $data = [])
    {
        return $this->from('/admin/loans/create')->post('/admin/loans', $data + [
            'user_id' => $this->users['member']->id, 'amount_applied' => 100000, 'purpose' => 'Commerce',
            'amortization_method' => 'pato_ndogo', 'repayment_frequency' => 'daily', 'duration_value' => 30, 'interest_rate' => 10,
            'apply_late_penalty' => 1, 'late_penalty_amount' => 2000,
            'guarantors' => [['name' => 'Garant un', 'phone' => '1', 'id_number' => 'A1'], ['name' => 'Garant deux', 'phone' => '2', 'id_number' => 'A2']],
        ]);
    }

    private function saved(): LoanApplication
    {
        return LoanApplication::where('purpose', 'Commerce')->sole();
    }

    private function assertRefused($response, string $field): void
    {
        $response->assertRedirect('/admin/loans/create')->assertSessionHasErrors($field);
        $this->assertSame(0, LoanApplication::withoutGlobalScopes()->where('purpose', 'Commerce')->count());
    }

    public function test_the_page_opens_in_both_languages_with_the_members(): void
    {
        foreach (['fr', 'en'] as $language) {
            $this->get("/lang/{$language}");
            $html = $this->get('/admin/loans/create')->assertOk()->assertSee('Test member')->getContent();
            $this->assertDoesNotMatchRegularExpression('/\b(lf|la|lo|ad|sd)_[a-z]/', strip_tags(preg_replace('/<(style|script)\b.*?<\/\1>/s', '', $html)));
            $this->assertDoesNotMatchRegularExpression('/"lf_[a-z]/', $html);
        }
    }

    public function test_a_request_is_saved_with_its_terms_guarantors_and_documents(): void
    {
        Storage::fake('public');
        $this->send([
            'has_collateral' => 1, 'collateral_type' => 'land', 'collateral_value' => 500000, 'collateral_description' => 'Parcelle',
            'documents' => [UploadedFile::fake()->create('carte.pdf', 20, 'application/pdf')], 'document_categories' => ['guarantor_id'], 'document_guarantor' => ['guarantor_1'],
        ])->assertRedirect('/admin/loans/applications')->assertSessionHasNoErrors()->assertSessionMissing('error');

        $loan = $this->saved();
        $this->assertSame(['pending', 'daily', 30, 'pato_ndogo', 10.0, 3700.0, 3666.67, 1000.0, 'surplus'], [
            $loan->status, $loan->repayment_frequency, (int) $loan->duration_value, $loan->amortization_method, (float) $loan->interest_rate,
            (float) $loan->adjusted_daily_amount, (float) $loan->theoretical_daily_amount, (float) $loan->total_surplus_amount, $loan->surplus_type,
        ]);
        $this->assertSame('Garant deux', $loan->guarantors()->find($loan->documents()->sole()->guarantor_id)->name);
        $this->assertSame('land', $loan->collateral_type);
    }

    public function test_the_terms_are_computed_by_the_server(): void
    {
        $this->send(['interest_rate' => 1, 'adjusted_daily_amount' => 4000, 'theoretical_daily_amount' => 5, 'total_surplus_amount' => 9, 'surplus_type' => 'shortfall']);
        $loan = $this->saved();
        $this->assertSame([10.0, 4000.0, 3666.67, 10000.0, 'surplus'], [(float) $loan->interest_rate, (float) $loan->adjusted_daily_amount, (float) $loan->theoretical_daily_amount, (float) $loan->total_surplus_amount, $loan->surplus_type]);
    }

    public function test_an_installment_below_the_exact_amount_is_refused(): void
    {
        $this->assertRefused($this->send(['adjusted_daily_amount' => 3600]), 'adjusted_daily_amount');
        $this->get('/admin/loans/create')->assertSee('3 666,67')->assertSee('value="3600"', false)->assertSee('Garant deux');
    }

    public function test_the_late_penalty_can_be_refused_and_stays_so_at_the_approval(): void
    {
        $this->send(['apply_late_penalty' => 0])->assertSessionHasNoErrors();
        $this->assertFalse((bool) $this->saved()->apply_late_penalty);
        $this->saved()->update(['status' => 'verified', 'verified_at' => now()]);
        $this->assertMatchesRegularExpression('/name="apply_late_penalty" value="1"\s+style/', $this->get('/admin/loans/verified')->getContent());
    }

    public function test_only_an_active_member_of_the_sacco_can_borrow(): void
    {
        $this->assertRefused($this->send(['user_id' => null]), 'user_id');
        $this->assertRefused($this->send(['user_id' => $this->users['treasurer']->id]), 'user_id');

        $sacco = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);
        $other = User::forceCreate(['name' => 'Autre', 'email' => 'autre@example.test', 'password' => 'x', 'status' => 'active', 'sacco_id' => $sacco->id])->assignRole('member');
        $this->assertRefused($this->send(['user_id' => $other->id]), 'user_id');

        $this->users['member']->forceFill(['status' => 'inactive'])->save();
        $this->assertRefused($this->send(), 'user_id');
    }

    public function test_the_duration_has_the_same_limit_as_the_approval(): void
    {
        $this->assertRefused($this->send(['repayment_frequency' => 'monthly', 'duration_value' => 61]), 'duration_value');
        $this->send(['repayment_frequency' => 'monthly', 'duration_value' => 60, 'interest_rate' => 600])->assertSessionHasNoErrors();
    }

    public function test_the_card_scanner_is_served_by_the_site_itself(): void
    {
        $this->assertStringContainsString('Html5Qrcode', file_get_contents(public_path('vendor/html5-qrcode/html5-qrcode-2.3.8.min.js')));
        $this->assertStringContainsString('../vendor/html5-qrcode/html5-qrcode-2.3.8.min.js', file_get_contents(public_path('js/card-scanner.js')));
        foreach (['admin/loans/partials/request-form', 'admin/payments/collect', 'collector/collect', 'collector/savings/create'] as $view) {
            $source = file_get_contents(resource_path("views/{$view}.blade.php"));
            $this->assertStringContainsString('js/card-scanner.js', $source, $view);
            $this->assertStringNotContainsString('unpkg.com', $source, $view);
        }
    }
}
