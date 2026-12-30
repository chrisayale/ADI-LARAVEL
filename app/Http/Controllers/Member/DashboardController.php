<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Concerns\CountsDebt;
use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\PaymentTransaction;
use App\Support\MonthlyTotals;

class DashboardController extends Controller
{
    use CountsDebt;

    /** What the member has saved, what is left to pay and when, and the last movements. */
    public function index()
    {
        if (! offers('savings') && ! offers('credit')) {
            return view('partials.group-dashboard');
        }

        $member = auth()->user()->load(['sacco', 'zone.collectors' => fn ($collectors) => $collectors->where('users.status', 'active')->orderBy('users.name')]);
        $loans = $member->loanApplications()->collectable(LoanApplication::RUNNING)
            ->with(['repayments' => fn ($repayments) => $repayments->orderBy('installment_number')])->oldest('id')->get()
            ->each(fn ($loan) => $this->withPenalties($loan));
        $unpaid = $loans->flatMap->repayments->filter(fn ($repayment) => $repayment->collectable_amount > 0)->sortBy('due_date')->values();
        $savings = fn (string $type) => $member->savingsTransactions()->where('transaction_type', $type)->where('status', 'approved');

        return view('member.dashboard', [
            'member' => $member,
            'balance' => (float) $member->total_savings,
            'waiting' => (float) $member->savingsTransactions()->where('transaction_type', 'deposit')->where('status', 'pending')->sum('amount'),
            'loans' => $loans->each(fn ($loan) => $loan->owed = (object) $this->owed(collect([$loan]))),
            'owed' => $this->owed($loans),
            'lateRepayments' => $unpaid->filter(fn ($repayment) => $repayment->due_date < today())->values(),
            'upcomingRepayments' => $unpaid->filter(fn ($repayment) => $repayment->due_date >= today())->take(5)->values(),
            'requests' => $member->loanApplications()->whereIn('status', ['pending', 'under_verification', 'verified', 'approved'])->latest('id')->get(),
            'months' => MonthlyTotals::lastSix(['deposits' => [$savings('deposit'), 'transaction_date'], 'withdrawals' => [$savings('withdrawal'), 'transaction_date']]),
            'movements' => $this->movements($member),
        ]);
    }

    /** The last savings operations and loan payments, together. */
    private function movements($member)
    {
        $saved = $member->savingsTransactions()->latest('transaction_date')->latest('id')->limit(6)->get()
            ->map(fn ($row) => (object) ['date' => $row->transaction_date, 'at' => $row->created_at, 'kind' => $row->transaction_type, 'out' => $row->transaction_type === 'withdrawal', 'amount' => $row->amount, 'status' => $row->status, 'number' => $row->transaction_number]);
        $paid = PaymentTransaction::completed()->where('user_id', $member->id)->where('payment_type', 'loan_repayment')->latest('payment_date')->latest('id')->limit(6)->get()
            ->map(fn ($row) => (object) ['date' => $row->payment_date, 'at' => $row->created_at, 'kind' => 'pn_repayment', 'out' => false, 'amount' => $row->amount, 'status' => 'approved', 'number' => $row->receipt_number]);

        return $saved->concat($paid)->sortByDesc(fn ($row) => [$row->date?->toDateString(), $row->at?->timestamp])->take(6)->values();
    }
}
