<?php

namespace App\Support;

use Illuminate\Contracts\Database\Query\Expression;
use Illuminate\Support\Facades\DB;

/**
 * Month and year of a date column, for grouping: SQLite (local, tests) and
 * PostgreSQL (production) do not share a function for this.
 */
class SqlDate
{
    /** @param string $column Trusted column name, never user input */
    public static function month(string $column): Expression
    {
        return self::part($column, '%m', 'MONTH');
    }

    /** @param string $column Trusted column name, never user input */
    public static function year(string $column): Expression
    {
        return self::part($column, '%Y', 'YEAR');
    }

    private static function part(string $column, string $sqliteFormat, string $name): Expression
    {
        $value = DB::getDriverName() === 'sqlite'
            ? "strftime('{$sqliteFormat}', {$column})"
            : "EXTRACT({$name} FROM {$column})";

        return DB::raw("CAST({$value} AS INTEGER) as " . strtolower($name));
    }
}
