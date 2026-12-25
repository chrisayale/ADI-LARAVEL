<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Sacco;
use App\Models\Zone;
use App\Services\SaccoCodeGenerator;
use App\Services\SaccoOfficialAccountService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use App\Support\TenantContext;
use App\Services\TenantResolver;
use Illuminate\Support\Facades\DB;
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

        $phone = 'regex:/^[\d\s+().-]{9,20}$/';
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255', function ($attribute, $value, $fail) {
                if (is_string($value) && Sacco::where('name', trim($value))->orWhereRaw('LOWER(name) = ?', [mb_strtolower(trim($value))])->exists()) {
                    $fail(__('sc_name_taken'));
                }
            }],
            'phone_number' => ['required', 'string', $phone],
            'email' => 'nullable|email|max:255',
            'province' => ['required', Rule::in(config('provinces'))],
            'territory' => 'required|string|max:100',
            'city_village' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'applicant_name' => 'required|string|max:255',
            'applicant_role' => 'required|string|max:100',
            'applicant_email' => 'nullable|email|max:255',
            'applicant_phone' => ['required', 'string', $phone],
            'description' => 'nullable|string|max:5000',
        ], [
            'required' => __('sr_required'),
            'email' => __('sr_bad_email'),
            'regex' => __('sr_bad_phone'),
        ]);

        // Like an approved request: the SACCO and its administrator, or nothing
        [$sacco, $user, $password] = DB::transaction(function () use ($data, $codeGenerator) {
            $sacco = Sacco::create([
                'name' => trim($data['name']),
                'code' => $codeGenerator->generate(),
                'mobile_money' => $data['phone_number'],
                'physical_address' => $data['address'] ?? null,
                'status' => 'active',
                'province' => $data['province'],
                'territory' => $data['territory'],
                'city_quartier' => $data['city_village'],
                'applicant_name' => $data['applicant_name'],
                'applicant_role' => $data['applicant_role'],
                'applicant_email' => $data['applicant_email'] ?? null,
                'applicant_phone' => $data['applicant_phone'],
                'description' => $data['description'] ?? null,
                'settings' => array_filter(['contact_email' => $data['email'] ?? null]),
            ]);
            [$user, $password] = SaccoOfficialAccountService::create($sacco);
            $sacco->update(['official_email' => $user->email]);

            return [$sacco, $user, $password];
        });

        return Redirect::route('super-admin.sacos.official-account', $sacco)
            ->with('success', __('sc_created', ['name' => $sacco->name, 'code' => $sacco->code]))
            ->with('official_credentials', ['email' => $user->email, 'password' => $password]);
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
        $officialUser = SaccoOfficialAccountService::find($sacco);
        $suggestedEmail = $officialUser ? null : SaccoOfficialAccountService::availableEmail($sacco->name);

        return view('super-admin.sacos.official-account', compact('sacco', 'officialUser', 'suggestedEmail'));
    }

    /**
     * Update the official account for a SACCO.
     */
    public function updateOfficialAccount(Request $request, Sacco $sacco)
    {
        $officialUser = SaccoOfficialAccountService::find($sacco);
        if (is_string($request->email)) {
            $request->merge(['email' => mb_strtolower(trim($request->email))]);
        }
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255', 'regex:/@adi\.com$/', Rule::unique('users', 'email')->ignore($officialUser?->id)],
            'password' => 'nullable|string|min:8|max:72',
            'status' => 'nullable|in:active,inactive',
        ], [
            'email.required' => __('sr_required'),
            'email.email' => __('sr_bad_email'),
            'email.regex' => __('oa_email_help'),
            'email.unique' => __('oa_email_taken'),
            'password.min' => __('oa_password_short'),
        ]);

        $password = DB::transaction(function () use ($sacco, $officialUser, $data) {
            $password = $data['password'] ?? null;
            if (!$officialUser) {
                [, $password] = SaccoOfficialAccountService::create($sacco, $data['email'], $password);
            } else {
                $officialUser->email = $data['email'];
                $officialUser->status = $data['status'] ?? $officialUser->status;
                if ($password) {
                    $officialUser->password = Hash::make($password);
                }
                $officialUser->save();
                // Accounts created before this rule had no role, so they could not manage their SACCO
                if (!$officialUser->hasRole('admin')) {
                    $officialUser->assignRole('admin');
                }
            }
            $sacco->update(['official_email' => $data['email']]);

            return $password;
        });

        $redirect = Redirect::route('super-admin.sacos.official-account', $sacco)
            ->with('success', __($officialUser ? 'oa_saved' : 'oa_created'));

        return $password
            ? $redirect->with('official_credentials', ['email' => $data['email'], 'password' => $password])
            : $redirect;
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