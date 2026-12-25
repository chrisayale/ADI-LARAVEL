<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class ZoneController extends Controller
{
    public function index(Request $request)
    {
        $saccoId = auth()->user()->sacco_id;

        // Statistics - all filtered by SACCO
        $totalZones = Zone::where('sacco_id', $saccoId)->count();
        $activeZones = Zone::where('sacco_id', $saccoId)->where('is_active', true)->count();
        $inactiveZones = Zone::where('sacco_id', $saccoId)->where('is_active', false)->count();
        $zonesWithCollectors = Zone::where('sacco_id', $saccoId)->has('collectors')->count();

        $query = Zone::where('sacco_id', $saccoId)
            ->withCount('collectors');

        if ($request->has('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($request->has('status') && $request->status !== 'all') {
            $query->where('is_active', $request->status === 'active');
        }

        $zones = $query->latest('created_at')->paginate(10);

        return view('admin.zones.index', compact(
            'zones',
            'totalZones',
            'activeZones',
            'inactiveZones',
            'zonesWithCollectors'
        ));
    }

    public function create()
    {
        return view('admin.zones.create');
    }

    public function store(Request $request)
    {
        Log::info('Zone store request received', ['data' => $request->all()]);

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'nullable|string|max:50|unique:zones',
            'description' => 'nullable|string',
            'is_active' => 'sometimes|accepted',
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

    public function show(Zone $zone)
    {
        $zone->loadCount('collectors');
        return view('admin.zones.show', compact('zone'));
    }

    public function edit(Zone $zone)
    {
        return view('admin.zones.edit', compact('zone'));
    }

    public function update(Request $request, Zone $zone)
    {
        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:50|unique:zones,code,' . $zone->id,
            'description' => 'nullable|string',
            'is_active' => 'sometimes|accepted',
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