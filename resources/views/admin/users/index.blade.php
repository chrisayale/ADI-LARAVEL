@extends('layouts.app')

@section('title', __('ul_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    $initials = fn (string $name) => collect(preg_split('/[\s\-]+/u', trim($name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $most = max(1, $zones->max('members_count'));
    $keep = array_filter(['search' => $search, 'status' => $status, 'zone' => $zone, 'need' => $need, 'sort' => $sort]);
    $icons = ['pending' => 'fa-user-clock', 'late' => 'fa-calendar-xmark', 'phone' => 'fa-phone-slash', 'pin' => 'fa-key', 'zone' => 'fa-location-dot'];
    $links = [
        'pending' => route('admin.users.index', ['status' => 'pending']),
        'late' => route('admin.users.index', ['need' => 'late', 'role' => 'member']),
        'phone' => route('admin.users.phones'),
        'pin' => route('admin.users.index', ['need' => 'pin', 'role' => 'member']),
        'zone' => route('admin.users.index', ['zone' => 'none', 'role' => 'member']),
    ];
@endphp

@push('styles')
<style>
    .ul-zones { list-style: none; margin: 6px 0 0; padding: 0; display: grid; grid-template-columns: repeat(auto-fill, minmax(190px, 1fr)); gap: 4px 28px; }
    .ul-zones a { display: grid; grid-template-columns: minmax(0, 1fr) auto; gap: 2px 12px; padding: 9px 0; color: #17231c; text-decoration: none; }
    .ul-zones a:hover strong, .ul-zones a[aria-current] strong { color: var(--green); text-decoration: underline; text-underline-offset: 3px; }
    .ul-zones strong { font-weight: 600; overflow-wrap: anywhere; }
    .ul-zones b { font-variant-numeric: tabular-nums; }
    .ul-zones span { grid-column: 1 / -1; color: var(--muted); font-size: .9rem; }
    .ul-zones i { grid-column: 1 / -1; height: 8px; border-radius: 0 4px 4px 0; background: linear-gradient(#1f8a3b, #1f8a3b) no-repeat left / var(--part) 100% #e6ece8; }
    .ul-two { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
    .ul-count { margin: 6px 0 4px; color: var(--muted); }
    .ul-who { display: flex; align-items: center; gap: 12px; }
    .ul-face { flex: none; width: 44px; height: 44px; border-radius: 50%; display: grid; place-items: center; object-fit: cover; background: #e6f3d0; color: var(--deep); font: 700 .95rem Montserrat, sans-serif; }
    .ul-role { display: inline-block; padding: 1px 9px; border-radius: 6px; background: var(--deep); color: #fff; font-size: .82rem; font-weight: 600; }
    .sd .la-table .ul-contact a { padding: 0; font-weight: 500; }
    .ul-contact .la-sub { font-size: .86rem; max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ul-places { font-size: .86rem; }
    .ul-todo h2 { margin-bottom: 14px; }
    .ul-none { color: #8a5a00; font-weight: 500; }
    .sd .ul-late { background: #fdecea; color: #b42318; padding: 2px 9px; border-radius: 6px; font-size: .86rem; font-weight: 600; white-space: nowrap; }
    .sd-state.pending::before { background: #d99a00; }
    .ul-menu .dropdown-menu { min-width: 230px; padding: 8px; border: 1px solid var(--line); border-radius: 12px; box-shadow: 0 10px 28px rgba(6, 61, 32, .16); }
    .sd .ul-menu .dropdown-item { display: flex; align-items: center; gap: 12px; min-height: 44px; padding: 8px 12px; border-radius: 8px; color: #17231c; font-weight: 500; }
    .sd .ul-menu .dropdown-item:hover, .sd .ul-menu .dropdown-item:focus { background: #eff6e4; }
    .sd .ul-menu .dropdown-item.danger { color: #b42318; }
    .ul-menu .dropdown-item i { width: 18px; text-align: center; }
    .ul-menu > .sd-btn { width: 46px; }
    @media (min-width: 1200px) { .la-table .ul-wide { min-width: 200px; } .la-table .ul-zone { min-width: 165px; } .la-table td { padding-right: 16px; } .sd .la-table .num { padding-right: 20px; } }
    @media (max-width: 1150px) { .ul-two { grid-template-columns: minmax(0, 1fr); } }
    @media (max-width: 640px) {
        /* Shorter boxes: the list comes sooner */
        .ul-todo .sd-todo li { grid-template-columns: 40px minmax(0, 1fr) auto; gap: 12px; padding: 10px 0; }
        .ul-todo .sd-todo li > i { width: 40px; height: 40px; }
        .ul-todo .sd-todo li div span { display: none; }
        .ul-todo .sd-todo .sd-btn { grid-column: auto; min-height: 44px; padding: 8px 14px; }
        .ul-zones { grid-template-columns: 1fr 1fr; gap: 2px 18px; }
        .ul-zones strong { font-size: .86rem; }
        #list .la-filter { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
        #list .la-filter > div:first-of-type, #list .la-filter > .sd-btn { grid-column: 1 / -1; }
        .ul-contact .la-sub { max-width: 220px; }
        .sd .la-table td:first-child { display: block; text-align: left; }
        .sd .la-table td:first-child::before { content: none; }
        .la-acts .ul-menu { flex: none; }
        .ul-menu > .sd-btn { flex: none; width: 52px; }
    }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('ul_title') }}</h1>
            <p>{{ __('ul_intro', ['sacco' => auth()->user()->sacco?->name ?? 'ADI-digital']) }}</p>
        </div>
        <div class="sd-actions">
            @isset($todo['phone'])<a class="sd-btn light" href="{{ route('admin.users.phones') }}"><i class="fas fa-phone" aria-hidden="true"></i>{{ __('mp_title') }} ({{ $todo['phone'] }})</a>@endisset
            <a class="sd-btn" href="{{ route('admin.users.create') }}"><i class="fas fa-user-plus" aria-hidden="true"></i>{{ __('ul_add') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('ul_members') => $memberCount,
        __('ul_staff') => $staffCount,
        __('ul_savings') => [$savings, 'CDF'],
        __('ul_left') => [$left, 'CDF'],
    ]])

    <div class="sd-two ul-two">
        <section class="sd-box ul-todo">
            <h2>{{ __('ul_todo') }}</h2>
            @if ($todo)
                <ul class="sd-todo">
                    @foreach ($todo as $key => $count)
                        <li @class(['warn' => $key === 'late'])>
                            <i class="fas {{ $icons[$key] }}" aria-hidden="true"></i>
                            <div><strong>{{ __("ul_todo_{$key}") }} : {{ $count }}</strong><span>{{ __("ul_todo_{$key}_text") }}</span></div>
                            <a class="sd-btn light" href="{{ $links[$key] }}" aria-label="{{ __($key === 'phone' ? 'ul_fill' : 'ul_see') }} : {{ __("ul_todo_{$key}") }}">{{ __($key === 'phone' ? 'ul_fill' : 'ul_see') }}</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('ul_todo_none') }}</p>
            @endif
        </section>
        <section class="sd-box">
            <div class="sd-top"><h2>{{ __('ul_zones') }}</h2><a href="{{ route('admin.zones.index') }}">{{ __('ul_zones_all') }}</a></div>
            @if ($zones->isEmpty())<p class="sd-done">{{ __('ul_zones_none') }}</p>
            @else
                <ul class="ul-zones">
                    @foreach ($zones->sortByDesc('members_count') as $place)
                        <li><a href="{{ route('admin.users.index', ['zone' => $place->id]) }}#list" @if ($zone === (string) $place->id) aria-current="true" @endif>
                            <strong>{{ $place->name }}</strong><b>{{ $place->members_count }}</b>
                            <i style="--part: {{ round($place->members_count / $most * 100) }}%" aria-hidden="true"></i>
                            <span>{{ $place->collectors->pluck('name')->implode(', ') ?: __('ul_no_collector') }}</span>
                        </a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="sd-box" id="list" style="scroll-margin-top: 110px">
        @include('admin.loans.partials.filter', [
            'action' => 'admin.users.index', 'hint' => __('ul_hint'), 'hidden' => $role !== 'all' ? ['role' => $role] : [],
            'blanks' => ['sort' => __('ul_sort_name'), 'zone' => __('ul_all_zones')], 'anchor' => '#list',
            'selects' => [
                'zone' => [__('zone'), $zones->pluck('name', 'id')->all() + ['none' => __('wa_no_zone')], $zone],
                'status' => [__('sd_status'), collect(['active', 'inactive', 'pending', 'suspended'])->mapWithKeys(fn ($name) => [$name => translate_status($name)])->all(), $status],
                'need' => [__('ul_show'), collect(['phone', 'pin', 'loan', 'late'])->mapWithKeys(fn ($name) => [$name => __("ul_need_{$name}")])->all(), $need],
                'sort' => [__('ul_sort'), ['recent' => __('ul_sort_recent'), 'savings' => __('ul_sort_savings')], $sort],
            ],
        ])
        @include('admin.loans.partials.tabs', [
            'action' => 'admin.users.index', 'param' => 'role', 'current' => $role, 'keep' => $keep, 'tabsLabel' => __('role'), 'anchor' => '#list',
            'tabs' => $counts->filter(fn ($count, $name) => $count || $name === 'all' || $name === $role)->map(fn ($count, $name) => [__($name === 'all' ? 'lo_all' : "ul_tab_{$name}"), $count])->all(),
        ])
        @if ($users->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.users.index', 'icon' => 'fa-users', 'title' => __('ul_none'), 'text' => __('ul_none_text')])
        @else
            <p class="ul-count">{{ trans_choice('ul_count', $users->total(), ['count' => $users->total()]) }}</p>
            <table class="la-table">
                <thead><tr><th>{{ __('ul_person') }}</th><th>{{ __('contact') }}</th><th>{{ __('zone') }}</th><th class="num">{{ __('savings') }}</th><th class="num">{{ __('ul_loan') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($users as $user)
                        @php
                            $isMember = $user->hasRole('member');
                            $isRequest = $user->isMembershipRequest();
                            $loans = $user->loanApplications;
                            $sums = $loans->map(fn ($loan) => $loan->collectionSummary());
                            $lateDays = (int) $loans->max('late_days');
                            $since = $user->membership_date ?? $user->created_at;
                            $places = $isMember || $isRequest ? collect([$user->zone])->filter() : $user->zones;
                        @endphp
                        <tr>
                            <td data-label="{{ __('ul_person') }}" class="ul-wide"><div class="ul-who">
                                @if ($user->profile_photo)<img class="ul-face" src="{{ asset('storage/' . $user->profile_photo) }}" alt="" loading="lazy">@else<span class="ul-face" aria-hidden="true">{{ $initials($user->name) }}</span>@endif
                                <div>
                                    <a href="{{ route('admin.users.show', $user) }}">{{ $user->name }}</a>
                                    <span class="la-sub">@if ($isMember)<span class="la-nw">{{ $user->membership_number }}</span>@else @foreach ($user->roles as $given)<span class="ul-role">{{ __($given->name) }}</span>@endforeach @endif</span>
                                </div>
                            </div></td>
                            <td data-label="{{ __('contact') }}" class="ul-contact"><div>
                                @if ($user->phone_number)<a class="la-nw" href="tel:{{ $user->phone_number }}">{{ $user->phone_number }}</a>@else<span class="ul-none">{{ __('ul_no_phone') }}</span>@endif
                                <span class="la-sub" title="{{ $user->email }}">{{ $user->email }}</span>
                            </div></td>
                            <td data-label="{{ __('zone') }}" class="ul-zone"><div>
                                @if ($places->isNotEmpty())
                                    @if ($places->count() > 1){{ trans_choice('ul_zone_count', $places->count(), ['count' => $places->count()]) }}<span class="la-sub ul-places">{{ $places->pluck('name')->implode(', ') }}</span>
                                    @else{{ $places->first()->name }}@endif
                                    @if ($isMember)<span class="la-sub">{{ $user->zone->collectors->pluck('name')->implode(', ') ?: __('ul_no_collector') }}</span>@endif
                                @elseif ($isMember || $user->hasRole('collector'))<span class="ul-none">{{ __('wa_no_zone') }}</span>
                                @else - @endif
                            </div></td>
                            <td data-label="{{ __('savings') }}" class="num">@if ($isMember || (float) $user->approved_savings)<span class="money">{{ $money($user->approved_savings) }} CDF</span>@else - @endif</td>
                            <td data-label="{{ __('ul_loan') }}" class="num"><div>
                                @if ($loans->isNotEmpty())
                                    <span class="money">{{ $money($sums->sum('remaining')) }} CDF</span>
                                    @if ($sums->sum('penalties') > 0)<span class="la-sub la-warn">{{ __('la_penalties', ['amount' => $money($sums->sum('penalties'))]) }}</span>@endif
                                    @if ($lateDays)<span class="ul-late">{{ __('lo_late_since', ['count' => $lateDays]) }}</span>@else<span class="la-sub">{{ trans_choice('ul_loans', $loans->count(), ['count' => $loans->count()]) }}</span>@endif
                                @elseif ($isMember)<span class="la-sub">{{ __('ul_loan_none') }}</span>
                                @else - @endif
                            </div></td>
                            <td data-label="{{ __('sd_status') }}"><div>
                                <span @class(['sd-state', 'pending' => $user->status === 'pending', 'off' => in_array($user->status, ['inactive', 'suspended'])])>{{ $isRequest ? __('lr_incomplete') : translate_status($user->status) }}</span>
                                <span class="la-sub la-nw">{{ __('ul_since', ['date' => $since?->format('d/m/Y')]) }}</span>
                            </div></td>
                            <td><div class="la-acts">
                                <a class="sd-btn light" href="{{ $isRequest ? route('admin.users.edit', $user) : route('admin.users.show', $user) }}" aria-label="{{ __($isRequest ? 'ul_fill' : 'open') }} {{ $user->name }}">{{ __($isRequest ? 'ul_fill' : 'open') }}</a>
                                <div class="dropdown ul-menu">
                                    <button type="button" class="sd-btn light" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" aria-label="{{ __('ul_more', ['name' => $user->name]) }}"><i class="fas fa-ellipsis-vertical" aria-hidden="true"></i></button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a class="dropdown-item" href="{{ route('admin.users.edit', $user) }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('edit') }}</a>
                                        @if ($isMember && $user->membership_number)
                                            <a class="dropdown-item" href="{{ route('admin.users.pvc-card', $user) }}" target="_blank" rel="noopener"><i class="fas fa-id-card" aria-hidden="true"></i>{{ __('ul_card') }}</a>
                                            <a class="dropdown-item" href="{{ route('admin.users.pvc-card.download', $user) }}"><i class="fas fa-download" aria-hidden="true"></i>{{ __('ul_card_download') }}</a>
                                        @endif
                                        @if (! $user->is(auth()->user()) && ! $isRequest)
                                            <form method="POST" action="{{ route('admin.users.toggle-status', $user) }}" @if ($user->status === 'active') onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ul_sure_deactivate', ['name' => $user->name])) }})" @endif>
                                                @csrf
                                                <button type="submit" class="dropdown-item"><i class="fas {{ $user->status === 'active' ? 'fa-ban' : 'fa-check' }}" aria-hidden="true"></i>{{ __($user->status === 'active' ? 'deactivate' : 'activate') }}</button>
                                            </form>
                                        @endif
                                        @if (! $user->hasRole('admin'))
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('ul_sure_delete', ['name' => $user->name])) }})">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item danger"><i class="fas fa-trash" aria-hidden="true"></i>{{ __('delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $users])
        @endif
    </div>
</div>
@endsection
