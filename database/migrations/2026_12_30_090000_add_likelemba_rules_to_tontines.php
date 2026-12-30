<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tontines', function (Blueprint $table) {
            $table->unsignedInteger('cycle')->default(1);
            $table->unsignedBigInteger('previous_id')->nullable()->unique();
            $table->string('decided_by', 12)->nullable();
            $table->boolean('receiver_pays')->default(true);
            $table->boolean('needs_project')->default(false);
        });

        Schema::table('tontine_members', function (Blueprint $table) {
            $table->boolean('newcomer')->default(false);
            $table->string('project')->nullable();
            $table->string('project_kind', 10)->nullable();
            $table->string('project_state', 10)->default('planned');
        });
    }

    public function down(): void
    {
        Schema::table('tontine_members', fn (Blueprint $table) => $table->dropColumn(['newcomer', 'project', 'project_kind', 'project_state']));
        Schema::table('tontines', function (Blueprint $table) {
            $table->dropUnique(['previous_id']);
            $table->dropColumn(['cycle', 'previous_id', 'decided_by', 'receiver_pays', 'needs_project']);
        });
    }
};
