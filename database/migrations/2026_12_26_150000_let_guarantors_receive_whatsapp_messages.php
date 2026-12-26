<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // A guarantor has no account: the message is then linked to the guarantor instead of a user
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->unsignedBigInteger('user_id')->nullable()->change();
            $table->foreignId('loan_guarantor_id')->nullable()->constrained()->cascadeOnDelete();
        });

        // Numbers that wrote STOP. Members also have users.whatsapp_notifications.
        Schema::create('whatsapp_stops', function (Blueprint $table) {
            $table->string('phone', 20)->primary();
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_stops');
        DB::table('whatsapp_messages')->whereNull('user_id')->delete();
        Schema::table('whatsapp_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('loan_guarantor_id');
            $table->unsignedBigInteger('user_id')->nullable(false)->change();
        });
    }
};
