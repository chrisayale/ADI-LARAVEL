<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Support\Activities;
use App\Models\LoanApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CollectorMemberController extends Controller
{
    use Concerns\OwnMembers;

    /** The members of the collector's zones, with their savings and what they owe. */
    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $zones = auth()->user()->zones()->orderBy('name')->get();
        $zone = $zones->firstWhere('id', (int) $request->query('zone_id'));
        $show = in_array($request->query('show'), ['late', 'loan', 'none'], true) ? $request->query('show') : 'all';

        $running = fn ($loans) => $loans->whereIn('status', LoanApplication::RUNNING);
        $members = fn (string $show) => $this->ownMembers()
            ->when($search !== '', fn ($query) => $query->matching($search))
            ->when($zone, fn ($query) => $query->where('zone_id', $zone->id))
            ->when($show === 'late', fn ($query) => $query->whereHas('loanApplications', fn ($loans) => $loans->late()))
            ->when($show === 'loan', fn ($query) => $query->whereHas('loanApplications', $running))
            ->when($show === 'none', fn ($query) => $query->whereDoesntHave('loanApplications', $running));
        $approved = fn (string $type) => fn ($savings) => $savings->where('status', 'approved')->where('transaction_type', $type);

        $list = $members($show)->with(['zone', 'loanApplications' => fn ($loans) => $loans->collectable(LoanApplication::RUNNING)
                ->with(['repayments' => fn ($repayments) => $repayments->orderBy('due_date')->orderBy('installment_number')])])
            ->withSum(['savingsTransactions as deposited' => $approved('deposit')], 'amount')
            ->withSum(['savingsTransactions as withdrawn' => $approved('withdrawal')], 'amount')
            ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString();
        $list->each(function ($member) {
            $member->loanApplications->each(fn ($loan) => $this->withPenalties($loan));
            $member->owed = (object) $this->owed($member->loanApplications);
        });

        return view('collector.members.index', [
            'members' => $list, 'zones' => $zones, 'zone' => $zone, 'search' => $search, 'show' => $show,
            'counts' => collect(['all', 'late', 'loan', 'none'])->mapWithKeys(fn ($name) => [$name => $members($name)->count()]),
        ]);
    }

    /** The form of a new member, in one of the collector's zones. */
    public function create(Request $request)
    {
        return view('collector.members.create', ['zones' => auth()->user()->zones()->where('is_active', true)->orderBy('name')->get()]);
    }

    /**
     * Store a newly created member.
     */
    public function store(Request $request)
    {
        $collector = auth()->user();
        $saccoId = $collector->sacco_id;
        $zoneIds = $this->getCollectorZoneIds();

        // 0970 000 001 becomes +243970000001
        if (is_string($request->phone_number)) {
            $request->merge(['phone_number' => User::normalizePhone($request->phone_number)]);
        }

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone_number' => [
                'required',
                'regex:/^\+[0-9]{12}$/',
                // The same person may be a member of another SACCO
                Rule::unique('users', 'phone_number')->where('sacco_id', $saccoId),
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
            'gender' => 'nullable|in:male,female,other',
            'id_document_type' => 'nullable|in:cnip,passport,permit',
            'id_document_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'id_document_number')->where('sacco_id', $saccoId)],
        ] + Activities::rules($collector->sacco, true), Activities::messages() + [
            'phone_number.required' => 'Le numéro de téléphone est obligatoire.',
            'phone_number.regex' => __('pn_phone_wrong'),
            'phone_number.unique' => 'Ce numéro de téléphone est déjà utilisé.',
            'email.unique' => __('pn_email_taken'),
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
                ->withInput($request->except(['password', 'password_confirmation', 'pin', 'pin_confirmation']));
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
                while (User::withTrashed()->where('email', $email)->exists()) {
                    $email = $baseSlug . $counter . '@adi-digital.cd';
                    $counter++;
                }
            }

            // Generate membership number
            $membershipNumber = User::nextMembershipNumber();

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
                'activity' => Activities::chosen($request, $collector->sacco),
                'gender' => $request->gender,
                'id_document_type' => $request->id_document_type,
                'id_document_number' => $request->id_document_number,
                'status' => 'active',
                'email_verified_at' => now(),
            ]);

            // Assign member role
            $member->assignRole('member');

            DB::commit();
            rescue(fn () => app(\App\Services\WhatsApp\Notifier::class)->welcome($member));

            return redirect()->route('collector.members.index')
                ->with('success', "Membre créé avec succès. Numéro d'adhésion : {$membershipNumber}")
                ->with('wa_invite', $member->id);

        } catch (\Exception $e) {
            DB::rollBack();
            report($e);

            return redirect()->back()
                ->with('error', 'Erreur lors de la création du membre. Aucun compte n\'a été créé.')
                ->withInput($request->except(['password', 'password_confirmation', 'pin', 'pin_confirmation']));
        }
    }

    /** One member: what they owe, their installments, their savings. */
    public function show(User $member)
    {
        abort_unless($member->sacco_id === auth()->user()->sacco_id && $this->getCollectorZoneIds()->contains($member->zone_id), 403, __('cp_not_yours'));

        $loans = $this->loansToCollect($member->id);

        return view('collector.members.show', [
            'member' => $member->load('zone'), 'loans' => $loans, 'owed' => $this->owed($loans),
            'others' => LoanApplication::where('user_id', $member->id)->whereNotIn('id', $loans->modelKeys())->latest('id')->limit(5)->get(),
            'balance' => (float) $member->total_savings,
            'savings' => $member->savingsTransactions()->orderByDesc('transaction_date')->orderByDesc('id')->limit(6)->get(),
            'payments' => PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->where('user_id', $member->id)
                ->with('recorder')->orderByDesc('payment_date')->orderByDesc('id')->limit(6)->get(),
        ]);
    }
}
