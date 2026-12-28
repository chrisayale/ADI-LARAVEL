<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The page of a loan, the loan dashboard and the receipts. */
class LoanPageTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const KEYS = '/\b(ls|ld|rc|la|lo|rp|ad|ph|sd|lr|pn|ul)_[a-z]+/';

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->actingAs($this->users['admin']);
    }

    private function text(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();
        $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));
        $this->assertDoesNotMatchRegularExpression(self::KEYS, $text, $url);

        return $html;
    }

    public function test_each_step_offers_its_own_action(): void
    {
        $url = "/admin/loans/{$this->loan->id}";
        $actions = ['assign' => "{$url}/assign-treasurer\"", 'verify' => "action=\"http://localhost{$url}/verify\"", 'approve' => "id=\"approveModal{$this->loan->id}\"", 'reject' => "id=\"rejectModal{$this->loan->id}\"", 'disburse' => "action=\"http://localhost{$url}/disburse\""];
        $expected = ['pending' => ['assign', 'reject'], 'under_verification' => ['assign', 'verify', 'reject'], 'verified' => ['approve', 'reject'], 'approved' => ['reject', 'disburse'], 'disbursed' => [], 'completed' => [], 'rejected' => []];
        foreach ($expected as $status => $offered) {
            $this->loan->forceFill(['status' => $status, 'incomplete' => false, 'rejection_reason' => 'Dossier <b>vide</b>'])->save();
            $html = $this->text($url);
            foreach ($actions as $name => $part) {
                $this->assertSame(in_array($name, $offered, true), str_contains($html, $part), "{$name} on {$status}");
            }
            $this->assertStringNotContainsString('<b>vide</b>', $html);
            $this->assertSame(substr_count($html, '<div'), substr_count($html, '</div>'), $status);
        }
    }

    public function test_a_late_loan_shows_its_installments_and_payments(): void
    {
        $this->loan->repayments()->orderBy('installment_number')->first()->update(['due_date' => today()->subDays(4)]);
        $page = $this->get("/admin/loans/{$this->loan->id}")->assertOk();
        $this->assertSame(4, $page->viewData('lateDays'));
        $page->assertSee('0 payées sur 3')->assertSee('En retard')->assertSee('Aucun paiement reçu');

        $this->pay('admin');
        $this->get("/admin/loans/{$this->loan->id}")->assertOk()->assertSee('1 payées sur 3')->assertSee(PaymentTransaction::sole()->receipt_number);
        $this->assertSame(0, $this->get("/admin/loans/{$this->loan->id}")->viewData('lateDays'));
    }

    private function pay(string $role): PaymentTransaction
    {
        $first = $this->loan->repayments()->where('status', '!=', 'paid')->orderBy('installment_number')->first();
        $this->actingAs($this->users[$role])->post($role === 'admin' ? '/admin/payments/process' : '/treasurer/repayments/process', [
            'user_id' => $this->users['member']->id, 'loan_id' => $this->loan->id, 'repayment_ids' => [$first->id], 'amount' => 3700, 'payment_method' => 'cash',
        ])->assertSessionHasNoErrors()->assertSessionMissing('error');

        return PaymentTransaction::latest('id')->first();
    }

    public function test_the_receipt_keeps_what_was_paid_and_what_was_left(): void
    {
        $first = $this->pay('admin');
        $second = $this->pay('treasurer');
        $this->assertEquals([7400, 3700], [$first->details['left']['remaining'], $second->details['left']['remaining']]);

        $this->actingAs($this->users['admin']);
        $html = $this->text("/admin/payments/receipt/{$first->id}");
        foreach (['3 700 CDF', '7 400 CDF', 'Entièrement payée', 'Signature autorisée'] as $part) {
            $this->assertStringContainsString($part, $html);
        }
        $this->actingAs($this->users['treasurer']);
        $this->assertStringContainsString('Signature du trésorier', $this->text("/treasurer/repayments/receipt/{$second->id}"));

        // Receipts recorded before this have no details
        $first->update(['details' => null]);
        $this->actingAs($this->users['admin']);
        $this->assertStringNotContainsString('Reste à payer après', $this->text("/admin/payments/receipt/{$first->id}"));
    }

    public function test_the_dashboard_counts_the_money_and_the_late_loans(): void
    {
        $this->loan->update(['disbursed_at' => now(), 'amount_approved' => 10000]);
        $this->pay('admin');
        $this->loan->repayments()->where('status', 'pending')->orderBy('installment_number')->first()->update(['due_date' => today()->subDays(2)]);
        $waiting = LoanApplication::forceCreate(['status' => 'verified'] + collect($this->loan->fresh()->getAttributes())->except(['id', 'disbursed_at', 'application_number'])->all());

        $page = $this->get('/admin/loans/dashboard')->assertOk()->assertSee($waiting->application_number)->assertSee('À décider');
        $this->assertEquals([10000, 3700, 7400, 1, 1, 1], array_map(fn ($key) => $page->viewData($key), ['lent', 'repaid', 'left', 'lateCount', 'withoutFollowUp', 'running']));
        $this->assertEquals([10000, 3700], [$page->viewData('months')->last()['lent'], $page->viewData('months')->last()['repaid']]);
        $this->text('/admin/loans/dashboard');
    }

    public function test_the_dashboard_and_the_savings_receipt_work_with_little_data(): void
    {
        $saving = SavingsTransaction::forceCreate(['user_id' => $this->users['member']->id, 'sacco_id' => $this->loan->sacco_id, 'transaction_number' => 'SV-1', 'receipt_number' => 'RS-1', 'transaction_type' => 'withdrawal',
            'amount' => 1500, 'balance_after' => 3500.5, 'status' => 'approved', 'transaction_date' => today(), 'recorded_by' => $this->users['admin']->id]);
        $html = $this->text("/admin/savings/{$saving->id}/print-receipt");
        foreach (['Montant retiré', '1 500 CDF', '3 500,50 CDF'] as $part) {
            $this->assertStringContainsString($part, $html);
        }

        LoanApplication::query()->delete();
        $this->assertStringContainsString('Aucun crédit en retard', $this->text('/admin/loans/dashboard'));
    }
}
