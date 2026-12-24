<?php

namespace App\Http\Controllers;

use App\Models\RequestSacco;
use App\Models\User;
use App\Models\Sacco;
use App\Models\MemberNotification;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

class RequestSaccoController extends Controller
{
    /**
     * Show the form to create a new SACCO request.
     *
     * @return \Illuminate\View\View
     */
    public function create()
    {
        return view('request-sacco.create');
    }

    /**
     * Store a newly created SACCO request in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\RedirectResponse
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'phone_number' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'province' => 'required|string|max:100',
            'territory' => 'required|string|max:100',
            'city_village' => 'required|string|max:100',
            'address' => 'nullable|string|max:255',
            'applicant_name' => 'required|string|max:255',
            'applicant_role' => 'required|string|max:100',
            'applicant_email' => 'nullable|email|max:255',
            'applicant_phone' => 'required|string|max:20',
            'description' => 'nullable|string|max:5000',
        ]);

        if ($validator->fails()) {
            return Redirect::back()->withErrors($validator)->withInput();
        }

        // Submitting twice must not give the super admin the same request twice
        $alreadyPending = RequestSacco::where('status', 'pending')
            ->where('name', $request->name)
            ->where('applicant_phone', $request->applicant_phone)
            ->exists();
        if ($alreadyPending) {
            return Redirect::back()->withErrors(['name' => __('sacco_request_already_pending')])->withInput();
        }

        // Generate a unique code for the request
        $code = $this->generateUniqueRequestCode();

        $requestSacco = RequestSacco::create([
            'name' => $request->name,
            'phone_number' => $request->phone_number,
            'email' => $request->email,
            'province' => $request->province,
            'territory' => $request->territory,
            'city_village' => $request->city_village,
            'address' => $request->address,
            'applicant_name' => $request->applicant_name,
            'applicant_role' => $request->applicant_role,
            'applicant_email' => $request->applicant_email,
            'applicant_phone' => $request->applicant_phone,
            'description' => $request->description,
            'status' => 'pending',
            'requested_by' => Auth::id(),
            'code' => $code,
        ]);

        // Send notification to Super Admin(s)
        $this->notifySuperAdmins($requestSacco);

        // Visitors have no account: confirm on the public page
        return Redirect::route('request-sacco.create')
            ->with('request_code', $code)
            ->with('success', __('sacco_request_submitted', [
                'name' => $requestSacco->name,
                'code' => $code,
                'phone' => $requestSacco->applicant_phone,
            ]));
    }

    /**
     * Generate a unique request code.
     *
     * @return string
     */
    private function generateUniqueRequestCode()
    {
        $attempts = 0;
        do {
            // Generate a random 8-character uppercase alphanumeric code
            $code = strtoupper(Str::random(8));
            $attempts++;
            if ($attempts > 50) {
                // Fallback: add timestamp to ensure uniqueness
                $code = strtoupper(Str::random(8)) . time();
                break;
            }
        } while (RequestSacco::where('code', $code)->exists());

        return $code;
    }

    /**
     * Send notification to all Super Admins about new SACCO request.
     *
     * @param  \App\Models\RequestSacco  $requestSacco
     * @return void
     */
    private function notifySuperAdmins(RequestSacco $requestSacco)
    {
        // Find all users with super_admin role
        $superAdmins = User::whereHas('roles', fn ($query) => $query->where('name', 'super_admin'))->get();

        // Get default SACCO ID for notifications that don't belong to a specific SACCO
        $defaultSaccoId = Sacco::default()->id;

        foreach ($superAdmins as $superAdmin) {
            MemberNotification::create([
                'user_id' => $superAdmin->id,
                'sender_id' => $requestSacco->requested_by,
                'title' => 'Nouvelle demande de création de SACCO',
                'message' => "Une nouvelle demande de SACCO a été soumise : {$requestSacco->name} par {$requestSacco->applicant_name} ({$requestSacco->applicant_phone}).",
                'type' => 'system',
                'data' => [
                    'request_sacco_id' => $requestSacco->id,
                    'request_sacco_name' => $requestSacco->name,
                    'applicant_name' => $requestSacco->applicant_name,
                    'applicant_phone' => $requestSacco->applicant_phone,
                ],
                'read_at' => null,
                'sacco_id' => $defaultSaccoId,
            ]);
        }
    }

    /**
     * Display the SACCO requests sent by the current user.
     *
     * @return \Illuminate\View\View
     */
    public function index()
    {
        $requests = RequestSacco::where('requested_by', Auth::id())
            ->orderBy('created_at', 'desc')
            ->get();

        return view('request-sacco.index', compact('requests'));
    }
}
