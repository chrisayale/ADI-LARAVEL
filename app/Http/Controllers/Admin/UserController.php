<?php
// app/Http/Controllers/Admin/UserController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Sacco;
use App\Models\Zone;
use App\Support\TenantContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Storage;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;

class UserController extends Controller
{
    /** Roles of a SACCO, in the order of the tabs. */
    private const ROLES = ['member', 'collector', 'treasurer', 'boss', 'admin'];

    /** The people of the SACCO, with their savings, their loans and what is missing on their account. */
    public function index(Request $request)
    {
        $choice = fn (string $name, array $allowed) => in_array($request->query($name), $allowed, true) ? $request->query($name) : '';
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $role = $choice('role', self::ROLES) ?: 'all';
        $status = $choice('status', ['active', 'inactive', 'pending', 'suspended']);
        $need = $choice('need', ['phone', 'pin', 'loan', 'late']);
        $sort = $choice('sort', ['recent', 'savings']);
        $zones = Zone::withCount(['members' => fn ($members) => $this->havingRole($members, 'member')])->with('collectors')->orderBy('name')->get();
        $zone = $choice('zone', ['none', ...$zones->pluck('id')->map(fn ($id) => (string) $id)]);

        $people = fn () => User::inCurrentSacco()->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'super_admin'));
        $members = fn () => $this->havingRole($people(), 'member');

        $matching = $this->searchPeople($people(), $search)
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($zone === 'none', fn ($query) => $this->havingRole($query, 'member')->whereNull('zone_id'))
            // The members of the zone and its collectors
            ->when($zone && $zone !== 'none', fn ($query) => $query->where(fn ($query) => $query
                ->where(fn ($query) => $this->havingRole($query, 'member')->where('zone_id', $zone))
                ->orWhereHas('zones', fn ($zones) => $zones->whereKey($zone))))
            ->when($need, fn ($query) => $this->needing($query, $need));

        $savings = SavingsTransaction::where('status', 'approved')
            ->selectRaw("COALESCE(SUM(CASE transaction_type WHEN 'deposit' THEN amount WHEN 'withdrawal' THEN -amount ELSE 0 END), 0)");
        $running = fn () => LoanApplication::whereIn('status', LoanApplication::RUNNING);

        return view('admin.users.index', [
            'users' => $matching->clone()
                ->when($role !== 'all', fn ($query) => $this->havingRole($query, $role))
                ->select('users.*')
                ->selectSub($savings->clone()->whereColumn('user_id', 'users.id'), 'approved_savings')
                ->with(['roles', 'zone.collectors', 'zones', 'loanApplications' => fn ($loans) => $loans->whereIn('status', LoanApplication::RUNNING)->withLateSince()->with('repayments')])
                ->when($sort === 'recent', fn ($query) => $query->latest())
                ->when($sort === 'savings', fn ($query) => $query->orderByDesc('approved_savings'))
                ->orderBy('name')->orderBy('id')->paginate(20)->withQueryString()->fragment('list'),
            // The tabs follow the search and the filters
            'counts' => collect(['all' => $matching->clone()->count()])
                ->merge(collect(self::ROLES)->mapWithKeys(fn ($name) => [$name => $this->havingRole($matching->clone(), $name)->count()])),
            // The figures are always those of the whole SACCO
            'memberCount' => $members()->count(),
            'staffCount' => $people()->whereHas('roles', fn ($roles) => $roles->where('name', '!=', 'member'))->count(),
            'savings' => (float) collect($savings->clone()->toBase()->first())->first(),
            'left' => (float) LoanRepayment::whereIn('loan_application_id', $running()->select('id'))->whereIn('status', ['pending', 'partial'])
                ->sum(DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid')),
            'todo' => array_filter([
                'pending' => $people()->where('status', 'pending')->count(),
                'late' => $this->needing($people(), 'late')->count(),
                'phone' => $this->needing($people(), 'phone')->count(),
                'pin' => $this->needing($people(), 'pin')->count(),
                'zone' => $members()->whereNull('zone_id')->count(),
            ]),
            'zones' => $zones,
            'search' => $search, 'role' => $role, 'status' => $status, 'zone' => $zone, 'need' => $need, 'sort' => $sort,
            'filtered' => $search !== '' || $status || $zone || $need,
        ]);
    }

    private function havingRole($query, string $role)
    {
        return $query->whereHas('roles', fn ($roles) => $roles->where('name', $role));
    }

    /** People without a phone number, members without a PIN, or people with a running or late loan. */
    private function needing($query, string $need)
    {
        return match ($need) {
            'phone' => $this->havingRole($query, 'member')->where(fn ($query) => $query->whereNull('phone_number')->orWhere('phone_number', '')),
            'pin' => $this->havingRole($query, 'member')->whereNull('pin_code'),
            'loan' => $query->whereHas('loanApplications', fn ($loans) => $loans->whereIn('status', LoanApplication::RUNNING)),
            'late' => $query->whereHas('loanApplications', fn ($loans) => $loans->late()),
        };
    }

    /** Every word must be found; a phone number is found however it is written. */
    private function searchPeople($query, string $search)
    {
        if (preg_match('/^[\d\s+().-]+$/', $search) && strlen($digits = preg_replace('/^(00243|243|0)/', '', preg_replace('/\D/', '', $search))) >= 4) {
            return $query->where(fn ($query) => $query->where('phone_number', 'like', "%{$digits}%")->orWhere('membership_number', 'like', '%' . trim($search) . '%'));
        }

        foreach (preg_split('/\s+/u', mb_strtolower($search), -1, PREG_SPLIT_NO_EMPTY) as $word) {
            // Lower case on both sides: PostgreSQL makes a difference between "ALINE" and "aline"
            $query->where(function ($query) use ($word) {
                foreach (['name', 'email', 'membership_number', 'phone_number'] as $column) {
                    $query->orWhereRaw("LOWER({$column}) LIKE ?", ["%{$word}%"]);
                }
            });
        }

        return $query;
    }

    public function create()
    {
        $zones = Zone::where('sacco_id', auth()->user()->sacco_id ?? 1)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        return view('admin.users.create', compact('zones'));
    }

   public function store(Request $request)
{
    // First validate required fields except email
    $validator = Validator::make($request->all(), [
        'name' => 'required|string|max:255',
        'email' => 'nullable|string|email|max:255|unique:users',
        'phone_number' => ['required', 'string', 'regex:/^\+[0-9]{12}$/'],
        'address' => 'required|string',
        'national_id' => 'required|string|unique:users',
        'membership_number' => 'nullable|string|unique:users',
        'membership_date' => 'nullable|date',
        'next_of_kin_name' => 'required|string|max:255', // Required for all
        'next_of_kin_phone' => ['required', 'string', 'regex:/^\+[0-9]{12}$/'],
        'next_of_kin_relationship' => 'required|string|max:100', // Required for all
        'role' => 'required|in:member,treasurer,collector,boss',
        'status' => 'required|in:active,inactive,pending',
        'employee_id' => 'nullable|string|unique:users,employee_id,NULL,id',
        'employment_date' => 'nullable|date',
        'position' => 'nullable|string|max:255',
        'collection_zone' => 'nullable|string|max:255',
        'zone_id' => 'nullable|exists:zones,id',
        'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        'auth_method' => 'required|in:password,pin',
    ]);

    // Conditional validation based on auth_method
    if ($request->auth_method === 'password') {
        $request->validate([
            'password' => 'required|string|min:8|confirmed',
        ]);
    } else {
        $request->validate([
            'pin' => 'required|string|digits:4|confirmed',
        ]);
    }

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput();
    }

    // Auto-generate email if not provided or whitespace only
    $email = $request->email;
    if (empty(trim((string)$email))) {
        $slugName = \Illuminate\Support\Str::slug($request->name, '.');
        // Fallback if slug is empty (e.g., name with only special chars)
        if (empty($slugName)) {
            $slugName = 'user';
        }
        $email = $slugName . '@adi-digital.cd';

        // Handle duplicates
        $counter = 1;
        while (\App\Models\User::withTrashed()->where('email', $email)->exists()) {
            $email = $slugName . $counter . '@adi-digital.cd';
            $counter++;
        }
    }

    // Handle password/PIN
    $password = null;
    $pinCode = null;
    if ($request->auth_method === 'password') {
        $password = Hash::make($request->password);
        $pinCode = null;
    } else {
        $pinCode = Hash::make($request->pin);
        // Generate a random secure password as fallback to satisfy NOT NULL constraint on password column
        $password = Hash::make(Str::random(16));
    }

    $userData = [
        'name' => $request->name,
        'email' => $email,
        'password' => $password,
        'pin_code' => $pinCode,
        'phone_number' => $request->phone_number,
        'address' => $request->address,
        'national_id' => $request->national_id,
        'status' => $request->status,
        // Next of kin fields for ALL users
        'next_of_kin_name' => $request->next_of_kin_name,
        'next_of_kin_phone' => $request->next_of_kin_phone,
        'next_of_kin_relationship' => $request->next_of_kin_relationship,
    ];

    // Handle role-specific fields and auto-generation
    if ($request->role === 'member') {
        // Auto-generate membership number if not provided
        if (empty($request->membership_number)) {
            $userData['membership_number'] = User::nextMembershipNumber();
        } else {
            $userData['membership_number'] = $request->membership_number;
        }

        $userData['membership_date'] = $request->membership_date ?? now();
        $userData['zone_id'] = $request->zone_id;
    } elseif ($request->role === 'treasurer') {
        // Auto-generate employee ID if not provided
        if (empty($request->employee_id)) {
            $userData['employee_id'] = User::nextEmployeeId('EMP');
        } else {
            $userData['employee_id'] = $request->employee_id;
        }

        $userData['employment_date'] = $request->employment_date ?? now();
        $userData['position'] = $request->position;
        // Branch field removed completely
    } elseif ($request->role === 'collector') {
        // Auto-generate employee ID if not provided
        if (empty($request->employee_id)) {
            $userData['employee_id'] = User::nextEmployeeId('EMP');
        } else {
            $userData['employee_id'] = $request->employee_id;
        }

        $userData['employment_date'] = $request->employment_date ?? now();
        $userData['position'] = $request->position;
        $userData['collection_zone'] = $request->collection_zone;
    }

    // Handle profile photo upload
    if ($request->hasFile('profile_photo')) {
        $path = $request->file('profile_photo')->store('profile-photos', 'public');
        $userData['profile_photo'] = $path;
    }

    // New users belong to the SACCO of the admin who creates them. Only an
    // admin without any SACCO falls back to the default one.
    $userData['sacco_id'] = TenantContext::id() ?? Sacco::default()->id;

    $user = User::create($userData);

    // Assign the selected role
    $user->assignRole($request->role);
    rescue(fn () => app(\App\Services\WhatsApp\Notifier::class)->welcome($user));

    // Prepare success message with generated ID
    $identifier = $request->role === 'member' ? $user->membership_number : ($user->employee_id ?? $user->phone_number);
    $roleName = __($request->role);

    return redirect()->route('admin.users.index')
        ->with('success', __('msg_role_created_number_number', ['role' => $roleName, 'number' => $identifier]))
        ->with('wa_invite', $user->id);
}

    public function show(User $user)
{
    // Load relationships correctly
    $user->load([
        'savingsTransactions',
        'loanApplications' => function($query) {
            $query->latest();
        }
    ]);

    // Get loans where this user is a guarantor (if you have that relationship)
    // If you don't have user_id in loan_guarantors, this will be empty for now
    $guaranteedLoans = collect(); // Empty collection until you add user_id to loan_guarantors

    $totalSavings = $user->total_savings;
    $activeLoans = $user->loanApplications()
        ->whereIn('status', ['approved', 'disbursed'])
        ->count();
    $totalLoans = $user->loanApplications()->count();
    $totalGuaranteed = $user->guarantorLoans ? $user->guarantorLoans()->count() : 0;

    return view('admin.users.show', compact(
        'user',
        'totalSavings',
        'activeLoans',
        'totalLoans',
        'totalGuaranteed',
        'guaranteedLoans'
    ));
}

public function edit(User $user)
{
    // Calculate active loans for the user
    $activeLoans = $user->loanApplications()
        ->whereIn('status', ['approved', 'disbursed'])
        ->count();

    $zones = Zone::where('sacco_id', auth()->user()->sacco_id ?? 1)
        ->where('is_active', true)
        ->orderBy('name')
        ->get();

    return view('admin.users.edit', compact('user', 'activeLoans', 'zones'));
}

public function update(Request $request, User $user)
{
    $rules = [
        'name' => 'required|string|max:255',
        'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
        'phone_number' => ['required', 'string', 'regex:/^\+[0-9]{12}$/'],
        'address' => 'required|string',
        'national_id' => 'required|string|unique:users,national_id,' . $user->id,
        'status' => 'required|in:active,inactive,suspended,pending',
        'next_of_kin_name' => 'required|string|max:255', // Added for all users
        'next_of_kin_phone' => ['required', 'string', 'regex:/^\+[0-9]{12}$/'], // Added for all users
        'next_of_kin_relationship' => 'required|string|max:100', // Added for all users
        'auth_method' => 'required|in:password,pin',
        'gender' => 'nullable|in:male,female,other',
    ];

    $isRequest = $user->isMembershipRequest();

    // Add role-specific validation rules
    if ($isRequest || $user->hasRole('member')) {
        $rules['membership_number'] = 'nullable|string|unique:users,membership_number,' . $user->id;
        $rules['membership_date'] = 'nullable|date';
        $rules['zone_id'] = 'nullable|exists:zones,id';
    } elseif ($user->hasRole('treasurer')) {
        $rules['employee_id'] = 'nullable|string|unique:users,employee_id,' . $user->id;
        $rules['employment_date'] = 'nullable|date';
        $rules['position'] = 'nullable|string|max:255';
        // Removed branch field
    } elseif ($user->hasRole('collector')) {
        $rules['employee_id'] = 'nullable|string|unique:users,employee_id,' . $user->id;
        $rules['employment_date'] = 'nullable|date';
        $rules['position'] = 'nullable|string|max:255';
        $rules['collection_zone'] = 'nullable|string|max:255';
    }

    // Conditional validation based on auth_method
    if ($request->auth_method === 'password') {
        $request->validate([
            'password' => 'nullable|string|min:8|confirmed',
        ]);
    } else {
        $request->validate([
            'pin' => 'nullable|string|digits:4|confirmed',
        ]);
    }

    $validator = Validator::make($request->all(), $rules);

    if ($validator->fails()) {
        return redirect()->back()
            ->withErrors($validator)
            ->withInput();
    }

    $updateData = [
        'name' => $request->name,
        'email' => $request->email,
        'phone_number' => $request->phone_number,
        'address' => $request->address,
        'national_id' => $request->national_id,
        'status' => $request->status,
        'next_of_kin_name' => $request->next_of_kin_name,
        'next_of_kin_phone' => $request->next_of_kin_phone,
        'next_of_kin_relationship' => $request->next_of_kin_relationship,
    ];

    // Handle auth method change
    if ($request->auth_method === 'password') {
        if ($request->filled('password')) {
            $updateData['password'] = Hash::make($request->password);
        }
        // Clear PIN if switching to password
        $updateData['pin_code'] = null;
    } else {
        if ($request->filled('pin')) {
            $updateData['pin_code'] = Hash::make($request->pin);
        }
        // Keep existing password or generate random fallback to satisfy NOT NULL constraint
        // Don't set password to null when switching to PIN
        if (!isset($updateData['password'])) {
            // Only add password to update if we're not keeping the old one
            // We'll let the existing password remain in the database
            unset($updateData['password']);
        }
    }

    if ($request->has('gender')) {
        $updateData['gender'] = $request->gender;
    }

    // Add role-specific fields
    if ($isRequest || $user->hasRole('member')) {
        $updateData['membership_number'] = $request->membership_number ?: $user->membership_number;
        $updateData['membership_date'] = $request->membership_date;
        $updateData['zone_id'] = $request->zone_id;
    } elseif ($user->hasRole('treasurer')) {
        $updateData['employee_id'] = $request->employee_id;
        $updateData['employment_date'] = $request->employment_date;
        $updateData['position'] = $request->position;
    } elseif ($user->hasRole('collector')) {
        $updateData['employee_id'] = $request->employee_id;
        $updateData['employment_date'] = $request->employment_date;
        $updateData['position'] = $request->position;
        $updateData['collection_zone'] = $request->collection_zone;
    }

    // Handle profile photo upload
    if ($request->hasFile('profile_photo')) {
        // Delete old photo if exists
        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }
        $path = $request->file('profile_photo')->store('profile-photos', 'public');
        $updateData['profile_photo'] = $path;
    }

    if ($isRequest && $request->status !== 'pending') {
        // Accepted: from now on a member, welcomed on WhatsApp when the account becomes active
        $updateData['membership_number'] = $updateData['membership_number'] ?: User::nextMembershipNumber();
        $updateData['membership_date'] = $request->membership_date ?? now();
        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $updateData) {
            $user->assignRole('member');
            $user->update($updateData);
        });
    } else {
        $user->update($updateData);
    }

    return redirect()->route('admin.users.index')
        ->with('success', __('msg_user_updated_successfully'));
}

    public function destroy(User $user)
    {
        // Check if user has active loans
        $activeLoans = $user->loanApplications()
            ->whereIn('status', ['approved', 'disbursed', 'defaulted'])
            ->exists();

        if ($activeLoans) {
            return back()->with('error', __('msg_cannot_delete_user_with_active_loans'));
        }

        if ($user->total_savings > 0) {
            return back()->with('error', __('cannot_delete_user_with_savings', [
                'balance' => number_format($user->total_savings, 2),
            ]));
        }

        if ($user->hasRecordedMoney()) {
            return back()->with('error', __('cannot_delete_user_who_recorded_money'));
        }

        $isRequest = $user->isMembershipRequest();
        $user->delete();
        if ($isRequest) {
            rescue(fn () => app(\App\Services\WhatsApp\Notifier::class)->applicant($user->requested_from, $user->name, $user->sacco?->name, "join:{$user->id}", 'wa_join_refused', [
                'sacco' => $user->sacco?->name ?? 'ADI',
                'contact' => implode("\n", array_filter($user->sacco?->contact() ?? [])),
            ]));
        }

        return redirect()->route('admin.users.index')
            ->with('success', __('msg_user_deleted_successfully'));
    }

    public function toggleStatus(User $user)
    {
        if ($user->isMembershipRequest()) {
            return redirect()->route('admin.users.edit', $user)->with('error', __('jr_complete_first'));
        }

        $statusMap = [
            'active' => 'inactive',
            'inactive' => 'active',
            'suspended' => 'active',
            'pending' => 'active'
        ];

        $user->status = $statusMap[$user->status] ?? 'active';
        $user->save();

        return back()->with('success', __('msg_user_status_updated_successfully'));
    }

    // In UserController.php, add these methods:

/**
 * Display PVC Membership ID Card for a member
 */
public function showPvcCard(User $user)
{
    // Only members can have PVC cards
    if (!$user->hasRole('member')) {
        return redirect()->route('admin.users.show', $user)
            ->with('error', __('card_generation_failed') . ': ' . __('only_members_can_have_pvc_card'));
    }

    // Ensure membership number exists
    if (!$user->membership_number) {
        return redirect()->route('admin.users.show', $user)
            ->with('error', __('card_generation_failed') . ': ' . __('no_membership_number'));
    }

    // Calculate expiry date (1 year from membership date)
    $membershipDate = $user->membership_date ?? $user->created_at;
    $expiryDate = $membershipDate->copy()->addYear()->format('d/m/Y');

    // Generate display name limited to 15 characters
    $displayName = Str::limit($user->name, 15);

    // Generate QR Code SVG as base64 data URI (no GD required)
    $qrCodeSvg = $this->generateQrCodeSvg($user->membership_number);

    // Load background image as base64 data URI for universal rendering
    $bgPath = public_path('images/card-background.png');
    // Fallback to root public folder if not in images subfolder
    if (!file_exists($bgPath)) {
        $bgPath = public_path('card-background.png');
    }
    $bgBase64 = file_exists($bgPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($bgPath)) : '';

    // Load verso background image as base64 data URI
    $bgVersoPath = public_path('images/card-background-verso.png');
    if (!file_exists($bgVersoPath)) {
        $bgVersoPath = public_path('card-background-verso.png');
    }
    $bgVersoBase64 = file_exists($bgVersoPath) ? 'data:image/png;base64,' . base64_encode(file_get_contents($bgVersoPath)) : '';

    return view('admin.members.id-card', compact('user', 'expiryDate', 'qrCodeSvg', 'bgBase64', 'bgVersoBase64', 'displayName'));
}

/**
 * Download PVC Membership ID Card as PDF
 * Uses client-side html2canvas capture injected into minimal PDF template
 */
public function downloadPvcCard(Request $request, User $user)
{
    // Only members can have PVC cards
    if (!$user->hasRole('member')) {
        return redirect()->route('admin.users.show', $user)
            ->with('error', __('card_generation_failed') . ': ' . __('only_members_can_have_pvc_card'));
    }

    // Ensure membership number exists
    if (!$user->membership_number) {
        return redirect()->route('admin.users.show', $user)
            ->with('error', __('card_generation_failed') . ': ' . __('no_membership_number'));
    }

    // Both sides captured in the browser: one page per side, at the exact card size
    if ($request->filled('card_image')) {
        // Only an embedded picture: this text goes into the PDF page as it is
        $picture = ['required', 'string', 'max:6000000', 'regex:~^data:image/jpeg;base64,[A-Za-z0-9+/]+={0,2}$~D'];
        $request->validate(['card_image' => $picture, 'card_image_back' => $picture]);

        $html = '<!DOCTYPE html><html><head><meta charset="UTF-8"><style>'
            . '@page { margin: 0; } body { margin: 0; }'
            . 'img { position: absolute; top: 0; left: 0; width: 153.1pt; height: 242.6pt; }'
            . '.back { page-break-before: always; }'
            . '</style></head><body>'
            . '<div><img src="' . $request->input('card_image') . '"></div>'
            . '<div class="back"><img src="' . $request->input('card_image_back') . '"></div>'
            . '</body></html>';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
            ->setPaper([0, 0, 153.1, 242.6], 'portrait')
            ->setOptions([
                'defaultFont' => 'Helvetica',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        return $pdf->download('carte-membre-' . $user->membership_number . '.pdf');
    }

    // The PDF is made from what the browser draws: the card page starts the download itself
    return redirect()->route('admin.users.pvc-card', ['user' => $user, 'download' => 1]);
}

/**
 * Generate QR Code SVG markup directly from matrix
 * Bypasses all GD/Imagick dependencies by using chillerlan/php-qrcode's matrix
 * and generating pure SVG markup manually.
 * Returns a base64 data URI for reliable rendering in both browser and DomPDF.
 *
 * @param string $data The data to encode in the QR code (membership number)
 * @return string Base64 encoded SVG data URI
 */
private function generateQrCodeSvg(string $data): string
{
    $qrOptions = new QROptions([
        'version' => 5,
        'eccLevel' => EccLevel::H,
        'scale' => 4,
        'moduleSize' => 3,
        'quietZone' => 2,
    ]);

    $qrCode = new QRCode($qrOptions);
    $matrix = $qrCode->addByteSegment($data)->getQRMatrix();
    $modules = $matrix->getMatrix();
    $size = $matrix->getSize();

    // QR Matrix constants for dark modules
    $M_DARKMODULE = 2048;
    $M_DATA_DARK = 2050;

    // Calculate SVG dimensions
    $moduleSize = 3; // pixels per module
    $quietZone = 2;  // modules
    $svgSize = ($size + 2 * $quietZone) * $moduleSize;

    $svg = [];
    $svg[] = '<?xml version="1.0" encoding="UTF-8"?>';
    $svg[] = '<svg xmlns="http://www.w3.org/2000/svg" class="qr-svg qrcode" ';
    $svg[] = 'viewBox="0 0 ' . ($size + 2 * $quietZone) . ' ' . ($size + 2 * $quietZone) . '" ';
    $svg[] = 'preserveAspectRatio="xMidYMid" width="' . $svgSize . '" height="' . $svgSize . '">';
    $svg[] = '<rect width="100%" height="100%" fill="#ffffff"/>';
    $svg[] = '<path fill="#000000" d="';

    // Build path data for dark modules
    $pathData = [];
    for ($y = 0; $y < $size; $y++) {
        for ($x = 0; $x < $size; $x++) {
            $val = $modules[$y][$x];
            $isDark = ($val & $M_DARKMODULE) || ($val === $M_DATA_DARK);

            if ($isDark) {
                // Add rectangle for this module (with quiet zone offset)
                $px = $x + $quietZone;
                $py = $y + $quietZone;
                $pathData[] = "M{$px},{$py}h1v1h-1z";
            }
        }
    }

    $svg[] = implode(' ', $pathData);
    $svg[] = '"/>';
    $svg[] = '</svg>';

    $svgMarkup = implode('', $svg);

    // Return as base64 data URI for reliable DomPDF rendering
    return 'data:image/svg+xml;base64,' . base64_encode($svgMarkup);
}

}
