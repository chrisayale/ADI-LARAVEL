<?php

namespace App\Http\Controllers\Admin\Concerns;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Services\LoanPenaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Payments and savings, for the whole SACCO or for one treasurer. Needs FindsMember. */
trait ListsMoney
{
    /** @param ?int $treasurer only the loans entrusted to this person */
    private function paymentPage(Request $request, ?int $treasurer = null): array
    {
        $found = $this->findMember($request);
        $entrusted = fn () => LoanApplication::when($treasurer, fn ($query) => $query->where('treasurer_id', $treasurer));
        $unpaid = fn ($repayments) => $repayments->whereIn('status', ['pending', 'partial', 'overdue'])->orderBy('due_date')->orderBy('installment_number');

        if ($found['member']) {
            // Approved loans may already be repaid; late loans still are
            $loans = $entrusted()->with(['repayments' => $unpaid])->where('user_id', $found['member']->id)
                ->whereIn('status', ['approved', ...LoanApplication::RUNNING])->oldest('id')->get()
                ->each(fn ($loan) => LoanPenaltyService::applyCurrentPenalties($loan))
                ->filter(fn ($loan) => $loan->repayments->isNotEmpty())->values();

            return $found + ['loans' => $loans, 'savings' => $found['member']->total_savings];
        }

        $received = fn () => PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->when($treasurer, fn ($query) => $query->where('recorded_by', $treasurer))->whereDate('payment_date', today());
        $due = LoanRepayment::whereIn('status', ['pending', 'partial'])->whereDate('due_date', '<=', today())
            ->whereIn('loan_application_id', $entrusted()->whereIn('status', LoanApplication::RUNNING)->select('id'));

        return $found + [
            'loans' => collect(), 'savings' => 0,
            'receivedToday' => (float) $received()->sum('amount'), 'paymentsToday' => $received()->count(),
            'expected' => (float) (clone $due)->sum(DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid')),
            'dueCount' => LoanApplication::whereIn('id', (clone $due)->select('loan_application_id'))->count(),
            'dueLoans' => LoanApplication::whereIn('id', (clone $due)->select('loan_application_id'))->with('user.zone')
                ->withSum(['repayments as due_now' => fn ($repayments) => $repayments->whereIn('status', ['pending', 'partial'])->whereDate('due_date', '<=', today())], DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid'))
                ->withLateSince()->withMin(['repayments as first_due' => fn ($repayments) => $repayments->whereIn('status', ['pending', 'partial'])], 'due_date')
                ->orderBy('first_due')->orderBy('id')->limit(10)->get(),
        ];
    }

    /** @param ?int $by only what this person recorded */
    private function paymentHistory(Request $request, ?int $by = null): array
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        [$from, $to] = $this->dates($request);
        $methods = ['cash', 'mobile_money', 'bank_transfer'];
        $method = in_array($request->query('payment_method'), $methods, true) ? $request->query('payment_method') : 'all';
        $userId = is_string($request->query('user_id')) && ctype_digit($request->query('user_id')) ? $request->query('user_id') : null;

        $payments = fn () => PaymentTransaction::where('payment_type', 'loan_repayment')->when($by, fn ($query) => $query->where('recorded_by', $by));
        $matching = $payments()
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('user', fn ($users) => $users->matching($search))
                ->orWhereRaw('LOWER(receipt_number) LIKE ?', ['%' . mb_strtolower($search) . '%'])
                ->orWhereRaw('LOWER(reference_number) LIKE ?', ['%' . mb_strtolower($search) . '%'])))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when($from, fn ($query) => $query->whereDate('payment_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('payment_date', '<=', $to));
        $chosen = $matching->clone()->when($method !== 'all', fn ($query) => $query->where('payment_method', $method));
        $counts = $matching->clone()->selectRaw('payment_method, COUNT(*) as total')->groupBy('payment_method')->pluck('total', 'payment_method')->map(fn ($total) => (int) $total);

        return [
            'transactions' => $chosen->clone()->with(['user', 'loanRepayment.loanApplication', 'recorder'])
                ->orderByDesc('payment_date')->orderByDesc('id')->paginate(20)->withQueryString()->fragment('list'),
            'counts' => $counts, 'methods' => $methods,
            'today' => (float) $payments()->completed()->whereDate('payment_date', today())->sum('amount'),
            'month' => (float) $payments()->completed()->whereDate('payment_date', '>=', today()->startOfMonth())->sum('amount'),
            'sum' => (float) $chosen->clone()->completed()->sum('amount'),
            'search' => $search, 'from' => $from, 'to' => $to, 'method' => $method, 'userId' => $userId,
            'filtered' => $search !== '' || $from || $to || $userId,
        ];
    }

    /** One list for the three pages: $kind is "all", "deposit" or "withdrawal". $by: only what this person recorded. */
    private function savingsList(Request $request, string $kind, ?int $by = null): array
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $statuses = ['approved', 'pending', 'rejected'];
        $status = in_array($request->query('status'), $statuses, true) ? $request->query('status') : 'all';
        $type = $kind === 'all' && in_array($request->query('type'), ['deposit', 'withdrawal'], true) ? $request->query('type') : '';
        [$from, $to] = $this->dates($request);

        $kept = fn () => SavingsTransaction::when($by, fn ($query) => $query->where('recorded_by', $by));
        $all = fn () => $kept()->when($kind !== 'all', fn ($query) => $query->where('transaction_type', $kind));
        $matching = $all()
            ->when($type, fn ($query) => $query->where('transaction_type', $type))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('user', fn ($users) => $users->matching($search))
                ->orWhereRaw('LOWER(transaction_number) LIKE ?', ['%' . mb_strtolower($search) . '%'])
                ->orWhereRaw('LOWER(receipt_number) LIKE ?', ['%' . mb_strtolower($search) . '%'])))
            ->when($from, fn ($query) => $query->whereDate('transaction_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('transaction_date', '<=', $to));
        $sum = fn (string $type, ?string $since = null) => (float) $kept()->where('status', 'approved')->where('transaction_type', $type)
            ->when($since, fn ($query) => $query->whereDate('transaction_date', '>=', $since))->sum('amount');

        return [
            'transactions' => $matching->clone()->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->with(['user', 'recorder'])->orderByDesc('transaction_date')->orderByDesc('id')->paginate(20)->withQueryString()->fragment('list'),
            'counts' => $matching->clone()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total),
            'figures' => $kind === 'all'
                ? ['sv_balance' => $sum('deposit') - $sum('withdrawal'), 'ad_deposits' => $sum('deposit'), 'ad_withdrawals' => $sum('withdrawal')]
                : ['sv_total' => $sum($kind), 'sv_month' => $sum($kind, today()->startOfMonth()->toDateString()), 'sv_today' => $sum($kind, today()->toDateString())],
            'waiting' => $all()->where('status', 'pending')->count(),
            'kind' => $kind, 'statuses' => $statuses, 'search' => $search, 'status' => $status, 'type' => $type, 'from' => $from, 'to' => $to,
            'filtered' => $search !== '' || $type || $from || $to,
        ];
    }

    /** The member chosen for a deposit or a withdrawal, with the current balance. */
    private function savingForm(Request $request): array
    {
        $found = $this->findMember($request, true);
        $transactions = fn () => SavingsTransaction::where('user_id', $found['member']->id);

        return $found + ($found['member'] ? [
            'balance' => (float) $found['member']->total_savings,
            'waiting' => $transactions()->where('status', 'pending')->count(),
            'recent' => $transactions()->with('recorder')->orderByDesc('transaction_date')->orderByDesc('id')->limit(6)->get(),
        ] : []);
    }

    /** One operation, the balance around it, and the others of the same member. */
    private function savingRecord(SavingsTransaction $saving): array
    {
        $saving->load(['user.zone', 'recorder']);
        $change = ($saving->transaction_type === 'deposit' ? 1 : -1) * $saving->amount;
        // Until it is approved, the balance is the one of today
        $before = $saving->status === 'approved' ? $saving->balance_after - $change : (float) $saving->user?->total_savings;

        return [
            'saving' => $saving, 'before' => $before, 'after' => $before + $change,
            'recent' => SavingsTransaction::where('user_id', $saving->user_id)->whereKeyNot($saving->id)->with('recorder')->orderByDesc('transaction_date')->orderByDesc('id')->limit(6)->get(),
        ];
    }
}
