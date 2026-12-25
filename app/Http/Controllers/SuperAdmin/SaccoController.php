<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use App\Services\SaccoCodeGenerator;
use App\Services\SaccoOfficialAccountService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Support\TenantContext;
use App\Services\TenantResolver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SaccoController extends Controller
{
    /**
     * Display a listing of all SACCOs.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function index(Request $request)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('viewAny', Sacco::class)) {
            abort(403, 'Unauthorized action.');
        }

        $status = $request->input('status');
        $status = in_array($status, ['active', 'inactive', 'suspended'], true) ? $status : 'all';
        $search = $request->input('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';

        $matching = Sacco::query()->when($search !== '', function ($query) use ($search) {
            // Lower case on both sides: PostgreSQL makes a difference between "Umoja" and "umoja"
            $like = '%' . mb_strtolower($search) . '%';
            $query->where(function ($query) use ($like) {
                foreach (['name', 'code', 'registration_number', 'official_email', 'mobile_money'] as $column) {
                    $query->orWhereRaw("LOWER({$column}) LIKE ?", [$like]);
                }
            });
        });

        $byStatus = (clone $matching)->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = ['all' => (int) $byStatus->sum(), 'active' => (int) ($byStatus['active'] ?? 0), 'inactive' => (int) ($byStatus['inactive'] ?? 0)];
        // Rare: only shown when there is one
        if ($status === 'suspended' || isset($byStatus['suspended'])) {
            $counts['suspended'] = (int) ($byStatus['suspended'] ?? 0);
        }

        $withRole = fn (string $role) => fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('name', $role));
        $saccos = $matching->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->with(['users' => fn ($query) => $withRole('admin')($query)->orderBy('id')])
            ->withCount(['users', 'users as members_count' => $withRole('member')])
            ->orderBy('name')->orderBy('id')->paginate(15)->withQueryString();

        return view('super-admin.sacos.index', [
            'saccos' => $saccos,
            'status' => $status,
            'search' => $search,
            'counts' => $counts,
            'total' => Sacco::count(),
            'defaultId' => Sacco::default()->id,
        ]);
    }

    /**
     * Show the form for creating a new SACCO.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function create(Request $request)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('create', Sacco::class)) {
            abort(403, 'Unauthorized action.');
        }

        return view('super-admin.sacos.create');
    }

    /**
     * Store a newly created SACCO in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request, SaccoCodeGenerator $codeGenerator)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('create', Sacco::class)) {
            abort(403, 'Unauthorized action.');
        }

        // Validate the request fields matching the request sacco form
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'province' => 'required|string|max:100',
            'territory' => 'required|string|max:100',
            'city_village' => 'required|string|max:100',
            'address' => 'nullable|string',
            'applicant_name' => 'required|string|max:255',
            'applicant_role' => 'required|string|max:100',
            'applicant_email' => 'nullable|email|max:255',
            'applicant_phone' => 'required|string|max:20',
            'description' => 'nullable|string',
        ]);

        // Generate a unique SACCO code using service
        $code = $codeGenerator->generate();

        // Prepare settings array with extra fields
        $settings = [
            'province' => $request->province,
            'territory' => $request->territory,
            'city_village' => $request->city_village,
            'applicant_name' => $request->applicant_name,
            'applicant_role' => $request->applicant_role,
            'applicant_email' => $request->applicant_email,
            'applicant_phone' => $request->applicant_phone,
            'description' => $request->description,
        ];

        // Create the SACCO with mapped fields and defaults
        $sacco = Sacco::create([
            'name' => $request->name,
            'code' => $code,
            'registration_number' => null, // Not provided in request form
            'mobile_money' => $request->phone_number,
            'official_email' => $request->email,
            'physical_address' => $request->address,
            'primary_currency' => 'CDF', // Default values
            'secondary_currency' => 'CDF', // Default values
            'status' => 'active', // Default status
            'settings' => $settings,
        ]);

        // Redirect with success message
        return Redirect::route('super-admin.sacos.index')
            ->with('success', 'SACCO créé avec succès.');
    }

    /**
     * Display the specified SACCO.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Sacco  $sacco
     * @return \Illuminate\Http\Response
     */
    public function show(Request $request, Sacco $sacco)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('view', $sacco)) {
            abort(403, 'Unauthorized action.');
        }

        return view('super-admin.sacos.show', compact('sacco'));
    }

    /**
     * Show the form for editing the specified SACCO.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Sacco  $sacco
     * @return \Illuminate\Http\Response
     */
    public function edit(Request $request, Sacco $sacco)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('update', $sacco)) {
            abort(403, 'Unauthorized action.');
        }

        return view('super-admin.sacos.edit', compact('sacco'));
    }

    /**
     * Update the specified SACCO in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Sacco  $sacco
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, Sacco $sacco)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('update', $sacco)) {
            abort(403, 'Unauthorized action.');
        }

        // Validate the request
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:20|unique:sacos,code,'.$sacco->id,
            'registration_number' => 'nullable|string|max:100|unique:sacos,registration_number,'.$sacco->id,
            'mobile_money' => 'nullable|string|max:20',
            'official_email' => 'nullable|email|max:255',
            'physical_address' => 'nullable|string',
            'primary_currency' => 'required|string|max:3',
            'secondary_currency' => 'required|string|max:3',
            'status' => 'required|in:active,inactive,suspended',
            'settings' => 'nullable|array',
        ]);

        // Update the SACCO
        $sacco->update($validated);

        // Redirect with success message
        return Redirect::route('super-admin.sacos.index')
            ->with('success', __('sl_updated', ['name' => $sacco->name]));
    }

    /**
     * Remove the specified SACCO from storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Sacco  $sacco
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, Sacco $sacco)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('delete', $sacco)) {
            abort(403, 'Unauthorized action.');
        }

        // The site needs the default SACCO, and a SACCO in use holds members and money
        if ($sacco->is(Sacco::default())) {
            return Redirect::back()->with('error', __('sl_delete_default'));
        }
        if ($sacco->users()->exists() || Zone::withoutGlobalScopes()->where('sacco_id', $sacco->id)->exists()) {
            return Redirect::back()->with('error', __('sl_delete_used', ['name' => $sacco->name]));
        }

        try {
            $sacco->delete();
        } catch (QueryException $e) {
            // Other data still belongs to it: the database refuses
            return Redirect::back()->with('error', __('sl_delete_used', ['name' => $sacco->name]));
        }

        return Redirect::route('super-admin.sacos.index')
            ->with('success', __('sl_deleted', ['name' => $sacco->name]));
    }

    /**
     * Set the SACCO context for Super Admin.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Services\TenantResolver  $tenantResolver
     * @return \Illuminate\Http\Response
     */
    public function setContext(Request $request, TenantResolver $tenantResolver)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('viewAny', Sacco::class)) {
            abort(403, 'Unauthorized action.');
        }

        // Validate the request
        $validated = $request->validate([
            'sacco_id' => 'required|integer|exists:sacos,id',
        ]);

        try {
            // Set the selected SACCO for the Super Admin
            $tenantResolver->setSelectedSacco($validated['sacco_id']);

            // Redirect back with success message
            return Redirect::back()
                ->with('success', 'SACCO sélectionné.');
        } catch (\Exception $e) {
            // Redirect back with error message
            return Redirect::back()
                ->with('error', $e->getMessage());
        }
    }

    /**
     * Clear the SACCO context for Super Admin.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Services\TenantResolver  $tenantResolver
     * @return \Illuminate\Http\Response
     */
    public function clearContext(Request $request, TenantResolver $tenantResolver)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('viewAny', Sacco::class)) {
            abort(403, 'Unauthorized action.');
        }

        // Clear the selected SACCO for the Super Admin
        $tenantResolver->clearSelectedSacco();

        // Redirect back with success message
        return Redirect::back()
            ->with('success', 'Aucun SACCO sélectionné.');
    }

    /**
     * Toggle the SACCO status.
     */
    public function toggleStatus(Request $request, Sacco $sacco)
    {
        // Check if the user is a Super Admin
        if (!Gate::forUser($request->user())->allows('update', $sacco)) {
            abort(403, 'Unauthorized action.');
        }

        // TenantMiddleware closes the access of the users of a SACCO that is not active
        $sacco->update(['status' => $sacco->isActive() ? 'inactive' : 'active']);

        return Redirect::back(fallback: route('super-admin.sacos.index'))
            ->with('success', __($sacco->isActive() ? 'sl_activated' : 'sl_deactivated', ['name' => $sacco->name]));
    }

    /**
     * Show the form for editing the official account of a SACCO.
     */
    public function editOfficialAccount(Request $request, Sacco $sacco)
    {
        // Find the official user account for this SACCO
        $officialUser = User::where('sacco_id', $sacco->id)
            ->where('name', 'Compte Officiel - ' . $sacco->name)
            ->first();

        // If no official account exists, we'll handle this in the view
        // but we should ideally create one or show an error

        return view('super-admin.sacos.official-account', compact('sacco', 'officialUser'));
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

        return Redirect::route('super-admin.sacos.official-account', $sacco->id)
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

    /**
     * Generate a unique SACCO code.
     *
     * @return string
     */
    // DEPRECATED: Use SaccoCodeGenerator service instead
    // private function generateUniqueSaccoCode()
    // {
    //     $attempts = 0;
    //     do {
    //         $year = date('Y');
    //         $random = strtoupper(Str::random(3));
    //         $code = "SC-{$year}-{$random}";
    //         $attempts++;
    //         if ($attempts > 50) {
    //             // Fallback: add timestamp to ensure uniqueness
    //             $code = "SC-{$year}-{$random}-" . time();
    //             break;
    //         }
    //     } while (Sacco::where('code', $code)->exists());
    //
    //     return $code;
    // }
}