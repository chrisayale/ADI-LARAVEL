<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = ['savings_deposit', 'savings_withdrawal', 'loan_repayment', 'penalty', 'loan_disbursement'];

    public function up(): void
    {
        $this->allowPayments([...self::TYPES, 'card_fee']);

        // One row per card paid: its price and its dates never change with the settings
        Schema::create('member_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sacco_id')->constrained('sacos')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_transaction_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 20); // new, renewal or replacement
            $table->decimal('price', 15, 2);
            $table->date('valid_from');
            $table->date('expires_at');
            $table->timestamp('printed_at')->nullable();
            $table->unsignedInteger('print_count')->default(0);
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['sacco_id', 'expires_at']);
            $table->index(['user_id', 'cancelled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_cards');
        // The rule on the types is only put back when no card was paid: money is never deleted
        if (! DB::table('payment_transactions')->where('payment_type', 'card_fee')->exists()) {
            $this->allowPayments(self::TYPES);
        }
    }

    private function allowPayments(array $types): void
    {
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payment_transactions DROP CONSTRAINT IF EXISTS payment_transactions_payment_type_check');
            DB::statement("ALTER TABLE payment_transactions ADD CONSTRAINT payment_transactions_payment_type_check CHECK (payment_type IN ('" . implode("', '", $types) . "'))");

            return;
        }

        Schema::table('payment_transactions', fn (Blueprint $table) => $table->enum('payment_type', $types)->change());
    }
};
