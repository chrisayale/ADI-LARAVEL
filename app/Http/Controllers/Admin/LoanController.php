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
     * Display a listing of loan applications.
     */
    public function index(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $query = LoanApplication::with(['user', 'treasurer', 'verifier', 'approver'])
            ->where('sacco_id', $saccoId);

        // Filter by status
        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        // Search by user
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('application_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('membership_number', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Filter by amount range
        if ($request->has('min_amount') && $request->min_amount) {
            $query->where('amount_applied', '>=', $request->min_amount);
        }
        if ($request->has('max_amount') && $request->max_amount) {
            $query->where('amount_applied', '<=', $request->max_amount);
        }

        // Filter by treasurer
        if ($request->has('treasurer_id') && $request->treasurer_id) {
            $query->where('treasurer_id', $request->treasurer_id);
        }

        $loans = $query->latest()->paginate(15)->withQueryString();

        // Get counts for summary cards (with SACCO filter)
        $summary = [
            'pending' => LoanApplication::pending()->where('sacco_id', $saccoId)->count(),
            'under_verification' => LoanApplication::underVerification()->where('sacco_id', $saccoId)->count(),
            'verified' => LoanApplication::verified()->where('sacco_id', $saccoId)->count(),
            'approved' => LoanApplication::approved()->where('sacco_id', $saccoId)->count(),
            'disbursed' => LoanApplication::disbursed()->where('sacco_id', $saccoId)->count(),
            'completed' => LoanApplication::completed()->where('sacco_id', $saccoId)->count(),
            'defaulted' => LoanApplication::defaulted()->where('sacco_id', $saccoId)->count(),
            'total' => LoanApplication::where('sacco_id', $saccoId)->count()
        ];

        // Get active treasurers for filter dropdown
        $treasurers = User::role('treasurer')->where('status', 'active')->where('sacco_id', $saccoId)->get();

        return view('admin.loans.index', compact('loans', 'summary', 'treasurers'));
    }

    /**
     * Display pending loan applications.
     */
    public function pending(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $query = LoanApplication::with(['user'])
            ->where('sacco_id', $saccoId)
            ->where('status', 'pending');

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%");
            });
        }

        $loans = $query->latest()->paginate(15);

        $totalPending = LoanApplication::pending()->where('sacco_id', $saccoId)->count();
        $totalAmount = LoanApplication::pending()->where('sacco_id', $saccoId)->sum('amount_applied');

        return view('admin.loans.pending', compact('loans', 'totalPending', 'totalAmount'));
    }

    /**
     * Display applications under verification.
     */
    public function underVerification(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $query = LoanApplication::with(['user', 'treasurer'])
            ->where('sacco_id', $saccoId)
            ->where('status', 'under_verification');

        if ($request->has('treasurer_id')) {
            $query->where('treasurer_id', $request->treasurer_id);
        }

        $loans = $query->latest()->paginate(15);

        $treasurers = User::role('treasurer')->where('status', 'active')->where('sacco_id', $saccoId)->get();

        return view('admin.loans.under-verification', compact('loans', 'treasurers'));
    }

    /**
     * Display verified loan applications (ready for admin approval).
     */
    public function verified(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $loans = LoanApplication::with(['user', 'treasurer', 'verifier'])
            ->where('sacco_id', $saccoId)
            ->where('status', 'verified')
            ->latest()
            ->paginate(15);

        return view('admin.loans.verified', compact('loans'));
    }

    /**
     * Display approved loans.
     */
    public function approved(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $query = LoanApplication::with(['user', 'approver'])
            ->where('sacco_id', $saccoId)
            ->where('status', 'approved');

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%");
            });
        }

        $approvedLoans = $query->latest()->paginate(15);

        // Summary statistics (with SACCO filter)
        $totalApproved = LoanApplication::where('sacco_id', $saccoId)->where('status', 'approved')->count();
        $totalApprovedAmount = LoanApplication::where('sacco_id', $saccoId)->where('status', 'approved')->sum('amount_approved');
        $totalInterest = LoanApplication::where('sacco_id', $saccoId)->where('status', 'approved')
            ->select(DB::raw('SUM(total_repayable - amount_approved) as total'))
            ->first()->total ?? 0;
        $awaitingDisbursement = LoanApplication::where('sacco_id', $saccoId)->where('status', 'approved')->count();

        return view('admin.loans.approved', compact('approvedLoans', 'totalApproved', 'totalApprovedAmount', 'totalInterest', 'awaitingDisbursement'));
    }

    /**
     * Display disbursed loans.
     */
    public function disbursed(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $query = LoanApplication::with(['user', 'disburser', 'repayments'])
            ->where('sacco_id', $saccoId)
            ->where('status', 'disbursed');

        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('user', function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%");
            });
        }

        $disbursedLoans = $query->latest()->paginate(15);

        // Calculate totals (with SACCO filter)
        $totalDisbursed = LoanApplication::where('sacco_id', $saccoId)->where('status', 'disbursed')->sum('amount_approved');
        $totalRepaid = LoanRepayment::whereIn('loan_application_id',
            LoanApplication::where('sacco_id', $saccoId)->where('status', 'disbursed')->pluck('id')
        )->sum('amount_paid');
        $outstandingBalance = $totalDisbursed - $totalRepaid;
        $activeLoans = LoanApplication::where('sacco_id', $saccoId)->where('status', 'disbursed')->count();

        return view('admin.loans.disbursed', compact(
            'disbursedLoans',
            'totalDisbursed',
            'totalRepaid',
            'outstandingBalance',
            'activeLoans'
        ));
    }

    /**
     * Display completed loans.
     */
    public function completed(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $completedLoans = LoanApplication::with(['user'])
            ->where('sacco_id', $saccoId)
            ->where('status', 'completed')
            ->withMax('repayments as completed_on', 'paid_date')
            ->latest()
            ->paginate(15);

        $totalCompleted = LoanApplication::where('sacco_id', $saccoId)->where('status', 'completed')->count();
        $totalRepaid = LoanApplication::where('sacco_id', $saccoId)->where('status', 'completed')->sum('total_repayable');

        return view('admin.loans.completed', compact('completedLoans', 'totalCompleted', 'totalRepaid'));
    }

    /**
     * Display defaulters list.
     */
    public function defaulters(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        $query = DefaulterTracking::with(['user', 'loanApplication', 'assignedTo'])
            ->whereHas('loanApplication', function($q) use ($saccoId) {
                $q->where('sacco_id', $saccoId);
            });

        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('assigned_to')) {
            $query->where('assigned_to', $request->assigned_to);
        }

        $defaulters = $query->latest()->paginate(15);

        // Summary statistics (with SACCO filter via loanApplication)
        $totalDefaulters = DefaulterTracking::whereHas('loanApplication', function($q) use ($saccoId) {
            $q->where('sacco_id', $saccoId);
        })->count();
        $totalOverdue = DefaulterTracking::whereHas('loanApplication', function($q) use ($saccoId) {
            $q->where('sacco_id', $saccoId);
        })->sum('amount_overdue');
        $avgOverdueDays = DefaulterTracking::whereHas('loanApplication', function($q) use ($saccoId) {
            $q->where('sacco_id', $saccoId);
        })->avg('days_overdue') ?? 0;

        $treasurers = User::role('treasurer')->where('status', 'active')->where('sacco_id', $saccoId)->get();

        return view('admin.loans.defaulters', compact(
            'defaulters',
            'totalDefaulters',
            'totalOverdue',
            'avgOverdueDays',
            'treasurers'
        ));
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
            ->orderBy('name')
            ->get();

        return view('admin.loans.create', compact('members'));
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
            ]);

            // Create loan application
            $loan = LoanApplication::create($data);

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
            return redirect()->route('admin.loans.index')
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

        return redirect()->route('admin.loans.index')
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
     * Follow up on defaulter.
     */
    public function followUpDefaulter(Request $request, DefaulterTracking $defaulter)
    {
        $validator = Validator::make($request->all(), [
            'follow_up_notes' => 'required|string|max:500',
            'next_follow_up' => 'nullable|date|after:today'
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        // Update status based on current status
        $statusMap = [
            'new' => 'follow_up_1',
            'follow_up_1' => 'follow_up_2',
            'follow_up_2' => 'final_notice',
            'final_notice' => 'legal_action'
        ];

        $newStatus = $statusMap[$defaulter->status] ?? $defaulter->status;

        $defaulter->update([
            'status' => $newStatus,
            'follow_up_notes' => $request->follow_up_notes,
            'last_follow_up' => now(),
            'next_follow_up' => $request->next_follow_up
        ]);

        return redirect()->back()
            ->with('success', __('msg_follow_up_recorded_successfully'));
    }

    /**
     * Assign defaulter to treasurer for follow up.
     */
    public function assignDefaulter(Request $request, DefaulterTracking $defaulter)
    {
        $validator = Validator::make($request->all(), [
            'assigned_to' => ['required', User::inCurrentSaccoRule()]
        ]);

        if ($validator->fails()) {
            return redirect()->back()->withErrors($validator);
        }

        $defaulter->update([
            'assigned_to' => $request->assigned_to
        ]);

        return redirect()->back()
            ->with('success', __('msg_defaulter_assigned_for_follow_up'));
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

        $query = LoanApplication::with(['user', 'treasurer', 'repayments'])
            ->when($request->type === 'completed', fn ($q) => $q->where('status', 'completed'))
            ->when($request->type === 'defaulters', fn ($q) => $q->whereHas('defaulterTracking'))
            ->when($request->search, fn ($q, $search) => $q->whereHas('user', fn ($user) => $user
                ->where(fn ($names) => $names->where('name', 'like', "%{$search}%")
                    ->orWhere('membership_number', 'like', "%{$search}%"))));

        // On the defaulters page, the status is the one of the follow-up
        if ($request->status && $request->status != 'all') {
            $request->type === 'defaulters'
                ? $query->whereHas('defaulterTracking', fn ($q) => $q->where('status', $request->status))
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
     * Display applications (pending and under verification) with filters.
     */
    public function applications(Request $request)
    {
        $query = LoanApplication::with(['user', 'treasurer', 'verifier', 'approver']);

        // Filter by status
        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        } else {
            // Default: only pending and under_verification
            $query->whereIn('status', ['pending', 'under_verification']);
        }

        // Search by user
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('application_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('membership_number', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Filter by date range
        if ($request->has('date_from') && $request->date_from) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        // Filter by amount range
        if ($request->has('min_amount') && $request->min_amount) {
            $query->where('amount_applied', '>=', $request->min_amount);
        }
        if ($request->has('max_amount') && $request->max_amount) {
            $query->where('amount_applied', '<=', $request->max_amount);
        }

        // Filter by treasurer
        if ($request->has('treasurer_id') && $request->treasurer_id) {
            $query->where('treasurer_id', $request->treasurer_id);
        }

        // Filter by date_range preset (today, week, month, etc.)
        if ($request->has('date_range') && $request->date_range) {
            $dateRange = $request->date_range;
            $now = now();
            switch ($dateRange) {
                case 'today':
                    $query->whereDate('created_at', $now->toDateString());
                    break;
                case 'week':
                    $query->whereBetween('created_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()]);
                    break;
                case 'month':
                    $query->whereMonth('created_at', $now->month)
                          ->whereYear('created_at', $now->year);
                    break;
                case 'quarter':
                    $query->whereBetween('created_at', [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()]);
                    break;
                case 'year':
                    $query->whereYear('created_at', $now->year);
                    break;
            }
        }

        $applications = $query->latest()->paginate(15)->withQueryString();

        // Calculate summary statistics (respecting filters for consistency)
        $baseQuery = LoanApplication::query();

        // Apply same filters to base query for stats
        if ($request->has('status') && $request->status != 'all') {
            $baseQuery->where('status', $request->status);
        } else {
            $baseQuery->whereIn('status', ['pending', 'under_verification']);
        }
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $baseQuery->where(function($q) use ($search) {
                $q->where('application_number', 'like', "%{$search}%")
                  ->orWhereHas('user', function($userQuery) use ($search) {
                      $userQuery->where('name', 'like', "%{$search}%")
                                ->orWhere('membership_number', 'like', "%{$search}%")
                                ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }
        if ($request->has('date_from') && $request->date_from) {
            $baseQuery->whereDate('created_at', '>=', $request->date_from);
        }
        if ($request->has('date_to') && $request->date_to) {
            $baseQuery->whereDate('created_at', '<=', $request->date_to);
        }
        if ($request->has('min_amount') && $request->min_amount) {
            $baseQuery->where('amount_applied', '>=', $request->min_amount);
        }
        if ($request->has('max_amount') && $request->max_amount) {
            $baseQuery->where('amount_applied', '<=', $request->max_amount);
        }
        if ($request->has('treasurer_id') && $request->treasurer_id) {
            $baseQuery->where('treasurer_id', $request->treasurer_id);
        }
        if ($request->has('date_range') && $request->date_range) {
            $dateRange = $request->date_range;
            $now = now();
            switch ($dateRange) {
                case 'today':
                    $baseQuery->whereDate('created_at', $now->toDateString());
                    break;
                case 'week':
                    $baseQuery->whereBetween('created_at', [$now->copy()->startOfWeek(), $now->copy()->endOfWeek()]);
                    break;
                case 'month':
                    $baseQuery->whereMonth('created_at', $now->month)
                              ->whereYear('created_at', $now->year);
                    break;
                case 'quarter':
                    $baseQuery->whereBetween('created_at', [$now->copy()->startOfQuarter(), $now->copy()->endOfQuarter()]);
                    break;
                case 'year':
                    $baseQuery->whereYear('created_at', $now->year);
                    break;
            }
        }

        $pendingCount = (clone $baseQuery)->where('status', 'pending')->count();
        $verificationCount = (clone $baseQuery)->where('status', 'under_verification')->count();
        $totalAmount = (clone $baseQuery)->sum('amount_applied');

        // Get active treasurers for filter dropdown
        $treasurers = User::inCurrentSacco()->role('treasurer')->where('status', 'active')->get();

        return view('admin.loans.applications', compact(
            'applications',
            'pendingCount',
            'verificationCount',
            'totalAmount',
            'treasurers'
        ));
    }

}
