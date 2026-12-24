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
        // These columns were already added by 2026_02_15_205442, but a later migration
        // rebuilds the table without them on SQLite. Only add the missing ones.
        $missing = array_filter(
            ['employee_id', 'branch', 'employment_date', 'position'],
            fn ($column) => !Schema::hasColumn('users', $column)
        );

        Schema::table('users', function (Blueprint $table) use ($missing) {
            foreach ($missing as $column) {
                match ($column) {
                    'employee_id' => $table->string($column)->unique()->nullable(),
                    'employment_date' => $table->date($column)->nullable(),
                    default => $table->string($column)->nullable(),
                };
            }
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
