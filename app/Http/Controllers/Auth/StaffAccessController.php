<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LoginService;
use App\Services\StaffAccess;
use App\Services\WhatsApp\PhoneCodes;
use Illuminate\Http\Request;

/** New staff choose their PIN or password with the link received on WhatsApp. */
class StaffAccessController extends Controller
{
    public function show(Request $request)
    {
        $user = StaffAccess::user($request);

        return response()->view('auth.access', ['user' => $user, 'action' => $request->getRequestUri()], $user ? 200 : 403);
    }

    public function store(Request $request, PhoneCodes $codes, LoginService $logins)
    {
        $user = StaffAccess::user($request);
        if (! $user) {
            return response()->view('auth.access', ['user' => null, 'action' => null], 403);
        }

        $secret = $request->validate(['secret' => ['required', 'string', 'confirmed', ...($user->pin_code ? ['digits:4'] : ['min:8', 'max:72'])]],
            [], ['secret' => __($user->pin_code ? 'fp_new_pin' : 'fp_new_password')])['secret'];
        $codes->changeSecret($user, $secret, $logins);

        return redirect()->route('login')->with('status', __('fp_done'));
    }
}
