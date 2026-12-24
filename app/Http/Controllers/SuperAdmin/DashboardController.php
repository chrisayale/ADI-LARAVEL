<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\User;

class DashboardController extends Controller
{
    /** Home page of the super admin: what waits for a decision, then the SACCOs. */
    public function __invoke()
    {
        $withRole = fn (string $role) => fn ($query) => $query->whereHas('roles', fn ($roles) => $roles->where('name', $role));

        $saccos = Sacco::withCount(['users as admins_count' => $withRole('admin'), 'users as members_count' => $withRole('member')]);
        $pending = RequestSacco::where('status', 'pending');

        return view('super-admin.dashboard', [
            'pendingCount' => (clone $pending)->count(),
            'requests' => $pending->oldest()->limit(5)->get(),
            'withoutAdmin' => Sacco::whereDoesntHave('users', $withRole('admin'))->orderBy('name')->limit(5)->get(),
            'saccoCount' => Sacco::count(),
            'activeCount' => Sacco::where('status', 'active')->count(),
            'memberCount' => User::whereNotNull('sacco_id')->whereHas('roles', fn ($roles) => $roles->where('name', 'member'))->count(),
            'saccos' => $saccos->latest('id')->limit(8)->get(),
        ]);
    }
}
