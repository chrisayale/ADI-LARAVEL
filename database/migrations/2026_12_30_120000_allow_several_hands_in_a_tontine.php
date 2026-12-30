<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A person may hold several "hands": one line, one contribution and one turn for each. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tontine_members', function (Blueprint $table) {
            $table->index(['tontine_id', 'user_id'], 'tontine_members_person_index');
            $table->dropUnique(['tontine_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::table('tontine_members', function (Blueprint $table) {
            $table->unique(['tontine_id', 'user_id']);
            $table->dropIndex('tontine_members_person_index');
        });
    }
};
