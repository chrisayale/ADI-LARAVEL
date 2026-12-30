<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // AVEC: a group saves with shares during a cycle, lends the money, then shares everything out
        Schema::create('avec_cycles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sacco_id')->constrained('sacos')->cascadeOnDelete();
            $table->foreignId('previous_cycle_id')->nullable()->unique()->constrained('avec_cycles')->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('number')->default(1);
            $table->string('currency', 3);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->unsignedTinyInteger('meeting_days')->default(7);
            $table->decimal('share_price', 15, 2);
            $table->unsignedTinyInteger('max_shares')->default(5);
            $table->decimal('social_contribution', 15, 2)->default(0);
            $table->unsignedTinyInteger('loan_multiple')->default(3);
            $table->unsignedTinyInteger('max_loan_months')->default(3);
            $table->unsignedTinyInteger('first_loan_meeting')->default(4);
            $table->decimal('monthly_fee', 5, 2)->default(0);
            $table->decimal('late_fee', 5, 2)->default(0);
            $table->json('rules')->nullable();
            $table->string('status', 10)->default('open');
            $table->decimal('share_value', 15, 3)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['sacco_id', 'status']);
        });

        Schema::create('avec_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('avec_cycle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('number');
            $table->string('role', 20)->nullable();
            $table->date('left_on')->nullable();
            $table->timestamps();
            $table->unique(['avec_cycle_id', 'user_id']);
            $table->unique(['avec_cycle_id', 'number']);
        });

        Schema::create('avec_meetings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('avec_cycle_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('number');
            $table->date('held_on');
            $table->json('attendance')->nullable();
            $table->decimal('credit_balance', 15, 2)->nullable();
            $table->decimal('social_balance', 15, 2)->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['avec_cycle_id', 'number']);
        });

        Schema::create('avec_loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('avec_cycle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('avec_member_id')->constrained()->cascadeOnDelete();
            $table->foreignId('avec_meeting_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 15, 2);
            $table->decimal('fee', 15, 2)->default(0);
            $table->decimal('late_fees', 15, 2)->default(0);
            $table->unsignedInteger('late_periods')->default(0);
            $table->decimal('rebate', 15, 2)->default(0);
            $table->unsignedTinyInteger('months');
            $table->string('purpose')->nullable();
            $table->date('lent_on');
            $table->date('due_on');
            $table->date('closed_on')->nullable();
            $table->decimal('lost', 15, 2)->default(0);
            $table->timestamps();
        });

        // Every movement of money or shares: the balances are always the sum of these lines
        Schema::create('avec_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('avec_cycle_id')->constrained()->cascadeOnDelete();
            $table->foreignId('avec_meeting_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('avec_member_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('avec_loan_id')->nullable()->constrained()->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('fund', 10);
            $table->decimal('amount', 15, 2);
            $table->integer('shares')->default(0);
            $table->string('note')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['avec_cycle_id', 'fund']);
            $table->index(['avec_member_id', 'type']);
        });

        // Tontine: everyone pays the same amount each round, and each round one member receives the pot
        Schema::create('tontines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sacco_id')->constrained('sacos')->cascadeOnDelete();
            $table->string('name');
            $table->string('currency', 3);
            $table->decimal('amount', 15, 2);
            $table->decimal('late_fine', 15, 2)->default(0);
            $table->string('frequency', 10);
            $table->date('starts_on');
            $table->string('status', 10)->default('draft');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['sacco_id', 'status']);
        });

        Schema::create('tontine_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tontine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->unsignedInteger('position');
            $table->timestamps();
            $table->unique(['tontine_id', 'user_id']);
            $table->index(['tontine_id', 'position']);
        });

        Schema::create('tontine_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tontine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tontine_member_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('round');
            $table->string('type', 12);
            $table->decimal('amount', 15, 2);
            $table->date('paid_on');
            $table->foreignId('recorded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['tontine_id', 'round', 'type']);
        });
    }

    public function down(): void
    {
        foreach (['tontine_entries', 'tontine_members', 'tontines', 'avec_entries', 'avec_loans', 'avec_meetings', 'avec_members', 'avec_cycles'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
