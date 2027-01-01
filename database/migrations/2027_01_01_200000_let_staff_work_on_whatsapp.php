<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The number from which this person may work on WhatsApp. Another number in the profile closes it by itself
        Schema::table('users', fn (Blueprint $table) => $table->string('whatsapp_work_phone', 20)->nullable());
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('whatsapp_work_phone'));
    }
};
