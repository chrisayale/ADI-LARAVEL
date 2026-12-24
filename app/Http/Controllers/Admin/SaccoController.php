<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Sacco;
use App\Models\User;
use App\Services\SaccoCodeGenerator;
use App\Services\SaccoOfficialAccountService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;

class SaccoController extends Controller
{
    /**
     * Display a listing of the sacos.
     */
    public function index(Request $request)
    {
        try {
            $query = Sacco::query();

            // Search functionality
            if ($request->has('search')) {
                $search = $request->search;
                $query->where(function($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                      ->orWhere('code', 'like', "%{$search}%")
                      ->orWhere('registration_number', 'like', "%{$search}%");
                });
            }

            // Filter by status
            if ($request->has('status') && $request->status != 'all') {
                $query->where('status', $request->status);
            }

            $sacos = $query->latest()->paginate(15);

            return view('admin.sacos.index', compact('sacos'));
        } catch (\Throwable $e) {
            // Log the error for debugging
            \Log::error('Error in SaccoController@index: ' . $e->getMessage(), [
                'exception' => $e,
                'request_data' => $request->all()
            ]);

            // Show a friendly error message to the user
            return back()
                ->withInput()
                ->with('error', 'An error occurred while loading SACCOs. Please try again.');
        }
    }

    /**
     * Show the form to create a new SACCO.
     */
    public function create()
    {
        return view('admin.sacos.create');
    }

    /**
     * Store a newly created SACCO in storage.
     */
    public function store(Request $request, SaccoCodeGenerator $codeGenerator)
    {
        // Generate unique SACCO code using dedicated service
        $code = $codeGenerator->generate();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'mobile_money' => 'required|string|max:20',
            'official_email' => 'nullable|email|max:255',
            'province' => 'required|string|max:100',
            'territory' => 'required|string|max:100',
            'city_quartier' => 'required|string|max:100',
            'physical_address' => 'nullable|string',
            'applicant_name' => 'required|string|max:255',
            'applicant_role' => 'required|string|max:100',
            'applicant_email' => 'nullable|email|max:255',
            'applicant_phone' => 'required|string|max:20',
            'description' => 'nullable|string',
            'primary_currency' => 'nullable|string|max:10',
            'secondary_currency' => 'nullable|string|max:10',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $input = $request->all();
        $input['code'] = $code;

        Sacco::create($input);

        return redirect()->route('admin.sacos.index')
            ->with('success', 'SACCO créé avec succès.');
    }

    /**
     * Display the specified SACCO.
     */
    public function show(Sacco $sacco)
    {
        return view('admin.sacos.show', compact('sacco'));
    }

    /**
     * Show the form to edit the specified SACCO.
     */
    public function edit(Sacco $sacco)
    {
        return view('admin.sacos.edit', compact('sacco'));
    }

    /**
     * Update the specified SACCO in storage.
     */
    public function update(Request $request, Sacco $sacco)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'mobile_money' => 'required|string|max:20',
            'official_email' => 'nullable|email|max:255',
            'province' => 'required|string|max:100',
            'territory' => 'required|string|max:100',
            'city_quartier' => 'required|string|max:100',
            'physical_address' => 'nullable|string',
            'applicant_name' => 'required|string|max:255',
            'applicant_role' => 'required|string|max:100',
            'applicant_email' => 'nullable|email|max:255',
            'applicant_phone' => 'required|string|max:20',
            'description' => 'nullable|string',
            'primary_currency' => 'nullable|string|max:10',
            'secondary_currency' => 'nullable|string|max:10',
            'status' => 'required|in:active,inactive',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $input = $request->all();
        $sacco->update($input);

        return redirect()->route('admin.sacos.index')
            ->with('success', 'SACCO mis à jour avec succès.');
    }

    /**
     * Remove the specified SACCO from storage.
     */
    public function destroy(Sacco $sacco)
    {
        // Check if SACCO has users (optional, depending on business rules)
        if ($sacco->users()->exists()) {
            return back()->with('error', 'Cannot delete SACCO that has users assigned.');
        }

        $sacco->delete();

        return redirect()->route('admin.sacos.index')
            ->with('success', 'SACCO supprimé avec succès.');
    }

    /**
     * Toggle the official account status for a SACCO.
     */
    public function toggleOfficialAccount(Sacco $sacco)
    {
        // Find the official user account for this SACCO
        $officialUser = \App\Models\User::where('sacco_id', $sacco->id)
            ->where('name', 'Compte Officiel - ' . $sacco->name)
            ->first();

        if (!$officialUser) {
            return back()->with('error', 'Compte officiel non trouvé pour ce SACCO.');
        }

        // Toggle the status
        $officialUser->status = ($officialUser->status === 'active') ? 'inactive' : 'active';
        $officialUser->save();

        $statusText = $officialUser->status === 'active' ? 'activé' : 'désactivé';

        return redirect()->route('admin.sacos.show', $sacco->id)
            ->with('success', "Le compte officiel a été $statusText avec succès.");
    }

    /**
     * Toggle the SACCO status.
     */
    public function toggleStatus(Sacco $sacco)
    {
        try {
            // Toggle the status between active and inactive
            $sacco->status = ($sacco->status === 'active') ? 'inactive' : 'active';
            $sacco->save();

            $statusText = $sacco->status === 'active' ? 'activé' : 'inactif';

            return redirect()->route('admin.sacos.index')
                ->with('success', "Le SACCO a été $statusText avec succès.");
        } catch (\Throwable $e) {
            Log::error('Error toggling SACCO status: ' . $e->getMessage(), [
                'sacco_id' => $sacco->id,
                'exception' => $e
            ]);

            return redirect()->back()
                ->with('error', 'Une erreur est survenue lors de la mise à jour du statut.');
        }
    }

    /**
     * Show the form for editing the official account of a SACCO.
     */
    public function editOfficialAccount(Sacco $sacco)
    {
        // Only the official account: never another user of the SACCO.
        // When there is none, it is created when the form is saved.
        $officialUser = User::find($this->getOfficialUserId($sacco));

        // Return the view with both sacco and officialUser variables
        return view('admin.sacos.official-account', compact('sacco', 'officialUser'));
    }

    /**
     * Update the official account for a SACCO.
     */
    public function updateOfficialAccount(Request $request, Sacco $sacco)
    {
        // Validate the request
        $validated = $request->validate([
            'email' => ['required', 'email', 'max:255', 'regex:/@adi\.com$/', Rule::unique('users', 'email')->ignore($this->getOfficialUserId($sacco))],
            'password' => 'nullable|min:8|confirmed',
            'status' => 'in:active,inactive',
        ]);

        // Find the official user account for this SACCO
        $officialUser = User::where('sacco_id', $sacco->id)
            ->where('name', 'Compte Officiel - ' . $sacco->name)
            ->first();

        if (!$officialUser) {
            // SACCO created directly by the super admin: it has no account yet
            [$officialUser, $password] = SaccoOfficialAccountService::create($sacco, $validated['email'], $validated['password'] ?? null);
            session()->flash('official_credentials', ['email' => $officialUser->email, 'password' => $password]);
        }

        // Update the official account
        $officialUser->email = $validated['email'];
        if (isset($validated['password'])) {
            $officialUser->password = Hash::make($validated['password']);
        }
        if (isset($validated['status'])) {
            $officialUser->status = $validated['status'];
        }
        $officialUser->save();
        // Accounts created before this rule had no role, so they could not manage their SACCO
        if (!$officialUser->hasRole('admin')) {
            $officialUser->assignRole('admin');
        }

        // Also update the SACCO's email to match the official account email
        $sacco->official_email = $validated['email'];
        $sacco->save();

        return redirect()->route('admin.sacos.official-account', $sacco->id)
            ->with('success', 'Compte officiel mis à jour avec succès.');
    }

    /**
     * Helper method to get the official user ID for a SACCO.
     */
    private function getOfficialUserId(Sacco $sacco)
    {
        $officialUser = User::where('sacco_id', $sacco->id)
            ->where('name', 'Compte Officiel - ' . $sacco->name)
            ->first();

        return $officialUser ? $officialUser->id : null;
    }
}