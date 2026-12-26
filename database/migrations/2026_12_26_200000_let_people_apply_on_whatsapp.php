<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The WhatsApp number a request came from: it is told the decision
        Schema::table('users', fn (Blueprint $table) => $table->string('requested_from', 20)->nullable()->index());
        Schema::table('request_sacos', function (Blueprint $table) {
            $table->string('requested_from', 20)->nullable()->index();
            $table->unsignedInteger('member_count')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['requested_from']);
            $table->dropColumn('requested_from');
        });
        Schema::table('request_sacos', function (Blueprint $table) {
            $table->dropIndex(['requested_from']);
            $table->dropColumn(['requested_from', 'member_count']);
        });
    }
};
