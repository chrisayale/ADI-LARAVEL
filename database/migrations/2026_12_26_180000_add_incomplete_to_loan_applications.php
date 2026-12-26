<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Asked on WhatsApp with an amount and a duration only: the office completes it with the member
        Schema::table('loan_applications', fn (Blueprint $table) => $table->boolean('incomplete')->default(false));
    }

    public function down(): void
    {
        Schema::table('loan_applications', fn (Blueprint $table) => $table->dropColumn('incomplete'));
    }
};
