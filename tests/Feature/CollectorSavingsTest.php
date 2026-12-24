<?php

namespace Tests\Feature;

use App\Models\SavingsTransaction;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** Collectors record savings with the fields their form really sends. */
class CollectorSavingsTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
    }

    public function test_deposit_is_recorded_and_counted_in_the_balance(): void
    {
        $this->save(['amount' => 5000])->assertSessionHasNoErrors()->assertSessionHas('success');

        $this->assertSame('approved', SavingsTransaction::sole()->status);
        $this->assertEquals(5000, SavingsTransaction::sole()->balance_after);
        $this->assertEquals(5000, $this->users['member']->total_savings);

        $this->getJson('/collector/savings/get-member-details?member_id=' . $this->users['member']->id)
            ->assertOk()
            ->assertJsonPath('member.savings_balance', 5000)
            ->assertJsonPath('member.recent_transactions.0.amount', 5000);
    }

    public function test_withdrawal_cannot_exceed_the_balance(): void
    {
        $this->save(['amount' => 5000]);
        $this->save(['amount' => 5000.01, 'transaction_type' => 'withdrawal'])->assertSessionHas('error');
        $this->save(['amount' => 2000, 'transaction_type' => 'withdrawal'])->assertSessionMissing('error');

        $this->assertSame(2, SavingsTransaction::count());
        $this->assertEquals(3000, $this->users['member']->total_savings);
    }

    public function test_pending_deposit_waits_for_approval(): void
    {
        $this->save(['amount' => 5000, 'status' => 'pending'])->assertSessionHas('success');

        $this->assertSame('pending', SavingsTransaction::sole()->status);
        $this->assertEquals(0, $this->users['member']->total_savings);
    }

    public function test_payment_method_and_reference_are_kept(): void
    {
        $this->save(['amount' => 5000, 'payment_method' => 'mpesa', 'transaction_reference' => 'REF-42', 'notes' => 'Marché']);

        $this->assertStringContainsString('Marché', SavingsTransaction::sole()->notes);
        $this->assertStringContainsString('REF-42', SavingsTransaction::sole()->notes);
    }

    public function test_member_of_another_zone_is_refused(): void
    {
        $zone = Zone::forceCreate(['sacco_id' => $this->loan->sacco_id, 'name' => 'Zone B', 'code' => 'ZB']);
        $this->users['member']->forceFill(['zone_id' => $zone->id])->save();

        $this->save(['amount' => 5000])->assertSessionHas('error');

        $this->assertSame(0, SavingsTransaction::count());
    }

    public function test_dashboard_and_history_count_the_savings(): void
    {
        $this->save(['amount' => 54321]);
        $this->pay('collector', '/collector/payments/process', 3700, [1]);

        $this->get('/collector/dashboard')->assertOk()->assertSee('54 321');
        $this->get('/collector/transactions')->assertOk()->assertSee('54,321')->assertSee('3,700.00');
        $this->get('/collector/savings/create')->assertOk()->assertDontSee('toastr');
    }

    private function save(array $data)
    {
        return $this->actingAs($this->users['collector'])->post('/collector/savings/store', [
            'member_id' => $this->users['member']->id,
            'transaction_type' => 'deposit',
            'transaction_date' => date('Y-m-d'),
            'status' => 'completed',
            'payment_method' => 'cash',
            ...$data,
        ]);
    }
}
