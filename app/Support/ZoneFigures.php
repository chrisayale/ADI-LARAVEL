<?php

namespace App\Support;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** Members, savings, money to repay and late members of each zone of the current SACCO. */
class ZoneFigures
{
    /** @return Collection<int, object{members: int, savings: float, left: float, late: int}> by zone id */
    public static function all(): Collection
    {
        $members = fn () => User::inCurrentSacco()->whereNotNull('users.zone_id')->whereHas('roles', fn ($roles) => $roles->where('name', 'member'));
        $count = fn ($query) => $query->selectRaw('users.zone_id, COUNT(*) as total')->groupBy('users.zone_id')->pluck('total', 'zone_id');

        $counts = $count($members());
        $late = $count($members()->whereHas('loanApplications', fn ($loans) => $loans->late()));
        $savings = SavingsTransaction::where('savings_transactions.status', 'approved')->whereIn('user_id', $members()->select('users.id'))
            ->join('users', 'users.id', '=', 'savings_transactions.user_id')
            ->selectRaw("users.zone_id, SUM(CASE transaction_type WHEN 'deposit' THEN amount WHEN 'withdrawal' THEN -amount ELSE 0 END) as total")
            ->groupBy('users.zone_id')->pluck('total', 'zone_id');
        $left = LoanRepayment::whereIn('loan_repayments.status', ['pending', 'partial'])
            ->whereIn('loan_application_id', LoanApplication::whereIn('status', LoanApplication::RUNNING)->whereIn('user_id', $members()->select('users.id'))->select('id'))
            ->join('loan_applications', 'loan_applications.id', '=', 'loan_repayments.loan_application_id')
            ->join('users', 'users.id', '=', 'loan_applications.user_id')
            ->select('users.zone_id', DB::raw('SUM(COALESCE(adjusted_amount, amount_due) - amount_paid) as total'))
            ->groupBy('users.zone_id')->pluck('total', 'zone_id');

        return $counts->map(fn ($total, $zone) => (object) [
            'members' => (int) $total, 'savings' => (float) ($savings[$zone] ?? 0), 'left' => (float) ($left[$zone] ?? 0), 'late' => (int) ($late[$zone] ?? 0),
        ]);
    }
}
