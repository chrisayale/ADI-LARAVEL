<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\MemberNotification;
use App\Services\SaccoCodeGenerator;
use App\Services\SaccoOfficialAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

class RequestSaccoController extends Controller
{
    /**
     * Display a listing of SACCO requests.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\View\View
     */
    public function index(Request $request)
    {
        // Only Super Admin can access
        if (!Auth::user()->hasRole('super_admin')) {
            abort(403, __('msg_only_a_super_admin_can_access_this_page'));
        }

        $status = $request->input('status');
        $status = in_array($status, ['pending', 'approved', 'rejected', 'all'], true) ? $status : 'pending';
        $search = $request->input('q');
        $search = is_string($search) ? mb_substr(trim($search), 0, 100) : '';

        $matching = RequestSacco::query()->when($search !== '', function ($query) use ($search) {
            // Lower case on both sides: PostgreSQL makes a difference between "Umoja" and "umoja"
            $like = '%' . mb_strtolower($search) . '%';
            $query->where(function ($query) use ($like) {
                foreach (['name', 'code', 'applicant_name', 'applicant_phone', 'phone_number'] as $column) {
                    $query->orWhereRaw("LOWER({$column}) LIKE ?", [$like]);
                }
            });
        });

        $byStatus = (clone $matching)->toBase()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');
        $counts = [
            'pending' => (int) ($byStatus['pending'] ?? 0),
            'approved' => (int) ($byStatus['approved'] ?? 0),
            'rejected' => (int) ($byStatus['rejected'] ?? 0),
            'all' => (int) $byStatus->sum(),
        ];

        $requests = $matching->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()->latest('id')->paginate(15)->withQueryString();

        // Not reduced by the search, unlike the counts of the tabs
        $waiting = RequestSacco::where('status', 'pending')->count();

        return view('admin.sacco-requests.index', compact('requests', 'status', 'search', 'counts', 'waiting'));
    }

    /**
     * Show the form for viewing a specific SACCO request.
     *
     * @param  \App\Models\RequestSacco  $requestSacco
     * @return \Illuminate\View\View
     */
    public function show(RequestSacco $requestSacco)
    {
        // Only Super Admin can access
        if (!Auth::user()->hasRole('super_admin')) {
            abort(403, __('msg_only_a_super_admin_can_access_this_page'));
        }

        return view('admin.sacco-requests.show', [
            'requestSacco' => $requestSacco,
            'sameName' => $requestSacco->status === 'pending' ? Sacco::named($requestSacco->name)->first() : null,
        ]);
    }

    /**
     * Show the form for approving a SACCO request.
     *
     * @param  \App\Models\RequestSacco  $requestSacco
     * @return \Illuminate\View\View
     */
    public function approve(RequestSacco $requestSacco)
    {
        // Only Super Admin can access
        if (!Auth::user()->hasRole('super_admin')) {
            abort(403, __('msg_only_a_super_admin_can_access_this_page'));
        }

        if ($requestSacco->status !== 'pending') {
            return $this->alreadyReviewed($requestSacco);
        }

        return view('admin.sacco-requests.approve', [
            'requestSacco' => $requestSacco,
            'sameName' => $requestSacco->status === 'pending' ? Sacco::named($requestSacco->name)->first() : null,
        ]);
    }

    /**
     * Approve a SACCO request and create the actual SACCO.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\RequestSacco  $requestSacco
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeApproval(Request $request, RequestSacco $requestSacco, SaccoCodeGenerator $codeGenerator)
    {
        // Only Super Admin can access
        if (!Auth::user()->hasRole('super_admin')) {
            abort(403, __('msg_only_a_super_admin_can_access_this_page'));
        }

        $incomplete = $requestSacco->isIncomplete();
        $validator = Validator::make($request->all(), ($incomplete ? RequestSacco::rules(Sacco::SERVICES) : [
            // Without the boxes, the choice of the group is kept
            'services' => 'required_with:services_shown|array|min:1',
            'services.*' => 'string|distinct|in:' . implode(',', Sacco::SERVICES),
        ]) + [
            'latitude' => 'nullable|required_with:longitude|numeric|between:-90,90',
            'longitude' => 'nullable|required_with:latitude|numeric|between:-180,180',
        ], [
            'services.*' => __('fs_choose_one'),
            'required' => __('sr_required'),
            'email' => __('sr_bad_email'),
            'required_with' => __('rv_gps_both'),
            'numeric' => __('rv_gps_bad'),
            'between' => __('rv_gps_bad'),
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        // All or nothing, and only once: the request stays locked until it is approved
        $result = DB::transaction(function () use ($request, $requestSacco, $codeGenerator, $incomplete) {
            $requestSacco = RequestSacco::whereKey($requestSacco->id)->lockForUpdate()->firstOrFail();
            if ($requestSacco->status !== 'pending') {
                return null;
            }

            if ($incomplete) {
                $requestSacco->update($request->only(array_keys(array_diff_key(RequestSacco::RULES, ['description' => 1]))));
            } elseif ($request->services) {
                $requestSacco->update(['services' => $request->services]);
            }

            $code = $codeGenerator->generate();
            $sacco = Sacco::create([
                'name' => $requestSacco->name,
                'code' => $code,
                'registration_number' => $requestSacco->registration_number,
                'physical_address' => $requestSacco->address,
                'mobile_money' => $requestSacco->phone_number,
                'primary_currency' => 'CDF', // Default values
                'secondary_currency' => 'CDF', // Default values
                'status' => 'active',
                'settings' => array_filter(['contact_email' => $requestSacco->email]) + ($requestSacco->settings ?? []) + ['services' => Sacco::FORMER_SERVICES],
                'province' => $requestSacco->province,
                'territory' => $requestSacco->territory,
                'city_quartier' => $requestSacco->city_village,
                'applicant_name' => $requestSacco->applicant_name,
                'applicant_role' => $requestSacco->applicant_role,
                'applicant_email' => $requestSacco->applicant_email,
                'applicant_phone' => $requestSacco->applicant_phone,
                'description' => $requestSacco->description,
            ]);

            [$officialUser, $password] = SaccoOfficialAccountService::create($sacco);
            $sacco->update(['official_email' => $officialUser->email]);

            $requestSacco->update([
                'status' => 'approved',
                'code' => $code,
                'latitude' => $request->latitude,
                'longitude' => $request->longitude,
                'reviewed_by' => Auth::id(),
                'reviewed_at' => now(),
            ]);

            return [$requestSacco, $sacco, $officialUser->email, $password];
        });

        if (!$result) {
            return $this->alreadyReviewed($requestSacco);
        }
        [$requestSacco, $sacco, $officialEmail, $password] = $result;
        $code = $sacco->code;

        // The password is never sent: it is handed over by the super admin
        $this->tellOnWhatsApp($requestSacco, 'wa_sacco_approved', ['sacco' => $sacco->name, 'code' => $code]);

        // Notify the requester (if they have a user account)
        if ($requestSacco->requested_by) {
            MemberNotification::create([
                'user_id' => $requestSacco->requested_by,
                'sender_id' => Auth::id(),
                'title' => 'Demande de FC approuvée',
                'message' => "Votre demande de création de la FC \"{$requestSacco->name}\" a été approuvée. La FC a été créée avec le code {$code} et l'email officiel {$officialEmail}.",
                'type' => 'system',
                'data' => [
                    'request_sacco_id' => $requestSacco->id,
                    'sacco_id' => $sacco->id,
                    'sacco_code' => $code,
                    'official_email' => $officialEmail,
                ],
                'read_at' => null,
                // Notifications are filtered by SACCO: use the one the requester belongs to
                'sacco_id' => $requestSacco->requester?->sacco_id ?? $sacco->id,
            ]);
        }

        return Redirect::route('admin.request-sacco.show', $requestSacco)
            ->with('success', "La demande de FC {$requestSacco->name} a été approuvée. Code de la FC : {$code}.")
            ->with('official_credentials', ['email' => $officialEmail, 'password' => $password]);
    }

    /**
     * Show the form for rejecting a SACCO request.
     *
     * @param  \App\Models\RequestSacco  $requestSacco
     * @return \Illuminate\View\View
     */
    public function reject(RequestSacco $requestSacco)
    {
        // Only Super Admin can access
        if (!Auth::user()->hasRole('super_admin')) {
            abort(403, __('msg_only_a_super_admin_can_access_this_page'));
        }

        if ($requestSacco->status !== 'pending') {
            return $this->alreadyReviewed($requestSacco);
        }

        return view('admin.sacco-requests.reject', compact('requestSacco'));
    }

    /**
     * Reject a SACCO request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\RequestSacco  $requestSacco
     * @return \Illuminate\Http\RedirectResponse
     */
    public function storeRejection(Request $request, RequestSacco $requestSacco)
    {
        // Only Super Admin can access
        if (!Auth::user()->hasRole('super_admin')) {
            abort(403, __('msg_only_a_super_admin_can_access_this_page'));
        }

        $validator = Validator::make($request->all(), [
            'rejection_reason' => 'required|string|max:1000',
        ], [
            'required' => __('sr_required'),
            'max' => __('rv_reason_long'),
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        // Reject it only if nobody reviewed it in the meantime
        $rejected = RequestSacco::whereKey($requestSacco->id)->where('status', 'pending')->update([
            'status' => 'rejected',
            'reviewed_by' => Auth::id(),
            'reviewed_at' => now(),
            'rejection_reason' => $request->rejection_reason,
        ]);
        if (!$rejected) {
            return $this->alreadyReviewed($requestSacco);
        }

        $this->tellOnWhatsApp($requestSacco, 'wa_sacco_rejected', ['sacco' => $requestSacco->name, 'reason' => $request->rejection_reason]);

        // Notify the requester (if they have a user account)
        if ($requestSacco->requested_by) {
            MemberNotification::create([
                'user_id' => $requestSacco->requested_by,
                'sender_id' => Auth::id(),
                'title' => 'Demande de FC rejetée',
                'message' => "Votre demande de création de la FC \"{$requestSacco->name}\" a été rejetée. Motif : {$request->rejection_reason}",
                'type' => 'system',
                'data' => [
                    'request_sacco_id' => $requestSacco->id,
                    'rejection_reason' => $request->rejection_reason,
                ],
                'read_at' => null,
                'sacco_id' => $requestSacco->requester?->sacco_id ?? Sacco::default()->id,
            ]);
        }

        return Redirect::route('admin.request-sacco.show', $requestSacco)
            ->with('success', "La demande de FC {$requestSacco->name} a été rejetée.");
    }

    /** Only for a request that came from WhatsApp: the number is known to be theirs. */
    private function tellOnWhatsApp(RequestSacco $requestSacco, string $key, array $values): void
    {
        if ($requestSacco->requested_from) {
            rescue(fn () => app(\App\Services\WhatsApp\Notifier::class)->applicant($requestSacco->requested_from, $requestSacco->applicant_name, null, "sacco-request:{$requestSacco->id}", $key, $values));
        }
    }

    private function alreadyReviewed(RequestSacco $requestSacco)
    {
        return Redirect::route('admin.request-sacco.show', $requestSacco)
            ->with('error', __('sacco_request_already_reviewed'));
    }
}
