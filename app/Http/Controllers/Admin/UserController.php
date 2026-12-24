<?php
// app/Http/Controllers/Admin/UserController.php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Sacco;
use App\Models\Zone;
use App\Support\TenantContext;
use Illuminate\Http\Request;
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
    public function index(Request $request)
    {
        $query = User::inCurrentSacco()
            ->whereDoesntHave('roles', fn ($roles) => $roles->where('name', 'super_admin'));

        // Search functionality
        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('membership_number', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        // Filter by status
        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        // Filter by role
        if ($request->has('role') && $request->role != 'all') {
            $query->role($request->role);
        }

        $users = $query->with('roles')->latest()->paginate(15);

        return view('admin.users.index', compact('users'));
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
        'role' => 'required|in:member,treasurer,collector',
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
        while (\App\Models\User::where('email', $email)->exists()) {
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
            $userData['membership_number'] = $this->generateMembershipNumber();
        } else {
            $userData['membership_number'] = $request->membership_number;
        }

        $userData['membership_date'] = $request->membership_date ?? now();
        $userData['zone_id'] = $request->zone_id;
    } elseif ($request->role === 'treasurer') {
        // Auto-generate employee ID if not provided
        if (empty($request->employee_id)) {
            $userData['employee_id'] = $this->generateEmployeeId();
        } else {
            $userData['employee_id'] = $request->employee_id;
        }

        $userData['employment_date'] = $request->employment_date ?? now();
        $userData['position'] = $request->position;
        // Branch field removed completely
    } elseif ($request->role === 'collector') {
        // Auto-generate employee ID if not provided
        if (empty($request->employee_id)) {
            $userData['employee_id'] = $this->generateEmployeeId();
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
    $userData['sacco_id'] = TenantContext::id() ?? Sacco::firstOrCreate(
        ['name' => 'KANZANZA FINANCE'],
        [
            'code' => 'KZF',
            'registration_number' => 'KZF-' . strtoupper(Str::random(10)),
            'status' => 'active',
            'primary_currency' => 'CDF',
            'secondary_currency' => 'CDF',
        ]
    )->id;

    $user = User::create($userData);

    // Assign the selected role
    $user->assignRole($request->role);

    // Prepare success message with generated ID
    $identifier = $request->role === 'member' ? $user->membership_number : $user->employee_id;
    $roleName = $request->role === 'member' ? 'Member' : ($request->role === 'treasurer' ? 'Treasurer' : 'Collector');

    return redirect()->route('admin.users.index')
        ->with('success', "{$roleName} created successfully with ID: {$identifier}");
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
    ];

    // Add role-specific validation rules
    if ($user->hasRole('member')) {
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

    // Add role-specific fields
    if ($user->hasRole('member')) {
        $updateData['membership_number'] = $request->membership_number;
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

    $user->update($updateData);

    return redirect()->route('admin.users.index')
        ->with('success', 'User updated successfully.');
}

    public function destroy(User $user)
    {
        // Check if user has active loans
        $activeLoans = $user->loanApplications()
            ->whereIn('status', ['approved', 'disbursed'])
            ->exists();

        if ($activeLoans) {
            return back()->with('error', 'Cannot delete user with active loans.');
        }

        $user->delete();

        return redirect()->route('admin.users.index')
            ->with('success', 'User deleted successfully.');
    }

    public function toggleStatus(User $user)
    {
        $statusMap = [
            'active' => 'inactive',
            'inactive' => 'active',
            'suspended' => 'active',
            'pending' => 'active'
        ];

        $user->status = $statusMap[$user->status] ?? 'active';
        $user->save();

        return back()->with('success', 'User status updated successfully.');
    }

    // In UserController.php, add these methods:

/**
 * Generate next membership number
 */
private function generateMembershipNumber()
{
    $lastMember = User::role('member')
        ->where('membership_number', 'LIKE', 'MEM-' . date('Y') . '-%')
        ->orderBy('id', 'desc')
        ->first();

    if ($lastMember && preg_match('/MEM-\d+-(\d+)/', $lastMember->membership_number, $matches)) {
        $nextNumber = intval($matches[1]) + 1;
    } else {
        $nextNumber = 1;
    }

    return 'MEM-' . date('Y') . '-' . str_pad($nextNumber, 5, '0', STR_PAD_LEFT);
}

/**
 * Generate next employee ID
 */
private function generateEmployeeId()
{
    $lastEmployee = User::role('treasurer')
        ->where('employee_id', 'LIKE', 'EMP-' . date('Y') . '-%')
        ->orderBy('id', 'desc')
        ->first();

    if ($lastEmployee && preg_match('/EMP-\d+-(\d+)/', $lastEmployee->employee_id, $matches)) {
        $nextNumber = intval($matches[1]) + 1;
    } else {
        $nextNumber = 1;
    }

    return 'EMP-' . date('Y') . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
}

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

    // Check if client-side captured image is provided
    $cardImage = $request->input('card_image');

    if ($cardImage) {
        // Use the captured image directly in a minimal PDF template
        $html = '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                @page {
                    size: 53.98mm 85.6mm;
                    margin: 0;
                    padding: 0;
                }
                * {
                    margin: 0;
                    padding: 0;
                    box-sizing: border-box;
                }
                html, body {
                    width: 53.98mm;
                    height: 85.6mm;
                    margin: 0;
                    padding: 0;
                    overflow: hidden;
                }
                img {
                    width: 100%;
                    height: 100%;
                    object-fit: cover;
                    display: block;
                }
            </style>
        </head>
        <body>
            <img src="' . $cardImage . '" alt="Member Card">
        </body>
        </html>';

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadHTML($html)
            ->setPaper([0, 0, 153.1, 242.6], 'portrait')
            ->setOptions([
                'defaultFont' => 'Helvetica',
                'isHtml5ParserEnabled' => true,
                'isRemoteEnabled' => true,
            ]);

        return $pdf->download('carte-membre-' . $user->membership_number . '.pdf');
    }

    // Calculate expiry date (1 year from membership date) - needed for fallback
    $membershipDate = $user->membership_date ?? $user->created_at;
    $expiryDate = $membershipDate->copy()->addYear()->format('d/m/Y');

    // Generate display name limited to 15 characters
    $displayName = Str::limit($user->name, 15);

    // Fallback: Generate QR Code SVG as base64 data URI (no GD required)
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

    // Generate PDF using DomPDF - CR80 Portrait: 53.98mm x 85.6mm = 153.1 x 242.6 points
    $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('admin.members.id-card', compact('user', 'expiryDate', 'qrCodeSvg', 'bgBase64', 'bgVersoBase64', 'displayName'))
        ->setPaper([0, 0, 153.1, 242.6], 'portrait')
        ->setOptions([
            'defaultFont' => 'Helvetica',
            'isHtml5ParserEnabled' => true,
            'isRemoteEnabled' => true,
        ]);

    return $pdf->download('carte-membre-' . $user->membership_number . '.pdf');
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
    $matrix = $qrCode->getQRMatrix();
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
