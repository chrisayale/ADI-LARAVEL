<?php

namespace App\Support;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** An amount added up month by month, for the bar charts. */
class MonthlyTotals
{
    /**
     * The last six months, the empty ones too.
     *
     * @param array<string, array{0: mixed, 1: string, 2?: string}> $series name => [query, date column, amount column]
     * @return Collection<int, array<string, mixed>> the label of the month and one amount per name
     */
    public static function lastSix(array $series): Collection
    {
        $first = today()->startOfMonth()->subMonths(5);
        $totals = collect($series)->map(function (array $of) use ($first) {
            [$query, $date, $amount] = $of + [2 => 'amount'];

            return $query->whereDate($date, '>=', $first->toDateString())->select(SqlDate::year($date), SqlDate::month($date), DB::raw("SUM({$amount}) as total"))
                ->groupBy('year', 'month')->toBase()->get()->mapWithKeys(fn ($row) => ["{$row->year}-{$row->month}" => (float) $row->total]);
        });

        return collect(range(0, 5))->map(function (int $next) use ($first, $totals) {
            $month = $first->copy()->addMonths($next);

            return ['label' => $month->translatedFormat('M Y')] + $totals->map(fn ($months) => $months[$month->format('Y-n')] ?? 0.0)->all();
        });
    }
}
