<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Admin\Concerns\FindsMember;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Services\LoanOverpaymentService;
use App\Services\LoanPenaltyService;
use App\Support\CollectedMoney;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class CollectorController extends Controller
{
    use Concerns\OwnMembers, FindsMember;

    /** The members found on these pages are only those of the collector. */
    private function membersToFind()
    {
        return $this->ownMembers();
    }

    /** Finds a member and shows what to collect; without a member, everyone who owes money. */
    public function collect(Request $request)
    {
        $found = $this->findMember($request);

        if ($found['member']) {
            $loans = $this->loansToCollect($found['member']->id)
                ->filter(fn ($loan) => $loan->repayments->sum('collectable_amount') > 0)->values();

            return view('collector.collect', $found + ['loans' => $loans, 'owed' => $this->owed($loans)]);
        }

        $clients = $this->clients();
        $zones = auth()->user()->zones()->orderBy('name')->get();
        $zone = $zones->firstWhere('id', (int) $request->query('zone_id'));

        return view('collector.collect', $found + [
            'loans' => collect(), 'zones' => $zones, 'zone' => $zone,
            'zoneCounts' => $clients->countBy(fn ($client) => $client->member->zone_id),
            'clients' => $zone ? $clients->filter(fn ($client) => $client->member->zone_id === $zone->id)->values() : $clients,
            'today' => (new CollectedMoney(auth()->user()))->between(today()->toDateString(), today()->toDateString()),
        ]);
    }

    /**
     * Find member by QR code scan.
     */
    public function findMemberByQrCode(Request $request)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $zoneIds = $this->getCollectorZoneIds();

        $qrCode = $request->get('qr_code') ?? $request->get('membership_number');

        if (!$qrCode) {
            return response()->json([
                'success' => false,
                'message' => __('msg_qr_code_or_membership_number_is_required')
            ], 400);
        }

        // Search for member - only in collector's zones (strict zone control)
        $memberQuery = User::where('sacco_id', $saccoId)
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'member');
            });

        // Apply zone filter (strict zone control)
        if (!empty($zoneIds)) {
            $memberQuery->whereIn('zone_id', $zoneIds);
        }

        $member = $memberQuery->where(function ($q) use ($qrCode) {
            $q->where(fn ($code) => $code->withCode((string) $qrCode))
              ->orWhere('phone_number', $qrCode);

            // PostgreSQL refuses to compare an id with text
            if (preg_match('/^\d{1,18}$/', (string) $qrCode)) {
                $q->orWhere('id', $qrCode);
            }
        })->first();

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun membre trouvé avec ce code dans vos zones assignées.'
            ], 404);
        }

        // Get member's active loans with pending repayments
        $loans = LoanApplication::where('user_id', $member->id)
            ->where('sacco_id', $saccoId)
            ->collectable()
            ->with(['repayments' => function ($q) {
                $q->whereIn('status', ['pending', 'partial', 'paid'])
                  ->orderBy('due_date');
            }])
            ->get();

        // Calculate totals for each loan and enrich repayments
        foreach ($loans as $loan) {
            $loan->load('repayments');
            LoanPenaltyService::applyCurrentPenalties($loan);

            $loan->total_balance = 0;
            $loan->total_penalty = 0;
            $loan->has_overdue = false;

            foreach ($loan->repayments as $repayment) {
                if (!in_array($repayment->status, ['pending', 'partial', 'paid'])) continue;

                $effectiveDue = $repayment->effective_amount_due;
                $currentPenalty = $repayment->charged_penalty;
                $totalDue = $effectiveDue + $currentPenalty;
                $totalPaid = $repayment->total_paid;
                $balance = max(0, $totalDue - $totalPaid);
                $isOverdue = $repayment->due_date < Carbon::today() && $repayment->status != 'paid';
                $daysOverdue = $isOverdue ? Carbon::parse($repayment->due_date)->diffInDays(Carbon::today()) : 0;
                $isPartial = $repayment->status === 'partial' || ($totalPaid > 0 && $totalPaid < $totalDue);

                $loan->total_balance += $balance;
                $loan->total_penalty += $currentPenalty;
                if ($isOverdue) {
                    $loan->has_overdue = true;
                }

                // Enrich repayment object
                $repayment->days_overdue = $daysOverdue;
                $repayment->is_overdue_flag = $isOverdue;
                $repayment->is_partial_flag = $isPartial;
                $repayment->effective_due = $effectiveDue;
                $repayment->current_penalty = $currentPenalty;
                $repayment->total_due_with_penalty = $totalDue;
                $repayment->total_paid_amount = $totalPaid;
                $repayment->balance_with_penalty = $balance;
                $repayment->progress_percentage = $totalDue > 0 ? min(100, round(($totalPaid / $totalDue) * 100, 1)) : 0;

                // Dynamic status badge
                if ($repayment->status === 'paid') {
                    $repayment->badge_class = 'bg-success';
                    $repayment->badge_label = __('paid');
                    $repayment->badge_icon = 'fas fa-check-circle';
                } elseif ($isPartial) {
                    $repayment->badge_class = 'bg-warning text-dark';
                    $repayment->badge_label = __('partial');
                    $repayment->badge_icon = 'fas fa-half';
                } elseif ($isOverdue) {
                    $repayment->badge_class = 'bg-danger';
                    $repayment->badge_label = __('overdue');
                    $repayment->badge_icon = 'fas fa-exclamation-triangle';
                } else {
                    $repayment->badge_class = 'bg-secondary';
                    $repayment->badge_label = __('pending');
                    $repayment->badge_icon = 'fas fa-clock';
                }

                // Progress bar color
                if ($repayment->progress_percentage >= 100) {
                    $repayment->progress_class = 'bg-success';
                } elseif ($isOverdue) {
                    $repayment->progress_class = 'bg-danger';
                } elseif ($isPartial) {
                    $repayment->progress_class = 'bg-warning';
                } else {
                    $repayment->progress_class = 'bg-primary';
                }
            }
        }

        return response()->json([
            'success' => true,
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'membership_number' => $member->membership_number,
                'phone_number' => $member->phone_number,
                'zone' => $member->zone?->name ?? 'N/A',
            ],
            'loans' => $loans
        ]);
    }

    /**
     * Process the payment collection with allocation priority: penalties → interest → principal
     */
    public function processCollection(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'user_id' => ['required', User::inCurrentSaccoRule()],
            'repayment_ids' => 'required|array|min:1',
            'repayment_ids.*' => 'exists:loan_repayments,id',
            'amount' => 'required|numeric|min:0.001',
            'payment_method' => 'required|in:cash,mpesa,airtel_money,bank_transfer,cheque',
            'reference_number' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $collector = auth()->user();
        $zoneIds = $this->getCollectorZoneIds();

        try {
            DB::beginTransaction();

            // Get the repayments being paid
            $repayments = LoanRepayment::whereIn('id', $request->repayment_ids)
                ->orderBy('due_date')
                ->get();

            if ($repayments->isEmpty()) {
                throw new \Exception('Aucun remboursement valide sélectionné');
            }

            // Lock the loan: a second payment on it waits here until this one is
            // committed, then reads the updated balances.
            $loan = LoanApplication::whereKey($repayments->first()->loan_application_id)
                ->lockForUpdate()
                ->firstOrFail();

            // Verify this loan belongs to the collector's zones (strict zone control)
            if (!empty($zoneIds) && !$zoneIds->contains($loan->user->zone_id)) {
                throw new \Exception('Vous n\'êtes pas autorisé à collecter ce paiement pour un membre en dehors de vos zones assignées.');
            }

            // Sync penalties for all overdue repayments before processing
            LoanPenaltyService::syncPenaltiesForLoan($loan);

            // Reload repayments to get updated balances and penalty amounts
            $repayments = $loan->repayments()->whereIn('id', $request->repayment_ids)
                ->orderBy('due_date')
                ->get();

            if ($repayments->every(fn ($repayment) => $repayment->collectable_amount <= 0)) {
                throw new \Exception('Ces échéances sont déjà payées. Aucun paiement n\'a été enregistré.');
            }

            // Any excess is carried over to the other installments of this loan
            [$repayments, $carriedOver] = LoanOverpaymentService::allocate($loan, $request->repayment_ids, (float) $request->amount, true);

            $remainingAmount = $request->amount;

            // Generate receipt number
            $receiptNumber = 'RCT-' . date('Ymd') . '-' . str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT);

            // Create transaction record
            $transaction = PaymentTransaction::create([
                'transaction_number' => 'TXN-' . date('Y') . '-' . str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT),
                'user_id' => $request->user_id,
                'loan_repayment_id' => $repayments->first()->id, // Link to first repayment
                'sacco_id' => $collector->sacco_id,
                'amount' => $request->amount,
                'payment_type' => 'loan_repayment',
                'payment_method' => $request->payment_method,
                'reference_number' => $request->reference_number,
                'payment_date' => now(),
                'receipt_number' => $receiptNumber,
                'notes' => trim($request->notes . "\n" . $carriedOver) ?: null,
                'recorded_by' => $collector->id,
                'status' => 'completed'
            ]);

            // Distribute payment across selected repayments (oldest first)
            // PAYMENT ALLOCATION PRIORITY: Penalties → Interest → Principal
            $penaltyCollected = 0;
            $covered = [];
            foreach ($repayments as $repayment) {
                if ($remainingAmount <= 0) break;

                // Refresh to get latest penalty amount after sync
                $repayment->refresh();

                // Calculate current penalty for this repayment
                $currentPenalty = $repayment->charged_penalty;

                // Unpaid penalty amount (penalty not yet covered by payments)
                $unpaidPenalty = max(0, $currentPenalty - ($repayment->total_paid - $repayment->amount_paid));

                // Principal/interest balance (excluding penalty)
                $principalInterestBalance = max(0, $repayment->effective_amount_due - $repayment->amount_paid);

                // Total balance including penalty
                $totalBalance = $unpaidPenalty + $principalInterestBalance;

                // Allocate payment with priority: Penalties first, then Interest, then Principal
                $paymentToPenalty = 0;
                $paymentToInterest = 0;
                $paymentToPrincipal = 0;

                // 1. PAY PENALTIES FIRST
                if ($unpaidPenalty > 0) {
                    $paymentToPenalty = min($remainingAmount, $unpaidPenalty);
                    $remainingAmount -= $paymentToPenalty;
                }

                // 2. PAY INTEREST SECOND
                if ($remainingAmount > 0 && $principalInterestBalance > 0) {
                    // Get the interest portion due for this installment
                    $interestDue = $repayment->interest_due ?? 0;
                    // Calculate how much interest is still unpaid
                    $interestPaidRatio = $repayment->amount_paid > 0 && $repayment->effective_amount_due > 0
                        ? min(1, $repayment->amount_paid / $repayment->effective_amount_due)
                        : 0;
                    $unpaidInterest = max(0, $interestDue - ($repayment->amount_paid * $interestPaidRatio));

                    // Simplified: allocate proportionally to interest first, then principal
                    // For simplicity, we'll use the ratio of interest_due to effective_amount_due
                    if ($repayment->effective_amount_due > 0) {
                        $interestRatio = ($interestDue ?? 0) / $repayment->effective_amount_due;
                        $interestPortion = $principalInterestBalance * $interestRatio;
                        $unpaidInterest = max(0, $interestPortion - ($repayment->amount_paid * $interestRatio));
                    } else {
                        $unpaidInterest = 0;
                    }

                    $paymentToInterest = min($remainingAmount, $unpaidInterest);
                    $remainingAmount -= $paymentToInterest;
                }

                // 3. PAY PRINCIPAL LAST
                if ($remainingAmount > 0) {
                    $paymentToPrincipal = min($remainingAmount, $principalInterestBalance - $paymentToInterest);
                    $remainingAmount -= $paymentToPrincipal;
                }

                $totalPaymentApplied = $paymentToPenalty + $paymentToInterest + $paymentToPrincipal;

                $penaltyCollected += $paymentToPenalty;

                if ($totalPaymentApplied > 0) {
                    // Update repayment amounts
                    $repayment->amount_paid += $paymentToInterest + $paymentToPrincipal; // Principal + Interest
                    $repayment->total_paid += $totalPaymentApplied; // Including penalty
                    $repayment->penalty_amount = $currentPenalty; // Update stored penalty

                    // Update status based on TOTAL due (principal + interest + penalty)
                    $totalDue = $repayment->effective_amount_due + $currentPenalty;

                    if ($repayment->status === 'paid') {
                        // Only its penalty was left: keep the date, and do not let it grow again
                    } elseif ($repayment->total_paid >= $totalDue) {
                        $repayment->status = 'paid';
                        $repayment->paid_date = now();
                    } elseif ($repayment->total_paid > 0) {
                        $repayment->status = 'partial';
                    }

                    $repayment->recorded_by = $collector->id;
                    $repayment->save();

                    if (round($paymentToInterest + $paymentToPrincipal, 2) > 0) {
                        $covered[] = [
                            'number' => $repayment->installment_number,
                            'due_date' => $repayment->due_date->toDateString(),
                            'amount' => round($paymentToInterest + $paymentToPrincipal, 2),
                            'settled' => $repayment->collectable_amount <= 0,
                        ];
                    }
                }
            }

            $transaction->keepDetails($covered, $penaltyCollected, $loan);

            // Show on the receipt how much of the payment went to penalties
            if (round($penaltyCollected, 2) > 0) {
                $transaction->update(['notes' => trim($transaction->notes . "\n" . __('penalty_part_of_payment', [
                    'amount' => number_format($penaltyCollected, 2),
                ]))]);
            }

            // Check if loan is fully paid (including all penalties)
            $totalDueWithPenalties = $loan->repayments->sum('effective_amount_due') + $loan->repayments->sum('penalty_amount');
            $totalPaidWithPenalties = $loan->repayments->sum('total_paid');

            if ($totalPaidWithPenalties >= $totalDueWithPenalties) {
                $loan->status = 'completed';
                $loan->save();
            }

            DB::commit();

            return redirect()->route('collector.payments.receipt', $transaction)
                ->with('success', 'Paiement collecté avec succès. Reçu généré : ' . $receiptNumber);

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Erreur lors du traitement du paiement : ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Add a note about a late penalty. Collectors cannot change or cancel the
     * penalty itself, and earlier notes are kept.
     */
    public function storePenaltyNote(Request $request, LoanRepayment $repayment)
    {
        $collector = auth()->user();
        $loan = $repayment->loanApplication;

        if (!$loan
            || (int) $loan->sacco_id !== (int) $collector->sacco_id
            || !$this->getCollectorZoneIds()->contains($loan->user?->zone_id)) {
            abort(403, 'Vous n\'êtes pas autorisé à accéder à ce prêt.');
        }

        $data = $request->validate(['penalty_note' => 'required|string|max:500']);

        if ($repayment->charged_penalty <= 0) {
            return redirect()->back()->with('error', __('no_penalty_on_installment'));
        }

        DB::transaction(function () use ($repayment, $collector, $data) {
            $repayment = LoanRepayment::whereKey($repayment->id)->lockForUpdate()->firstOrFail();
            $line = now()->format('d/m/Y H:i') . ' - ' . $collector->name . ' : ' . trim($data['penalty_note']);
            $repayment->update(['notes' => trim($repayment->notes . "\n" . $line)]);
        });

        return redirect()->back()->with('success', __('penalty_note_saved'));
    }

    /** Finds a member, then records a deposit or a withdrawal. */
    public function savingsCreate(Request $request)
    {
        $found = $this->findMember($request);
        $transactions = fn () => SavingsTransaction::where('user_id', $found['member']->id);

        return view('collector.savings.create', $found + ($found['member'] ? [
            'balance' => (float) $found['member']->total_savings,
            'waiting' => $transactions()->where('status', 'pending')->count(),
            'recent' => $transactions()->orderByDesc('transaction_date')->orderByDesc('id')->limit(6)->get(),
        ] : []));
    }

    /**
     * Store the savings transaction.
     */
    public function storeSavings(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'member_id' => 'required|integer',
            'transaction_type' => 'required|in:deposit,withdrawal',
            'amount' => 'required|numeric|min:0.01|max:10000000',
            'transaction_date' => 'required|date',
            'status' => 'required|in:completed,pending',
            'payment_method' => 'required|in:cash,mpesa,airtel_money,bank_transfer,cheque',
            'transaction_reference' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $collector = auth()->user();

        try {
            $transaction = DB::transaction(function () use ($request, $collector) {
                // Lock the member: two withdrawals must not both use the same balance.
                // Members outside the collector's zones cannot be chosen.
                $member = User::where('id', $request->member_id)
                    ->where('sacco_id', $collector->sacco_id)
                    ->where('status', 'active')
                    ->whereIn('zone_id', $this->getCollectorZoneIds())
                    ->whereHas('roles', fn ($query) => $query->where('name', 'member'))
                    ->lockForUpdate()
                    ->first();

                if (!$member) {
                    throw new \DomainException('Membre non trouvé dans vos zones assignées.');
                }

                $balance = $member->total_savings;
                $isDeposit = $request->transaction_type === 'deposit';

                if (!$isDeposit && $request->amount > $balance) {
                    throw new \DomainException('Solde insuffisant pour ce retrait.');
                }

                $nextId = SavingsTransaction::allSaccos()->withTrashed()->max('id') + 1;
                $isApproved = $request->status === 'completed';

                // The table has no column for these two, so keep them with the notes.
                $payment = $request->payment_method === 'cash' && !$request->transaction_reference
                    ? null
                    : trim(__($request->payment_method) . ' ' . $request->transaction_reference);

                return SavingsTransaction::create([
                    'transaction_number' => 'SAV-' . date('Y') . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT),
                    'user_id' => $member->id,
                    'sacco_id' => $collector->sacco_id,
                    'transaction_type' => $request->transaction_type,
                    'amount' => $request->amount,
                    'transaction_date' => $request->transaction_date,
                    'receipt_number' => $isApproved ? 'RCT-' . date('Ymd') . '-' . str_pad($nextId, 6, '0', STR_PAD_LEFT) : null,
                    'recorded_by' => $collector->id,
                    'notes' => trim($request->notes . "\n" . $payment) ?: null,
                    'status' => $isApproved ? 'approved' : 'pending',
                    'balance_after' => $isDeposit ? $balance + $request->amount : $balance - $request->amount,
                ]);
            });
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage())->withInput();
        } catch (\Exception $e) {
            report($e);

            return redirect()->back()
                ->with('error', 'Erreur lors de l\'enregistrement. Aucune transaction n\'a été enregistrée.')
                ->withInput();
        }

        return redirect()->route('collector.savings.create')
            ->with('success', 'Transaction d\'épargne enregistrée avec succès. Référence : ' . $transaction->transaction_number);
    }

    /** Everything the collector recorded, repayments and savings in one list. */
    public function transactionsIndex(Request $request)
    {
        [$from, $to] = $this->dates($request);
        $kinds = ['repayment', 'deposit', 'withdrawal'];
        $kind = in_array($request->query('type'), $kinds, true) ? $request->query('type') : 'all';
        $money = new CollectedMoney(auth()->user());

        $rows = $money->history($from, $to)->when($kind !== 'all', fn ($query) => $query->where('kind', $kind))
            ->orderByDesc('created_at')->orderByDesc('id')->paginate(20)->withQueryString();
        $ids = fn (bool $payments) => $rows->getCollection()->filter(fn ($row) => ($row->kind === 'repayment') === $payments)->pluck('id');
        $payments = PaymentTransaction::with('user', 'loanRepayment.loanApplication')->findMany($ids(true))->keyBy('id');
        $savings = SavingsTransaction::with('user')->findMany($ids(false))->keyBy('id');

        return view('collector.transactions.index', [
            'rows' => $rows->through(fn ($row) => (object) ['kind' => $row->kind, 'record' => $row->kind === 'repayment' ? $payments[$row->id] : $savings[$row->id]]),
            'sums' => $money->between($from, $to), 'kind' => $kind, 'from' => $from, 'to' => $to,
            'counts' => $money->history($from, $to)->selectRaw('kind, COUNT(*) as total')->groupBy('kind')->pluck('total', 'kind'),
        ]);
    }

    /**
     * Show payment receipt.
     */
    public function printReceipt(PaymentTransaction $transaction)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;

        // Verify transaction belongs to this collector and SACCO
        if ($transaction->recorded_by !== $collector->id || $transaction->sacco_id !== $saccoId) {
            abort(403, 'Accès non autorisé à ce reçu.');
        }

        $transaction->load('user', 'sacco', 'recorder', 'loanRepayment.loanApplication');

        return view('receipts.payment', ['transaction' => $transaction, 'back' => route('collector.payments.collect')]);
    }

    /**
     * Get member details for AJAX request.
     */
    public function getMemberDetails(Request $request)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $zoneIds = $this->getCollectorZoneIds();

        $memberId = $request->get('member_id');

        $member = User::where('id', $memberId)
            ->where('sacco_id', $saccoId)
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'member');
            });

        // Apply zone filter (strict zone control)
        if (!empty($zoneIds)) {
            $member->whereIn('zone_id', $zoneIds);
        }

        $member = $member->first();

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Membre non trouvé dans vos zones assignées.'
            ], 404);
        }

        // Get member's active loans with pending repayments
        $loans = LoanApplication::where('user_id', $member->id)
            ->where('sacco_id', $saccoId)
            ->collectable()
            ->with(['repayments' => function ($q) {
                $q->whereIn('status', ['pending', 'partial', 'paid'])
                  ->orderBy('due_date');
            }])
            ->get();

        // Calculate totals for each loan and enrich repayments
        foreach ($loans as $loan) {
            // Today's penalties (display only, nothing is saved)
            LoanPenaltyService::applyCurrentPenalties($loan);

            $loan->total_balance = 0;
            $loan->total_penalty = 0;
            $loan->total_due_with_penalty = 0;
            $loan->has_overdue = false;

            foreach ($loan->repayments as $repayment) {
                if (!in_array($repayment->status, ['pending', 'partial', 'paid'])) continue;

                $effectiveDue = $repayment->effective_amount_due;
                $currentPenalty = $repayment->charged_penalty;
                $totalDue = $effectiveDue + $currentPenalty;
                $totalPaid = $repayment->total_paid;
                $balance = max(0, $totalDue - $totalPaid);
                $isOverdue = $repayment->due_date < Carbon::today() && $repayment->status != 'paid';
                $daysOverdue = $isOverdue ? Carbon::parse($repayment->due_date)->diffInDays(Carbon::today()) : 0;
                $isPartial = $repayment->status === 'partial' || ($totalPaid > 0 && $totalPaid < $totalDue);

                $loan->total_balance += $balance;
                $loan->total_penalty += $currentPenalty;
                $loan->total_due_with_penalty += $totalDue;
                if ($isOverdue) {
                    $loan->has_overdue = true;
                }

                // Enrich repayment object
                $repayment->days_overdue = $daysOverdue;
                $repayment->is_overdue_flag = $isOverdue;
                $repayment->is_partial_flag = $isPartial;
                $repayment->effective_due = $effectiveDue;
                $repayment->current_penalty = $currentPenalty;
                $repayment->total_due_with_penalty = $totalDue;
                $repayment->total_paid_amount = $totalPaid;
                $repayment->balance_with_penalty = $balance;
                $repayment->progress_percentage = $totalDue > 0 ? min(100, round(($totalPaid / $totalDue) * 100, 1)) : 0;

                // Dynamic status badge
                if ($repayment->status === 'paid') {
                    $repayment->badge_class = 'bg-success';
                    $repayment->badge_label = __('paid');
                    $repayment->badge_icon = 'fas fa-check-circle';
                } elseif ($isPartial) {
                    $repayment->badge_class = 'bg-warning text-dark';
                    $repayment->badge_label = __('partial');
                    $repayment->badge_icon = 'fas fa-half';
                } elseif ($isOverdue) {
                    $repayment->badge_class = 'bg-danger';
                    $repayment->badge_label = __('overdue');
                    $repayment->badge_icon = 'fas fa-exclamation-triangle';
                } else {
                    $repayment->badge_class = 'bg-secondary';
                    $repayment->badge_label = __('pending');
                    $repayment->badge_icon = 'fas fa-clock';
                }

                // Progress bar color
                if ($repayment->progress_percentage >= 100) {
                    $repayment->progress_class = 'bg-success';
                } elseif ($isOverdue) {
                    $repayment->progress_class = 'bg-danger';
                } elseif ($isPartial) {
                    $repayment->progress_class = 'bg-warning';
                } else {
                    $repayment->progress_class = 'bg-primary';
                }
            }
        }

        return response()->json([
            'success' => true,
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'membership_number' => $member->membership_number,
                'phone_number' => $member->phone_number,
                'zone' => $member->zone?->name ?? 'N/A',
                'total_savings' => $member->total_savings,
                'email' => $member->email,
                'collection_zone' => $member->zone?->name,
                'savings_balance' => (float) $member->total_savings,
                'recent_transactions' => $member->savingsTransactions()->latest('id')->limit(5)->get()
                    ->map(fn ($transaction) => [
                        'date' => $transaction->transaction_date->format('d/m/Y'),
                        'type' => $transaction->transaction_type,
                        'amount' => (float) $transaction->amount,
                        'balance' => number_format($transaction->balance_after, 2),
                    ]),
            ],
            'loans' => $loans
        ]);
    }
}
