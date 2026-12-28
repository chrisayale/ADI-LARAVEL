<?php
// app/Http/Controllers/Treasurer/LoanVerificationController.php

namespace App\Http\Controllers\Treasurer;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanGuarantor;
use App\Models\LoanDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class LoanVerificationController extends Controller
{
    /** The requests to check, the oldest first. */
    public function pending(Request $request)
    {
        $search = $this->search($request);
        $all = fn () => LoanApplication::where('treasurer_id', auth()->id())->where('status', 'under_verification');

        return view('treasurer.verifications.pending', [
            'loans' => $this->matching($all(), $search)->with(['user', 'guarantors', 'documents'])->orderByRaw('COALESCE(assigned_at, created_at)')->orderBy('id')->paginate(15)->withQueryString(),
            'count' => $all()->count(), 'amount' => (float) $all()->sum('amount_applied'),
            'oldest' => ($first = $all()->min(DB::raw('COALESCE(assigned_at, created_at)'))) ? (int) round(\Carbon\Carbon::parse($first)->startOfDay()->diffInDays(today())) : 0,
            'search' => $search,
        ]);
    }

    /** What this treasurer checked, and what the administration decided. */
    public function verified(Request $request)
    {
        $steps = ['verified' => ['verified'], 'granted' => LoanApplication::GRANTED, 'rejected' => ['rejected']];
        $step = is_string($request->query('step')) && isset($steps[$request->query('step')]) ? $request->query('step') : 'all';
        $search = $this->search($request);
        $matching = fn (?string $only = null) => $this->matching(LoanApplication::where('treasurer_id', auth()->id())->whereNotNull('verified_at')
            ->whereIn('status', $only ? $steps[$only] : array_merge(...array_values($steps))), $search);

        return view('treasurer.verifications.verified', [
            'loans' => $matching($step === 'all' ? null : $step)->with('user')->latest('verified_at')->latest('id')->paginate(15)->withQueryString(),
            'counts' => ['all' => $matching()->count()] + collect($steps)->map(fn ($statuses, $name) => $matching($name)->count())->all(),
            'step' => $step, 'search' => $search,
        ]);
    }

    private function search(Request $request): string
    {
        return is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
    }

    private function matching($loans, string $search)
    {
        return $loans->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
            ->whereHas('user', fn ($users) => $users->matching($search))->orWhereRaw('LOWER(application_number) LIKE ?', ['%' . mb_strtolower($search) . '%'])));
    }

    /** The request to check; read only once it has been checked. */
    public function show(LoanApplication $loan)
    {
        abort_if($loan->treasurer_id != auth()->id(), 403, __('msg_this_loan_is_not_assigned_to_you'));

        if ($loan->status !== 'under_verification' && ! $loan->verified_at) {
            return redirect()->route('treasurer.verifications.pending')->with('error', __('msg_this_loan_is_not_pending_verification'));
        }

        return view('treasurer.verifications.show', [
            'loan' => $loan->load(['user.zone', 'guarantors', 'documents' => fn ($documents) => $documents->latest(), 'documents.guarantor']),
            'checking' => $loan->status === 'under_verification',
            'savings' => (float) $loan->user?->total_savings,
            'others' => LoanApplication::where('user_id', $loan->user_id)->whereKeyNot($loan->id)->whereIn('status', LoanApplication::GRANTED)->latest('id')->get(),
        ]);
    }

    /**
     * Verify a loan application
     */
    public function verify(Request $request, LoanApplication $loan)
    {
        // Ensure this loan is assigned to the current treasurer
        if ($loan->treasurer_id != auth()->id()) {
            return redirect()->back()
                ->with('error', __('msg_this_loan_is_not_assigned_to_you'));
        }

        if ($loan->status !== 'under_verification') {
            return redirect()->back()->with('error', __('loan_action_not_allowed'));
        }

        // Only what the request contains has to be confirmed
        $validator = Validator::make($request->all(), [
            'verification_notes' => 'required|string|max:1000',
            'guarantors_verified' => $loan->guarantors()->exists() ? 'accepted' : 'nullable',
            'collateral_verified' => $loan->has_collateral ? 'accepted' : 'nullable',
            'documents_verified' => $loan->documents()->exists() ? 'accepted' : 'nullable',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            // Update guarantor statuses
            if ($request->guarantors_verified) {
                // The ones refused one by one stay refused
                $loan->guarantors()->where('status', '!=', 'rejected')->update([
                    'status' => 'approved',
                    'verified_by' => auth()->id(),
                    'verified_at' => now(),
                    'verification_notes' => $request->verification_notes
                ]);
            }

            // Update document statuses
            if ($request->documents_verified) {
                $loan->documents()->where('verification_status', '!=', 'rejected')->update([
                    'verification_status' => 'verified',
                    'verified_by' => auth()->id(),
                    'verified_at' => now()
                ]);
            }

            // Update loan status
            $loan->update([
                'status' => 'verified',
                'verification_notes' => $request->verification_notes,
                'verified_by' => auth()->id(),
                'verified_at' => now()
            ]);

            DB::commit();

            return redirect()->route('treasurer.verifications.pending')
                ->with('success', __('msg_loan_verified_successfully_and_sent_for_admin_appr'));

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Loan verification error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', __('msg_failed_to_verify_loan_please_try_again'))
                ->withInput();
        }
    }

    /**
     * Reject a loan application (send back to admin)
     */
    public function reject(Request $request, LoanApplication $loan)
    {
        // Ensure this loan is assigned to the current treasurer
        if ($loan->treasurer_id != auth()->id()) {
            return redirect()->back()
                ->with('error', __('msg_this_loan_is_not_assigned_to_you'));
        }

        if ($loan->status !== 'under_verification') {
            return redirect()->back()->with('error', __('loan_action_not_allowed'));
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:1000',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::beginTransaction();

        try {
            // Update loan status back to pending with notes
            $loan->update([
                'status' => 'pending',
                'verification_notes' => __('tz_sent_back', ['reason' => $request->rejection_reason]),
                'treasurer_id' => null, // Unassign treasurer
                'verified_at' => null
            ]);

            DB::commit();

            return redirect()->route('treasurer.verifications.pending')
                ->with('success', __('msg_loan_rejected_and_returned_to_admin'));

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('Loan rejection error: ' . $e->getMessage());

            return redirect()->back()
                ->with('error', __('msg_failed_to_reject_loan_please_try_again'))
                ->withInput();
        }
    }

    /**
     * Verify individual guarantor
     */
    public function verifyGuarantor(Request $request, LoanGuarantor $guarantor)
    {
        $loan = $guarantor->loanApplication;

        // Ensure this loan is assigned to the current treasurer
        if ($loan->treasurer_id != auth()->id()) {
            return response()->json(['error' => __('msg_unauthorized')], 403);
        }
        if ($loan->status !== 'under_verification') {
            return response()->json(['error' => __('loan_action_not_allowed')], 422);
        }

        $validator = Validator::make($request->all(), [
            'status' => 'required|in:approved,rejected',
            'verification_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $guarantor->update([
            'status' => $request->status,
            'verification_notes' => $request->verification_notes,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $request->status == 'approved' ? __('msg_guarantor_approved') : __('msg_guarantor_rejected'),
            'status' => $request->status,
            'status_badge' => $request->status == 'approved' ? 'success' : 'danger'
        ]);
    }

    /**
     * Verify individual document
     */
    public function verifyDocument(Request $request, LoanDocument $document)
    {
        $loan = $document->loanApplication;

        // Ensure this loan is assigned to the current treasurer
        if ($loan->treasurer_id != auth()->id()) {
            return response()->json(['error' => __('msg_unauthorized')], 403);
        }
        if ($loan->status !== 'under_verification') {
            return response()->json(['error' => __('loan_action_not_allowed')], 422);
        }

        $validator = Validator::make($request->all(), [
            'verification_status' => 'required|in:verified,rejected',
            'verification_notes' => 'nullable|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $document->update([
            'verification_status' => $request->verification_status,
            'verification_notes' => $request->verification_notes,
            'verified_by' => auth()->id(),
            'verified_at' => now(),
        ]);

        return response()->json([
            'success' => true,
            'message' => $request->verification_status == 'verified' ? __('msg_document_verified') : __('msg_document_rejected'),
            'status' => $request->verification_status
        ]);
    }
}
