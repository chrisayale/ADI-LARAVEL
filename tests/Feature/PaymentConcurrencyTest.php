<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\Query\Grammars\SQLiteGrammar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/**
 * Two payments on the same loan must not overwrite each other, and submitting
 * the same payment twice must not record it twice.
 */
class PaymentConcurrencyTest extends TestCase
{
    use RefreshDatabase;

    private array $users = [];
    private LoanApplication $loan;
    private LoanRepayment $repayment;

    protected function setUp(): void
    {
        parent::setUp();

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

        $this->loan = LoanApplication::forceCreate([
            'user_id' => $this->users['member']->id,
            'sacco_id' => $sacco->id,
            'treasurer_id' => $this->users['treasurer']->id,
            'amount_applied' => 10000,
            'apply_late_penalty' => false,
            'status' => 'disbursed',
        ]);
        $this->repayment = LoanRepayment::forceCreate([
            'repayment_number' => 'REP-TEST-1',
            'loan_application_id' => $this->loan->id,
            'sacco_id' => $sacco->id,
            'installment_number' => 1,
            'amount_due' => 10000,
            'due_date' => now()->addDays(5)->toDateString(),
            'status' => 'pending',
        ]);
    }

    public static function paymentRoutes(): array
    {
        return [
            'admin' => ['admin', '/admin/payments/process'],
            'collector' => ['collector', '/collector/payments/process'],
            'treasurer' => ['treasurer', '/treasurer/repayments/process'],
        ];
    }

    #[DataProvider('paymentRoutes')]
    public function test_submitting_the_same_payment_twice_records_it_once(string $role, string $uri): void
    {
        $this->pay($role, $uri, 10000)->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->pay($role, $uri, 10000)->assertSessionHasNoErrors()->assertSessionHas('error');

        $this->assertSame(1, PaymentTransaction::count());
        $this->assertEquals(10000, $this->repayment->fresh()->amount_paid);
        $this->assertSame('completed', $this->loan->fresh()->status);
    }

    #[DataProvider('paymentRoutes')]
    public function test_partial_payments_add_up(string $role, string $uri): void
    {
        $this->pay($role, $uri, 4000)->assertSessionHasNoErrors()->assertSessionMissing('error');
        $this->pay($role, $uri, 6000)->assertSessionHasNoErrors()->assertSessionMissing('error');

        $this->assertSame(2, PaymentTransaction::count());
        $this->assertEquals(10000, $this->repayment->fresh()->amount_paid);
    }

    /**
     * SQLite has no row locks and drops the clause, so emit it as an SQL comment
     * to check that the loan is locked before balances are read and updated.
     */
    #[DataProvider('paymentRoutes')]
    public function test_loan_is_locked_before_balances_are_updated(string $role, string $uri): void
    {
        $connection = DB::connection();
        if ($connection->getDriverName() === 'sqlite') {
            $connection->setQueryGrammar(new class($connection) extends SQLiteGrammar {
                protected function compileLock(\Illuminate\Database\Query\Builder $query, $value)
                {
                    return $value ? '/* for update */' : '';
                }
            });
        }

        $queries = [];
        DB::listen(function ($query) use (&$queries) {
            $queries[] = $query->sql;
        });

        $this->pay($role, $uri, 4000)->assertSessionHasNoErrors()->assertSessionMissing('error');

        $find = fn (string $pattern) => array_key_first(preg_grep($pattern, $queries));
        $lock = $find('/from "loan_applications".*for update/s');
        $this->assertNotNull($lock, 'The loan was not locked.');
        $this->assertLessThan($find('/^insert into "payment_transactions"/'), $lock);
        $this->assertLessThan($find('/^update "loan_repayments"/'), $lock);

        // Balances must be read again after the lock was obtained.
        $readsAfterLock = preg_grep('/^select \* from "loan_repayments"/', array_slice($queries, $lock + 1));
        $this->assertNotEmpty($readsAfterLock);
    }

    #[DataProvider('paymentRoutes')]
    public function test_payment_with_a_note_is_recorded(string $role, string $uri): void
    {
        $this->pay($role, $uri, 4000, ['notes' => 'Paid at the office'])
            ->assertRedirect()
            ->assertSessionHasNoErrors()
            ->assertSessionMissing('error');

        $this->assertSame('Paid at the office', PaymentTransaction::sole()->notes);
    }

    #[DataProvider('paymentRoutes')]
    public function test_note_longer_than_500_characters_is_rejected(string $role, string $uri): void
    {
        $this->pay($role, $uri, 4000, ['notes' => str_repeat('a', 501)])
            ->assertSessionHasErrors('notes');

        $this->assertSame(0, PaymentTransaction::count());
    }

    private function pay(string $role, string $uri, float $amount, array $extra = [])
    {
        return $this->actingAs($this->users[$role])->post($uri, [
            'user_id' => $this->users['member']->id,
            'loan_id' => $this->loan->id,
            'repayment_ids' => [$this->repayment->id],
            'amount' => $amount,
            'payment_method' => 'cash',
            ...$extra,
        ]);
    }
}
