<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** A receipt carries the name and contact details of the SACCO that received the money. */
class ReceiptSaccoTest extends TestCase
{
    use CreatesLoanWithUsers;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
    }

    /** @return array<string, array{0: string, 1: string}> role and address of the five receipts */
    private function receipts(): array
    {
        $member = $this->users['member'];
        $receipts = [];
        foreach (['admin', 'treasurer', 'collector'] as $role) {
            $payment = PaymentTransaction::forceCreate(['transaction_number' => "TXN-{$role}", 'receipt_number' => "RCT-{$role}", 'user_id' => $member->id,
                'loan_repayment_id' => $this->installments()->first()->id, 'amount' => 3700, 'payment_type' => 'loan_repayment', 'payment_method' => 'cash',
                'payment_date' => now(), 'recorded_by' => $this->users[$role]->id, 'status' => 'completed', 'sacco_id' => $member->sacco_id]);
            $receipts["{$role} payment"] = [$role, route(['admin' => 'admin.payments.receipt', 'treasurer' => 'treasurer.repayments.receipt', 'collector' => 'collector.payments.receipt'][$role], $payment)];
        }
        foreach (['admin', 'treasurer'] as $role) {
            $saving = SavingsTransaction::forceCreate(['transaction_number' => "SAV-{$role}", 'receipt_number' => "RCS-{$role}", 'user_id' => $member->id, 'amount' => 500,
                'balance_after' => 500, 'transaction_type' => 'deposit', 'transaction_date' => now(), 'recorded_by' => $this->users[$role]->id, 'status' => 'approved', 'sacco_id' => $member->sacco_id]);
            $receipts["{$role} saving"] = [$role, route("{$role}.savings.print-receipt", $saving)];
        }

        return $receipts;
    }

    public function test_every_receipt_shows_its_own_sacco(): void
    {
        $this->users['member']->sacco->update(['name' => 'Umoja <Goma>', 'mobile_money' => '+243970000001', 'official_email' => 'umoja@adi.com', 'physical_address' => 'Avenue 4',
            'city_quartier' => 'Virunga', 'territory' => 'Goma', 'province' => 'Nord-Kivu', 'applicant_phone' => '+243970000099', 'settings' => ['contact_email' => 'contact@umoja.test']]);

        foreach ($this->receipts() as $name => [$role, $url]) {
            $html = $this->actingAs($this->users[$role]->fresh())->get($url)->assertOk()->getContent();
            foreach (['Umoja &lt;Goma&gt;', '+243970000001', 'contact@umoja.test', 'Avenue 4, Virunga, Goma, Nord-Kivu'] as $expected) {
                $this->assertStringContainsString($expected, $html, "{$name}: {$expected}");
            }
            // Not another SACCO, not the login address, not a private phone number
            foreach ([config('contact.name'), config('contact.phone'), config('contact.email'), 'umoja@adi.com', '+243970000099'] as $unexpected) {
                $this->assertStringNotContainsString($unexpected, $html, "{$name}: {$unexpected}");
            }
        }
    }

    public function test_missing_details_are_left_out_and_never_replaced_by_another_sacco(): void
    {
        foreach ($this->receipts() as [$role, $url]) {
            $this->actingAs($this->users[$role])->get($url)->assertOk()->assertSee('SACCO A')
                ->assertDontSee(config('contact.phone'))->assertDontSee(config('contact.email'));
        }
    }

    public function test_the_sacco_of_the_site_keeps_the_site_contact_until_its_page_is_filled_in(): void
    {
        $sacco = Sacco::default();
        $sacco->update(['name' => config('contact.name')]);
        $this->assertSame([config('contact.address'), config('contact.phone'), config('contact.email')], array_values($sacco->contact()));

        $sacco->update(['mobile_money' => '+243970000005']);
        $this->assertSame(['address' => null, 'phone' => '+243970000005', 'email' => null], $sacco->contact());
    }
}
