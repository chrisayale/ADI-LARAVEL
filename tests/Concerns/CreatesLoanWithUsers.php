<?php

namespace Tests\Concerns;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use Spatie\Permission\Models\Role;

/** A SACCO with one user per role, and a loan of three installments of 3,700. */
trait CreatesLoanWithUsers
{
    private array $users = [];
    private LoanApplication $loan;

    private function createSaccoWithLoan(): void
    {
        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }

        $sacco = Sacco::forceCreate(['name' => 'SACCO A', 'code' => 'TA0001', 'status' => 'active']);
        $zone = Zone::forceCreate(['sacco_id' => $sacco->id, 'name' => 'Zone A', 'code' => 'ZA']);

        foreach (['member', 'admin', 'treasurer', 'collector'] as $role) {
            $this->users[$role] = User::forceCreate([
                'name' => "Test {$role}",
                'email' => "{$role}@example.test",
                'password' => bcrypt('secret'),
                'sacco_id' => $sacco->id,
                'zone_id' => $zone->id,
                'status' => 'active',
                'membership_number' => "TST-{$role}",
            ]);
            $this->users[$role]->assignRole($role);
        }
        $this->users['collector']->zones()->attach($zone->id);

        $this->loan = $this->createLoan();
    }

    private function createLoan(): LoanApplication
    {
        $loan = LoanApplication::forceCreate([
            'user_id' => $this->users['member']->id,
            'sacco_id' => $this->users['member']->sacco_id,
            'treasurer_id' => $this->users['treasurer']->id,
            'amount_applied' => 10000,
            'apply_late_penalty' => false,
            'status' => 'disbursed',
        ]);

        foreach ([1, 2, 3] as $number) {
            LoanRepayment::forceCreate([
                'repayment_number' => "REP-{$loan->id}-{$number}",
                'loan_application_id' => $loan->id,
                'sacco_id' => $loan->sacco_id,
                'installment_number' => $number,
                'amount_due' => 3700,
                'due_date' => now()->addDays($number)->toDateString(),
                'status' => 'pending',
            ]);
        }

        return $loan;
    }

    private function installments()
    {
        return $this->loan->repayments()->orderBy('installment_number')->get();
    }

    private function assertPaid(array $amounts): void
    {
        $this->assertEquals($amounts, $this->installments()->map(fn ($repayment) => (float) $repayment->amount_paid)->all());
    }

    private function pay(string $role, string $uri, float $amount, array $numbers, array $extra = [])
    {
        return $this->actingAs($this->users[$role])->post($uri, [
            'user_id' => $this->users['member']->id,
            'loan_id' => $this->loan->id,
            'repayment_ids' => $this->installments()->whereIn('installment_number', $numbers)->pluck('id')->all(),
            'amount' => $amount,
            'payment_method' => 'cash',
            ...$extra,
        ]);
    }
}
