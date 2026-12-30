<?php
// app/Http/Controllers/Auth/LoginController.php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginService;
use App\Services\MyAccounts;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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

    public function login(Request $request, LoginService $logins, MyAccounts $accounts)
    {
        $data = $request->validate([
            'email' => 'required|string|max:255', // e-mail address or phone number
            'password' => 'required|string',
        ]);

        $user = $logins->attempt($data['email'], $data['password'], $request->filled('remember'));
        $request->session()->regenerate();

        if ($accounts->all()->count() > 1) {
            return redirect()->route('accounts.index');
        }

        $this->forgetForbiddenPage($request, $user);

        // Redirect based on role using Spatie
        foreach (['admin', 'treasurer', 'collector', 'boss', 'member'] as $role) {
            if ($user->hasRole($role)) {
                return redirect()->intended(route("{$role}.dashboard"));
            }
        }

        return redirect()->intended(route('dashboard'));
    }

    /**
     * The page asked for before signing in may belong to another role, when two people
     * use the same computer: then everyone starts on their own dashboard.
     */
    private function forgetForbiddenPage(Request $request, User $user): void
    {
        try {
            $rules = Route::getRoutes()->match(Request::create((string) $request->session()->get('url.intended')))->gatherMiddleware();
        } catch (HttpExceptionInterface) {
            $rules = []; // not a page of the site: it answers by itself
        }

        foreach ($rules as $rule) {
            if (is_string($rule) && str_starts_with($rule, 'role:') && ! $user->hasAnyRole(explode('|', substr($rule, 5)))) {
                $request->session()->forget('url.intended');
            }
        }
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect('/');
    }
}
