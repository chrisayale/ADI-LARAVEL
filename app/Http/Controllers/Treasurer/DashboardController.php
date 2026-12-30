<?php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Concerns\CountsDebt;
use App\Http\Controllers\Controller;
use App\Models\DefaulterTracking;
use App\Models\LoanApplication;
use App\Support\CollectedMoney;

class DashboardController extends Controller
{
    use CountsDebt;

    /** The day of the treasurer: money received, requests to check, who has to pay and who to follow. */
    public function index()
    {
        if (! offers('savings') && ! offers('credit')) {
            return view('partials.group-dashboard');
        }

        $treasurer = auth()->user();
        $mine = fn (...$statuses) => LoanApplication::where('treasurer_id', $treasurer->id)->whereIn('status', $statuses);
        $money = new CollectedMoney($treasurer);
        $today = today()->toDateString();
        $loans = $mine(...LoanApplication::RUNNING)->with(['user', 'repayments' => fn ($repayments) => $repayments->orderBy('installment_number')])->get()
            ->each(function ($loan) {
                $this->withPenalties($loan);
                $loan->owed = (object) $this->owed(collect([$loan]));
            });

        return view('treasurer.dashboard', [
            'treasurer' => $treasurer,
            'today' => $money->between($today, $today),
            'month' => $money->between(today()->startOfMonth()->toDateString(), $today),
            'months' => $money->months(),
            'operations' => $money->latest(8, 'treasurer'),
            'toCheck' => $mine('under_verification')->count(),
            'requests' => $mine('under_verification')->with('user')->orderByRaw('COALESCE(assigned_at, created_at)')->orderBy('id')->limit(5)->get(),
            'due' => $loans->filter(fn ($loan) => $loan->owed->due > 0)->sortBy(fn ($loan) => $loan->owed->next?->toDateString())->values(),
            'running' => $loans->count(),
            'late' => $loans->filter(fn ($loan) => $loan->owed->late_days > 0)->count(),
            'followed' => DefaulterTracking::where('assigned_to', $treasurer->id)->whereIn('status', ['new', 'follow_up_1', 'follow_up_2', 'final_notice'])
                ->with(['user', 'loanApplication'])->orderByRaw('CASE WHEN next_follow_up IS NULL THEN 0 ELSE 1 END')->orderBy('next_follow_up')->get(),
        ]);
    }
}
