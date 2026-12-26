<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_contacts', function (Blueprint $table) {
            $table->string('phone', 20)->primary();
            $table->timestamp('created_at')->nullable();
        });

        // Those we already know to have written: requests made on WhatsApp, and STOP
        $phones = DB::table('users')->whereNotNull('requested_from')->pluck('requested_from')
            ->merge(DB::table('request_sacos')->whereNotNull('requested_from')->pluck('requested_from'))
            ->merge(DB::table('whatsapp_stops')->pluck('phone'))->unique();
        foreach ($phones as $phone) {
            DB::table('whatsapp_contacts')->insertOrIgnore(['phone' => $phone, 'created_at' => now()]);
        }

        // Written under the old rule: WhatsApp refused them and cut the number off
        DB::table('whatsapp_messages')->where('status', 'pending')->where('event_key', 'like', 'welcome:%')->update(['status' => 'cancelled']);
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_contacts');
    }
};
