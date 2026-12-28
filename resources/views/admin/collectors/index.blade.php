@extends('layouts.app')

@section('title', __('cl_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@push('styles')
<style>.sd .cl-mail { overflow-wrap: anywhere; } .sd .la-table .ul-who a.la-sub { font-weight: 400; }</style>
@endpush

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    $initials = fn (string $name) => collect(preg_split('/[\s\-]+/u', trim($name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $month = fn ($person) => ($received['repaid'][$person->id] ?? 0) + ($received['saved'][$person->id] ?? 0);
    $today = fn ($person) => ($received['repaid_today'][$person->id] ?? 0) + ($received['saved_today'][$person->id] ?? 0);
    $best = $collectors->getCollection()->filter(fn ($person) => $month($person) > 0)->sortByDesc($month)->take(6);
    $tabs = ['all' => [__('lo_all'), $counts->sum()]] + collect(['active', 'inactive', 'pending', 'suspended'])->filter(fn ($name) => ($counts[$name] ?? 0) || $name === $status)->mapWithKeys(fn ($name) => [$name => [translate_status($name), $counts[$name] ?? 0]])->all();
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('cl_title') }}</h1><p>{{ __('cl_intro') }}</p></div>
        <div class="sd-actions"><a class="sd-btn" href="{{ route('admin.collectors.create') }}"><i class="fas fa-user-plus" aria-hidden="true"></i>{{ __('cl_add') }}</a></div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('cl_title') => $total,
        __('cl_followed') => $followed,
        __('cl_today') => [$receivedToday, 'CDF'],
        __('cl_month') => [$receivedMonth, 'CDF'],
    ]])

    <div class="sd-two ul-two">
        <section class="sd-box ul-todo">
            @include('admin.partials.todo', ['none' => __('cl_todo_none'), 'items' => collect($todo)->map(fn ($count, $key) => match ($key) {
                'zone' => ['fa-location-dot', __('cl_todo_zone'), $count, __('cl_todo_zone_text'), route('admin.collectors.index', ['zone' => 'none']), __('ul_see')],
                'off' => ['fa-user-clock', __('cl_todo_off'), $count, __('cl_todo_off_text'), route('admin.collectors.index') . '#list', __('ul_see')],
                'empty' => ['fa-map', __('cl_todo_empty'), $count, __('cl_todo_empty_text'), route('admin.zones.index', ['need' => 'collector']), __('ul_see')],
            })])
        </section>
        <section class="sd-box">
            <h2>{{ __('cl_best') }}</h2>
            @if ($best->isEmpty())<p class="sd-done">{{ __('cl_best_none') }}</p>
            @else
                <ul class="sd-bars">
                    @foreach ($best as $person)
                        <li><a href="{{ route('admin.collectors.show', $person) }}"><span>{{ $person->name }}</span><b class="money">{{ $money($month($person)) }} CDF</b><i style="--part: {{ round($month($person) / $month($best->first()) * 100) }}%" aria-hidden="true"></i></a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="sd-box" id="list" style="scroll-margin-top: 110px">
        @include('admin.loans.partials.filter', ['action' => 'admin.collectors.index', 'hint' => __('cl_hint'), 'anchor' => '#list',
            'hidden' => $status !== 'all' ? ['status' => $status] : [], 'blanks' => ['zone' => __('ul_all_zones')],
            'selects' => ['zone' => [__('zone'), $zones->pluck('name', 'id')->all() + ['none' => __('wa_no_zone')], $zone]]])
        @include('admin.loans.partials.tabs', ['action' => 'admin.collectors.index', 'param' => 'status', 'current' => $status, 'keep' => array_filter(['search' => $search, 'zone' => $zone]), 'anchor' => '#list', 'tabs' => $tabs])
        @if ($collectors->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.collectors.index', 'icon' => 'fa-users', 'title' => __('cl_none'), 'text' => __('cl_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('collector') }}</th><th>{{ __('zones') }}</th><th class="num">{{ __('cl_members') }}</th><th class="num">{{ __('cl_month') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($collectors as $collector)
                        @php
                            $places = $collector->zones->map(fn ($place) => $zoneFigures[$place->id] ?? null)->filter();
                            $since = $collector->employment_date ?? $collector->created_at;
                        @endphp
                        <tr>
                            <td data-label="{{ __('collector') }}"><div class="ul-who">
                                @if ($collector->profile_photo)<img class="ul-face" src="{{ asset('storage/' . $collector->profile_photo) }}" alt="" loading="lazy">@else<span class="ul-face" aria-hidden="true">{{ $initials($collector->name) }}</span>@endif
                                <div><a href="{{ route('admin.collectors.show', $collector) }}">{{ $collector->name }}</a><span class="la-sub">{{ $collector->employee_id }}</span>
                                    @if ($collector->phone_number)<a class="la-sub la-nw" href="tel:{{ $collector->phone_number }}">{{ $collector->phone_number }}</a>@else<span class="la-sub ul-none">{{ __('ul_no_phone') }}</span>@endif
                                    <span class="la-sub cl-mail">{{ $collector->email }}</span></div>
                            </div></td>
                            <td data-label="{{ __('zones') }}"><div>
                                @if ($collector->zones->isEmpty())<span class="ul-none">{{ __('wa_no_zone') }}</span>
                                @elseif ($collector->zones->count() === 1){{ $collector->zones->first()->name }}
                                @else{{ trans_choice('ul_zone_count', $collector->zones->count(), ['count' => $collector->zones->count()]) }}<span class="la-sub ul-places">{{ $collector->zones->pluck('name')->implode(', ') }}</span>@endif
                            </div></td>
                            <td data-label="{{ __('cl_members') }}" class="num"><div>
                                {{ $places->sum('members') }}
                                @if ($places->sum('late'))<br><span class="ul-late">{{ trans_choice('cl_late', $places->sum('late'), ['count' => $places->sum('late')]) }}</span>@endif
                            </div></td>
                            <td data-label="{{ __('cl_month') }}" class="num"><div>
                                <span class="money">{{ $money($month($collector)) }} CDF</span>
                                @if ($month($collector))<span class="la-sub">{{ __('cl_from_loans', ['amount' => $money($received['repaid'][$collector->id] ?? 0)]) }}</span><span class="la-sub">{{ __('cl_from_savings', ['amount' => $money($received['saved'][$collector->id] ?? 0)]) }}</span>@endif
                                <span class="la-sub">{{ __('cl_today_is', ['amount' => $money($today($collector))]) }}</span>
                            </div></td>
                            <td data-label="{{ __('sd_status') }}"><div>
                                <span @class(['sd-state', 'pending' => $collector->status === 'pending', 'off' => in_array($collector->status, ['inactive', 'suspended'])])>{{ translate_status($collector->status) }}</span>
                                <span class="la-sub">{{ __('ul_since', ['date' => $since?->format('d/m/Y')]) }}</span>
                            </div></td>
                            <td><div class="la-acts">
                                <a class="sd-btn light" href="{{ route('admin.collectors.show', $collector) }}" aria-label="{{ __('open') }} {{ $collector->name }}">{{ __('open') }}</a>
                                <div class="dropdown ul-menu">
                                    <button type="button" class="sd-btn light" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" aria-label="{{ __('ul_more', ['name' => $collector->name]) }}"><i class="fas fa-ellipsis-vertical" aria-hidden="true"></i></button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#zones-modal" data-action="{{ route('admin.collectors.assign-zones', $collector) }}" data-title="{{ __('cl_assign_to', ['name' => $collector->name]) }}" data-zones="{{ $collector->zones->pluck('id')->toJson() }}"><i class="fas fa-location-dot" aria-hidden="true"></i>{{ __('cl_assign') }}</button>
                                        <a class="dropdown-item" href="{{ route('admin.collectors.edit', $collector) }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('edit') }}</a>
                                        <form method="POST" action="{{ route('admin.collectors.toggle-status', $collector) }}" @if ($collector->status === 'active') onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ul_sure_deactivate', ['name' => $collector->name])) }})" @endif>
                                            @csrf
                                            <button type="submit" class="dropdown-item"><i class="fas {{ $collector->status === 'active' ? 'fa-ban' : 'fa-check' }}" aria-hidden="true"></i>{{ __($collector->status === 'active' ? 'deactivate' : 'activate') }}</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.collectors.destroy', $collector) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('cl_sure_delete', ['name' => $collector->name])) }})">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item danger"><i class="fas fa-trash" aria-hidden="true"></i>{{ __('delete') }}</button>
                                        </form>
                                    </div>
                                </div>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $collectors])
        @endif
    </div>

    <div class="modal fade ul-modal" id="zones-modal" tabindex="-1" aria-labelledby="zones-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <form class="modal-content" method="POST" action="">
                @csrf
                <div class="modal-header"><h2 id="zones-title"></h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button></div>
                <div class="modal-body">
                    <p class="la-sub">{{ __('cl_assign_help') }}</p>
                    <div class="ul-check">
                        @foreach ($zones as $place)<label><input type="checkbox" name="zones[]" value="{{ $place->id }}">{{ $place->name }}</label>@endforeach
                    </div>
                </div>
                <div class="modal-footer"><button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button><button type="submit" class="sd-btn">{{ __('cl_save') }}</button></div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // One window for every collector: it takes the zones of the person chosen
    document.getElementById('zones-modal').addEventListener('show.bs.modal', function (event) {
        const { action, title, zones } = event.relatedTarget.dataset;
        const owned = JSON.parse(zones);
        this.querySelector('form').action = action;
        this.querySelector('#zones-title').textContent = title;
        this.querySelectorAll('[name="zones[]"]').forEach(box => { box.checked = owned.includes(Number(box.value)); });
    });
</script>
@endpush
