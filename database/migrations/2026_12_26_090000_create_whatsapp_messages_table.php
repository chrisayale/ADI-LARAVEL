<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Messages waiting to be sent, then kept as a history. Codes are never written here.
        Schema::create('whatsapp_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('phone', 20);
            $table->text('body');
            $table->string('event_key', 120)->unique(); // the same event is announced once
            $table->string('status', 20)->default('pending'); // pending, sent, no_whatsapp, expired, failed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('available_at');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
            $table->index(['status', 'available_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->boolean('whatsapp_notifications')->default(true); // the member writes STOP to turn them off
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_messages');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('whatsapp_notifications'));
    }
};
