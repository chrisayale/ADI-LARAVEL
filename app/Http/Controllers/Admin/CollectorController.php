<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Admin\Concerns\SavesPeople;
use App\Http\Controllers\Controller;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use App\Services\WhatsApp\Notifier;
use App\Support\ZoneFigures;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class CollectorController extends Controller
{
    use SavesPeople;

    /** The collectors, their zones, the members they follow and the money they received. */
    public function index(Request $request)
    {
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $status = in_array($request->query('status'), ['active', 'inactive', 'pending', 'suspended'], true) ? $request->query('status') : 'all';
        $zones = Zone::with('collectors')->orderBy('name')->get();
        $zone = is_string($request->query('zone')) && ($request->query('zone') === 'none' || $zones->contains('id', $request->query('zone'))) ? $request->query('zone') : '';

        $all = fn () => User::inCurrentSacco()->whereHas('roles', fn ($roles) => $roles->where('name', 'collector'));
        $matching = $all()->matching($search)
            ->when($zone === 'none', fn ($query) => $query->whereDoesntHave('zones'))
            ->when($zone && $zone !== 'none', fn ($query) => $query->whereHas('zones', fn ($zones) => $zones->whereKey($zone)));

        $since = today()->startOfMonth()->toDateString();
        // Repayments of loans and deposits of savings, by the person who recorded them
        $repayments = fn (string $from) => PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->whereDate('payment_date', '>=', $from);
        $deposits = fn (string $from) => SavingsTransaction::where('status', 'approved')->where('transaction_type', 'deposit')->whereDate('transaction_date', '>=', $from);
        $by = fn ($query) => $query->selectRaw('recorded_by, SUM(amount) as total')->groupBy('recorded_by')->pluck('total', 'recorded_by')->map(fn ($total) => (float) $total);
        $today = today()->toDateString();
        $received = ['repaid' => $by($repayments($since)), 'saved' => $by($deposits($since)), 'repaid_today' => $by($repayments($today)), 'saved_today' => $by($deposits($today))];
        $ids = $all()->pluck('id');
        $figures = ZoneFigures::all();

        return view('admin.collectors.index', [
            'collectors' => $matching->clone()->when($status !== 'all', fn ($query) => $query->where('status', $status))
                ->with('zones')->orderBy('name')->orderBy('id')->paginate(15)->withQueryString(),
            'counts' => $matching->clone()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status')->map(fn ($total) => (int) $total),
            'total' => $ids->count(),
            'followed' => $zones->filter(fn ($zone) => $zone->collectors->isNotEmpty())->sum(fn ($zone) => $figures[$zone->id]->members ?? 0),
            'receivedToday' => $received['repaid_today']->only($ids)->sum() + $received['saved_today']->only($ids)->sum(),
            'receivedMonth' => $received['repaid']->only($ids)->sum() + $received['saved']->only($ids)->sum(),
            'received' => $received, 'zoneFigures' => $figures, 'zones' => $zones,
            'todo' => array_filter([
                'zone' => $all()->whereDoesntHave('zones')->count(),
                'off' => $all()->where('status', '!=', 'active')->count(),
                'empty' => $zones->filter(fn ($zone) => $zone->is_active && $zone->collectors->isEmpty())->count(),
            ]),
            'search' => $search, 'status' => $status, 'zone' => $zone, 'filtered' => $search !== '' || $zone !== '',
        ]);
    }

    public function create()
    {
        return view('admin.users.form', ['person' => null, 'kind' => 'collector', 'roles' => [], 'zones' => Zone::where('is_active', true)->orderBy('name')->get(),
            'given' => [], 'action' => route('admin.collectors.store'), 'back' => route('admin.collectors.index')]);
    }

    public function store(Request $request)
    {
        $this->checkPerson($request, null, ['zones' => 'required|array', 'zones.*' => Zone::inCurrentSaccoRule()]);

        $user = User::create($this->personData($request) + [
            'employee_id' => $request->employee_id ?: User::nextEmployeeId('COL'),
            'employment_date' => $request->employment_date ?? now(),
            'position' => $request->position ?? 'Collecteur',
            'sacco_id' => auth()->user()->sacco_id ?? 1,
        ]);
        $user->assignRole('collector');
        $user->zones()->sync($request->zones);
        rescue(fn () => app(Notifier::class)->welcome($user));

        return redirect()->route('admin.collectors.index')
            ->with('success', "Collecteur créé avec succès. ID: {$user->employee_id}")
            ->with('wa_invite', $user->id);
    }

    public function show(User $collector)
    {
        return $this->notCollector($collector) ?? app(UserController::class)->show($collector);
    }

    public function edit(User $collector)
    {
        $given = $collector->zones()->pluck('zones.id')->all();

        return $this->notCollector($collector) ?? view('admin.users.form', ['person' => $collector, 'kind' => 'collector', 'roles' => [],
            // A zone that is closed stays given until the admin takes it away
            'zones' => Zone::where(fn ($zones) => $zones->where('is_active', true)->orWhereIn('id', $given))->orderBy('name')->get(),
            'given' => $given, 'action' => route('admin.collectors.update', $collector), 'back' => route('admin.collectors.show', $collector)]);
    }

    public function update(Request $request, User $collector)
    {
        if ($answer = $this->notCollector($collector)) {
            return $answer;
        }
        $this->checkPerson($request, $collector, ['zones' => 'nullable|array', 'zones.*' => Zone::inCurrentSaccoRule()]);

        $collector->update($this->personData($request, $collector) + [
            'employee_id' => $request->employee_id ?: $collector->employee_id,
            'employment_date' => $request->employment_date,
            'position' => $request->position,
        ]);
        $changes = $collector->zones()->sync($request->zones ?? []);
        rescue(fn () => app(Notifier::class)->zones($collector, $changes));

        return redirect()->route('admin.collectors.index')
            ->with('success', 'Collecteur mis à jour avec succès.');
    }

    private function notCollector(User $user)
    {
        return $user->hasRole('collector') ? null : redirect()->route('admin.collectors.index')
            ->with('error', "Cet utilisateur n'est pas un collecteur.");
    }

    public function destroy(User $collector)
    {
        if (!$collector->hasRole('collector')) {
            return redirect()->route('admin.collectors.index')
                ->with('error', "Cet utilisateur n'est pas un collecteur.");
        }

        $hasTransactions = $collector->hasRecordedMoney();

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
            'zones.*' => Zone::inCurrentSaccoRule(),
        ]);

        if ($validator->fails()) {
            return redirect()->back()
                ->withErrors($validator)
                ->withInput();
        }

        $changes = $collector->zones()->sync($request->zones ?? []);
        rescue(fn () => app(Notifier::class)->zones($collector, $changes));

        return redirect()->route('admin.collectors.index')
            ->with('success', 'Zones affectées au collecteur avec succès.');
    }
}