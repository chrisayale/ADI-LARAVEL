<?php
// app/Http/Controllers/Treasurer/RepaymentController.php

namespace App\Http\Controllers\Treasurer;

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
use Illuminate\Support\Facades\Log;

class RepaymentController extends Controller
{
    /**
     * Display all repayments recorded by this treasurer
     */
    public function index(Request $request)
    {
        $treasurerId = auth()->id();

        $query = PaymentTransaction::with(['user', 'loanRepayment.loanApplication'])
            ->where('recorded_by', $treasurerId)
            ->where('payment_type', 'loan_repayment');

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('payment_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('payment_date', '<=', $request->date_to);
        }

        // Filter by member
        if ($request->has('user_id') && $request->user_id) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by payment method
        if ($request->has('payment_method') && $request->payment_method) {
            $query->where('payment_method', $request->payment_method);
        }

        $transactions = $query->orderBy('payment_date', 'desc')
            ->paginate(15)
            ->withQueryString();

        // Summary stats
        $totalCollected = PaymentTransaction::where('recorded_by', $treasurerId)
            ->where('payment_type', 'loan_repayment')
            ->whereDate('payment_date', today())
            ->sum('amount');

        $todayCount = PaymentTransaction::where('recorded_by', $treasurerId)
            ->where('payment_type', 'loan_repayment')
            ->whereDate('payment_date', today())
            ->count();

        $members = User::inCurrentSacco()->role('member')->orderBy('name')->get(['id', 'name', 'membership_number']);

        return view('treasurer.repayments.index', compact('transactions', 'totalCollected', 'todayCount', 'members'));
    }

    /**
     * Show payment collection form
     */
    public function collect(Request $request)
    {
        $search = $request->get('search');
        $loan = null;
        $member = null;

        if ($search) {
            // Search by membership number, phone_number, or name
            $member = User::inCurrentSacco()->role('member')
                ->where(function($query) use ($search) {
                    $query->where('membership_number', $search)
                        ->orWhere('phone_number', $search)
                        ->orWhere('name', 'LIKE', "%{$search}%");
                })
                ->first();

            if ($member) {
                // Get active loans for this member assigned to this treasurer
                $loans = LoanApplication::with(['repayments' => function($query) {
                        $query->whereIn('status', ['pending', 'partial', 'overdue'])
                            ->orderBy('due_date');
                    }])
                    ->where('user_id', $member->id)
                    ->where('treasurer_id', auth()->id()) // Only loans assigned to this treasurer
                    ->whereIn('status', ['disbursed', 'approved'])
                    ->get();

                // Today's penalties (display only, nothing is saved)
                $loans->each(fn ($loan) => LoanPenaltyService::applyCurrentPenalties($loan));

                return view('treasurer.repayments.collect', compact('member', 'loans', 'search'));
            }
        }

        return view('treasurer.repayments.collect', compact('search'));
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
            ->where('treasurer_id', auth()->id()) // Ensure loan is assigned to this treasurer
            ->find($request->loan_id);

        if (!$loan) {
            return response()->json(['error' => __('msg_loan_not_found_or_not_assigned_to_you')], 404);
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
            'loan_id' => 'required|exists:loan_applications,id',
            'repayment_ids' => 'required|array|min:1',
            'repayment_ids.*' => 'exists:loan_repayments,id',
            'amount' => 'required|numeric|min:0.001',
            'payment_method' => 'required|in:cash,bank_transfer,mobile_money',
            'reference_number' => 'nullable|string|max:100',
            'notes' => 'nullable|string|max:500',
            'adjusted_amounts' => 'nullable|array',
            'adjusted_amounts.*' => 'nullable|numeric|min:0',
            'penalty_amount' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Verify the loan is assigned to this treasurer, and lock it: a second
            // payment on it waits here until this one is committed, then reads the
            // updated balances.
            $loan = LoanApplication::where('id', $request->loan_id)
                ->where('treasurer_id', auth()->id())
                ->lockForUpdate()
                ->firstOrFail();

            // Get the repayments being paid
            $repayments = LoanRepayment::whereIn('id', $request->repayment_ids)
                ->where('loan_application_id', $loan->id)
                ->orderBy('due_date')
                ->get();

            if ($repayments->isEmpty()) {
                throw new \Exception(__('msg_no_valid_repayments_selected'));
            }

            if ($repayments->every(fn ($repayment) => $repayment->status === 'paid')) {
                throw new \Exception(__('msg_these_installments_are_already_paid_no_payment_was'));
            }

            // Process adjusted amounts if provided
            $adjustedAmounts = $request->input('adjusted_amounts', []);
            foreach ($repayments as $repayment) {
                if (isset($adjustedAmounts[$repayment->id]) && $repayment->status !== 'paid') {
                    $adjusted = round((float) $adjustedAmounts[$repayment->id], 2);
                    $theoretical = (float)$repayment->amount_due;

                    if ($adjusted == $repayment->effective_amount_due) {
                        continue;
                    }

                    // A treasurer may raise an installment, or undo a raise, but not reduce the debt
                    if ($adjusted < $repayment->minimum_adjusted_amount || $adjusted <= $repayment->amount_paid) {
                        throw new \DomainException(__('installment_below_minimum', [
                            'number' => $repayment->installment_number,
                            'minimum' => number_format(max($repayment->minimum_adjusted_amount, $repayment->amount_paid), 2),
                        ]));
                    }

                    if ($adjusted != $theoretical) {
                        $repayment->adjusted_amount = $adjusted;
                        $difference = $adjusted - $theoretical;
                        $repayment->difference_amount = $difference;
                        $repayment->difference_type = $difference > 0 ? 'surplus' : ($difference < 0 ? 'shortfall' : 'none');
                    } else {
                        $repayment->adjusted_amount = null;
                        $repayment->difference_amount = 0;
                        $repayment->difference_type = 'none';
                    }
                    $repayment->save();
                }
            }

            // Sync penalties for all overdue repayments before processing
            LoanPenaltyService::syncPenaltiesForLoan($loan);

            // Reload repayments to get updated penalty amounts
            $repayments = $loan->repayments()->whereIn('id', $request->repayment_ids)
                ->orderBy('due_date')
                ->get();

            // Any excess is carried over to the other installments of this loan
            [$repayments, $carriedOver] = LoanOverpaymentService::allocate($loan, $request->repayment_ids, (float) $request->amount);

            $remainingAmount = $request->amount;
            $covered = [];
            $penaltyAmount = $request->penalty_amount ?? 0;

            // Generate receipt number
            $receiptNumber = 'RCT-' . date('Ymd') . '-' . str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT);

            // Create transaction record
            $transaction = PaymentTransaction::create([
                'transaction_number' => 'TXN-' . date('Y') . '-' . str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT),
                'user_id' => $request->user_id,
                'loan_repayment_id' => $repayments->first()->id,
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

            // Distribute payment across selected repayments
            // IMPORTANT: Payment goes ONLY to principal/interest (effective_amount_due)
            // Penalty is tracked separately and NOT automatically deducted from payment
            foreach ($repayments as $index => $repayment) {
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
                    $repayment->amount_paid += $paymentToApply;
                    $repayment->total_paid += $paymentToApply;

                    // Apply manual penalty to the first repayment if provided (legacy support),
                    // but not on top of the penalty that the loan already pays for being late
                    $isAutomatic = $loan->apply_late_penalty && $repayment->is_overdue;
                    if ($index === 0 && $penaltyAmount > 0 && $repayment->penalty_amount == 0 && !$isAutomatic) {
                        $repayment->penalty_amount += $penaltyAmount;
                    }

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

            return redirect()->route('treasurer.repayments.receipt', $transaction)
                ->with('success', __('msg_payment_recorded_receipt_no_number', ['number' => $receiptNumber]));

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Repayment processing error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', __('msg_error_processing_payment_error', ['error' => $e->getMessage()]))
                ->withInput();
        }
    }

    /**
     * Show loans assigned to this treasurer
     */
    public function assignedLoans(Request $request)
{
    $treasurerId = auth()->id();

    $query = LoanApplication::with(['user'])
        ->where('treasurer_id', $treasurerId)
        ->whereIn('status', ['disbursed', 'approved']);

    if ($request->has('search') && !empty($request->search)) {
        $search = $request->search;
        $query->whereHas('user', function($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('membership_number', 'like', "%{$search}%");
        });
    }

    $loans = $query->latest()->paginate(15);

    // Debug: Log the loans
    Log::info('Assigned loans for treasurer ' . $treasurerId . ': ' . $loans->count() . ' loans found');
    foreach($loans as $loan) {
        Log::info('Loan ID: ' . $loan->id . ', Status: ' . $loan->status . ', Treasurer ID: ' . $loan->treasurer_id);
    }

    return view('treasurer.repayments.assigned', compact('loans'));
}
    /**
     * Show loan repayment schedule
     */
    /**
 * Show loan repayment schedule
 */
public function loanRepayments(LoanApplication $loan)
{
    $treasurerId = auth()->id();

    // Check if user has access to this loan
    $hasAccess = false;

    // Case 1: Loan is currently assigned to this treasurer
    if ($loan->treasurer_id == $treasurerId) {
        $hasAccess = true;
    }

    // Case 2: This treasurer verified the loan
    if ($loan->verified_by == $treasurerId) {
        $hasAccess = true;
    }

    // Case 3: This treasurer has recorded payments for this loan
    $hasRecordedPayments = PaymentTransaction::where('recorded_by', $treasurerId)
        ->whereHas('loanRepayment', function($query) use ($loan) {
            $query->where('loan_application_id', $loan->id);
        })
        ->exists();

    if ($hasRecordedPayments) {
        $hasAccess = true;
    }

    // If no access, deny
    if (!$hasAccess) {
        \Log::warning('Unauthorized access attempt to loan ' . $loan->id . ' by user ' . $treasurerId);
        abort(403, __('msg_you_do_not_have_permission_to_view_this_loan'));
    }

    // Load the loan with relationships
    $loan->load([
        'user',
        'repayments' => function($query) {
            $query->orderBy('installment_number');
        }
    ]);

    // Today's penalties (display only, nothing is saved)
    LoanPenaltyService::applyCurrentPenalties($loan);

    // Calculate summary
    $totalPaid = $loan->repayments->sum('amount_paid');
    $totalDue = $loan->repayments->sum('effective_amount_due');
    $nextPayment = $loan->repayments()
        ->whereIn('status', ['pending', 'partial'])
        ->orderBy('due_date')
        ->first();

    return view('treasurer.repayments.loan-repayments', compact('loan', 'totalPaid', 'totalDue', 'nextPayment'));
}
    /**
     * Print receipt
     */
    public function printReceipt(PaymentTransaction $transaction)
    {
        // Ensure this transaction was recorded by the current treasurer
        if ($transaction->recorded_by != auth()->id()) {
            abort(403, __('msg_unauthorized_access_to_this_receipt'));
        }

        $transaction->load(['user', 'loanRepayment.loanApplication', 'recorder']);

        return view('receipts.payment', ['transaction' => $transaction, 'back' => route('treasurer.repayments.collect')]);
    }

    /**
     * Get member loan summary (AJAX)
     */
    public function getMemberSummary(User $member)
    {
        $treasurerId = auth()->id();

        $activeLoans = LoanApplication::with(['repayments' => function($query) {
                $query->whereIn('status', ['pending', 'partial', 'overdue']);
            }])
            ->where('user_id', $member->id)
            ->where('treasurer_id', $treasurerId)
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
