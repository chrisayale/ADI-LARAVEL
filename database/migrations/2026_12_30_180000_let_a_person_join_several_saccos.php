<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A person may belong to several SACCOs, with one account in each: an identity document is unique within a SACCO only. */
return new class extends Migration
{
    private const COLUMNS = ['national_id', 'id_document_number'];

    public function up(): void
    {
        foreach (self::COLUMNS as $column) {
            $this->drop([$column]);
            Schema::table('users', fn (Blueprint $table) => $table->unique(['sacco_id', $column], "users_sacco_{$column}_unique"));
        }
    }

    /** Refused by the database once someone has joined a second SACCO: nothing is lost then. */
    public function down(): void
    {
        foreach (self::COLUMNS as $column) {
            Schema::table('users', fn (Blueprint $table) => $table->unique($column, "users_{$column}_unique"));
            $this->drop(['sacco_id', $column]);
        }
    }

    /** By its columns: its name is not the same in every database. */
    private function drop(array $columns): void
    {
        foreach (Schema::getIndexes('users') as $index) {
            if ($index['unique'] && $index['columns'] === $columns) {
                Schema::table('users', fn (Blueprint $table) => $table->dropUnique($index['name']));
            }
        }
    }
};
