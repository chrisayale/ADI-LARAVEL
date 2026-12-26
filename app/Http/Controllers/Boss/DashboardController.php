<?php

namespace App\Http\Controllers\Boss;

use App\Http\Controllers\Controller;
use App\Services\DailyActivity;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** The report of the evening, on the site, for any day. Nothing can be changed here. */
class DashboardController extends Controller
{
    public function __invoke(Request $request, DailyActivity $activity)
    {
        $sacco = $request->user()->sacco;
        abort_unless($sacco, 403);
        $date = $request->validate(['date' => 'nullable|date_format:Y-m-d|before_or_equal:today'])['date'] ?? null;
        $day = $date ? CarbonImmutable::createFromFormat('!Y-m-d', $date) : CarbonImmutable::today();

        return view('boss.dashboard', ['sacco' => $sacco, 'report' => $activity->of($sacco, $day), 'day' => $day]);
    }
}
