<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // What a payment covered and what was left that day: a receipt printed again later says the same
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->json('details')->nullable();
        });

        // PostgreSQL refused M-Pesa, Airtel Money and cheques, which the collector's screen offers.
        // The forms check the method; the SQLite table never had this rule.
        if (DB::getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE payment_transactions DROP CONSTRAINT IF EXISTS payment_transactions_payment_method_check');
        }
    }

    public function down(): void
    {
        // The rule on the method is not put back: saved payments may use the other methods
        Schema::table('payment_transactions', function (Blueprint $table) {
            $table->dropColumn('details');
        });
    }
};
