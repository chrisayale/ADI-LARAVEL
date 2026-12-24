<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** The reason typed by the super admin was asked for, but never saved. */
    public function up(): void
    {
        if (!Schema::hasColumn('request_sacos', 'rejection_reason')) {
            Schema::table('request_sacos', function (Blueprint $table) {
                $table->text('rejection_reason')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('request_sacos', function (Blueprint $table) {
            $table->dropColumn('rejection_reason');
        });
    }
};
