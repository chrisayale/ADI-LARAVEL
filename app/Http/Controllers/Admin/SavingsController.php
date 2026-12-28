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
    use Concerns\FindsMember;

    /** All the deposits and withdrawals. */
    public function index(Request $request)
    {
        return $this->transactions($request, 'all');
    }

    public function deposits(Request $request)
    {
        return $this->transactions($request, 'deposit');
    }

    public function withdrawals(Request $request)
    {
        return $this->transactions($request, 'withdrawal');
    }

    /** One list for the three pages: $kind is "all", "deposit" or "withdrawal". */
    private function transactions(Request $request, string $kind)
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $statuses = ['approved', 'pending', 'rejected'];
        $status = in_array($request->query('status'), $statuses, true) ? $request->query('status') : 'all';
        $type = $kind === 'all' && in_array($request->query('type'), ['deposit', 'withdrawal'], true) ? $request->query('type') : '';
        [$from, $to] = $this->dates($request);

        $all = fn () => SavingsTransaction::when($kind !== 'all', fn ($query) => $query->where('transaction_type', $kind));
        $matching = $all()
            ->when($type, fn ($query) => $query->where('transaction_type', $type))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereHas('user', fn ($users) => $users->matching($search))
                ->orWhereRaw('LOWER(transaction_number) LIKE ?', ['%' . mb_strtolower($search) . '%'])
                ->orWhereRaw('LOWER(receipt_number) LIKE ?', ['%' . mb_strtolower($search) . '%'])))
            ->when($from, fn ($query) => $query->whereDate('transaction_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('transaction_date', '<=', $to));
        $sum = fn (string $type, ?string $since = null) => (float) SavingsTransaction::where('status', 'approved')->where('transaction_type', $type)
            ->when($since, fn ($query) => $query->whereDate('transaction_date', '>=', $since))->sum('amount');

        return view('admin.savings.index', [
            'transactions' => $matching->clone()->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->with(['user', 'recorder'])->orderByDesc('transaction_date')->orderByDesc('id')->paginate(20)->withQueryString()->fragment('list'),
            'counts' => $matching->clone()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total),
            'figures' => $kind === 'all'
                ? ['sv_balance' => $sum('deposit') - $sum('withdrawal'), 'ad_deposits' => $sum('deposit'), 'ad_withdrawals' => $sum('withdrawal')]
                : ['sv_total' => $sum($kind), 'sv_month' => $sum($kind, today()->startOfMonth()->toDateString()), 'sv_today' => $sum($kind, today()->toDateString())],
            'waiting' => $all()->where('status', 'pending')->count(),
            'kind' => $kind, 'statuses' => $statuses, 'search' => $search, 'status' => $status, 'type' => $type, 'from' => $from, 'to' => $to,
            'filtered' => $search !== '' || $type || $from || $to,
        ]);
    }

    /** Choose a member, then record a deposit or a withdrawal. */
    public function create(Request $request)
    {
        $found = $this->findMember($request, true);
        $transactions = fn () => SavingsTransaction::where('user_id', $found['member']->id);

        return view('admin.savings.create', $found + ($found['member'] ? [
            'balance' => (float) $found['member']->total_savings,
            'waiting' => $transactions()->where('status', 'pending')->count(),
            'recent' => $transactions()->with('recorder')->orderByDesc('transaction_date')->orderByDesc('id')->limit(6)->get(),
        ] : []));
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

        return view('receipts.saving', ['saving' => $saving, 'back' => route('admin.savings.create')]);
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
