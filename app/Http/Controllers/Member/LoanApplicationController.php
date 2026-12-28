<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Concerns\CountsDebt;
use App\Http\Controllers\Concerns\SavesLoanPapers;
use App\Http\Controllers\Controller;
use App\Http\Requests\StoreLoanApplicationRequest;
use App\Models\LoanApplication;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class LoanApplicationController extends Controller
{
    use CountsDebt, SavesLoanPapers;

    /** The tabs of "my requests" */
    private const STEPS = [
        'waiting' => ['pending', 'under_verification', 'verified'],
        'approved' => ['approved'],
        'granted' => ['disbursed', 'completed', 'defaulted'],
        'rejected' => ['rejected'],
    ];

    /** The request form; a request sent on WhatsApp is completed here. */
    public function create()
    {
        $started = LoanApplication::incompleteFor(auth()->id());
        if ($started && ! session()->hasOldInput()) {
            session()->now('_old_input', $started->formValues());
        }

        return view('member.loans.apply', [
            'started' => $started,
            'open' => auth()->user()->loanApplications()->where('incomplete', false)->whereIn('status', self::STEPS['waiting'])->count(),
        ]);
    }

    /**
     * Store loan application
     */
    public function store(StoreLoanApplicationRequest $request)
    {
        // The office decides the penalty when it approves
        $office = ['apply_late_penalty', 'late_penalty_amount'];
        $terms = Arr::except($request->terms(), $office);
        $stored = [];
        DB::beginTransaction();

        try {
            // Ensure application_number is never passed from request - let model generate it
            $data = Arr::except($request->validated(), $office);
            unset($data['application_number']);

            // Force l'ajout de l'utilisateur connecté (member crée pour lui-même)
            $data['user_id'] = auth()->id();

            // The default SACCO is only for members without any
            $saccoId = auth()->user()->sacco_id ?? Sacco::default()->id;

            // Determine collateral values based on checkbox
            $hasCollateral = $request->boolean('has_collateral');
            $collateralType = $hasCollateral ? $request->collateral_type : 'N/A';
            $collateralDescription = $hasCollateral ? $request->collateral_description : 'Aucune garantie';
            $collateralValue = $hasCollateral ? $request->collateral_value : 0;

            // Merge remaining computed fields
            $data = array_merge($data, [
                'sacco_id' => $saccoId,
                'has_collateral' => $hasCollateral,
                'collateral_type' => $collateralType,
                'collateral_description' => $collateralDescription,
                'collateral_value' => $collateralValue,
                'status' => 'pending',
                'created_by' => auth()->id(),
            ], $terms);

            // Create loan application
            // A request sent on WhatsApp is completed, and keeps its number
            if ($loan = LoanApplication::incompleteFor(auth()->id())) {
                $loan->update($data + ['incomplete' => false]);
            } else {
                $loan = LoanApplication::create($data);
            }

            $this->savePapers($loan, $request, $stored);

            DB::commit();

            return redirect()->route('member.loans.applications')
                ->with('success', __('msg_loan_application_submitted_reference_number', ['number' => $loan->application_number]));

        } catch (\Exception $e) {
            DB::rollBack();
            Storage::disk('public')->delete($stored);
            Log::error('Loan application error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', __('msg_failed_to_submit_loan_application_please_try_again'))
                ->withInput();
        }
    }

    /** Every request of the member, and how far each one is. */
    public function index(Request $request)
    {
        $status = is_string($request->query('status')) && isset(self::STEPS[$request->query('status')]) ? $request->query('status') : 'all';
        $mine = fn () => auth()->user()->loanApplications();
        $counts = $mine()->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('member.loans.applications', [
            'applications' => $mine()->withCount(['guarantors', 'documents'])->when($status !== 'all', fn ($query) => $query->whereIn('status', self::STEPS[$status]))
                ->latest()->latest('id')->paginate(10)->withQueryString(),
            'counts' => ['all' => $counts->sum()] + array_map(fn ($statuses) => $counts->only($statuses)->sum(), self::STEPS),
            'status' => $status,
        ]);
    }

    /** The loans granted to the member: repaid, left to pay, next installment. */
    public function myLoans()
    {
        $granted = fn () => auth()->user()->loanApplications()->whereIn('status', LoanApplication::GRANTED);
        $installments = ['repayments' => fn ($repayments) => $repayments->orderBy('installment_number')];
        $received = $granted()->whereIn('status', self::STEPS['granted'])->with($installments)->get()->each(fn ($loan) => $this->withPenalties($loan));
        $loans = $granted()->with($installments)
            // The loans to repay first
            ->orderByRaw("CASE WHEN status IN ('disbursed', 'defaulted') THEN 0 WHEN status = 'approved' THEN 1 ELSE 2 END")
            ->latest('id')->paginate(10);
        $loans->each(function ($loan) {
            $this->withPenalties($loan);
            $loan->owed = (object) $this->debtOf($loan);
        });

        return view('member.loans.my-loans', ['loans' => $loans, 'owed' => $this->owed($received), 'lent' => (float) $received->sum('amount_approved')]);
    }

    public function show(LoanApplication $loan)
    {
        $this->onlyMine($loan);
        $loan->load(['guarantors', 'documents.guarantor']);

        return view('member.loans.show', $this->account($loan) + [
            'payments' => PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->whereIn('loan_repayment_id', $loan->repayments->pluck('id'))
                ->orderByDesc('payment_date')->orderByDesc('id')->get(),
        ]);
    }

    public function repaymentSchedule(LoanApplication $loan)
    {
        $this->onlyMine($loan);

        return view('member.loans.repayment-schedule', $this->account($loan));
    }

    private function onlyMine(LoanApplication $loan): void
    {
        abort_if($loan->user_id != auth()->id(), 403, __('msg_unauthorized_access_to_this_loan'));
    }

    /** The loan with today's penalties, and what is left to pay. */
    private function account(LoanApplication $loan): array
    {
        $loan->load(['repayments' => fn ($repayments) => $repayments->orderBy('installment_number')]);
        $this->withPenalties($loan);

        return ['loan' => $loan, 'sums' => $loan->collectionSummary(), 'owed' => $this->debtOf($loan)];
    }

    /** Nothing is owed before the money is handed over, even if the installments are ready. */
    private function debtOf(LoanApplication $loan): array
    {
        return $this->owed(collect(in_array($loan->status, self::STEPS['granted'], true) ? [$loan] : []));
    }
}
