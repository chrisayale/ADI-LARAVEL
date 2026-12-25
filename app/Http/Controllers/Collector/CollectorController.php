<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Services\LoanOverpaymentService;
use App\Services\LoanPenaltyService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class CollectorController extends Controller
{
    /**
     * Display the payment collection page.
     */
    public function collect(Request $request)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $sacco = $collector->sacco;
        $zoneIds = $this->getCollectorZoneIds();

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

        // Get search query
        $search = $request->get('search');

        // Get selected zone filter (default to all collector's zones)
        $selectedZoneId = $request->input('zone_id');
        if ($selectedZoneId && !$zoneIds->contains($selectedZoneId)) {
            $selectedZoneId = null;
        }

        // Determine which zone IDs to use for querying
        $zoneIdsToQuery = $selectedZoneId ? collect([$selectedZoneId]) : $zoneIds;

        // Build member query - only members in collector's zones with active loans
        $membersQuery = User::where('sacco_id', $saccoId)
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'member');
            });

        // Filter by collector's assigned zones (strict zone control)
        if (!empty($zoneIdsToQuery)) {
            $membersQuery->whereIn('zone_id', $zoneIdsToQuery);
        }

        // Apply search filter
        if ($search) {
            $membersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%");
            });
        }

        // Eager load active loans with repayments
        $membersQuery->with(['zone', 'loanApplications' => function ($query) {
            $query->collectable(['disbursed', 'approved'])
                ->with(['repayments' => function ($q) {
                    $q->whereIn('status', ['pending', 'partial'])
                      ->orderBy('due_date');
                }]);
        }]);

        $members = $membersQuery->orderBy('name')->get();

        // If search is performed and we have exactly one member, show detailed view
        $member = null;
        $loans = collect();
        if ($search && $members->count() === 1) {
            $member = $members->first();
            // Get detailed loans for this member (same logic as getMemberDetails)
            $loans = LoanApplication::where('user_id', $member->id)
                ->where('sacco_id', $saccoId)
                ->collectable()
                ->with(['repayments' => fn ($q) => $q->orderBy('due_date')])
                ->get();

            // Show today's penalties (display only, nothing is saved)
            foreach ($loans as $loan) {
                LoanPenaltyService::applyCurrentPenalties($loan);
            }
        }

        // Filter members who have at least one active loan and calculate loan progress
        $membersWithLoans = $members->filter(function ($member) {
            return $member->loanApplications->isNotEmpty();
        })->map(function ($member) {
            // Calculate loan progress for each active loan
            $member->activeLoans = $member->loanApplications->map(function ($loan) {
                // Load every installment with today's penalties (display only, nothing is saved)
                $loan->load('repayments');
                LoanPenaltyService::applyCurrentPenalties($loan);

                // Calculate total due (principal + interest + penalties)
                $totalDue = $loan->repayments->sum('effective_amount_due') + $loan->repayments->sum('penalty_amount');
                $paidAmount = $loan->repayments->sum('total_paid');
                $remainingBalance = max(0, $totalDue - $paidAmount);
                $progressPercentage = $totalDue > 0 ? min(100, round(($paidAmount / $totalDue) * 100, 1)) : 0;

                // Check if overdue
                $hasOverdue = $loan->repayments->where('due_date', '<', Carbon::today())
                    ->where('status', '!=', 'paid')->count() > 0;

                // Determine payment status
                if ($remainingBalance <= 0) {
                    $paymentStatus = 'completed';
                    $statusLabel = __('loans.status.completed');
                    $statusClass = 'badge bg-success';
                } elseif ($hasOverdue) {
                    $paymentStatus = 'overdue';
                    $statusLabel = __('loans.status.overdue');
                    $statusClass = 'badge bg-danger';
                } elseif ($progressPercentage > 0) {
                    $paymentStatus = 'partial';
                    $statusLabel = __('loans.status.partial');
                    $statusClass = 'badge bg-warning text-dark';
                } else {
                    $paymentStatus = 'pending';
                    $statusLabel = __('loans.status.pending');
                    $statusClass = 'badge bg-secondary';
                }

                return [
                    'loan' => $loan,
                    'summary' => $loan->collectionSummary(),
                    'total_due' => $totalDue,
                    'paid_amount' => $paidAmount,
                    'remaining_balance' => $remainingBalance,
                    'progress_percentage' => $progressPercentage,
                    'payment_status' => $paymentStatus,
                    'status_label' => $statusLabel,
                    'status_class' => $statusClass,
                    'next_due_date' => $loan->repayments->where('status', '!=', 'paid')->sortBy('due_date')->first()?->due_date,
                    'penalty_amount' => $loan->repayments->sum('penalty_amount'),
                    'has_overdue' => $hasOverdue,
                ];
            })->values();

            return $member;
        })->values();

        // Get pending repayments for members in collector's zones
        $memberIds = $membersWithLoans->pluck('id')->toArray();

        $pendingRepayments = collect();
        if (!empty($memberIds)) {
            $pendingRepayments = LoanRepayment::whereHas('loanApplication', function ($q) use ($memberIds, $saccoId) {
                    $q->whereIn('user_id', $memberIds)
                      ->where('sacco_id', $saccoId)
                      ->where('status', 'disbursed');
                })
                ->whereIn('status', ['pending', 'partial'])
                ->where('due_date', '<=', Carbon::today()->addDays(7))
                ->with(['loanApplication.user.zone'])
                ->orderBy('due_date')
                ->limit(50)
                ->get();
        }

        // ============================================
        // ENRICHED INSTALLMENT DATA FOR COLLECTION TABLE
        // Calculate global summary and enrich pending repayments
        // ============================================
        $globalSummary = [
            'total_penalties' => 0,
            'total_paid' => 0,
            'total_overdue_days' => 0,
            'total_due' => 0,
            'total_balance' => 0,
            'installments_count' => 0,
            'overdue_count' => 0,
            'partial_count' => 0,
            'paid_count' => 0,
        ];

        // Enrich member loans with detailed installment info
        foreach ($membersWithLoans as $portfolioMember) {
            if (!isset($portfolioMember->activeLoans)) continue;

            foreach ($portfolioMember->activeLoans as $activeLoan) {
                // Installments and today's penalties were already loaded above
                $loan = $activeLoan['loan'];

                foreach ($loan->repayments as $repayment) {
                    if (!in_array($repayment->status, ['pending', 'partial', 'paid'])) continue;

                    $effectiveDue = $repayment->effective_amount_due;
                    $currentPenalty = $repayment->charged_penalty;
                    $totalDue = $effectiveDue + $currentPenalty;
                    $totalPaid = $repayment->total_paid;
                    $balance = max(0, $totalDue - $totalPaid);
                    $isOverdue = $repayment->due_date < Carbon::today() && $repayment->status != 'paid';
                    $daysOverdue = $isOverdue ? Carbon::parse($repayment->due_date)->diffInDays(Carbon::today()) : 0;

                    // Calculate overdue days for global summary
                    if ($isOverdue) {
                        $globalSummary['total_overdue_days'] += $daysOverdue;
                        $globalSummary['overdue_count']++;
                    }

                    // Detect partial payment
                    $isPartial = $repayment->status === 'partial' || ($totalPaid > 0 && $totalPaid < $totalDue);
                    if ($isPartial) {
                        $globalSummary['partial_count']++;
                    }

                    if ($repayment->status === 'paid') {
                        $globalSummary['paid_count']++;
                    }

                    $globalSummary['total_penalties'] += $currentPenalty;
                    $globalSummary['total_paid'] += $totalPaid;
                    $globalSummary['total_due'] += $totalDue;
                    $globalSummary['total_balance'] += $balance;
                    $globalSummary['installments_count']++;

                    // Store enriched data on repayment object
                    $repayment->days_overdue = $daysOverdue;
                    $repayment->is_overdue_flag = $isOverdue;
                    $repayment->is_partial_flag = $isPartial;
                    $repayment->effective_due = $effectiveDue;
                    $repayment->current_penalty = $currentPenalty;
                    $repayment->total_due_with_penalty = $totalDue;
                    $repayment->total_paid_amount = $totalPaid;
                    $repayment->balance_with_penalty = $balance;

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

                    // Progress percentage for this installment
                    $repayment->progress_percentage = $totalDue > 0 ? min(100, round(($totalPaid / $totalDue) * 100, 1)) : 0;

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
        }

        // Calculate average overdue days
        $globalSummary['avg_overdue_days'] = $globalSummary['overdue_count'] > 0
            ? round($globalSummary['total_overdue_days'] / $globalSummary['overdue_count'], 1)
            : 0;

        // Get all zones for the filter dropdown
        $zones = \App\Models\Zone::where('sacco_id', $saccoId)->get();

        return view('collector.collect', compact(
            'collector',
            'sacco',
            'membersWithLoans',
            'pendingRepayments',
            'search',
            'zoneIds',
            'zones',
            'selectedZoneId',
            'todayCollections',
            'monthlyCollections',
            'member',
            'loans',
            'globalSummary'
        ));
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
            $q->where('membership_number', $qrCode)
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

            // Kept for the receipt: the balance of the loan changes with the next payments
            $transaction->update(['details' => [
                'installments' => $covered,
                'penalty' => round($penaltyCollected, 2),
                'left' => $loan->fresh('repayments')->collectionSummary(),
            ]]);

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

    /**
     * Display the savings deposit/withdrawal form.
     */
    public function savingsCreate()
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $sacco = $collector->sacco;
        $zoneIds = $this->getCollectorZoneIds();

        // Get members in collector's zones (strict zone control)
        $membersQuery = User::where('sacco_id', $saccoId)
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'member');
            });

        // Filter by collector's assigned zones
        if (!empty($zoneIds)) {
            $membersQuery->whereIn('zone_id', $zoneIds);
        }

        $members = $membersQuery->orderBy('name')->get();

        return view('collector.savings.create', compact('collector', 'sacco', 'members'));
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

    /**
     * Display transaction history for the collector.
     */
    public function transactions(Request $request)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $sacco = $collector->sacco;
        $zoneIds = $this->getCollectorZoneIds();

        // Build base query for PaymentTransactions (loan repayments)
        $loanQuery = PaymentTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('payment_type', 'loan_repayment')
            ->with('user.zone', 'loanRepayment.loanApplication')
            ->orderByDesc('created_at');

        // Build base query for SavingsTransactions
        $savingsQuery = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->with('user.zone')
            ->orderByDesc('transaction_date');

        // Apply date filters
        if ($request->filled('date_from')) {
            $loanQuery->whereDate('created_at', '>=', $request->date_from);
            $savingsQuery->whereDate('transaction_date', '>=', $request->date_from);
        }
        if ($request->filled('date_to')) {
            $loanQuery->whereDate('created_at', '<=', $request->date_to);
            $savingsQuery->whereDate('transaction_date', '<=', $request->date_to);
        }

        // Apply type filter
        $typeFilter = $request->get('type', 'all');
        if ($typeFilter === 'loan') {
            $savingsQuery = $savingsQuery->whereRaw('1=0'); // Empty result
        } elseif ($typeFilter === 'savings') {
            $loanQuery = $loanQuery->whereRaw('1=0'); // Empty result
        }

        // Paginate results
        $loanTransactions = $loanQuery->paginate(15, ['*'], 'loan_page')->withQueryString();
        $savingsTransactions = $savingsQuery->paginate(15, ['*'], 'savings_page')->withQueryString();

        // Calculate totals for summary cards
        $totalCollected = PaymentTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('payment_type', 'loan_repayment')
            ->where('status', 'completed')
            ->sum('amount');

        $totalDeposits = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('transaction_type', 'deposit')
            ->where('status', 'approved')
            ->sum('amount');

        $totalWithdrawals = SavingsTransaction::where('recorded_by', $collector->id)
            ->where('sacco_id', $saccoId)
            ->where('transaction_type', 'withdrawal')
            ->where('status', 'approved')
            ->sum('amount');

        return view('collector.transactions.index', compact(
            'collector',
            'sacco',
            'loanTransactions',
            'savingsTransactions',
            'totalCollected',
            'totalDeposits',
            'totalWithdrawals'
        ));
    }

    /**
     * Alias for transactions index route compatibility.
     * The route 'collector.transactions.index' calls this method.
     */
    public function transactionsIndex(Request $request)
    {
        return $this->transactions($request);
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

        return view('collector.payments.receipt', compact('transaction'));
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

    /**
     * Get collector's assigned zone IDs.
     */
    private function getCollectorZoneIds()
    {
        return auth()->user()->zones()->pluck('zones.id');
    }
}