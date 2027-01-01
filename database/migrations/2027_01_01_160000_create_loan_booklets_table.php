<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const TYPES = ['savings_deposit', 'savings_withdrawal', 'loan_repayment', 'penalty', 'loan_disbursement', 'card_fee'];

    public function up(): void
    {
        $this->allowPayments([...self::TYPES, 'booklet_fee']);

        // One row per booklet paid; its price never changes with the settings
        Schema::create('loan_booklets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sacco_id')->constrained('sacos')->cascadeOnDelete();
            $table->foreignId('loan_application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('payment_transaction_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 20); // new or replacement
            $table->decimal('price', 15, 2);
            $table->timestamp('printed_at')->nullable();
            $table->unsignedInteger('print_count')->default(0);
            $table->foreignId('printed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();
            $table->index(['loan_application_id', 'cancelled_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('loan_booklets');
        // The rule on the types is only put back when no booklet was paid: money is never deleted
        if (! DB::table('payment_transactions')->where('payment_type', 'booklet_fee')->exists()) {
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
