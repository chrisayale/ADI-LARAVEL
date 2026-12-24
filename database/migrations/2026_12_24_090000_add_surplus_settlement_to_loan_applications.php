<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Records what was done with the rounding surplus once the loan is repaid.
     */
    public function up(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->decimal('surplus_to_penalties', 15, 2)->nullable();
            $table->decimal('surplus_to_savings', 15, 2)->nullable();
            $table->decimal('surplus_refunded', 15, 2)->nullable();
            $table->timestamp('surplus_settled_at')->nullable();
            $table->unsignedBigInteger('surplus_settled_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropColumn([
                'surplus_to_penalties',
                'surplus_to_savings',
                'surplus_refunded',
                'surplus_settled_at',
                'surplus_settled_by',
            ]);
        });
    }
};
