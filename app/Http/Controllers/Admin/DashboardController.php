<?php
// app/Http/Controllers/Admin/DashboardController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use App\Support\SqlDate;
use App\Support\TenantContext;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /** Loans on which members still owe money. */
    private const RUNNING = ['disbursed', 'defaulted'];

    /** Installments not fully paid. */
    private const UNPAID = ['pending', 'partial', 'overdue'];

    public function index()
    {
        // All statistics are restricted to the current SACCO (tenant).
        $users = fn (string $role) => TenantContext::scope(User::query())->whereHas('roles', fn ($roles) => $roles->where('name', $role));
        $savings = fn () => TenantContext::scope(SavingsTransaction::query());
        $loans = fn () => TenantContext::scope(LoanApplication::query());
        $installments = fn () => LoanRepayment::whereIn('loan_application_id', $loans()->whereIn('status', self::RUNNING)->select('id'));

        $approved = $savings()->where('status', 'approved')
            ->selectRaw('transaction_type, SUM(amount) as total')->groupBy('transaction_type')->pluck('total', 'transaction_type');
        $loanCounts = $loans()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('admin.dashboard', [
            'totalSavings' => (float) ($approved['deposit'] ?? 0) - (float) ($approved['withdrawal'] ?? 0),
            'outstanding' => (float) $installments()->whereIn('status', self::UNPAID)
                ->sum(DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid')),
            'memberCount' => $users('member')->where('status', 'active')->count(),
            'lateCount' => $this->late($installments())->distinct()->count('loan_application_id'),
            'todo' => $this->todo($loanCounts, $savings()->where('status', 'pending')->count()),
            'setup' => array_keys(array_filter([
                'zone' => ! TenantContext::scope(Zone::query())->exists(),
                'collector' => ! $users('collector')->exists(),
                'treasurer' => ! $users('treasurer')->exists(),
                'member' => ! $users('member')->exists(),
            ])),
            'lateLoans' => $this->lateLoans($loans()),
            'months' => $this->months($savings()),
            'loanCounts' => $loanCounts,
            'recentLoans' => $loans()->with('user')->latest()->take(5)->get(),
            'recentMembers' => $users('member')->latest()->take(5)->get(),
        ]);
    }

    /** Work waiting for the administrator: [key => number], without the empty ones. */
    private function todo($loanCounts, int $pendingSavings): array
    {
        return array_filter([
            'pending' => (int) ($loanCounts['pending'] ?? 0),
            'verified' => (int) ($loanCounts['verified'] ?? 0),
            'approved' => (int) ($loanCounts['approved'] ?? 0),
            'savings' => $pendingSavings,
        ]);
    }

    private function late($repayments)
    {
        return $repayments->whereIn('status', self::UNPAID)->where('due_date', '<', today()->toDateString());
    }

    /** The five loans late for the longest time, with what should already be paid. */
    private function lateLoans($loans)
    {
        return $loans->whereIn('status', self::RUNNING)
            ->whereHas('repayments', fn ($repayments) => $this->late($repayments))
            ->withMin(['repayments as late_since' => fn ($repayments) => $this->late($repayments)], 'due_date')
            ->with(['user', 'repayments' => fn ($repayments) => $this->late($repayments)])
            ->orderBy('late_since')->take(5)->get()
            ->each(function (LoanApplication $loan) {
                $loan->late_days = (int) round(\Carbon\Carbon::parse($loan->late_since)->startOfDay()->diffInDays(today()));
                $loan->late_amount = $loan->collectionSummary()['total'];
            });
    }

    /** Approved deposits and withdrawals of each month of this year, up to now. */
    private function months($savings): array
    {
        $rows = $savings->where('status', 'approved')->whereYear('transaction_date', now()->year)
            ->select(SqlDate::month('transaction_date'), 'transaction_type', DB::raw('SUM(amount) as total'))
            ->groupBy('month', 'transaction_type')->get();
        $total = fn (int $month, string $type) => (float) ($rows->first(fn ($row) => (int) $row->month === $month && $row->transaction_type === $type)?->total ?? 0);

        return array_map(fn (int $month) => [
            'label' => now()->startOfYear()->month($month)->locale(app()->getLocale())->isoFormat('MMM'),
            'deposits' => $total($month, 'deposit'),
            'withdrawals' => $total($month, 'withdrawal'),
        ], range(1, now()->month));
    }
}
