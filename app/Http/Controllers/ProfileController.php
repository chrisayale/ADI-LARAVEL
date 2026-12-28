<?php
// app/Http/Controllers/ProfileController.php

namespace App\Http\Controllers;

use App\Models\LoanApplication;
use App\Models\PaymentTransaction;
use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use App\Services\WhatsApp\Notifier;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;

class ProfileController extends Controller
{
    /**
     * Show the profile for the authenticated user
     */
    public function show()
    {
        $user = auth()->user()->load(['sacco', 'zone', 'roles', 'zones' => fn ($query) => $query->orderBy('name')]);
        $isMember = $user->hasRole('member');

        return view('profile.show', [
            'user' => $user,
            'figures' => $this->figures($user),
            'missing' => $this->missing($user),
            'savings' => $isMember ? $user->savingsTransactions()->latest()->limit(5)->get() : collect(),
            'loans' => match (true) {
                $isMember => $user->loanApplications()->latest()->limit(5)->get(),
                $user->hasRole('treasurer') => $user->assignedLoans()->with('user')->latest()->limit(5)->get(),
                default => collect(),
            },
        ]);
    }

    /**
     * Show the form for editing the profile
     */
    public function edit()
    {
        $user = auth()->user();
        return view('profile.edit', compact('user'));
    }

    /**
     * Update the profile
     */
    public function update(Request $request)
    {
        $user = auth()->user();

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $user->id,
            'phone_number' => 'nullable|string|max:20',
            'address' => 'nullable|string',
            'national_id' => 'nullable|string|unique:users,national_id,' . $user->id,
            'next_of_kin_name' => 'nullable|string|max:255',
            'next_of_kin_phone' => 'nullable|string|max:20',
            'next_of_kin_relationship' => 'nullable|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        // Add role-specific validation rules
        if ($user->hasRole('member')) {
            $rules['membership_date'] = 'nullable|date';
        } elseif ($user->hasRole('treasurer')) {
            $rules['employment_date'] = 'nullable|date';
            $rules['position'] = 'nullable|string|max:255';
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
            'phone_number' => User::normalizePhone($request->phone_number),
            'address' => $request->address,
            'national_id' => $request->national_id,
            'next_of_kin_name' => $request->next_of_kin_name,
            'next_of_kin_phone' => $request->next_of_kin_phone,
            'next_of_kin_relationship' => $request->next_of_kin_relationship,
        ];

        // Add role-specific fields
        if ($user->hasRole('member')) {
            $updateData['membership_date'] = $request->membership_date;
        } elseif ($user->hasRole('treasurer')) {
            $updateData['employment_date'] = $request->employment_date;
            $updateData['position'] = $request->position;
        }

        // Handle password update if provided
        if ($request->filled('current_password') || $request->filled('new_password')) {
            $validator = Validator::make($request->all(), [
                'current_password' => 'required|current_password',
                'new_password' => 'required|string|min:8|confirmed',
            ]);

            if ($validator->fails()) {
                return redirect()->back()
                    ->withErrors($validator)
                    ->withInput();
            }

            $updateData['password'] = Hash::make($request->new_password);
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

        return redirect()->route('profile.show')
            ->with('success', __('msg_profile_updated_successfully'));
    }

    /**
     * Update profile photo only
     */
    public function updatePhoto(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'profile_photo' => 'required|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $user = auth()->user();

        // Delete old photo if exists
        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $path = $request->file('profile_photo')->store('profile-photos', 'public');
        $user->update(['profile_photo' => $path]);

        return response()->json([
            'success' => true,
            'message' => __('msg_profile_photo_updated_successfully'),
            'photo_url' => asset('storage/' . $path)
        ]);
    }

    /** The figures of the role: label => number, or an amount already written. */
    private function figures(User $user): array
    {
        $money = Notifier::money(...);
        // Not role(): it fails when nobody has the role yet
        $having = fn (string $role) => fn ($roles) => $roles->where('name', $role);
        $members = fn () => User::inCurrentSacco()->whereHas('roles', $having('member'));

        return match (true) {
            $user->hasRole('admin') => [
                'total_members' => $members()->count(),
                'treasurers' => User::inCurrentSacco()->whereHas('roles', $having('treasurer'))->count(),
                'pending_loans' => LoanApplication::pending()->count(),
                'active_loans' => LoanApplication::whereIn('status', ['disbursed', 'defaulted'])->count(),
            ],
            $user->hasRole('treasurer') => [
                'assigned_loans' => $user->assignedLoans()->count(),
                'pending_verification' => $user->assignedLoans()->where('status', 'under_verification')->count(),
                'verified_loans' => $user->assignedLoans()->where('status', 'verified')->count(),
            ],
            $user->hasRole('collector') => [
                'assigned_zones' => $user->zones->count(),
                'members_in_zones' => $members()->where('status', 'active')->whereIn('zone_id', $user->zones->pluck('id'))->count(),
                'collections_this_month' => $money(PaymentTransaction::where('recorded_by', $user->id)
                    ->where('sacco_id', $user->sacco_id)
                    ->where('payment_type', 'loan_repayment')
                    ->where('status', 'completed')
                    ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
                    ->sum('amount')),
            ],
            $user->hasRole('boss') => [
                'total_members' => $members()->count(),
                'zones' => Zone::count(),
                'active_loans' => LoanApplication::whereIn('status', ['disbursed', 'defaulted'])->count(),
            ],
            $user->hasRole('super_admin') => [
                'pf_saccos' => Sacco::where('status', 'active')->count(),
                'total_members' => User::whereNotNull('sacco_id')->whereHas('roles', $having('member'))->count(),
                'pending_applications' => RequestSacco::where('status', 'pending')->count(),
            ],
            $user->hasRole('member') => [
                'total_savings' => $money($user->total_savings),
                'active_loans' => $user->loanApplications()->whereIn('status', ['approved', 'disbursed', 'defaulted'])->count(),
                'pending_applications' => $user->loanApplications()->whereIn('status', ['pending', 'under_verification'])->count(),
            ],
            default => [],
        };
    }

    /** What the user can still fill in: field of the form => label, and the share already done. */
    private function missing(User $user): array
    {
        $fields = [
            'profile_photo' => $user->profile_photo,
            'phone_number' => $user->phone_number,
            'address' => $user->address,
            'national_id' => $user->national_id ?: $user->id_document_number,
        ];
        if ($user->hasAnyRole(['member', 'treasurer', 'collector'])) {
            $fields['next_of_kin_name'] = $user->next_of_kin_name;
            $fields['next_of_kin_phone'] = $user->next_of_kin_phone;
        }
        $empty = array_keys(array_filter($fields, fn ($value) => blank($value)));

        return ['fields' => $empty, 'done' => (int) round(100 * (count($fields) - count($empty)) / count($fields))];
    }
}
