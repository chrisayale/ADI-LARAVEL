<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\MyAccounts;

/** Someone in several SACCOs chooses the one to work in. */
class MyAccountsController extends Controller
{
    public function __construct(private MyAccounts $accounts) {}

    public function index()
    {
        $accounts = $this->accounts->all();

        return $accounts->count() > 1 ? view('auth.accounts', compact('accounts')) : redirect()->route('dashboard');
    }

    public function open(int $id)
    {
        return $this->accounts->open($id)
            ? redirect()->route('dashboard')
            : redirect()->route('dashboard')->with('error', __('ma_sign_in_again'));
    }
}
