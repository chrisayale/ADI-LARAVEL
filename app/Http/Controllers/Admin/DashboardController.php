<?php
// app/Http/Controllers/Admin/DashboardController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use App\Support\CollectedMoney;
use App\Support\MonthlyTotals;
use App\Support\TenantContext;
use App\Support\ZoneFigures;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Everything the administrator of a SACCO needs to see in the morning. All figures are those of the current SACCO. */
class DashboardController extends Controller
{
    /** Installments not fully paid. */
    private const UNPAID = ['pending', 'partial', 'overdue'];

    /** Loans given to the members, repaid or not. */
    private const GIVEN = [...LoanApplication::RUNNING, 'completed'];

    /** What an installment asks for, and the day a loan was given (older loans may have no date of payment). */
    private const PLANNED = 'COALESCE(adjusted_amount, amount_due)';
    private const GIVEN_ON = 'COALESCE(disbursed_at, approved_at, created_at)';

    public function index()
    {
        if (! offers('savings') && ! offers('credit')) {
            return view('partials.group-dashboard');
        }

        $savings = fn () => TenantContext::scope(SavingsTransaction::query());
        $loans = fn () => TenantContext::scope(LoanApplication::query());

        $approved = $savings()->where('status', 'approved')
            ->selectRaw('transaction_type, SUM(amount) as total')->groupBy('transaction_type')->pluck('total', 'transaction_type');
        $steps = $loans()->selectRaw('status, COUNT(*) as total, SUM(COALESCE(amount_approved, amount_applied)) as amount')->groupBy('status')->toBase()->get()->keyBy('status');
        $debts = $this->debts();
        $late = $debts->filter(fn ($debt) => $debt->days > 0);

        return view('admin.dashboard', [
            'totalSavings' => (float) ($approved['deposit'] ?? 0) - (float) ($approved['withdrawal'] ?? 0),
            'outstanding' => (float) $debts->sum('left'),
            'memberCount' => $this->people('member')->where('status', 'active')->count(),
            'newMembers' => $this->people('member')->where('created_at', '>=', today()->startOfMonth())->count(),
            'running' => (int) $steps->only(LoanApplication::RUNNING)->sum('total'),
            'lateCount' => $late->count(),
            'lateLeft' => (float) $late->sum('left'),
            'ages' => $this->ages($late),
            'todo' => array_filter([
                'pending' => (int) ($steps['pending']->total ?? 0),
                'verified' => (int) ($steps['verified']->total ?? 0),
                'approved' => (int) ($steps['approved']->total ?? 0),
                'savings' => $savings()->where('status', 'pending')->count(),
                'follow' => $loans()->late()->whereDoesntHave('defaulterTracking', fn ($cases) => $cases->where('status', '!=', 'new'))->count(),
                'accounts' => TenantContext::scope(User::query())->where('status', 'pending')->count(),
                'cards' => $this->cards('to_print'),
                'cards_soon' => $this->cards('soon'),
                'cards_expired' => $this->cards('expired'),
            ]),
            'setup' => array_keys(array_filter([
                'zone' => ! TenantContext::scope(Zone::query())->exists(),
                'collector' => ! $this->people('collector')->exists(),
                'treasurer' => ! $this->people('treasurer')->exists(),
                'member' => ! $this->people('member')->exists(),
            ])),
            'week' => $this->week(),
            'month' => $this->monthOfInstallments(),
            'flows' => $this->money(),
            'team' => $this->team(),
            'steps' => $steps,
            'lateLoans' => $this->lateLoans($loans()),
            'months' => MonthlyTotals::last(12, [
                'deposits' => [$savings()->where('status', 'approved')->where('transaction_type', 'deposit'), 'transaction_date'],
                'withdrawals' => [$savings()->where('status', 'approved')->where('transaction_type', 'withdrawal'), 'transaction_date'],
                'lent' => [$loans()->whereIn('status', self::GIVEN), self::GIVEN_ON, 'COALESCE(amount_approved, amount_applied)'],
                'repaid' => [PaymentTransaction::completed()->where('payment_type', 'loan_repayment'), 'payment_date'],
            ]),
            'zones' => $this->zones(),
            'accounts' => $this->accounts(),
            'operations' => (new CollectedMoney())->latest(8),
            'recentLoans' => $loans()->with('user')->latest()->orderByDesc('id')->take(5)->get(),
            'recentMembers' => $this->people('member')->with('zone')->latest()->orderByDesc('id')->take(5)->get(),
        ]);
    }

    private function people(string $role)
    {
        return TenantContext::scope(User::query())->whereHas('roles', fn ($roles) => $roles->where('name', $role));
    }

    /** Active members whose card is in this state. */
    private function cards(string $state): int
    {
        return $this->people('member')->where('status', 'active')->whereHas('card', fn ($cards) => $cards->inState($state, auth()->user()->sacco?->cardSettings()['warn'] ?? 30))->count();
    }

    private function installments(array $statuses)
    {
        return LoanRepayment::whereIn('loan_application_id', TenantContext::scope(LoanApplication::query())->whereIn('status', $statuses)->select('id'));
    }

    /** What each running loan still owes, without penalties, and for how many days it has been late. */
    private function debts(): Collection
    {
        $today = today()->toDateString();

        return $this->installments(LoanApplication::RUNNING)->whereIn('status', self::UNPAID)
            ->selectRaw('loan_application_id, SUM(' . self::PLANNED . ' - amount_paid) as owed, MIN(due_date) as oldest')
            ->groupBy('loan_application_id')->toBase()->get()
            ->map(fn ($row) => (object) ['left' => (float) $row->owed, 'days' => substr($row->oldest, 0, 10) < $today ? (int) round(\Carbon\Carbon::parse($row->oldest)->startOfDay()->diffInDays(today())) : 0]);
    }

    /** Late loans by age: [key => loans and money left to repay]. */
    private function ages(Collection $late): array
    {
        return collect(['week' => [1, 7], 'month' => [8, 30], 'more' => [31, PHP_INT_MAX]])->map(function (array $days) use ($late) {
            $some = $late->whereBetween('days', $days);

            return (object) ['loans' => $some->count(), 'left' => (float) $some->sum('left')];
        })->all();
    }

    /** What the members must pay today and in the next six days, day by day. */
    private function week(): Collection
    {
        return $this->installments(LoanApplication::RUNNING)->whereIn('status', self::UNPAID)
            ->where('due_date', '>=', today()->toDateString())->where('due_date', '<', today()->addDays(7)->toDateString())
            ->selectRaw('due_date, COUNT(*) as installments, SUM(' . self::PLANNED . ' - amount_paid) as owed')->groupBy('due_date')->orderBy('due_date')->toBase()->get()
            ->map(fn ($row) => (object) ['day' => \Carbon\Carbon::parse($row->due_date), 'installments' => (int) $row->installments, 'left' => (float) $row->owed]);
    }

    /** The installments of this month up to today: what was asked and what has been paid on them. */
    private function monthOfInstallments(): object
    {
        $row = $this->installments(self::GIVEN)->where('due_date', '>=', today()->startOfMonth()->toDateString())->where('due_date', '<', today()->addDay()->toDateString())
            ->selectRaw('COALESCE(SUM(' . self::PLANNED . '), 0) as asked, COALESCE(SUM(amount_paid), 0) as paid')->toBase()->first();
        $asked = (float) $row->asked;

        return (object) ['asked' => $asked, 'paid' => (float) $row->paid, 'part' => $asked > 0 ? min(100, (int) floor($row->paid / $asked * 100)) : 0];
    }

    /** What came in and what went out: today, this month and last month. */
    private function money(): array
    {
        $all = new CollectedMoney();
        $between = function ($from, $to) use ($all) {
            $sums = $all->between($from->toDateString(), $to->toDateString());
            $lent = (float) TenantContext::scope(LoanApplication::query())->whereIn('status', self::GIVEN)
                ->whereBetween(DB::raw(self::GIVEN_ON), [$from->copy()->startOfDay(), $to->copy()->endOfDay()])->sum(DB::raw('COALESCE(amount_approved, amount_applied)'));

            return ['lent' => $lent, 'net' => $sums['net'] - $lent] + $sums;
        };
        $first = today()->startOfMonth();

        return ['today' => $between(today(), today()), 'month' => $between($first, today()), 'before' => $between($first->copy()->subMonth(), $first->copy()->subDay())];
    }

    /** Who received money from the members this month, the most first. */
    private function team(): Collection
    {
        $by = fn ($query, string $date, $from) => $query->whereDate($date, '>=', $from->toDateString())->selectRaw('recorded_by, SUM(amount) as total')->groupBy('recorded_by')->pluck('total', 'recorded_by');
        $received = function ($from) use ($by) {
            $repaid = $by(PaymentTransaction::completed()->whereIn('payment_type', ['loan_repayment', ...PaymentTransaction::FEES]), 'payment_date', $from);
            $saved = $by(SavingsTransaction::where('status', 'approved')->where('transaction_type', 'deposit'), 'transaction_date', $from);

            return $repaid->keys()->concat($saved->keys())->unique()->mapWithKeys(fn ($id) => [$id => (float) ($repaid[$id] ?? 0) + (float) ($saved[$id] ?? 0)]);
        };
        $today = $received(today());
        $month = $received(today()->startOfMonth())->sortDesc()->take(6);
        $people = User::withTrashed()->with('roles')->findMany($month->keys())->keyBy('id');

        return $month->map(fn ($total, $id) => (object) ['person' => $people[$id] ?? null, 'month' => $total, 'today' => $today[$id] ?? 0.0])->values();
    }

    /** The five loans late for the longest time, with what should already be paid. */
    private function lateLoans($loans): Collection
    {
        return $loans->late()->withLateSince()
            ->with(['user', 'defaulterTracking', 'repayments' => fn ($repayments) => $repayments->overdue()])
            ->orderBy('late_since')->take(5)->get()
            ->each(function (LoanApplication $loan) {
                $loan->late_amount = $loan->collectionSummary()['total'];
            });
    }

    /** The active zones with their figures: first those with the most money to repay, then the largest. */
    private function zones(): Collection
    {
        $figures = ZoneFigures::all();

        return TenantContext::scope(Zone::query())->where('is_active', true)->with('collectors')->orderBy('name')->get()
            ->each(fn ($zone) => $zone->figures = $figures[$zone->id] ?? (object) ['members' => 0, 'savings' => 0.0, 'left' => 0.0, 'late' => 0])
            ->sortByDesc(fn ($zone) => [$zone->figures->left, $zone->figures->savings, $zone->figures->members])->values();
    }

    /** How many members have what they need to be reached, to sign in and to be visited. */
    private function accounts(): array
    {
        $members = fn () => $this->people('member');

        return [
            'all' => $members()->count(),
            'zone' => $members()->whereNotNull('zone_id')->count(),
            'phone' => $members()->whereNotNull('phone_number')->where('phone_number', '!=', '')->count(),
            'pin' => $members()->whereNotNull('pin_code')->count(),
        ];
    }
}
