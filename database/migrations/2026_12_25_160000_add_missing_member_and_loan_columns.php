<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Columns that the site already writes or displays, but that were never created.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->date('birth_date')->nullable();
            $table->string('gender', 20)->nullable();
            $table->string('id_document_type', 30)->nullable();
            $table->string('id_document_number', 50)->nullable()->unique();
        });

        Schema::table('loan_applications', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('assigned_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->foreignId('rejected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('rejected_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('loan_applications', function (Blueprint $table) {
            $table->dropConstrainedForeignId('created_by');
            $table->dropConstrainedForeignId('rejected_by');
            $table->dropColumn(['assigned_at', 'rejection_reason', 'rejected_at']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['id_document_number']);
            $table->dropColumn(['birth_date', 'gender', 'id_document_type', 'id_document_number']);
        });
    }
};
