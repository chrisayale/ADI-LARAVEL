<?php

namespace App\Http\Controllers\Collector;

use App\Http\Controllers\Controller;
use App\Support\CollectedMoney;

class CollectorDashboardController extends Controller
{
    use Concerns\OwnMembers;

    /** The day of the collector: the money received, who has to pay today, and each zone. */
    public function index()
    {
        if (! offers('savings') && ! offers('credit')) {
            return view('partials.group-dashboard');
        }

        $collector = auth()->user();
        $money = new CollectedMoney($collector);
        $clients = $this->clients();
        $due = $clients->filter(fn ($client) => $client->due > 0)->values();
        $members = $this->ownMembers()->toBase()->selectRaw('zone_id, COUNT(*) as members')->groupBy('zone_id')->pluck('members', 'zone_id');

        return view('collector.dashboard', [
            'collector' => $collector,
            'today' => $money->between(today()->toDateString(), today()->toDateString()),
            'month' => $money->between(today()->startOfMonth()->toDateString(), today()->toDateString()),
            'months' => $money->months(),
            'operations' => $money->latest(8, 'collector'),
            'due' => $due,
            'zones' => $collector->zones()->orderBy('name')->get()->map(fn ($zone) => (object) [
                'id' => $zone->id, 'name' => $zone->name, 'members' => $members[$zone->id] ?? 0,
                'late' => $clients->filter(fn ($client) => $client->late_days && $client->member->zone_id === $zone->id)->count(),
                'due' => $due->filter(fn ($client) => $client->member->zone_id === $zone->id)->sum('due'),
            ]),
        ]);
    }
}
