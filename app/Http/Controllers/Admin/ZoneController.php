<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use App\Support\ZoneFigures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ZoneController extends Controller
{
    /** The zones, who collects there, and the members, savings and loans of each one. */
    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $status = in_array($request->query('status'), ['active', 'inactive'], true) ? $request->query('status') : 'all';
        $need = in_array($request->query('need'), ['collector', 'member'], true) ? $request->query('need') : '';
        $sort = in_array($request->query('sort'), ['members', 'savings', 'left'], true) ? $request->query('sort') : '';

        $figures = ZoneFigures::all();
        $none = (object) ['members' => 0, 'savings' => 0.0, 'left' => 0.0, 'late' => 0];
        // A SACCO has a few dozen zones at most: one page is enough
        $all = Zone::with('collectors')->orderBy('name')->get()->each(fn ($zone) => $zone->figures = $figures[$zone->id] ?? $none);
        $needs = ['collector' => fn ($zone) => $zone->is_active && $zone->collectors->isEmpty(), 'member' => fn ($zone) => $zone->figures->members === 0];
        $matching = $all->filter(fn ($zone) => $search === '' || str_contains(mb_strtolower("{$zone->name} {$zone->code} {$zone->description}"), mb_strtolower($search)))
            ->when($need, fn ($zones) => $zones->filter($needs[$need]));

        return view('admin.zones.index', [
            'zones' => $matching->when($status !== 'all', fn ($zones) => $zones->where('is_active', $status === 'active'))
                ->when($sort, fn ($zones) => $zones->sortByDesc(fn ($zone) => $zone->figures->{$sort})),
            'counts' => ['all' => $matching->count(), 'active' => $matching->where('is_active', true)->count(), 'inactive' => $matching->where('is_active', false)->count()],
            'total' => $all->count(), 'members' => $figures->sum('members'), 'savings' => $figures->sum('savings'), 'left' => $figures->sum('left'),
            'todo' => array_filter([
                'late' => $figures->sum('late'),
                'collector' => $all->filter($needs['collector'])->count(),
                'homeless' => User::inCurrentSacco()->whereNull('zone_id')->whereHas('roles', fn ($roles) => $roles->where('name', 'member'))->count(),
                'empty' => $all->filter($needs['member'])->count(),
            ]),
            'search' => $search, 'status' => $status, 'need' => $need, 'sort' => $sort, 'filtered' => $search !== '' || $need !== '',
        ]);
    }

    public function create()
    {
        return view('admin.zones.form', ['zone' => new Zone(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        Log::info('Zone store request received', ['data' => $request->all()]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:zones',
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            Log::warning('Zone validation failed', ['errors' => $validator->errors()->toArray(), 'input' => $request->all()]);
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $zone = Zone::create([
            'name' => $request->name,
            'code' => $request->filled('code') ? strtoupper($request->code) : null,
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
            'sacco_id' => auth()->user()->sacco_id ?? 1,
        ]);

        Log::info('Zone created successfully', ['zone_id' => $zone->id, 'name' => $zone->name, 'code' => $zone->code]);

        return redirect()->route('admin.zones.index')
            ->with('success', __('zone_created_success', ['name' => $zone->name, 'code' => $zone->code]));
    }

    /** The members of the zone with their savings and loans, and who collects there. */
    public function show(Zone $zone)
    {
        $savings = SavingsTransaction::where('status', 'approved')->whereColumn('user_id', 'users.id')
            ->selectRaw("COALESCE(SUM(CASE transaction_type WHEN 'deposit' THEN amount WHEN 'withdrawal' THEN -amount ELSE 0 END), 0)");

        return view('admin.zones.show', [
            'zone' => $zone->load(['collectors' => fn ($collectors) => $collectors->orderBy('name')]),
            'figures' => ZoneFigures::all()[$zone->id] ?? (object) ['members' => 0, 'savings' => 0.0, 'left' => 0.0, 'late' => 0],
            'members' => $zone->members()->whereHas('roles', fn ($roles) => $roles->where('name', 'member'))
                ->select('users.*')->selectSub($savings, 'approved_savings')
                ->with(['loanApplications' => fn ($loans) => $loans->whereIn('status', LoanApplication::RUNNING)->withLateSince()->with('repayments')])
                ->orderBy('name')->orderBy('id')->paginate(20),
        ]);
    }

    public function edit(Zone $zone)
    {
        return view('admin.zones.form', compact('zone'));
    }

    public function update(Request $request, Zone $zone)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:zones,code,' . $zone->id,
            'description' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $zone->update([
            'name' => $request->name,
            'code' => strtoupper($request->code),
            'description' => $request->description,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.zones.index')
            ->with('success', "Zone mise à jour avec succès : {$zone->name} ({$zone->code})");
    }

    public function destroy(Zone $zone)
    {
        // Check if zone has collectors assigned
        if ($zone->collectors()->exists()) {
            return redirect()->route('admin.zones.index')
                ->with('error', "Impossible de supprimer cette zone : elle a des collecteurs assignés.");
        }

        if ($zone->members()->exists()) {
            return redirect()->route('admin.zones.index')
                ->with('error', __('cannot_delete_zone_with_members'));
        }

        $zoneName = $zone->name;
        $zone->delete();

        return redirect()->route('admin.zones.index')
            ->with('success', "Zone supprimée avec succès : {$zoneName}");
    }

    public function toggleStatus(Zone $zone)
    {
        $zone->is_active = !$zone->is_active;
        $zone->save();

        return back()->with('success', 'Statut de la zone mis à jour avec succès.');
    }
}