<?php
// app/Http/Controllers/Admin/UserController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\SavesPeople;
use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Sacco;
use App\Models\Zone;
use App\Support\Activities;
use App\Support\CollectedMoney;
use App\Support\TenantContext;
use App\Support\ZoneFigures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Data\QRMatrix;

class UserController extends Controller
{
    use SavesPeople;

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

        $matching = $people()->matching($search)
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
                ->with(['roles', 'card', 'zone.collectors', 'zones', 'loanApplications' => fn ($loans) => $loans->whereIn('status', LoanApplication::RUNNING)->withLateSince()->with('repayments')])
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

    public function create(Request $request)
    {
        $zone = Zone::where('is_active', true)->whereKey($request->integer('zone'))->value('id');

        return view('admin.users.form', ['person' => null, 'kind' => 'member', 'roles' => ['member', 'collector', 'treasurer', 'boss'], 'zones' => Zone::where('is_active', true)->orderBy('name')->get(),
            'given' => array_filter([$zone]), 'action' => route('admin.users.store'), 'back' => route('admin.users.index')]);
    }

    public function store(Request $request)
    {
        $this->checkPerson($request, null, [
            'role' => 'required|in:member,treasurer,collector,boss',
            'zone_id' => ['nullable', Zone::inCurrentSaccoRule()],
            'zones' => 'nullable|array',
            'zones.*' => Zone::inCurrentSaccoRule(),
        ] + ($request->role === 'member' ? Activities::rules(TenantContext::get(), true) : []));

        $data = $this->personData($request) + match ($request->role) {
            'member' => [
                'membership_number' => $request->membership_number ?: User::nextMembershipNumber(),
                'membership_date' => $request->membership_date ?? now(),
                'zone_id' => $request->zone_id,
                'activity' => Activities::chosen($request, TenantContext::get()),
                'birth_date' => $request->birth_date,
            ],
            'treasurer', 'collector' => [
                'employee_id' => $request->employee_id ?: User::nextEmployeeId($request->role === 'collector' ? 'COL' : 'EMP'),
                'employment_date' => $request->employment_date ?? now(),
                'position' => $request->position,
            ],
            default => [],
        };

        // New users belong to the SACCO of the admin who creates them. Only an
        // admin without any SACCO falls back to the default one.
        $user = User::create($data + ['sacco_id' => TenantContext::id() ?? Sacco::default()->id]);
        $user->assignRole($request->role);
        if ($request->role === 'collector') {
            $user->zones()->sync($request->zones ?? []);
        }
        rescue(fn () => app(\App\Services\WhatsApp\Notifier::class)->welcome($user));

        return redirect()->route('admin.users.index')
            ->with('success', __('msg_role_created_number_number', ['role' => __($request->role), 'number' => $user->membership_number ?? $user->employee_id ?? $user->phone_number]))
            ->with('wa_invite', $user->id);
    }

    /** One page for every role: the account, and the money that goes with the role. */
    public function show(User $user)
    {
        $user->load(['roles', 'sacco', 'zone.collectors', 'zones' => fn ($zones) => $zones->orderBy('name')]);
        $is = fn (string $role) => $user->hasRole($role);
        $loans = $user->loanApplications()->with('repayments')->withLateSince()->latest()->get();
        $sums = $loans->mapWithKeys(fn ($loan) => [$loan->id => $loan->collectionSummary()]);
        $running = $loans->whereIn('status', LoanApplication::RUNNING);
        $figures = [];
        $collected = $zoneFigures = null;
        $assigned = collect();

        if ($is('member') || $loans->isNotEmpty()) {
            $figures = [
                __('savings') => [(float) $user->total_savings, 'CDF'],
                __('rt_left') => [$running->sum(fn ($loan) => $sums[$loan->id]['remaining']), 'CDF'],
                __('pn_repaid') => [$loans->sum(fn ($loan) => $sums[$loan->id]['paid']), 'CDF'],
                __('pn_loans') => $loans->count(),
            ];
        } elseif ($is('collector')) {
            $collected = new CollectedMoney($user);
            $zoneFigures = ZoneFigures::all();
            $figures = [
                __('pn_today') => [$collected->since(today()->toDateString()), 'CDF'],
                __('cl_month') => [$collected->since(today()->startOfMonth()->toDateString()), 'CDF'],
                __('pn_ever') => [$collected->since(), 'CDF'],
                __('pn_followed') => $user->zones->sum(fn ($zone) => $zoneFigures[$zone->id]->members ?? 0),
            ];
        } elseif ($is('treasurer')) {
            $assigned = $user->assignedLoans()->with('user')->latest()->get();
            $figures = [
                __('pn_assigned') => $assigned->count(),
                __('pn_to_check') => $assigned->whereIn('status', ['pending', 'under_verification'])->count(),
                __('pn_running') => $assigned->whereIn('status', LoanApplication::RUNNING)->count(),
            ];
        }

        return view('admin.users.show', [
            'user' => $user, 'figures' => $figures, 'missing' => $this->missing($user),
            'loans' => $loans, 'sums' => $sums, 'assigned' => $assigned,
            'savings' => $user->savingsTransactions()->with('recorder')->orderByDesc('transaction_date')->orderByDesc('id')->limit(5)->get(),
            'payments' => PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->where('user_id', $user->id)->with('recorder')->orderByDesc('payment_date')->orderByDesc('id')->limit(5)->get(),
            'months' => $collected?->months(), 'operations' => $collected?->latest(), 'zoneFigures' => $zoneFigures,
            'canDelete' => ! $is('admin') && ! $user->is(auth()->user()) && ($is('collector')
                || (! $loans->whereIn('status', ['approved', ...LoanApplication::RUNNING])->count() && $user->total_savings <= 0 && ! $user->hasRecordedMoney())),
        ]);
    }

    /** @return array<string, string> what is still empty on the account: field of the form => name */
    private function missing(User $user): array
    {
        $fields = ['phone_number' => 'phone_number', 'address' => 'physical_address', 'national_id' => 'national_id_passport', 'next_of_kin_name' => 'next_of_kin_name'];
        if ($user->hasRole('member')) {
            $fields += ['activity' => 'biz_activity', 'zone_id' => 'zone', 'pin_code' => 'pin_code'];
        }
        $empty = array_filter($fields, fn ($field) => blank($user->{$field}), ARRAY_FILTER_USE_KEY);
        if ($user->hasRole('collector') && $user->zones->isEmpty()) {
            $empty['zones'] = 'assigned_collection_zones';
        }

        return array_map(fn ($label) => __($label), $empty);
    }

    public function edit(User $user)
    {
        if ($user->hasRole('collector') && ! $user->hasRole('member')) {
            return redirect()->route('admin.collectors.edit', $user);
        }

        return view('admin.users.form', ['person' => $user, 'kind' => $user->isMembershipRequest() || $user->hasRole('member') ? 'member' : ($user->hasRole('treasurer') ? 'treasurer' : ''), 'roles' => [],
            // A zone that is closed stays chosen for its members
            'zones' => Zone::where(fn ($zones) => $zones->where('is_active', true)->orWhere('id', $user->zone_id))->orderBy('name')->get(),
            'given' => array_filter([$user->zone_id]), 'action' => route('admin.users.update', $user), 'back' => route('admin.users.show', $user)]);
    }

    public function update(Request $request, User $user)
    {
        $isRequest = $user->isMembershipRequest();
        $isMember = $isRequest || $user->hasRole('member');
        // Members created before this question existed may still be saved without an answer
        $this->checkPerson($request, $user, $isMember ? ['zone_id' => ['nullable', Zone::inCurrentSaccoRule()]]
            + Activities::rules($user->sacco, $isRequest && $request->status !== 'pending') : []);

        $data = $this->personData($request, $user);
        if ($isMember) {
            $data['membership_number'] = $request->membership_number ?: $user->membership_number;
            $data['membership_date'] = $request->membership_date;
            $data['zone_id'] = $request->zone_id;
            if ($request->has('activity')) {
                $data['activity'] = Activities::chosen($request, $user->sacco);
            }
            if ($request->has('birth_date')) {
                $data['birth_date'] = $request->birth_date;
            }
        } elseif ($user->hasAnyRole(['treasurer', 'collector'])) {
            $data['employee_id'] = $request->employee_id ?: $user->employee_id;
            $data['employment_date'] = $request->employment_date;
            $data['position'] = $request->position;
        }

        if ($isRequest && $request->status !== 'pending') {
            // Accepted: from now on a member, welcomed on WhatsApp when the account becomes active
            $data['membership_number'] = $data['membership_number'] ?: User::nextMembershipNumber();
            $data['membership_date'] = $request->membership_date ?? now();
            DB::transaction(function () use ($user, $data) {
                $user->assignRole('member');
                $user->update($data);
            });
        } else {
            $user->update($data);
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
public function showPvcCard(Request $request, User $user)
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

    // A card is printed only once it is paid, and until it expires
    $card = $user->card;
    if (!$card?->printable()) {
        return redirect()->route('admin.cards.create', ['user_id' => $user->id])->with('error', __($card ? 'mk_expired_no_print' : 'mk_unpaid_no_print'));
    }

    $expiryDate = $card->expires_at->format('d/m/Y');

    // Generate QR Code SVG as base64 data URI (no GD required)
    $qrCodeSvg = $this->generateQrCodeSvg($user->membership_number);

    // "fc" puts the name of the FC in large, "adi" is the first model
    $model = $request->query('model') === 'adi' ? 'adi' : 'fc';
    $memberSince = ($user->membership_date ?? $user->created_at)->format('d/m/Y');

    return view('admin.members.id-card', compact('user', 'card', 'expiryDate', 'memberSince', 'qrCodeSvg', 'model'));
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

    // A card is printed only once it is paid, and until it expires
    $card = $user->card;
    if (!$card?->printable()) {
        return redirect()->route('admin.cards.create', ['user_id' => $user->id])->with('error', __($card ? 'mk_expired_no_print' : 'mk_unpaid_no_print'));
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

        $card->markPrinted($request->user());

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
