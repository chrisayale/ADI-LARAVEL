<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Sacco;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Role;

class CollectorController extends Controller
{
    public function index(Request $request)
    {
        $query = User::role('collector')->with(['roles', 'zones']);

        // Filter by admin's SACCO
        $query->where('sacco_id', auth()->user()->sacco_id ?? 1);

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('employee_id', 'like', "%{$search}%")
                  ->orWhere('phone_number', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status != 'all') {
            $query->where('status', $request->status);
        }

        if ($request->has('zone') && $request->zone != 'all') {
            $query->whereHas('zones', function($q) use ($request) {
                $q->where('zones.id', $request->zone);
            });
        }

        $collectors = $query->latest()->paginate(15);

        $zones = Zone::where('sacco_id', auth()->user()->sacco_id ?? 1)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $totalCollectors = User::role('collector')->where('sacco_id', auth()->user()->sacco_id ?? 1)->count();
        $activeCollectors = User::role('collector')->where('sacco_id', auth()->user()->sacco_id ?? 1)->where('status', 'active')->count();
        $inactiveCollectors = User::role('collector')->where('sacco_id', auth()->user()->sacco_id ?? 1)->where('status', 'inactive')->count();
        $suspendedCollectors = User::role('collector')->where('sacco_id', auth()->user()->sacco_id ?? 1)->where('status', 'suspended')->count();

        return view('admin.collectors.index', compact(
            'collectors',
            'zones',
            'totalCollectors',
            'activeCollectors',
            'inactiveCollectors',
            'suspendedCollectors'
        ));
    }

    public function create()
    {
        $zones = Zone::where('sacco_id', auth()->user()->sacco_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        return view('admin.collectors.create', compact('zones'));
    }

    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => 'required|string|min:8|confirmed',
            'phone_number' => 'required|string|max:20',
            'address' => 'required|string',
            'national_id' => 'required|string|unique:users',
            'employee_id' => 'nullable|string|unique:users,employee_id,NULL,id',
            'employment_date' => 'nullable|date',
            'position' => 'nullable|string|max:255',
            'collection_zone' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive,suspended,pending',
            'next_of_kin_name' => 'required|string|max:255',
            'next_of_kin_phone' => 'required|string|max:20',
            'next_of_kin_relationship' => 'required|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $userData = [
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'phone_number' => $request->phone_number,
            'address' => $request->address,
            'national_id' => $request->national_id,
            'status' => $request->status,
            'next_of_kin_name' => $request->next_of_kin_name,
            'next_of_kin_phone' => $request->next_of_kin_phone,
            'next_of_kin_relationship' => $request->next_of_kin_relationship,
            'sacco_id' => auth()->user()->sacco_id ?? 1, // Auto-assign from authenticated admin
        ];

        if ($request->filled('employee_id')) {
            $userData['employee_id'] = $request->employee_id;
        } else {
            $userData['employee_id'] = $this->generateEmployeeId();
        }
        $userData['employment_date'] = $request->employment_date ?? now();
        $userData['position'] = $request->position ?? 'Collecteur';
        $userData['collection_zone'] = $request->collection_zone;

        if ($request->hasFile('profile_photo')) {
            $path = $request->file('profile_photo')->store('profile-photos', 'public');
            $userData['profile_photo'] = $path;
        }

        $user = User::create($userData);
        $user->assignRole('collector');

        return redirect()->route('admin.collectors.index')
            ->with('success', "Collecteur créé avec succès. ID: {$user->employee_id}");
    }

    public function show(User $collector)
    {
        if (!$collector->hasRole('collector')) {
            return redirect()->route('admin.collectors.index')
                ->with('error', "Cet utilisateur n'est pas un collecteur.");
        }

        $collector->load('zones');

        $totalCollections = $collector->savingsTransactions()
            ->where('transaction_type', 'deposit')
            ->sum('amount');

        $totalWithdrawals = $collector->savingsTransactions()
            ->where('transaction_type', 'withdrawal')
            ->sum('amount');

        $collectionsCount = $collector->savingsTransactions()
            ->where('transaction_type', 'deposit')
            ->count();

        $recentTransactions = $collector->savingsTransactions()
            ->latest()
            ->take(10)
            ->get();

        return view('admin.collectors.show', compact(
            'collector',
            'totalCollections',
            'totalWithdrawals',
            'collectionsCount',
            'recentTransactions'
        ));
    }

    public function edit(User $collector)
    {
        if (!$collector->hasRole('collector')) {
            return redirect()->route('admin.collectors.index')
                ->with('error', "Cet utilisateur n'est pas un collecteur.");
        }

        $zones = Zone::where('sacco_id', auth()->user()->sacco_id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();
        return view('admin.collectors.edit', compact('collector', 'zones'));
    }

    public function update(Request $request, User $collector)
    {
        if (!$collector->hasRole('collector')) {
            return redirect()->route('admin.collectors.index')
                ->with('error', "Cet utilisateur n'est pas un collecteur.");
        }

        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,' . $collector->id,
            'phone_number' => 'required|string|max:20',
            'address' => 'required|string',
            'national_id' => 'required|string|unique:users,national_id,' . $collector->id,
            'employee_id' => 'nullable|string|unique:users,employee_id,' . $collector->id,
            'employment_date' => 'nullable|date',
            'position' => 'nullable|string|max:255',
            'collection_zone' => 'nullable|string|max:255',
            'status' => 'required|in:active,inactive,suspended,pending',
            'next_of_kin_name' => 'required|string|max:255',
            'next_of_kin_phone' => 'required|string|max:20',
            'next_of_kin_relationship' => 'required|string|max:100',
            'profile_photo' => 'nullable|image|mimes:jpeg,png,jpg,gif|max:2048',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $updateData = [
            'name' => $request->name,
            'email' => $request->email,
            'phone_number' => $request->phone_number,
            'address' => $request->address,
            'national_id' => $request->national_id,
            'status' => $request->status,
            'next_of_kin_name' => $request->next_of_kin_name,
            'next_of_kin_phone' => $request->next_of_kin_phone,
            'next_of_kin_relationship' => $request->next_of_kin_relationship,
        ];

        $updateData['employee_id'] = $request->employee_id;
        $updateData['employment_date'] = $request->employment_date;
        $updateData['position'] = $request->position;
        $updateData['collection_zone'] = $request->collection_zone;
        // sacco_id is not updated - it stays with the original admin's SACCO

        if ($request->filled('password')) {
            $request->validate([
                'password' => 'min:8|confirmed'
            ]);
            $updateData['password'] = Hash::make($request->password);
        }

        if ($request->hasFile('profile_photo')) {
            if ($collector->profile_photo) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($collector->profile_photo);
            }
            $path = $request->file('profile_photo')->store('profile-photos', 'public');
            $updateData['profile_photo'] = $path;
        }

        $collector->update($updateData);

        return redirect()->route('admin.collectors.index')
            ->with('success', 'Collecteur mis à jour avec succès.');
    }

    public function destroy(User $collector)
    {
        if (!$collector->hasRole('collector')) {
            return redirect()->route('admin.collectors.index')
                ->with('error', "Cet utilisateur n'est pas un collecteur.");
        }

        $hasTransactions = $collector->savingsTransactions()->exists();

        if ($hasTransactions) {
            $collector->status = 'suspended';
            $collector->save();

            return redirect()->route('admin.collectors.index')
                ->with('warning', "Le collecteur a des transactions. Il a été suspendu au lieu d'être supprimé.");
        }

        $collector->delete();

        return redirect()->route('admin.collectors.index')
            ->with('success', 'Collecteur supprimé avec succès.');
    }

    public function toggleStatus(User $collector)
    {
        if (!$collector->hasRole('collector')) {
            return redirect()->route('admin.collectors.index')
                ->with('error', "Cet utilisateur n'est pas un collecteur.");
        }

        $statusMap = [
            'active' => 'inactive',
            'inactive' => 'active',
            'suspended' => 'active',
            'pending' => 'active'
        ];

        $collector->status = $statusMap[$collector->status] ?? 'active';
        $collector->save();

        return back()->with('success', 'Statut du collecteur mis à jour avec succès.');
    }

    public function assignZones(Request $request, User $collector)
    {
        if (!$collector->hasRole('collector')) {
            return redirect()->route('admin.collectors.index')
                ->with('error', "Cet utilisateur n'est pas un collecteur.");
        }

        $validator = Validator::make($request->all(), [
            'zones' => 'nullable|array',
            'zones.*' => 'exists:zones,id',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $collector->zones()->sync($request->zones ?? []);

        return redirect()->route('admin.collectors.index')
            ->with('success', 'Zones affectées au collecteur avec succès.');
    }

    private function generateEmployeeId()
    {
        $lastEmployee = User::role('collector')
            ->where('employee_id', 'LIKE', 'COL-' . date('Y') . '-%')
            ->orderBy('id', 'desc')
            ->first();

        if ($lastEmployee && preg_match('/COL-\d+-(\d+)/', $lastEmployee->employee_id, $matches)) {
            $nextNumber = intval($matches[1]) + 1;
        } else {
            $nextNumber = 1;
        }

        return 'COL-' . date('Y') . '-' . str_pad($nextNumber, 4, '0', STR_PAD_LEFT);
    }
}