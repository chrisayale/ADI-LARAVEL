<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class CollectorDashboardController extends Controller
{
    /**
     * Display the collector dashboard.
     */
    public function index()
    {
        $collector = Auth::user();
        $saccoId = $collector->sacco_id;
        $sacco = $collector->sacco;

        // Get collector's assigned zones
        $zoneIds = $collector->zones()->pluck('zones.id')->toArray();

        // Get members in collector's zones
        $membersQuery = User::where('sacco_id', $saccoId)
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'member');
            });

        if (!empty($zoneIds)) {
            $membersQuery->whereIn('zone_id', $zoneIds);
        }

        $memberCount = $membersQuery->count();
        $memberIds = (clone $membersQuery)->pluck('id')->toArray();

        // Today's collections (loan repayments)
        $todayCollections = PaymentTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('payment_type', 'loan_repayment')
            ->where('status', 'completed')
            ->whereDate('created_at', Carbon::today())
            ->sum('amount');

        // This month's collections (loan repayments)
        $monthlyCollections = PaymentTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('payment_type', 'loan_repayment')
            ->where('status', 'completed')
            ->whereMonth('created_at', Carbon::now()->month)
            ->whereYear('created_at', Carbon::now()->year)
            ->sum('amount');

        // Today's savings transactions
        $todayDeposits = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('transaction_type', 'deposit')
            ->where('status', 'completed')
            ->whereDate('transaction_date', Carbon::today())
            ->sum('amount');

        $todayWithdrawals = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('transaction_type', 'withdrawal')
            ->where('status', 'completed')
            ->whereDate('transaction_date', Carbon::today())
            ->sum('amount');

        // This month's savings
        $monthlyDeposits = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('transaction_type', 'deposit')
            ->where('status', 'completed')
            ->whereMonth('transaction_date', Carbon::now()->month)
            ->whereYear('transaction_date', Carbon::now()->year)
            ->sum('amount');

        $monthlyWithdrawals = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('transaction_type', 'withdrawal')
            ->where('status', 'completed')
            ->whereMonth('transaction_date', Carbon::now()->month)
            ->whereYear('transaction_date', Carbon::now()->year)
            ->sum('amount');

        // Recent transactions (last 10)
        $recentLoanCollections = PaymentTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('payment_type', 'loan_repayment')
            ->where('status', 'completed')
            ->with('user')
            ->latest('created_at')
            ->limit(10)
            ->get();

        $recentSavings = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('status', 'completed')
            ->with('member')
            ->latest('transaction_date')
            ->limit(10)
            ->get();

        // Combine and sort recent transactions
        $recentTransactions = $recentLoanCollections->map(function ($t) {
            return [
                'date' => $t->created_at->format('d/m/Y H:i'),
                'type' => 'loan_repayment',
                'member' => $t->user?->name ?? 'N/A',
                'amount' => $t->amount,
                'currency' => $t->sacco?->primary_currency ?? 'CDF',
                'reference' => $t->transaction_number,
            ];
        })->concat($recentSavings->map(function ($t) {
            return [
                'date' => $t->transaction_date->format('d/m/Y H:i'),
                'type' => $t->transaction_type,
                'member' => $t->member?->name ?? 'N/A',
                'amount' => $t->amount,
                'currency' => $t->sacco?->primary_currency ?? 'CDF',
                'reference' => $t->transaction_reference,
            ];
        }))->sortByDesc('date')->take(10)->values();

        // Zone info
        $assignedZones = $collector->zones()->get();
        $zoneNames = $assignedZones->pluck('name')->implode(', ');

        return view('collector.dashboard', compact(
            'collector',
            'sacco',
            'memberCount',
            'todayCollections',
            'monthlyCollections',
            'todayDeposits',
            'todayWithdrawals',
            'monthlyDeposits',
            'monthlyWithdrawals',
            'recentTransactions',
            'zoneNames'
        ));
    }
}