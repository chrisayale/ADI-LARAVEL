<?php
// app/Http/Controllers/Admin/PaymentController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Services\LoanOverpaymentService;
use App\Services\LoanPenaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class PaymentController extends Controller
{
    use Concerns\FindsMember;

    /** Finds a member and shows what they owe; without a member, who has to pay today. */
    public function collect(Request $request)
    {
        $found = $this->findMember($request);
        $unpaid = fn ($repayments) => $repayments->whereIn('status', ['pending', 'partial', 'overdue'])->orderBy('due_date')->orderBy('installment_number');

        if ($found['member']) {
            // Approved loans may already be repaid; late loans still are
            $loans = LoanApplication::with(['repayments' => $unpaid])->where('user_id', $found['member']->id)
                ->whereIn('status', ['approved', ...LoanApplication::RUNNING])->oldest('id')->get()
                ->each(fn ($loan) => LoanPenaltyService::applyCurrentPenalties($loan))
                ->filter(fn ($loan) => $loan->repayments->isNotEmpty())->values();

            return view('admin.payments.collect', $found + ['loans' => $loans, 'savings' => $found['member']->total_savings]);
        }

        $received = fn () => PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->whereDate('payment_date', today());
        $due = LoanRepayment::whereIn('status', ['pending', 'partial'])->whereDate('due_date', '<=', today())
            ->whereIn('loan_application_id', LoanApplication::whereIn('status', LoanApplication::RUNNING)->select('id'));

        return view('admin.payments.collect', $found + [
            'loans' => collect(), 'savings' => 0,
            'receivedToday' => (float) $received()->sum('amount'), 'paymentsToday' => $received()->count(),
            'expected' => (float) (clone $due)->sum(DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid')),
            'dueCount' => LoanApplication::whereIn('id', (clone $due)->select('loan_application_id'))->count(),
            'dueLoans' => LoanApplication::whereIn('id', (clone $due)->select('loan_application_id'))->with('user.zone')
                ->withSum(['repayments as due_now' => fn ($repayments) => $repayments->whereIn('status', ['pending', 'partial'])->whereDate('due_date', '<=', today())], DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid'))
                ->withLateSince()->withMin(['repayments as first_due' => fn ($repayments) => $repayments->whereIn('status', ['pending', 'partial'])], 'due_date')
                ->orderBy('first_due')->orderBy('id')->limit(10)->get(),
        ]);
    }

    /**
     * Get loan repayment details via AJAX
     */
    public function getLoanRepayments(Request $request)
    {
        $loan = LoanApplication::with(['repayments' => function($query) {
                $query->whereIn('status', ['pending', 'partial', 'overdue'])
                    ->orderBy('due_date');
            }])
            ->find($request->loan_id);

        if (!$loan) {
            return response()->json(['error' => __('msg_loan_not_found')], 404);
        }

        // Today's penalties (display only, nothing is saved)
        LoanPenaltyService::applyCurrentPenalties($loan);

        // Total principal due (excluding penalties)
        $totalPrincipalDue = $loan->repayments->sum('effective_amount_due') - $loan->repayments->sum('amount_paid');

        // Total penalties outstanding
        $totalPenalties = $loan->repayments->sum('penalty_amount');

        $overdueCount = $loan->repayments->filter(function($repayment) {
            return $repayment->due_date < today() && $repayment->status != 'paid';
        })->count();

        return response()->json([
            'loan' => $loan,
            'repayments' => $loan->repayments,
            'total_due' => max(0, $totalPrincipalDue), // Principal only
            'total_penalties' => $totalPenalties,       // Penalties shown separately
            'total_with_penalties' => max(0, $totalPrincipalDue) + $totalPenalties, // Combined for reference
            'overdue_count' => $overdueCount
        ]);
    }

    /**
     * Process payment
     */
    public function process(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', User::inCurrentSaccoRule()],
            'repayment_ids' => 'required|array|min:1',
            'repayment_ids.*' => 'exists:loan_repayments,id',
            'amount' => 'required|numeric|min:0.001',
            'payment_method' => 'required|in:cash,bank_transfer,mobile_money',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Get the repayments being paid
            $repayments = LoanRepayment::whereIn('id', $request->repayment_ids)
                ->orderBy('due_date')
                ->get();

            if ($repayments->isEmpty()) {
                throw new \Exception(__('msg_no_valid_repayments_selected'));
            }

            // Lock the loan: a second payment on it waits here until this one is
            // committed, then reads the updated balances.
            $loan = LoanApplication::whereKey($repayments->first()->loan_application_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Sync penalties for all overdue repayments before processing
            LoanPenaltyService::syncPenaltiesForLoan($loan);

            // Reload repayments to get updated balances and penalty amounts
            $repayments = $loan->repayments()->whereIn('id', $request->repayment_ids)
                ->orderBy('due_date')
                ->get();

            if ($repayments->every(fn ($repayment) => $repayment->status === 'paid')) {
                throw new \Exception(__('msg_these_installments_are_already_paid_no_payment_was'));
            }

            // Any excess is carried over to the other installments of this loan
            [$repayments, $carriedOver] = LoanOverpaymentService::allocate($loan, $request->repayment_ids, (float) $request->amount);

            $remainingAmount = $request->amount;
            $covered = [];

            // Generate receipt number
            $receiptNumber = 'RCT-' . date('Ymd') . '-' . str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT);

            // Create transaction record
            $transaction = PaymentTransaction::create([
                'transaction_number' => 'TXN-' . date('Y') . '-' . str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT),
                'user_id' => $request->user_id,
                'loan_repayment_id' => $repayments->first()->id, // Link to first repayment
                'sacco_id' => $repayments->first()->loanApplication->sacco_id, // Get SACCO from loan
                'amount' => $request->amount,
                'payment_type' => 'loan_repayment',
                'payment_method' => $request->payment_method,
                'reference_number' => $request->reference_number,
                'payment_date' => now(),
                'receipt_number' => $receiptNumber,
                'notes' => trim($request->notes . "\n" . $carriedOver) ?: null,
                'recorded_by' => auth()->id(),
                'status' => 'completed'
            ]);

            // Distribute payment across selected repayments (oldest first)
            // IMPORTANT: Payment goes ONLY to principal/interest (effective_amount_due)
            // Penalty is tracked separately and NOT automatically deducted from payment
            foreach ($repayments as $repayment) {
                if ($remainingAmount <= 0) break;

                // Ensure penalty is calculated for overdue repayments
                if ($repayment->is_overdue && $repayment->penalty_amount == 0) {
                    LoanPenaltyService::applyPenalty($repayment);
                    $repayment->refresh();
                }

                // Principal/interest balance only (EXCLUDING penalty)
                $principalBalance = $repayment->effective_amount_due - $repayment->amount_paid;
                $paymentToApply = min($remainingAmount, $principalBalance);

                if ($paymentToApply > 0) {
                    // Update repayment - payment goes to principal only
                    $repayment->amount_paid += $paymentToApply;
                    $repayment->total_paid += $paymentToApply;

                    // Update status based on PRINCIPAL only (penalty is separate)
                    if ($repayment->amount_paid >= $repayment->effective_amount_due) {
                        $repayment->status = 'paid';
                        $repayment->paid_date = now();
                    } elseif ($repayment->amount_paid > 0) {
                        $repayment->status = 'partial';
                    }

                    $repayment->save();
                    $covered[] = ['number' => $repayment->installment_number, 'due_date' => $repayment->due_date->toDateString(),
                        'amount' => round($paymentToApply, 2), 'settled' => $repayment->status === 'paid'];

                    $remainingAmount -= $paymentToApply;
                }
            }

            $transaction->keepDetails($covered, 0, $loan);

            // Check if loan is fully paid (principal only - penalties are separate)
            $totalPrincipalDue = $loan->repayments->sum('effective_amount_due');
            $totalPrincipalPaid = $loan->repayments->sum('amount_paid');

            if ($totalPrincipalPaid >= $totalPrincipalDue) {
                $loan->status = 'completed';
                $loan->save();
            }

            DB::commit();

            return redirect()->route('admin.payments.receipt', $transaction)
                ->with('success', __('msg_payment_recorded_receipt_no_number', ['number' => $receiptNumber]));

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', __('msg_error_processing_payment_error', ['error' => $e->getMessage()]))
                ->withInput();
        }
    }

    /** The repayments received, by period, method and member. */
    public function history(Request $request)
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        [$from, $to] = $this->dates($request);
        $methods = ['cash', 'mobile_money', 'bank_transfer'];
        $method = in_array($request->query('payment_method'), $methods, true) ? $request->query('payment_method') : 'all';
        $userId = is_string($request->query('user_id')) && ctype_digit($request->query('user_id')) ? $request->query('user_id') : null;

        $payments = fn () => PaymentTransaction::where('payment_type', 'loan_repayment');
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

        return view('admin.payments.history', [
            'transactions' => $chosen->clone()->with(['user', 'loanRepayment.loanApplication', 'recorder'])
                ->orderByDesc('payment_date')->orderByDesc('id')->paginate(20)->withQueryString()->fragment('list'),
            'counts' => $counts, 'methods' => $methods,
            'today' => (float) $payments()->completed()->whereDate('payment_date', today())->sum('amount'),
            'month' => (float) $payments()->completed()->whereDate('payment_date', '>=', today()->startOfMonth())->sum('amount'),
            'sum' => (float) $chosen->clone()->completed()->sum('amount'),
            'search' => $search, 'from' => $from, 'to' => $to, 'method' => $method, 'userId' => $userId,
            'filtered' => $search !== '' || $from || $to || $userId,
        ]);
    }

    /**
     * Print receipt
     */
    public function printReceipt(PaymentTransaction $transaction)
    {
        $transaction->load(['user', 'loanRepayment.loanApplication', 'recorder']);

        return view('receipts.payment', ['transaction' => $transaction, 'back' => route('admin.payments.collect')]);
    }

    /**
     * Get member loan summary
     */
    public function getMemberSummary(User $member)
    {
        $activeLoans = LoanApplication::with(['repayments' => function($query) {
                $query->whereIn('status', ['pending', 'partial', 'overdue']);
            }])
            ->where('user_id', $member->id)
            ->whereIn('status', ['disbursed'])
            ->get();

        $totalDue = 0;
        $overdueAmount = 0;
        $nextPayment = null;

        foreach ($activeLoans as $loan) {
            foreach ($loan->repayments as $repayment) {
                // Use effective_amount_due which includes adjusted amount for Pato Ndogo
                $balance = $repayment->effective_amount_due - $repayment->amount_paid;
                $totalDue += $balance;

                if ($repayment->due_date < today()) {
                    $overdueAmount += $balance;
                }

                if (!$nextPayment || ($repayment->due_date < $nextPayment->due_date && $repayment->status != 'paid')) {
                    $nextPayment = $repayment;
                }
            }
        }

        return response()->json([
            'active_loans_count' => $activeLoans->count(),
            'total_due' => $totalDue,
            'overdue_amount' => $overdueAmount,
            'next_payment' => $nextPayment ? [
                'due_date' => $nextPayment->due_date->format('Y-m-d'),
                'amount' => $nextPayment->effective_amount_due - $nextPayment->amount_paid,
                'installment' => $nextPayment->installment_number
            ] : null
        ]);
    }
}
