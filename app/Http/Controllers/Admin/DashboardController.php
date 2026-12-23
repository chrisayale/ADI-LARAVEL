<?php
// app/Http/Controllers/Admin/DashboardController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\LoanApplication;
use App\Models\SavingsTransaction;
use App\Models\RequestSacco;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function index()
    {
        // All statistics are restricted to the current SACCO (tenant).
        $users = fn () => TenantContext::scope(User::query());
        $savings = fn () => TenantContext::scope(SavingsTransaction::query());
        $loans = fn () => TenantContext::scope(LoanApplication::query());

        // Statistics for admin dashboard
        $totalMembers = $users()->count();
        $activeMembers = $users()->where('status', 'active')->count();

        $totalSavings = $savings()->where('status', 'approved')
            ->where('transaction_type', 'deposit')
            ->sum('amount') -
            $savings()->where('status', 'approved')
                ->where('transaction_type', 'withdrawal')
                ->sum('amount');

        $pendingLoans = $loans()->where('status', 'pending')->count();
        $activeLoans = $loans()->whereIn('status', ['approved', 'disbursed'])->count();

        // Pending SACCO requests count
        $pendingSaccoRequests = RequestSacco::where('status', 'pending')->count();

        $recentMembers = $users()->latest()->take(5)->get();
        $recentLoans = $loans()->with('user')->latest()->take(5)->get();

        // Monthly savings chart data
        $monthlySavings = $savings()->select(
                DB::raw('CAST(strftime(\'%m\', transaction_date) AS INTEGER) as month'),
                DB::raw('CAST(strftime(\'%Y\', transaction_date) AS INTEGER) as year'),
                DB::raw('SUM(CASE WHEN transaction_type = "deposit" THEN amount ELSE 0 END) as deposits'),
                DB::raw('SUM(CASE WHEN transaction_type = "withdrawal" THEN amount ELSE 0 END) as withdrawals')
            )
            ->where('status', 'approved')
            ->whereYear('transaction_date', date('Y'))
            ->groupBy('year', 'month')
            ->orderBy('year', 'asc')
            ->orderBy('month', 'asc')
            ->get();

        return view('admin.dashboard', compact(
            'totalMembers',
            'activeMembers',
            'totalSavings',
            'pendingLoans',
            'activeLoans',
            'pendingSaccoRequests',
            'recentMembers',
            'recentLoans',
            'monthlySavings'
        ));
    }
}