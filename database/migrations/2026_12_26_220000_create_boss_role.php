<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    public function up(): void
    {
        // The owner of a SACCO: reads its daily report, changes nothing
        Role::findOrCreate('boss', 'web');
    }

    public function down(): void
    {
        // Kept: accounts may have it
    }
};
