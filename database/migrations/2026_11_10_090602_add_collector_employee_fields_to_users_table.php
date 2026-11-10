<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Collector/Employee specific fields
            $table->string('employee_id')->unique()->nullable()->after('membership_number');
            $table->string('branch')->nullable()->after('employee_id');
            $table->date('employment_date')->nullable()->after('branch');
            $table->string('position')->nullable()->after('employment_date');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['employee_id', 'branch', 'employment_date', 'position']);
        });
    }
};
