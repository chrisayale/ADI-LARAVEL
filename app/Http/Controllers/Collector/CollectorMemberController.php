<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Zone;
use App\Models\Sacco;
use App\Models\LoanApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Carbon\Carbon;

class CollectorMemberController extends Controller
{
    /**
     * Display a listing of members in collector's zones.
     */
    public function index(Request $request)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $zoneIds = $this->getCollectorZoneIds();

        // Build member query - only members in collector's zones
        $membersQuery = User::where('sacco_id', $saccoId)
            ->where('status', 'active')
            ->whereHas('roles', function ($q) {
                $q->where('name', 'member');
            });

        // Filter by collector's assigned zones (strict zone control)
        if (!empty($zoneIds)) {
            $membersQuery->whereIn('zone_id', $zoneIds);
        }

        // Apply search filter
        $search = $request->get('search');
        if ($search) {
            $membersQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Apply zone filter
        $selectedZoneId = $request->input('zone_id');
        if ($selectedZoneId && $zoneIds->contains($selectedZoneId)) {
            $membersQuery->where('zone_id', $selectedZoneId);
        }

        // Apply status filter
        $statusFilter = $request->get('status');
        if ($statusFilter) {
            $membersQuery->where('status', $statusFilter);
        }

        // Apply loan filter
        $loanFilter = $request->get('has_loan');
        if ($loanFilter === 'yes') {
            $membersQuery->whereHas('loanApplications', function ($q) use ($saccoId) {
                $q->where('sacco_id', $saccoId)
                  ->whereIn('status', ['disbursed', 'approved']);
            });
        } elseif ($loanFilter === 'no') {
            $membersQuery->whereDoesntHave('loanApplications', function ($q) use ($saccoId) {
                $q->where('sacco_id', $saccoId)
                  ->whereIn('status', ['disbursed', 'approved']);
            });
        }

        // Eager load relationships
        $membersQuery->with([
            'zone',
            'loanApplications' => function ($query) use ($saccoId) {
                $query->where('sacco_id', $saccoId)
                      ->whereIn('status', ['disbursed', 'approved'])
                      ->with(['repayments' => function ($q) {
                          $q->whereIn('status', ['pending', 'partial'])
                            ->orderBy('due_date');
                      }]);
            }
        ]);

        $members = $membersQuery->orderBy('name')->paginate(20)->withQueryString();

        // Calculate loan info for each member
        foreach ($members as $member) {
            $activeLoans = $member->loanApplications->filter(function ($loan) {
                return in_array($loan->status, ['disbursed', 'approved']);
            });

            $totalLoanBalance = 0;
            $hasOverdue = false;
            $nextDueDate = null;
            $totalProgressSum = 0;
            $loanCount = 0;

            foreach ($activeLoans as $loan) {
                // Today's penalties (display only, nothing is saved)
                $loan->load('repayments');
                \App\Services\LoanPenaltyService::applyCurrentPenalties($loan);

                $totalDue = $loan->repayments->sum('effective_amount_due') + $loan->repayments->sum('penalty_amount');
                $paidAmount = $loan->repayments->sum('total_paid');
                $remainingBalance = max(0, $totalDue - $paidAmount);
                $totalLoanBalance += $remainingBalance;

                // Calculate repayment progress percentage
                $progressPercentage = 0;
                if ($totalDue > 0) {
                    $progressPercentage = min(100, round(($paidAmount / $totalDue) * 100, 1));
                }
                $totalProgressSum += $progressPercentage;
                $loanCount++;

                // Check overdue
                $loanOverdue = $loan->repayments->where('due_date', '<', Carbon::today())
                    ->where('status', '!=', 'paid')->count() > 0;
                if ($loanOverdue) {
                    $hasOverdue = true;
                }

                // Get next due date
                $nextRepayment = $loan->repayments->where('status', '!=', 'paid')
                    ->sortBy('due_date')->first();
                if ($nextRepayment && ($nextDueDate === null || $nextRepayment->due_date < $nextDueDate)) {
                    $nextDueDate = $nextRepayment->due_date;
                }
            }

            // Calculate average progress across all active loans
            $averageProgress = $loanCount > 0 ? round($totalProgressSum / $loanCount, 1) : 0;

            $member->total_loan_balance = $totalLoanBalance;
            $member->has_overdue = $hasOverdue;
            $member->next_due_date = $nextDueDate;
            $member->active_loans_count = $activeLoans->count();
            $member->repayment_progress = $averageProgress;
        }

        // Get zones for filter dropdown (only collector's assigned zones)
        $zones = Zone::whereIn('id', $zoneIds)->get();

        return view('collector.members.index', compact(
            'collector',
            'members',
            'zones',
            'selectedZoneId',
            'search',
            'statusFilter',
            'loanFilter'
        ));
    }

    /**
     * Show the form for creating a new member.
     */
    public function create()
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $zoneIds = $this->getCollectorZoneIds();

        // Get only collector's assigned zones
        $zones = Zone::whereIn('id', $zoneIds)->get();

        // If only one zone, preselect it
        $preselectedZone = $zones->count() === 1 ? $zones->first() : null;

        // Generate membership number preview
        $membershipNumber = $this->generateMembershipNumber($saccoId);

        return view('collector.members.create', compact(
            'collector',
            'zones',
            'preselectedZone',
            'membershipNumber'
        ));
    }

    /**
     * Store a newly created member.
     */
    public function store(Request $request)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $zoneIds = $this->getCollectorZoneIds();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone_number' => [
                'required',
                'regex:/^\+[0-9]{12}$/',
                'unique:users,phone_number',
            ],
            'email' => 'nullable|email|max:255|unique:users,email',
            'zone_id' => [
                'required',
                'exists:zones,id',
                function ($attribute, $value, $fail) use ($zoneIds) {
                    if (!$zoneIds->contains($value)) {
                        $fail('La zone sélectionnée n\'est pas affectée à ce collecteur.');
                    }
                },
            ],
            'auth_method' => 'required|in:password,pin',
            'password' => 'required_if:auth_method,password|nullable|string|min:8|confirmed',
            'pin' => 'required_if:auth_method,pin|nullable|digits_between:4,4|confirmed',
            'address' => 'nullable|string|max:500',
            'birth_date' => 'nullable|date|before:today',
            'gender' => 'nullable|in:male,female,other',
            'id_document_type' => 'nullable|in:cnip,passport,permit',
            'id_document_number' => 'nullable|string|max:50|unique:users,id_document_number',
        ], [
            'phone_number.required' => 'Le numéro de téléphone est obligatoire.',
            'phone_number.regex' => 'Format requis : +243XXXXXXXXX (13 caractères avec le + au début).',
            'phone_number.unique' => 'Ce numéro de téléphone est déjà utilisé.',
            'email.unique' => 'Cet email est déjà utilisé.',
            'email.email' => 'Format d\'email invalide.',
            'zone_id.required' => 'La zone est obligatoire.',
            'zone_id.exists' => 'Zone invalide.',
            'auth_method.required' => 'Veuillez choisir une méthode d\'authentification.',
            'auth_method.in' => 'Méthode d\'authentification invalide.',
            'password.required_if' => 'Le mot de passe est obligatoire en mode Mot de passe.',
            'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
            'password.confirmed' => 'La confirmation du mot de passe ne correspond pas.',
            'pin.required_if' => 'Le code PIN est obligatoire en mode Code PIN.',
            'pin.digits_between' => 'Le code PIN doit contenir exactement 4 chiffres.',
            'pin.confirmed' => 'La confirmation du code PIN ne correspond pas.',
            'id_document_number.unique' => 'Ce numéro de document est déjà utilisé.',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            DB::beginTransaction();

            // Handle email - auto-generate if empty
            $email = $request->email;
            if (empty($email)) {
                $baseSlug = Str::slug($request->name);
                $baseEmail = $baseSlug . '@adi-digital.cd';
                $email = $baseEmail;
                $counter = 1;
                while (User::where('email', $email)->exists()) {
                    $email = $baseSlug . $counter . '@adi-digital.cd';
                    $counter++;
                }
            }

            // Generate membership number
            $membershipNumber = $this->generateMembershipNumber($saccoId);

            // Handle authentication
            if ($request->auth_method === 'pin') {
                // Generate random 16-char password for NOT NULL constraint
                $password = Str::random(16);
                $pin = $request->pin;
            } else {
                $password = $request->password;
                $pin = null;
            }

            // Create member
            $member = User::create([
                'name' => $request->name,
                'email' => $email,
                'phone_number' => $request->phone_number,
                'password' => Hash::make($password),
                'pin_code' => $pin ? Hash::make($pin) : null,
                'membership_number' => $membershipNumber,
                'sacco_id' => $saccoId,
                'zone_id' => $request->zone_id,
                'address' => $request->address,
                'birth_date' => $request->birth_date,
                'gender' => $request->gender,
                'id_document_type' => $request->id_document_type,
                'id_document_number' => $request->id_document_number,
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            // Assign member role
            $member->assignRole('member');

            DB::commit();

            return redirect()->route('collector.members.index')
                ->with('success', "Membre créé avec succès. Numéro d'adhésion : {$membershipNumber}");

        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()->back()
                ->with('error', 'Erreur lors de la création du membre : ' . $e->getMessage())
                ->withInput();
        }
    }

    /**
     * Display the specified member.
     */
    public function show(User $member)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $zoneIds = $this->getCollectorZoneIds();

        // Strict zone control - verify member is in collector's zones
        if (!empty($zoneIds) && !$zoneIds->contains($member->zone_id)) {
            abort(403, 'Vous n\'êtes pas autorisé à accéder à ce membre (hors de vos zones assignées).');
        }

        // Verify member belongs to same SACCO
        if ($member->sacco_id !== $saccoId) {
            abort(403, 'Membre n\'appartient pas à votre SACCO.');
        }

        // Load relationships
        $member->load(['zone', 'loanApplications' => function ($query) use ($saccoId) {
            $query->where('sacco_id', $saccoId)
                  ->with(['repayments' => function ($q) {
                      $q->orderBy('due_date');
                  }]);
        }, 'savingsTransactions']);

        // Calculate loan details
        $loans = $member->loanApplications;
        foreach ($loans as $loan) {
            // Today's penalties (display only, nothing is saved)
            $loan->load('repayments');
            \App\Services\LoanPenaltyService::applyCurrentPenalties($loan);

            $totalDue = $loan->repayments->sum('effective_amount_due') + $loan->repayments->sum('penalty_amount');
            $paidAmount = $loan->repayments->sum('total_paid');
            $remainingBalance = max(0, $totalDue - $paidAmount);
            $hasOverdue = $loan->repayments->where('due_date', '<', Carbon::today())
                ->where('status', '!=', 'paid')->count() > 0;

            $loan->summary = $loan->collectionSummary();
            $loan->total_due = $totalDue;
            $loan->paid_amount = $paidAmount;
            $loan->remaining_balance = $remainingBalance;
            $loan->has_overdue = $hasOverdue;
        }

        // Calculate savings summary
        $totalDeposits = $member->savingsTransactions->where('transaction_type', 'deposit')->sum('amount');
        $totalWithdrawals = $member->savingsTransactions->where('transaction_type', 'withdrawal')->sum('amount');
        $netSavings = $totalDeposits - $totalWithdrawals;

        return view('collector.members.show', compact(
            'collector',
            'member',
            'loans',
            'totalDeposits',
            'totalWithdrawals',
            'netSavings'
        ));
    }

    /**
     * Generate unique membership number for SACCO.
     */
    private function generateMembershipNumber($saccoId)
    {
        $sacco = Sacco::find($saccoId);
        $prefix = $sacco ? Str::upper(Str::substr($sacco->code ?? 'MEM', 0, 4)) : 'MEM';
        $year = Carbon::now()->year;
        $count = User::where('sacco_id', $saccoId)
            ->whereYear('created_at', $year)
            ->count() + 1;

        return sprintf('%s-%d-%05d', $prefix, $year, $count);
    }

    /**
     * Get collector's assigned zone IDs.
     */
    private function getCollectorZoneIds()
    {
        return auth()->user()->zones()->pluck('zones.id');
    }
}