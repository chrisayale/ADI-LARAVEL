<?php
// app/Http/Controllers/Auth/LoginController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\LoginService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class LoginController extends Controller
{
    /**
     * Where to redirect users after login.
     */
    protected $redirectTo = '/dashboard';

    // Remove the constructor or comment it out
    // public function __construct()
    // {
    //     $this->middleware('guest')->except('logout');
    // }

    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request, LoginService $logins)
    {
        $data = $request->validate([
            'email' => 'required|string|max:255', // e-mail address or phone number
            'password' => 'required|string',
        ]);

        $user = $logins->attempt($data['email'], $data['password'], $request->filled('remember'));
        $request->session()->regenerate();

        // Redirect based on role using Spatie
        foreach (['admin', 'treasurer', 'collector', 'boss', 'member'] as $role) {
            if ($user->hasRole($role)) {
                return redirect()->intended(route("{$role}.dashboard"));
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
