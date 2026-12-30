<?php

namespace App\Http\Controllers;

use App\Models\RequestSacco;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Validator;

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
        $validator = Validator::make($request->all(), RequestSacco::rules(), ['services.*' => __('fs_choose_one')]);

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

        $requestSacco = RequestSacco::submit([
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
            'services' => $request->services,
            'requested_by' => Auth::id(),
        ]);
        $code = $requestSacco->code;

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
