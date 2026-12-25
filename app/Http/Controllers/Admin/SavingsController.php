<?php
// app/Http/Controllers/Admin/SavingsController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\SavingsTransaction;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class SavingsController extends Controller
{
    /**
     * Display a listing of all savings transactions
     */
    public function index(Request $request)
    {
        $query = SavingsTransaction::with(['user', 'recorder']);

        // Search by user
        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter by transaction type
        if ($request->has('type') && $request->type != 'all') {
            $query->where('transaction_type', $request->type);
        }

        // Filter by status
        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        $transactions = $query->latest()->paginate(15)->withQueryString();

        // Calculate summary statistics
        $summary = [
            'total_deposits' => SavingsTransaction::where('transaction_type', 'deposit')->where('status', 'approved')->sum('amount'),
            'total_withdrawals' => SavingsTransaction::where('transaction_type', 'withdrawal')->where('status', 'approved')->sum('amount'),
            'pending_count' => SavingsTransaction::where('status', 'pending')->count(),
            'today_count' => SavingsTransaction::whereDate('transaction_date', today())->count(),
            'today_amount' => SavingsTransaction::whereDate('transaction_date', today())->where('status', 'approved')->sum('amount'),
        ];

        return view('admin.savings.index', compact('transactions', 'summary'));
    }

    /**
     * Show form to create new transaction with member selection
     */
    public function create(Request $request)
    {
        $members = User::inCurrentSacco()->role('member')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name', 'membership_number', 'email', 'phone_number']);

        $selectedMember = null;
        $recentTransactions = collect();
        $currentBalance = 0;

        // If a member is selected, load their info
        if ($request->has('user_id') && $request->user_id) {
            $selectedMember = User::inCurrentSacco()->with(['savingsTransactions' => function($q) {
                $q->where('status', 'approved')->latest();
            }])->find($request->user_id);

            if ($selectedMember) {
                $currentBalance = $selectedMember->total_savings;
                $recentTransactions = $selectedMember->savingsTransactions()
                    ->with('recorder')
                    ->where('status', 'approved')
                    ->latest()
                    ->limit(10)
                    ->get();
            }
        }

        return view('admin.savings.create', compact(
            'members',
            'selectedMember',
            'recentTransactions',
            'currentBalance'
        ));
    }

    /**
     * Get member details via AJAX for the create form
     */
    public function getMemberDetails(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', User::inCurrentSaccoRule()]
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $member = User::inCurrentSacco()->find($request->user_id);

        // Calculate current balance
        $deposits = SavingsTransaction::where('user_id', $request->user_id)
            ->where('status', 'approved')
            ->where('transaction_type', 'deposit')
            ->sum('amount');

        $withdrawals = SavingsTransaction::where('user_id', $request->user_id)
            ->where('status', 'approved')
            ->where('transaction_type', 'withdrawal')
            ->sum('amount');

        $currentBalance = $deposits - $withdrawals;

        $recentTransactions = SavingsTransaction::with('recorder')
            ->where('user_id', $request->user_id)
            ->where('status', 'approved')
            ->latest()
            ->limit(5)
            ->get()
            ->map(function($transaction) {
                return [
                    'id' => $transaction->id,
                    'date' => $transaction->transaction_date->translatedFormat('d M Y'),
                    'type' => $transaction->transaction_type,
                    'amount' => number_format($transaction->amount, 2),
                    'status' => $transaction->status,
                    'status_color' => $transaction->status_color,
                    'reference' => $transaction->transaction_number,
                    'balance' => number_format($transaction->balance_after, 2)
                ];
            });

        return response()->json([
            'name' => $member->name,
            'membership_number' => $member->membership_number,
            'email' => $member->email,
            'phone' => $member->phone_number,
            'current_balance' => number_format($currentBalance, 2),
            'recent_transactions' => $recentTransactions
        ]);
    }

    /**
     * Store a new savings transaction
     */
   public function store(Request $request)
{
    // The member must belong to the current SACCO; never trust a sacco_id from the form.
    $saccoId = TenantContext::id();
    abort_unless($saccoId, 403, 'Aucun SACCO associé à votre compte.');

    $validator = Validator::make($request->all(), [
        'user_id' => ['required', Rule::exists('users', 'id')->where('sacco_id', $saccoId)],
        'transaction_type' => 'required|in:deposit,withdrawal',
        'amount' => 'required|numeric|min:1|max:10000000',
        'transaction_date' => 'required|date',
        'notes' => 'nullable|string|max:500',
        'status' => 'required|in:pending,approved',
    ]);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput();
    }

    // Calculate current balance
    DB::beginTransaction();
    User::whereKey($request->user_id)->lockForUpdate()->first(); // one balance at a time

    $deposits = SavingsTransaction::where('user_id', $request->user_id)
        ->where('status', 'approved')
        ->where('transaction_type', 'deposit')
        ->sum('amount');

    $withdrawals = SavingsTransaction::where('user_id', $request->user_id)
        ->where('status', 'approved')
        ->where('transaction_type', 'withdrawal')
        ->sum('amount');

    $currentBalance = $deposits - $withdrawals;

    // Validate withdrawal amount
    if ($request->transaction_type === 'withdrawal' && $request->amount > $currentBalance) {
        DB::rollBack();

        return redirect()->back()
            ->with('error', __('msg_insufficient_balance_current_balance_cdf_balance', ['balance' => number_format($currentBalance, 2)]))
            ->withInput();
    }

    try {
        // Calculate new balance
        $balanceAfter = $request->transaction_type === 'deposit'
            ? $currentBalance + $request->amount
            : $currentBalance - $request->amount;

        // Get the next ID for transaction number
        $nextId = SavingsTransaction::allSaccos()->withTrashed()->max('id') + 1;

        // Generate receipt number if approved
        $receiptNumber = null;
        if ($request->status === 'approved') {
            $receiptNumber = 'RCT-' . date('Ymd') . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT);
        }

        // Create transaction
        $transaction = SavingsTransaction::create([
            'transaction_number' => 'TXN-' . date('Ymd') . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT),
            'user_id' => $request->user_id,
            'amount' => $request->amount,
            'transaction_type' => $request->transaction_type,
            'transaction_date' => $request->transaction_date,
            'receipt_number' => $receiptNumber,
            'notes' => $request->notes,
            'recorded_by' => auth()->id(),
            'status' => $request->status,
            'balance_after' => $balanceAfter,
            'sacco_id' => $saccoId
        ]);

        DB::commit();

        $message = $request->status === 'approved'
            ? __('msg_transaction_recorded_and_approved_type', ['type' => __($request->transaction_type)])
            : __('msg_transaction_recorded_pending_approval_type', ['type' => __($request->transaction_type)]);

        return redirect()->route('admin.savings.show', $transaction)
            ->with('success', $message);

    } catch (\Illuminate\Database\QueryException $e) {
        DB::rollBack();
        Log::error('SQL Error in savings transaction: ' . $e->getMessage());
        Log::error('SQL: ' . $e->getSql());
        Log::error('Bindings: ' . json_encode($e->getBindings()));

        return redirect()->back()
            ->with('error', __('msg_failed_to_record_transaction_please_try_again'))
            ->withInput();

    } catch (\Exception $e) {
        DB::rollBack();
        Log::error('General error in savings transaction: ' . $e->getMessage());
        Log::error('Stack trace: ' . $e->getTraceAsString());

        return redirect()->back()
            ->with('error', __('msg_failed_to_record_transaction_please_try_again'))
            ->withInput();
    }
}

    /**
     * Display the specified transaction
     */
    public function show(SavingsTransaction $saving)
    {
        $saving->load(['user', 'recorder']);

        // Calculate running balance for this user
        $previousTransactions = SavingsTransaction::where('user_id', $saving->user_id)
            ->where('status', 'approved')
            ->where('id', '<', $saving->id)
            ->orderBy('id')
            ->get();

        $balanceBefore = 0;
        foreach ($previousTransactions as $trans) {
            if ($trans->transaction_type === 'deposit') {
                $balanceBefore += $trans->amount;
            } else {
                $balanceBefore -= $trans->amount;
            }
        }

        return view('admin.savings.show', compact('saving', 'balanceBefore'));
    }

    /**
     * Display deposits only
     */
    public function deposits(Request $request)
    {
        $query = SavingsTransaction::with(['user', 'recorder'])
            ->where('transaction_type', 'deposit');

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        $deposits = $query->latest()->paginate(15)->withQueryString();

        $totalDeposits = SavingsTransaction::where('transaction_type', 'deposit')
            ->where('status', 'approved')
            ->sum('amount');

        $todayDeposits = SavingsTransaction::where('transaction_type', 'deposit')
            ->where('status', 'approved')
            ->whereDate('transaction_date', today())
            ->sum('amount');

        return view('admin.savings.deposits', compact('deposits', 'totalDeposits', 'todayDeposits'));
    }

    /**
     * Display withdrawals only
     */
    public function withdrawals(Request $request)
    {
        $query = SavingsTransaction::with(['user', 'recorder'])
            ->where('transaction_type', 'withdrawal');

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('transaction_date', '<=', $request->date_to);
        }

        $withdrawals = $query->latest()->paginate(15)->withQueryString();

        $totalWithdrawals = SavingsTransaction::where('transaction_type', 'withdrawal')
            ->where('status', 'approved')
            ->sum('amount');

        $todayWithdrawals = SavingsTransaction::where('transaction_type', 'withdrawal')
            ->where('status', 'approved')
            ->whereDate('transaction_date', today())
            ->sum('amount');

        return view('admin.savings.withdrawals', compact('withdrawals', 'totalWithdrawals', 'todayWithdrawals'));
    }

    /**
     * Approve a pending transaction
     */
    public function approve(SavingsTransaction $saving)
    {
        if ($saving->status !== 'pending') {
            return redirect()->back()
                ->with('error', __('msg_only_pending_transactions_can_be_approved'));
        }

        DB::beginTransaction();

        try {
            // Lock the member: two pending withdrawals must not both use the same balance
            $member = User::withTrashed()->lockForUpdate()->findOrFail($saving->user_id);
            $saving->refresh();
            $isWithdrawal = $saving->transaction_type === 'withdrawal';
            $error = $saving->status !== 'pending' ? __('msg_only_pending_transactions_can_be_approved')
                : ($isWithdrawal && $saving->amount > $member->total_savings ? __('withdrawal_exceeds_balance', [
                    'balance' => number_format($member->total_savings, 2),
                ]) : null);

            if ($error) {
                DB::rollBack();

                return redirect()->back()->with('error', $error);
            }

            $saving->balance_after = $member->total_savings + ($isWithdrawal ? -$saving->amount : $saving->amount);

            // Generate receipt number
            $receiptNumber = 'RCT-' . date('Ymd') . '-' . str_pad($saving->id, 6, '0', STR_PAD_LEFT);

            $saving->status = 'approved';
            $saving->receipt_number = $receiptNumber;
            $saving->save();

            DB::commit();

            return redirect()->route('admin.savings.show', $saving)
                ->with('success', __('msg_transaction_approved_receipt_no_number', ['number' => $receiptNumber]));

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Approve transaction error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', __('msg_failed_to_approve_transaction'));
        }
    }

    /**
     * Reject a pending transaction
     */
    public function reject(Request $request, SavingsTransaction $saving)
    {
        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        if ($saving->status !== 'pending') {
            return redirect()->back()
                ->with('error', __('msg_only_pending_transactions_can_be_rejected'));
        }

        $saving->status = 'rejected';
        $saving->notes = ($saving->notes ? $saving->notes . "\n" : '') . "Rejection Reason: " . $request->rejection_reason;
        $saving->save();

        return redirect()->route('admin.savings.index')
            ->with('success', __('msg_transaction_rejected_successfully'));
    }

    /**
     * Print receipt
     */
    public function printReceipt(SavingsTransaction $saving)
    {
        if ($saving->status !== 'approved') {
            return redirect()->back()
                ->with('error', __('msg_receipt_is_only_available_for_approved_transaction'));
        }

        return view('admin.savings.receipt', compact('saving'));
    }

    /**
     * Member savings summary (for AJAX)
     */
    public function memberSummary(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', User::inCurrentSaccoRule()]
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = User::inCurrentSacco()->find($request->user_id);

        $deposits = SavingsTransaction::where('user_id', $request->user_id)
            ->where('status', 'approved')
            ->where('transaction_type', 'deposit')
            ->sum('amount');

        $withdrawals = SavingsTransaction::where('user_id', $request->user_id)
            ->where('status', 'approved')
            ->where('transaction_type', 'withdrawal')
            ->sum('amount');

        $balance = $deposits - $withdrawals;

        $monthlyStats = SavingsTransaction::where('user_id', $request->user_id)
            ->where('status', 'approved')
            ->select(
                \App\Support\SqlDate::month('transaction_date'),
                \App\Support\SqlDate::year('transaction_date'),
                DB::raw("SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as deposits"),
                DB::raw("SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as withdrawals")
            )
            ->whereYear('transaction_date', date('Y'))
            ->groupBy('year', 'month')
            ->orderBy('year', 'desc')
            ->orderBy('month', 'desc')
            ->get();

        return response()->json([
            'current_balance' => number_format($balance, 2),
            'total_deposits' => number_format($deposits, 2),
            'total_withdrawals' => number_format($withdrawals, 2),
            'transaction_count' => SavingsTransaction::where('user_id', $request->user_id)->count(),
            'monthly_stats' => $monthlyStats
        ]);
    }
}
