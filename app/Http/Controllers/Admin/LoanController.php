<?php
// app/Http/Controllers/Admin/LoanController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanApplicationRequest;
use App\Models\LoanApplication;
use App\Services\LoanSurplusService;
use App\Models\User;
use App\Models\LoanRepayment;
use App\Models\DefaulterTracking;
use App\Models\LoanDocument;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class LoanController extends Controller
{
    /**
     * Display dashboard with loan statistics
     */
    public function dashboard()
    {
        $saccoId = auth()->user()->sacco_id;

        $stats = [
            'total_loans' => LoanApplication::where('sacco_id', $saccoId)->count(),
            'pending_loans' => LoanApplication::pending()->where('sacco_id', $saccoId)->count(),
            'under_verification' => LoanApplication::underVerification()->where('sacco_id', $saccoId)->count(),
            'verified_loans' => LoanApplication::verified()->where('sacco_id', $saccoId)->count(),
            'approved_loans' => LoanApplication::approved()->where('sacco_id', $saccoId)->count(),
            'disbursed_loans' => LoanApplication::disbursed()->where('sacco_id', $saccoId)->count(),
            'completed_loans' => LoanApplication::completed()->where('sacco_id', $saccoId)->count(),
            'defaulted_loans' => LoanApplication::defaulted()->where('sacco_id', $saccoId)->count(),

            'total_disbursed' => LoanApplication::disbursed()->where('sacco_id', $saccoId)->sum('amount_approved'),
            'total_repaid' => LoanRepayment::whereHas('loanApplication', function($q) use ($saccoId) {
                $q->where('sacco_id', $saccoId);
            })->sum('amount_paid'),
            'total_outstanding' => LoanApplication::disbursed()->where('sacco_id', $saccoId)->get()->sum('balance'),

            'pending_amount' => LoanApplication::pending()->where('sacco_id', $saccoId)->sum('amount_applied'),
            'approved_amount' => LoanApplication::approved()->where('sacco_id', $saccoId)->sum('amount_approved'),
        ];

        $recentLoans = LoanApplication::with(['user', 'treasurer'])
            ->where('sacco_id', $saccoId)
            ->latest()
            ->limit(10)
            ->get();

        $defaulters = DefaulterTracking::with(['user', 'loanApplication'])
            ->whereHas('loanApplication', function($q) use ($saccoId) {
                $q->where('sacco_id', $saccoId);
            })
            ->whereIn('status', ['new', 'follow_up_1', 'follow_up_2', 'final_notice'])
            ->latest()
            ->limit(10)
            ->get();

        return view('admin.loans.dashboard', compact('stats', 'recentLoans', 'defaulters'));
    }

    /**
     * Loans granted to the members: what was lent, repaid and is still owed.
     */
    public function index(Request $request)
    {
        $filter = $this->listFilter($request);
        $status = in_array($request->query('status'), LoanApplication::GRANTED, true) ? $request->query('status') : 'all';
        $loans = $this->loansMatching($filter, 'approved_at')->whereIn('status', LoanApplication::GRANTED);

        return view('admin.loans.index', $filter + [
            // The figures follow the search and the period; the tabs only choose the rows of the list
            'counts' => (clone $loans)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total),
            ...$this->moneyOf((clone $loans)->where('status', '!=', 'approved')),
            'loans' => $this->withAmounts($loans)->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->latest('approved_at')->latest('id')->paginate(15)->withQueryString(),
            'statuses' => LoanApplication::GRANTED, 'status' => $status,
        ]);
    }

    /**
     * Requests nobody looks after yet.
     */
    public function pending(Request $request)
    {
        $filter = $this->listFilter($request);
        $loans = $this->loansMatching($filter)->pending();

        return view('admin.loans.pending', $filter + $this->requestFigures($loans, 'created_at') + [
            'loans' => $loans->with('user')->oldest()->oldest('id')->paginate(15)->withQueryString(),
            'treasurers' => $this->activeTreasurers(),
        ]);
    }

    /**
     * Requests a treasurer is checking.
     */
    public function underVerification(Request $request)
    {
        $filter = $this->listFilter($request);
        $treasurerId = $request->integer('treasurer_id') ?: null;
        $filter['filtered'] = $filter['filtered'] || $treasurerId;
        $loans = $this->loansMatching($filter)->underVerification()
            ->when($treasurerId, fn ($query) => $query->where('treasurer_id', $treasurerId));

        return view('admin.loans.under-verification', $filter + $this->requestFigures($loans, 'assigned_at') + [
            'loans' => $loans->with(['user', 'treasurer'])->oldest('assigned_at')->oldest('id')->paginate(15)->withQueryString(),
            'treasurers' => $this->activeTreasurers(), 'treasurerId' => $treasurerId,
        ]);
    }

    /**
     * Checked requests, waiting for the decision of the administrator.
     */
    public function verified(Request $request)
    {
        $filter = $this->listFilter($request);
        $loans = $this->loansMatching($filter)->verified();

        return view('admin.loans.verified', $filter + $this->requestFigures($loans, 'verified_at') + [
            'loans' => $loans->with(['user', 'treasurer', 'verifier', 'guarantors', 'documents'])->oldest('verified_at')->oldest('id')->paginate(15)->withQueryString(),
        ]);
    }

    /**
     * Approved loans, not paid out yet.
     */
    public function approved(Request $request)
    {
        $filter = $this->listFilter($request);
        $loans = $this->loansMatching($filter, 'approved_at')->approved();
        $amount = (float) (clone $loans)->sum('amount_approved');
        $planned = DB::raw('COALESCE(adjusted_amount, amount_due)');

        return view('admin.loans.approved', $filter + [
            'count' => (clone $loans)->count(),
            'amount' => $amount,
            // What the members will pay on top of the money they receive
            'interest' => max(0, (float) LoanRepayment::whereIn('loan_application_id', (clone $loans)->select('id'))->sum($planned) - $amount),
            'loans' => $loans->with(['user', 'approver'])->withCount('repayments')->withSum('repayments as repayments_sum', $planned)
                ->oldest('approved_at')->oldest('id')->paginate(15)->withQueryString(),
        ]);
    }

    /**
     * Loans being repaid.
     */
    public function disbursed(Request $request)
    {
        $filter = $this->listFilter($request);
        $state = in_array($request->query('repayment_status'), ['on_track', 'overdue'], true) ? $request->query('repayment_status') : 'all';
        $loans = $this->loansMatching($filter, 'disbursed_at')->disbursed();

        return view('admin.loans.disbursed', $filter + $this->moneyOf($loans) + [
            'count' => (clone $loans)->count(),
            'lateCount' => (clone $loans)->late()->count(),
            'state' => $state,
            'loans' => $this->withAmounts($loans)
                ->when($state === 'overdue', fn ($query) => $query->late())
                ->when($state === 'on_track', fn ($query) => $query->whereDoesntHave('repayments', fn ($repayments) => $repayments->overdue()))
                ->latest('disbursed_at')->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    /**
     * Repaid loans.
     */
    public function completed(Request $request)
    {
        $filter = $this->listFilter($request);
        $loans = $this->loansMatching($filter, null)->completed()
            ->when($filter['since'], fn ($query, $since) => $query->whereHas('repayments', fn ($repayments) => $repayments->where('paid_date', '>=', $since->toDateString())));

        return view('admin.loans.completed', $filter + $this->moneyOf($loans) + [
            'count' => (clone $loans)->count(),
            'loans' => $this->withAmounts($loans)->withMax('repayments as completed_on', 'paid_date')
                ->latest()->latest('id')->paginate(15)->withQueryString(),
        ]);
    }

    /**
     * Members late with their loan, the longest delay first.
     */
    public function defaulters(Request $request)
    {
        $filter = $this->listFilter($request);
        $steps = collect(['new' => 'lo_not_followed', 'follow_up_1' => 'follow_up_1', 'follow_up_2' => 'follow_up_2', 'final_notice' => 'final_notice', 'legal_action' => 'legal_action'])->map(fn ($key) => __($key));
        $follow = is_string($request->query('status')) && $steps->has($request->query('status')) ? $request->query('status') : null;
        $treasurerId = $request->integer('assigned_to') ?: null;
        $filter['filtered'] = $filter['filtered'] || $follow || $treasurerId;

        $loans = $this->followedAs($this->loansMatching($filter, null)->late(), $follow)
            ->when($treasurerId, fn ($query) => $query->whereHas('defaulterTracking', fn ($tracking) => $tracking->where('assigned_to', $treasurerId)));
        $overdue = fn () => LoanRepayment::whereIn('loan_application_id', (clone $loans)->select('id'))->overdue();

        return view('admin.loans.defaulters', [
            'period' => null, // the delay matters here, not the date of the request
            'count' => (clone $loans)->count(),
            'amount' => (float) $overdue()->sum(DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid')),
            'oldestDays' => $this->daysSince($overdue()->min('due_date')),
            'withoutFollowUp' => $this->followedAs(clone $loans, 'new')->count(),
            'loans' => $this->withAmounts($loans)->with('defaulterTracking.assignedTo')
                ->withMax(['repayments as last_paid' => fn ($repayments) => $repayments->where('amount_paid', '>', 0)], 'paid_date')
                ->orderBy('late_since')->orderBy('id')->paginate(15)->withQueryString()
                ->through(function (LoanApplication $loan) {
                    $loan->late_amount = $loan->repayments->filter->is_overdue->sum('principal_balance');
                    $loan->late_penalties = $loan->collectionSummary()['penalties'];

                    return $loan;
                }),
            'steps' => $steps, 'follow' => $follow, 'treasurerId' => $treasurerId,
            'treasurers' => $this->activeTreasurers(),
        ] + $filter);
    }

    /** @return array{search: string, period: string, since: ?\Carbon\Carbon, filtered: bool} */
    private function listFilter(Request $request): array
    {
        $search = is_string($request->query('search')) ? trim($request->query('search')) : '';
        $starts = [
            'today' => now()->startOfDay(), 'week' => now()->startOfWeek(), 'month' => now()->startOfMonth(),
            'quarter' => now()->startOfQuarter(), 'year' => now()->startOfYear(),
        ];
        $period = is_string($request->query('date_range')) && isset($starts[$request->query('date_range')]) ? $request->query('date_range') : '';

        return ['search' => $search, 'period' => $period, 'since' => $starts[$period] ?? null, 'filtered' => $search !== '' || $period !== ''];
    }

    /** Loans of the SACCO that match the search and, on this date, the period. */
    private function loansMatching(array $filter, ?string $date = 'created_at')
    {
        $like = '%' . $filter['search'] . '%';

        return LoanApplication::query()
            ->when($filter['search'] !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereLike('application_number', $like)
                ->orWhereHas('user', fn ($user) => $user->where(fn ($user) => $user
                    ->whereLike('name', $like)
                    ->orWhereLike('membership_number', $like)
                    ->orWhereLike('email', $like)
                    ->orWhereLike('phone_number', $like)))))
            ->when($date && $filter['since'], fn ($query) => $query->where($date, '>=', $filter['since']));
    }

    /** What the rows need to show the amounts and the delay. */
    private function withAmounts($loans)
    {
        return (clone $loans)->with(['user', 'repayments'])->withLateSince();
    }

    /** Money of these loans, without the penalties. @return array{lent: float, repaid: float, left: float} */
    private function moneyOf($loans): array
    {
        $installments = fn () => LoanRepayment::whereIn('loan_application_id', (clone $loans)->select('id'));

        return [
            'lent' => (float) (clone $loans)->sum('amount_approved'),
            'repaid' => (float) $installments()->sum('amount_paid'),
            'left' => (float) $installments()->whereIn('status', ['pending', 'partial'])->sum(DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid')),
        ];
    }

    /** @return array{count: int, amount: float, oldestDays: int} */
    private function requestFigures($loans, string $since): array
    {
        return [
            'count' => (clone $loans)->count(),
            'amount' => (float) (clone $loans)->sum('amount_applied'),
            'oldestDays' => $this->daysSince((clone $loans)->min($since)),
        ];
    }

    private function daysSince(?string $date): int
    {
        return $date ? (int) round(\Carbon\Carbon::parse($date)->startOfDay()->diffInDays(today())) : 0;
    }

    /** Late loans at this step of the follow-up; "new" is a loan nobody followed yet. */
    private function followedAs($loans, ?string $step)
    {
        return match ($step) {
            null => $loans,
            'new' => $loans->whereDoesntHave('defaulterTracking', fn ($tracking) => $tracking->where('status', '!=', 'new')),
            default => $loans->whereHas('defaulterTracking', fn ($tracking) => $tracking->where('status', $step)),
        };
    }

    private function activeTreasurers()
    {
        return User::inCurrentSacco()->role('treasurer')->where('status', 'active')->orderBy('name')->get();
    }

    /**
     * Display the specified loan application.
     */
    public function show(LoanApplication $loan)
    {
        $loan->load([
            'user',
            'treasurer',
            'verifier',
            'approver',
            'disburser',
            'guarantors',
            'repayments' => function($query) {
                $query->orderBy('installment_number');
            },
            'defaulterTracking.assignedTo'
        ]);

        // Today's penalties (display only, nothing is saved)
        \App\Services\LoanPenaltyService::applyCurrentPenalties($loan);

        // Get eligible treasurers for assignment
        $treasurers = User::inCurrentSacco()->role('treasurer')->where('status', 'active')->get();

        // Calculate repayment statistics
        $totalPaid = $loan->repayments ? $loan->repayments->sum('amount_paid') : 0;
        $totalDue = $loan->repayments ? $loan->repayments->sum('amount_due') : 0;

        $upcomingPayments = collect();
        if ($loan->repayments) {
            $upcomingPayments = $loan->repayments()
                ->whereIn('status', ['pending', 'partial'])
                ->where('due_date', '>=', today()->toDateString())
                ->orderBy('due_date')
                ->limit(5)
                ->get();
        }

        return view('admin.loans.show', compact('loan', 'treasurers', 'totalPaid', 'totalDue', 'upcomingPayments'));
    }

    /**
     * Show form to create new loan application (admin creates for member).
     */
    public function create()
    {
        $members = User::inCurrentSacco()->role('member')
            ->where('status', 'active')
            ->withCount(['loanApplications as open_loans' => fn ($loans) => $loans->whereNotIn('status', ['completed', 'rejected'])])
            ->orderBy('name')
            ->get();

        return view('admin.loans.create', compact('members'));
    }

    /**
     * The member who asked on WhatsApp is at the office: the usual form, already filled in
     * with the request. Saving it completes the request instead of adding another one.
     */
    public function complete(LoanApplication $loan)
    {
        if (!$loan->incomplete || $loan->status !== 'pending') {
            return redirect()->route('admin.loans.show', $loan)->with('error', __('loan_action_not_allowed'));
        }

        return redirect()->route('admin.loans.create')->withInput([
            'user_id' => $loan->user_id,
            'amount_applied' => (float) $loan->amount_applied,
            'amortization_method' => $loan->amortization_method,
            'repayment_frequency' => $loan->repayment_frequency,
            'duration_value' => $loan->duration_value,
            'interest_rate' => (float) $loan->interest_rate,
            'apply_late_penalty' => $loan->apply_late_penalty ? '1' : '0',
            'late_penalty_amount' => (float) $loan->late_penalty_amount,
            // The exact amount the member agreed to; the office rounds it by hand when needed
            'adjusted_daily_amount' => (float) $loan->theoretical_daily_amount,
            'keep_exact' => '1',
        ]);
    }

    /**
     * Find member by QR code / membership number for auto-selection
     */
    public function findMemberByQrCode(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'qr_code' => 'required|string|max:100'
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Code QR invalide'], 422);
        }

        $qrCode = trim($request->qr_code);

        // Try to find member by membership_number (which is what QR code contains)
        $member = User::inCurrentSacco()->role('member')
            ->where('status', 'active')
            ->where('membership_number', $qrCode)
            ->first();

        if (!$member) {
            // Also try to extract membership number from formats like "#MEM-2024-001"
            if (preg_match('/MEM-?(\d+)-?(\d+)/i', $qrCode, $matches)) {
                $membershipNumber = strtoupper($matches[0]);
                $member = User::inCurrentSacco()->role('member')
                    ->where('status', 'active')
                    ->where('membership_number', $membershipNumber)
                    ->first();
            }
        }

        if (!$member) {
            return response()->json([
                'success' => false,
                'message' => 'Aucun membre trouvé avec ce code QR : ' . $qrCode
            ], 404);
        }

        return response()->json([
            'success' => true,
            'member' => [
                'id' => $member->id,
                'name' => $member->name,
                'membership_number' => $member->membership_number,
                'email' => $member->email,
                'phone_number' => $member->phone_number,
            ]
        ]);
    }

    /**
     * Store a newly created loan application.
     */
    public function store(StoreLoanApplicationRequest $request)
    {
        $terms = $this->requestedTerms($request);

        try {
            DB::beginTransaction();

            // Ensure application_number is never passed from request - let model generate it
            $data = $request->validated();
            unset($data['application_number']);

            // Ensure user_id is present (from form selection for admin)
            $data['user_id'] = $data['user_id'] ?? $request->input('user_id');

            // The loan belongs to the SACCO of the member; the default SACCO is
            // only for members without any
            $member = User::inCurrentSacco()->find($request->user_id);
            $saccoId = $member?->sacco_id ?? Sacco::default()->id;

            // Determine collateral values based on checkbox
            $hasCollateral = $request->boolean('has_collateral');
            $collateralType = $hasCollateral ? $request->collateral_type : 'N/A';
            $collateralDescription = $hasCollateral ? $request->collateral_description : 'Aucune garantie';
            $collateralValue = $hasCollateral ? $request->collateral_value : 0;

            // Ensure collateral defaults when not checked
            if (!$hasCollateral) {
                $data['has_collateral'] = 0;
                $data['collateral_type'] = 'N/A';
                $data['collateral_description'] = 'Aucune garantie';
                $data['collateral_value'] = 0;
            }

            // Merge validated data with computed fields
            $data = array_merge($data, [
                'sacco_id' => $saccoId,
                'has_collateral' => $hasCollateral,
                'collateral_type' => $collateralType,
                'collateral_description' => $collateralDescription,
                'collateral_value' => $collateralValue,
                'status' => 'pending',
                'created_by' => auth()->id()
            ], $terms);

            // A request sent on WhatsApp is completed, and keeps its number
            if ($loan = $member ? LoanApplication::incompleteFor($member->id) : null) {
                $loan->update($data + ['incomplete' => false]);
            } else {
                $loan = LoanApplication::create($data);
            }

            // Add external guarantors
            $guarantorIds = [];
            foreach ($request->guarantors as $index => $guarantorData) {
                $guarantor = $loan->guarantors()->create([
                    'sacco_id' => $saccoId,
                    'name' => $guarantorData['name'],
                    'phone' => $guarantorData['phone'],
                    'email' => $guarantorData['email'] ?? null,
                    'id_number' => $guarantorData['id_number'],
                    'occupation' => $guarantorData['occupation'] ?? null,
                    'address' => $guarantorData['address'] ?? null,
                    'relationship' => $guarantorData['relationship'] ?? null,
                    'status' => 'pending'
                ]);
                $guarantorIds[$index] = $guarantor->id;
            }

            // Handle document uploads (15MB limit per file)
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $index => $document) {
                    // Generate unique filename
                    $originalName = $document->getClientOriginalName();
                    $fileType = strtolower($document->getClientOriginalExtension());
                    $fileName = time() . '_' . $index . '_' . uniqid() . '.' . $fileType;

                    // Store file
                    $path = $document->storeAs('loan-documents/' . $loan->id, $fileName, 'public');

                    // Get category from form or determine from filename
                    $category = $request->document_categories[$index] ?? $this->determineDocumentCategory($originalName, $index);

                    // Link to guarantor if specified
                    $guarantorId = null;
                    if (isset($request->document_guarantor[$index]) && $request->document_guarantor[$index]) {
                        $guarantorIndex = str_replace('guarantor_', '', $request->document_guarantor[$index]);
                        if (isset($guarantorIds[$guarantorIndex])) {
                            $guarantorId = $guarantorIds[$guarantorIndex];
                        }
                    }

                    // Get description
                    $description = $request->document_descriptions[$index] ?? null;

                    // Create document record
                    LoanDocument::create([
                        'loan_application_id' => $loan->id,
                        'sacco_id' => $saccoId,
                        'uploaded_by' => auth()->id(),
                        'document_name' => $originalName,
                        'original_name' => $originalName,
                        'file_path' => $path,
                        'file_type' => $fileType,
                        'file_size' => $document->getSize(),
                        'mime_type' => $document->getMimeType(),
                        'category' => $category,
                        'guarantor_id' => $guarantorId,
                        'description' => $description,
                        'verification_status' => 'pending'
                    ]);
                }
            }

            DB::commit();

            $documentCount = $request->hasFile('documents') ? count($request->file('documents')) : 0;
            return redirect()->route('admin.loans.applications')
                ->with('success', __('msg_loan_application_created_guarantors_guarantors_doc', ['guarantors' => count($request->guarantors), 'documents' => $documentCount]));

        } catch (\Exception $e) {
            DB::rollBack();

            // Delete uploaded files if any
            if ($request->hasFile('documents')) {
                foreach ($request->file('documents') as $document) {
                    // Clean up any partially uploaded files
                    if (isset($path)) {
                        Storage::disk('public')->delete($path);
                    }
                }
            }

            return redirect()->back()
                ->with('error', __('msg_error_creating_loan_application_error', ['error' => $e->getMessage()]))
                ->withInput();
        }
    }

    /**
     * Terms of a request, computed here and never taken from the page.
     */
    private function requestedTerms(StoreLoanApplicationRequest $request): array
    {
        $terms = [
            'apply_late_penalty' => $request->boolean('apply_late_penalty', true),
            'late_penalty_amount' => $request->late_penalty_amount ?? 2000,
            'adjusted_daily_amount' => null, 'theoretical_daily_amount' => null,
            'total_surplus_amount' => 0, 'surplus_type' => 'none',
        ];
        [$method, $frequency, $duration] = [$request->amortization_method, $request->repayment_frequency, (int) $request->duration_value];

        // 10% per month of 30 days
        if ($frequency && $duration && ($method === 'pato_ndogo' || ($method === 'flat_rate' && $frequency === 'daily'))) {
            $terms['interest_rate'] = round(LoanApplication::patoNdogoRate($frequency, $duration) * 100, 2);
        }
        if ($method !== 'pato_ndogo' || !$frequency || !$duration) {
            return $terms;
        }

        $chosen = $request->adjusted_daily_amount;
        $patoNdogo = LoanApplication::patoNdogoTerms((float) $request->amount_applied, $frequency, $duration, $chosen === null ? null : (float) $chosen);
        $exact = $patoNdogo['theoretical_daily_amount'];
        // One cent of tolerance: the page displays a rounded amount
        if ($patoNdogo['adjusted_daily_amount'] < $exact - 0.01) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'adjusted_daily_amount' => __('lf_adjusted_low', ['amount' => number_format($exact, 2, ',', ' ')]),
            ]);
        }

        return array_merge($terms, $patoNdogo);
    }

    /**
     * Helper method to determine document category based on filename
     */
    private function determineDocumentCategory($filename, $index)
    {
        $filename = strtolower($filename);

        if (strpos($filename, 'guarantor') !== false || strpos($filename, 'id') !== false) {
            return 'guarantor_id';
        }
        if (strpos($filename, 'collateral') !== false) {
            if (strpos($filename, 'photo') !== false || in_array(pathinfo($filename, PATHINFO_EXTENSION), ['jpg', 'jpeg', 'png'])) {
                return 'collateral_photo';
            }
            return 'collateral_document';
        }
        if (strpos($filename, 'income') !== false || strpos($filename, 'salary') !== false || strpos($filename, 'payslip') !== false) {
            return 'proof_of_income';
        }
        if (strpos($filename, 'bank') !== false || strpos($filename, 'statement') !== false) {
            return 'bank_statement';
        }
        if (strpos($filename, 'application') !== false || strpos($filename, 'form') !== false) {
            return 'application_form';
        }

        return 'other';
    }

    /**
     * Assign treasurer to loan application for verification.
     */
    public function assignTreasurer(Request $request, LoanApplication $loan)
    {
        $validator = Validator::make($request->all(), [
            'treasurer_id' => ['required', User::inCurrentSaccoRule()]
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        if (!in_array($loan->status, ['pending', 'under_verification'])) {
            return redirect()->back()->with('error', __('loan_action_not_allowed'));
        }
        if ($loan->incomplete) {
            return redirect()->back()->with('error', __('lr_complete_first'));
        }

        $loan->update([
            'treasurer_id' => $request->treasurer_id,
            'status' => 'under_verification',
            'assigned_at' => now()
        ]);

        // Create notification for treasurer
        // You can implement notification system here

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', __('msg_treasurer_assigned_successfully_for_verification'));
    }

    /**
     * Treasurer verifies the loan (checks collateral and guarantors).
     */
    public function verify(Request $request, LoanApplication $loan)
    {
        // Check if the logged-in user is the assigned treasurer
        if (auth()->id() != $loan->treasurer_id && !auth()->user()->hasRole('admin')) {
            return redirect()->back()
                ->with('error', __('msg_you_are_not_authorized_to_verify_this_loan'));
        }

        $validator = Validator::make($request->all(), [
            'verification_notes' => 'required|string|max:500',
            'guarantors_verified' => 'required|boolean',
            'collateral_verified' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        if (!in_array($loan->status, ['pending', 'under_verification'])) {
            return redirect()->back()->with('error', __('loan_action_not_allowed'));
        }

        if ($loan->incomplete) {
            return redirect()->back()->with('error', __('lr_complete_first'));
        }

        // Update guarantor statuses if they were verified
        if ($request->guarantors_verified) {
            $loan->guarantors()->update(['status' => 'approved']);
        }

        DB::transaction(function () use ($loan, $request) {
            $loan->update([
                'status' => 'verified',
                'verification_notes' => $request->verification_notes,
                'verified_by' => auth()->id(),
                'verified_at' => now()
            ]);

            // Create activity log
            // You can implement activity logging here
        });

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', __('msg_loan_verified_successfully_ready_for_admin_approva'));
    }

    /**
     * Admin approves the verified loan.
     */
    public function approve(Request $request, LoanApplication $loan)
    {
        // Only admin can approve
        if (!auth()->user()->hasRole('admin')) {
            return redirect()->back()
                ->with('error', __('msg_only_administrators_can_approve_loans'));
        }

        // Check if loan is verified
        if ($loan->status !== 'verified') {
            return redirect()->back()
                ->with('error', __('msg_loan_must_be_verified_before_approval'));
        }

        // Pato Ndogo: 10% per month of 30 days, whatever rate was typed
        $isPatoNdogo = $request->amortization_method === 'pato_ndogo';

        $validator = Validator::make($request->all(), [
            'amount_approved' => 'required|numeric|min:1|max:' . $loan->amount_applied,
            'interest_rate' => $isPatoNdogo ? 'nullable|numeric' : 'required|numeric|min:0|max:100',
            'duration_months' => 'nullable|integer|min:1|max:60',
            'duration_value' => 'required|integer|min:1|max:' . ($request->repayment_frequency === 'monthly' ? 60 : 365),
            'repayment_frequency' => 'required|in:daily,weekly,monthly',
            'amortization_method' => 'required|in:french,flat_rate,constant_capital,pato_ndogo',
            'approval_notes' => 'nullable|string|max:500',
            'apply_late_penalty' => 'nullable|boolean',
            'late_penalty_amount' => 'nullable|numeric|min:0',
            'adjusted_daily_amount' => 'nullable|numeric|min:0.01',
            'theoretical_daily_amount' => 'nullable|numeric|min:0',
            'total_surplus_amount' => 'nullable|numeric|min:0',
            'surplus_type' => 'nullable|in:surplus,shortfall,none'
        ]);

        if ($validator->fails()) {
            // The page only displays the 'error' message
            return redirect()->back()
                ->with('error', $validator->errors()->first())
                ->withErrors($validator)
                ->withInput();
        }

        // Use the model's calculateRepayment method
        $calculation = $loan->calculateRepayment(
            $request->amount_approved,
            ($request->interest_rate ?? 0) / 100,
            $request->repayment_frequency,
            $request->duration_value,
            $request->amortization_method
        );

        // Handle the adjusted installment for pato_ndogo
        $interestRate = $isPatoNdogo
            ? round(LoanApplication::patoNdogoRate($request->repayment_frequency, (int) $request->duration_value) * 100, 2)
            : $request->interest_rate;
        $adjustedDailyAmount = $request->adjusted_daily_amount ?? null;
        // Use EXACT theoretical value from calculation, not rounded form value
        $theoreticalDailyAmount = $isPatoNdogo ? $calculation['periodic_payment'] : null;
        $totalSurplusAmount = 0;
        $surplusType = 'none';

        $periodicPayment = $calculation['periodic_payment'];
        $totalRepayable = $calculation['total_repayable'];
        $totalInterest = $calculation['total_interest'];

        if ($isPatoNdogo) {
            $suggestedAmount = LoanApplication::roundedDailyAmount($theoreticalDailyAmount);
            $adjustedDailyAmount = round((float) ($adjustedDailyAmount ?? $suggestedAmount), 2);

            // The adjusted amount of the application was chosen for its own amount and duration.
            $termsChanged = (float) $request->amount_approved !== (float) $loan->amount_applied
                || (int) $request->duration_value !== (int) $loan->duration_value
                || $request->repayment_frequency !== ($loan->repayment_frequency ?? 'daily');
            $isOutdated = $termsChanged
                && $loan->adjusted_daily_amount !== null
                && $adjustedDailyAmount === (float) $loan->adjusted_daily_amount
                && $adjustedDailyAmount !== $suggestedAmount;

            $error = null;
            // One cent of tolerance: the page displays a rounded theoretical amount.
            if ($adjustedDailyAmount < $theoreticalDailyAmount - 0.01) {
                $error = 'adjusted_amount_too_low';
            } elseif ($isOutdated) {
                $error = 'adjusted_amount_outdated';
            }
            if ($error) {
                return redirect()->back()
                    ->with('error', __($error, [
                        'adjusted' => number_format($adjustedDailyAmount, 2, ',', ' '),
                        'theoretical' => number_format($theoreticalDailyAmount, 2, ',', ' '),
                        'suggested' => number_format($suggestedAmount, 0, ',', ' '),
                    ]))
                    ->withInput();
            }

            $periodicPayment = $adjustedDailyAmount;
            $totalRepayable = $adjustedDailyAmount * $request->duration_value;
            $totalInterest = $totalRepayable - $request->amount_approved;

            // Computed here, never taken from the page.
            if (round($adjustedDailyAmount - $theoreticalDailyAmount, 2) > 0) {
                $totalSurplusAmount = round($totalRepayable - $calculation['total_repayable'], 2);
                $surplusType = 'surplus';
            }
        }

        DB::transaction(function () use ($loan, $request, $calculation, $periodicPayment, $totalRepayable, $totalInterest, $interestRate, $isPatoNdogo, $adjustedDailyAmount, $theoreticalDailyAmount, $totalSurplusAmount, $surplusType) {
            $loan->update([
                'status' => 'approved',
                'amount_approved' => $request->amount_approved,
                'interest_rate' => $interestRate,
                'duration_months' => $request->repayment_frequency === 'monthly' ? $request->duration_value : null,
                'duration_value' => $request->duration_value,
                'repayment_frequency' => $request->repayment_frequency,
                'amortization_method' => $request->amortization_method,
                'monthly_repayment' => round($periodicPayment, 2),
                'total_repayable' => round($totalRepayable, 2),
                'approval_notes' => $request->approval_notes,
                'approved_by' => auth()->id(),
                'approved_at' => now(),
                'first_payment_date' => $calculation['first_payment_date'],
                'maturity_date' => $calculation['maturity_date'],
                'apply_late_penalty' => $request->boolean('apply_late_penalty', true),
                'late_penalty_amount' => $request->late_penalty_amount ?? 2000,
                'adjusted_daily_amount' => $isPatoNdogo ? ($adjustedDailyAmount ?? null) : null,
                'theoretical_daily_amount' => $isPatoNdogo ? ($theoreticalDailyAmount ?? null) : null,
                'total_surplus_amount' => $isPatoNdogo ? $totalSurplusAmount : 0,
                'surplus_type' => $isPatoNdogo ? $surplusType : 'none'
            ]);

            // Create repayment schedule
            $loan->createRepaymentSchedule();
        });

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', __('msg_loan_approved_successfully'));
    }

    /**
     * Refund the rounding surplus of a repaid loan, move it to savings, or pay penalties with it.
     */
    public function settleSurplus(Request $request, LoanApplication $loan)
    {
        $validator = Validator::make($request->all(), [
            'destination' => 'required|in:refund,savings',
            'pay_penalties' => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return redirect()->back()->with('error', $validator->errors()->first());
        }

        try {
            LoanSurplusService::settle($loan, $request->destination, $request->boolean('pay_penalties'), auth()->user());
        } catch (\DomainException $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }

        return redirect()->route('admin.loans.show', $loan)->with('success', __('surplus_settled'));
    }

    /**
     * Reject loan application (can be done by treasurer or admin).
     */
    public function reject(Request $request, LoanApplication $loan)
    {
        // Check if user is authorized (admin or assigned treasurer)
        if (!auth()->user()->hasRole('admin') && auth()->id() != $loan->treasurer_id) {
            return redirect()->back()
                ->with('error', __('msg_you_are_not_authorized_to_reject_this_loan'));
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:500'
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        // The money of a disbursed loan is already with the member
        if (!in_array($loan->status, ['pending', 'under_verification', 'verified', 'approved'])) {
            return redirect()->back()->with('error', __('loan_action_not_allowed'));
        }

        $loan->update([
            'status' => 'rejected',
            'rejection_reason' => $request->rejection_reason,
            'rejected_by' => auth()->id(),
            'rejected_at' => now()
        ]);

        return redirect()->route('admin.loans.applications')
            ->with('success', __('msg_loan_application_rejected'));
    }

        public function downloadDocument($documentId)
{
    $document = LoanDocument::findOrFail($documentId);

    // Check authorization
    $loan = $document->loanApplication;
    if (!$loan) {
        return redirect()->back()->with('error', __('msg_document_not_associated_with_any_loan'));
    }

    // Check if user is authorized (admin, treasurer assigned to this loan, or the loan owner)
    $user = auth()->user();
    $isAdmin = $user->hasRole('admin');
    $isAssignedTreasurer = ($loan->treasurer_id == $user->id);
    $isLoanOwner = ($loan->user_id == $user->id);

    if (!$isAdmin && !$isAssignedTreasurer && !$isLoanOwner) {
        return redirect()->back()->with('error', __('msg_you_are_not_authorized_to_download_this_document'));
    }

    // Check if file exists
    if (!Storage::disk('public')->exists($document->file_path)) {
        return redirect()->back()->with('error', __('msg_document_file_not_found'));
    }

    // Get file from storage
    $filePath = Storage::disk('public')->path($document->file_path);

    // Return file download with proper headers
    return response()->download(
        $filePath,
        $document->original_name ?? $document->document_name,
        [
            'Content-Type' => $document->mime_type ?? 'application/octet-stream',
            'Content-Length' => $document->file_size
        ]
    );
}


    /**
 * Disburse approved loan.
 */
public function disburse(Request $request, LoanApplication $loan)
{
    if ($loan->status !== 'approved') {
        return redirect()->back()
            ->with('error', __('msg_only_approved_loans_can_be_disbursed'));
    }

    $disbursed = DB::transaction(function () use ($loan, $request) {
        // A double click must not pay the loan twice
        if (LoanApplication::whereKey($loan->id)->lockForUpdate()->value('status') !== 'approved') {
            return false;
        }

        $loan->update([
            'status' => 'disbursed',
            'disbursed_by' => auth()->id(),
            'disbursed_at' => now()
        ]);

        $loan->startScheduleAtDisbursement();

        // Create a transaction record
        PaymentTransaction::create([
            'transaction_number' => 'TXN-' . date('Y') . '-' . str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT),
            'user_id' => $loan->user_id,
            'sacco_id' => $loan->sacco_id,
            'amount' => $loan->amount_approved,
            'payment_type' => 'loan_disbursement',
            'payment_method' => $request->disbursement_method ?? 'cash',
            'payment_date' => now(),
            'receipt_number' => 'DR-' . date('Ymd') . '-' . str_pad($loan->id, 5, '0', STR_PAD_LEFT),
            'notes' => $request->disbursement_notes ?? 'Loan disbursement',
            'recorded_by' => auth()->id(),
            'status' => 'completed'
        ]);

        return true;
    });

    if (!$disbursed) {
        return redirect()->back()
            ->with('error', __('msg_only_approved_loans_can_be_disbursed'));
    }

    return redirect()->route('admin.loans.show', $loan)
        ->with('success', __('msg_loan_disbursed_successfully'));
}

    /**
     * Mark loan as completed.
     */
    public function markCompleted(LoanApplication $loan)
    {
        if ($loan->status !== 'disbursed') {
            return redirect()->back()
                ->with('error', __('msg_only_disbursed_loans_can_be_marked_as_completed'));
        }

        if ($loan->balance > 0) {
            return redirect()->back()
                ->with('error', __('msg_cannot_mark_loan_as_completed_with_outstanding_bal'));
        }

        $loan->update(['status' => 'completed']);

        // Close defaulter tracking if exists
        if ($loan->defaulterTracking) {
            $loan->defaulterTracking->delete();
        }

        return redirect()->route('admin.loans.show', $loan)
            ->with('success', __('msg_loan_marked_as_completed'));
    }

    /**
     * Record a call or a visit to a late member. Each one moves to the next step.
     */
    public function followUp(Request $request, LoanApplication $loan)
    {
        $data = $request->validate([
            'follow_up_notes' => 'required|string|max:500',
            'next_follow_up' => 'nullable|date|after:today',
        ]);

        if (!$tracking = $this->trackingOf($loan)) {
            return redirect()->back()->with('error', __('lo_not_late'));
        }

        $next = ['new' => 'follow_up_1', 'follow_up_1' => 'follow_up_2', 'follow_up_2' => 'final_notice', 'final_notice' => 'legal_action'];
        $tracking->update([
            'status' => $next[$tracking->status] ?? $tracking->status,
            'follow_up_notes' => $data['follow_up_notes'],
            'last_follow_up' => now(),
            'next_follow_up' => $data['next_follow_up'] ?? null,
        ]);

        return redirect()->back()->with('success', __('msg_follow_up_recorded_successfully'));
    }

    /**
     * Choose the treasurer who follows a late loan.
     */
    public function assignFollowUp(Request $request, LoanApplication $loan)
    {
        $data = $request->validate(['assigned_to' => ['required', User::inCurrentSaccoRule()]]);

        if (!$tracking = $this->trackingOf($loan)) {
            return redirect()->back()->with('error', __('lo_not_late'));
        }
        $tracking->update(['assigned_to' => $data['assigned_to']]);

        return redirect()->back()->with('success', __('msg_defaulter_assigned_for_follow_up'));
    }

    /** Follow-up of a late loan, with today's figures. Null when the loan is not late. */
    private function trackingOf(LoanApplication $loan): ?DefaulterTracking
    {
        $loan = LoanApplication::whereKey($loan->id)->late()->withLateSince()->first();
        if (!$loan) {
            return null;
        }

        return DefaulterTracking::updateOrCreate(['loan_application_id' => $loan->id], [
            'user_id' => $loan->user_id,
            'sacco_id' => $loan->sacco_id,
            'amount_overdue' => $loan->repayments()->overdue()->get()->sum('principal_balance'),
            'days_overdue' => $loan->late_days,
        ])->refresh();
    }

    /**
     * Export loans report.
     */
    public function exportReport(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'type' => 'nullable|in:completed,defaulters',
            'status' => 'nullable|string',
            'search' => 'nullable|string|max:255',
            'date_from' => 'nullable|date',
            'date_to' => 'nullable|date|after_or_equal:date_from'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        $query = $this->loansMatching(['search' => trim((string) $request->search), 'since' => null])->with(['user', 'treasurer', 'repayments'])
            ->when($request->type === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->when($request->type === 'defaulters', fn ($q) => $q->late());

        // On the defaulters page, the status is the one of the follow-up
        if ($request->status && $request->status != 'all') {
            $request->type === 'defaulters'
                ? $this->followedAs($query, $request->status)
                : $query->where('status', $request->status);
        }

        if ($request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $loans = $query->latest()->get();

        return response()->streamDownload(function () use ($loans) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF"); // Excel needs it to read the accents

            // A name starting with one of these signs would run as a formula in Excel
            $text = fn ($value) => preg_match('/^[=+\-@\t\r]/', (string) $value) ? "'" . $value : (string) $value;

            fputcsv($file, [
                __('application_number'), __('member'), __('membership_number'), __('status'), __('disbursed_date'),
                __('amount_approved'), __('total_repayable'), __('total_paid'), __('remaining_balance'),
            ], ';', '"', '');

            foreach ($loans as $loan) {
                $paid = $loan->repayments->sum('amount_paid');
                fputcsv($file, [
                    $loan->application_number,
                    $text($loan->user?->name),
                    $text($loan->user?->membership_number),
                    translate_status($loan->status),
                    $loan->disbursed_at?->format('d/m/Y'),
                    $loan->amount_approved,
                    $loan->total_repayable,
                    number_format($paid, 2, '.', ''),
                    number_format(max(0, $loan->total_repayable - $paid), 2, '.', ''),
                ], ';', '"', '');
            }

            fclose($file);
        }, 'credits-' . date('Y-m-d') . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * Get loan statistics for dashboard.
     */
    public function getStatistics()
    {
        $saccoId = auth()->user()->sacco_id;

        $stats = [
            'labels' => ['Pending', 'Under Verification', 'Verified', 'Approved', 'Disbursed', 'Completed', 'Defaulted'],
            'data' => [
                LoanApplication::pending()->where('sacco_id', $saccoId)->count(),
                LoanApplication::underVerification()->where('sacco_id', $saccoId)->count(),
                LoanApplication::verified()->where('sacco_id', $saccoId)->count(),
                LoanApplication::approved()->where('sacco_id', $saccoId)->count(),
                LoanApplication::disbursed()->where('sacco_id', $saccoId)->count(),
                LoanApplication::completed()->where('sacco_id', $saccoId)->count(),
                LoanApplication::defaulted()->where('sacco_id', $saccoId)->count()
            ],
            'amounts' => [
                'pending' => LoanApplication::pending()->where('sacco_id', $saccoId)->sum('amount_applied'),
                'approved' => LoanApplication::approved()->where('sacco_id', $saccoId)->sum('amount_approved'),
                'disbursed' => LoanApplication::disbursed()->where('sacco_id', $saccoId)->sum('amount_approved'),
                'repaid' => LoanRepayment::whereHas('loanApplication', function($q) use ($saccoId) {
                    $q->where('sacco_id', $saccoId);
                })->sum('amount_paid'),
                'outstanding' => LoanApplication::disbursed()->where('sacco_id', $saccoId)->get()->sum('balance')
            ]
        ];

        return response()->json($stats);
    }

    /**
     * Bulk assign treasurer to multiple loans.
     */
    public function bulkAssignTreasurer(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'loan_ids' => 'required|array|min:1',
            'loan_ids.*' => 'exists:loan_applications,id',
            'treasurer_id' => ['required', User::inCurrentSaccoRule()]
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $updated = LoanApplication::whereIn('id', $request->loan_ids)
            ->where('status', 'pending')
            ->where('incomplete', false)
            ->update([
                'treasurer_id' => $request->treasurer_id,
                'status' => 'under_verification',
                'assigned_at' => now()
            ]);

        return response()->json([
            'success' => true,
            'message' => __('msg_loans_assigned_to_the_treasurer_count', ['count' => $updated])
        ]);
    }

    /**
     * Every loan request, whatever its status.
     */
    public function applications(Request $request)
    {
        $statuses = ['pending', 'under_verification', 'verified', 'approved', 'disbursed', 'completed', 'defaulted', 'rejected'];
        $status = in_array($request->query('status'), $statuses, true) ? $request->query('status') : 'all';
        $filter = $this->listFilter($request);
        $query = $this->loansMatching($filter);

        return view('admin.loans.applications', $filter + [
            // The figures follow the search and the period; the tabs only choose the rows of the list
            'counts' => (clone $query)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total),
            'totalAmount' => (float) (clone $query)->sum('amount_applied'),
            'applications' => (clone $query)->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->with(['user', 'treasurer'])->latest()->latest('id')->paginate(15)->withQueryString(),
            'treasurers' => $this->activeTreasurers(),
            'statuses' => $statuses, 'status' => $status,
        ]);
    }

}
