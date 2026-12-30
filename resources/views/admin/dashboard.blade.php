@extends('layouts.app')

@section('title', __('admin_dashboard') . ' - ADI-digital')

@php
    $money = fn ($amount) => (round($amount) < 0 ? '− ' : '') . number_format(abs($amount), 0, ',', ' ');
    $todoLinks = [
        'pending' => ['fa-file-lines', route('admin.loans.pending')],
        'verified' => ['fa-clipboard-check', route('admin.loans.verified')],
        'approved' => ['fa-money-bill-wave', route('admin.loans.approved')],
        'savings' => ['fa-piggy-bank', route('admin.savings.index', ['status' => 'pending'])],
        'follow' => ['fa-clock', route('admin.loans.defaulters', ['status' => 'new'])],
        'cards' => ['fa-id-card', route('admin.cards.index', ['status' => 'to_print'])],
        'cards_soon' => ['fa-id-card', route('admin.cards.index', ['status' => 'soon'])],
        'cards_expired' => ['fa-id-card', route('admin.cards.index', ['status' => 'expired'])],
        'accounts' => ['fa-user-check', route('admin.users.index', ['status' => 'pending'])],
    ];
    $setupLinks = [
        'zone' => ['fa-map-location-dot', route('admin.zones.create')],
        'collector' => ['fa-user-tie', route('admin.collectors.create')],
        'treasurer' => ['fa-cash-register', route('admin.users.create')],
        'member' => ['fa-user-plus', route('admin.users.create')],
    ];
    $stages = [
        'pending' => 'pending', 'under_verification' => 'under-verification', 'verified' => 'verified', 'approved' => 'approved',
        'disbursed' => 'disbursed', 'defaulted' => 'defaulters', 'completed' => 'completed',
    ];
    $used = $steps->only(array_keys($stages));
    $most = max(1, (int) $used->max('total'));
    $risk = $outstanding > 0 ? round($lateLeft / $outstanding * 100, 1) : 0;
    $gaps = ['zone' => route('admin.users.index', ['zone' => 'none']), 'phone' => route('admin.users.phones'), 'pin' => route('admin.users.index', ['need' => 'pin'])];
@endphp

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@push('styles')
<style>
    .db section, .db .sd-box { scroll-margin-top: calc(var(--header-height, 90px) + 16px); }
    .db .sd-figures dt span { display: block; margin-top: 4px; color: #b9e35a; font-size: .92rem; }
    .db-nav { display: flex; flex-wrap: wrap; gap: 8px; margin: 0 0 24px; }
    .db-nav a { display: inline-flex; align-items: center; min-height: 44px; padding: 0 16px; border: 1px solid var(--line); border-radius: 10px; background: #fff; color: var(--green); font-weight: 600; text-decoration: none; white-space: nowrap; }
    .db-nav a:hover { border-color: var(--green); }
    .db-half { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 24px; align-items: start; }
    .db-half > .sd-box { height: calc(100% - 24px); }
    .db .sd-top { margin-top: -8px; }
    .db-money tr:last-child td { font-weight: 700; border-top: 2px solid #a9b8af; }
    .db-meter { height: 12px; margin: 12px 0 8px; border-radius: 6px; background: linear-gradient(#1f8a3b, #1f8a3b) no-repeat left / var(--part) 100% #e6ece8; }
    .db-big { margin: 14px 0 0; font-size: 1.05rem; } .db-big b { font-family: Montserrat, sans-serif; font-size: 1.7rem; margin-right: 6px; }
    .db-lines { list-style: none; margin: 14px 0 0; padding: 0; }
    .db-lines li { display: flex; flex-wrap: wrap; align-items: baseline; justify-content: space-between; gap: 2px 16px; padding: 12px 0; border-top: 1px solid var(--line); }
    .db-lines b { font-variant-numeric: tabular-nums; white-space: nowrap; }
    .db-lines .la-sub { flex-basis: 100%; }
    .db-lines a { color: var(--green); font-weight: 600; } .db-lines .db-meter { flex-basis: 100%; height: 8px; margin: 6px 0 2px; }
    .db h3 { margin: 22px 0 0; font-size: 1.05rem; font-weight: 600; }
    .db .sd-chart { height: 250px; }
    @media (max-width: 1400px) { .db .sd-two, .db-half { grid-template-columns: minmax(0, 1fr); gap: 0; } .db-half > .sd-box { height: auto; } }
    @media (max-width: 640px) {
        .db-nav { flex-wrap: nowrap; overflow-x: auto; margin-inline: -12px; padding: 4px 12px 8px; } .db-nav a { flex: none; }
        .db .sd-figures dt span { font-size: .84rem; }
        .db .db-money td:first-child { font-weight: 600; } .db .db-money td:first-child::before, .db .db-zones td:first-child::before { content: none; }
        .db .db-money tr:last-child { border-top: 2px solid #a9b8af; } .db .db-money tr:last-child td { border: 0; }
        .db .db-zones td:first-child > div { text-align: left; }
        .db .db-zones tbody tr:nth-child(n + 6) { display: none; } /* the others are behind the link */
    }
</style>
@endpush

@section('content')
<div class="sd db">
    <div class="sd-head">
        <div>
            <h1>{{ __('dashboard') }}</h1>
            <p>{{ auth()->user()->sacco?->name ?? __('ad_your_sacco') }} · {{ now()->translatedFormat('l j F Y') }}</p>
        </div>
        <div class="sd-actions">
            @if (offers('credit'))<a class="sd-btn" href="{{ route('admin.payments.collect') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('ad_collect') }}</a>@endif
            @if (offers('savings'))<a class="sd-btn light" href="{{ route('admin.savings.create') }}"><i class="fas fa-piggy-bank" aria-hidden="true"></i>{{ __('db_saving') }}</a>@endif
            <a class="sd-btn light" href="{{ route('admin.reports.financial-summary') }}"><i class="fas fa-chart-column" aria-hidden="true"></i>{{ __('ad_report') }}</a>
        </div>
    </div>

    <dl class="sd-figures four">
        @if (offers('savings'))<div><dt>{{ __('ad_savings') }}<span>{{ __('db_saved_month', ['amount' => $money($flows['month']['saved'])]) }}</span></dt><dd class="money">{{ $money($totalSavings) }}<small>CDF</small></dd></div>@endif
        @if (offers('credit'))<div><dt>{{ __('ad_outstanding') }}<span>{{ trans_choice('db_running', $running, ['count' => $running]) }}</span></dt><dd class="money">{{ $money($outstanding) }}<small>CDF</small></dd></div>@endif
        <div><dt>{{ __('ad_members') }}<span>{{ trans_choice('db_new', $newMembers, ['count' => $newMembers]) }}</span></dt><dd>{{ $money($memberCount) }}</dd></div>
        @if (offers('credit'))<div><dt>{{ __('ad_late') }}<span>{{ $lateCount ? __('db_late_left', ['amount' => $money($lateLeft)]) : __('db_late_zero') }}</span></dt><dd>{{ $money($lateCount) }}</dd></div>@endif
        <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 8c320 24 780 26 1200-8v34H0z"/><path fill="#8ed60a" d="M0 18c320 18 780 18 1200-8v24H0z"/></svg>
    </dl>

    @include('partials.group-services')

    <nav class="db-nav" aria-label="{{ __('db_nav') }}">
        @foreach (offers('credit') ? ['todo', 'money', 'loans', 'zones', 'latest'] : ['todo', 'money', 'zones', 'latest'] as $part)<a href="#{{ $part }}">{{ __("db_nav_{$part}") }}</a>@endforeach
    </nav>

    @if ($setup)
        <section class="sd-box">
            <h2>{{ __('ad_setup_title') }}</h2>
            <ul class="sd-todo">
                @foreach ($setup as $step)
                    <li class="warn">
                        <i class="fas {{ $setupLinks[$step][0] }}" aria-hidden="true"></i>
                        <div><strong>{{ __("ad_setup_{$step}") }}</strong><span>{{ __("ad_setup_{$step}_text") }}</span></div>
                        <a class="sd-btn light" href="{{ $setupLinks[$step][1] }}" aria-label="{{ __("ad_setup_{$step}") }}">{{ __('ad_setup_go') }}</a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="sd-two" id="todo">
        <section class="sd-box">
            <h2>{{ __('sd_todo') }}</h2>
            @if ($todo)
                <ul class="sd-todo">
                    @foreach ($todo as $task => $count)
                        <li @class(['warn' => $task === 'follow'])>
                            <i class="fas {{ $todoLinks[$task][0] }}" aria-hidden="true"></i>
                            <div><strong>{{ __("ad_todo_{$task}") }}</strong><span>{{ __('ad_waiting', ['count' => $count]) }}</span></div>
                            <a class="sd-btn light" href="{{ $todoLinks[$task][1] }}" aria-label="{{ __('ad_open') }} : {{ __("ad_todo_{$task}") }}">{{ __('ad_open') }}</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('ad_nothing') }}</p>
            @endif
        </section>

        @if (offers('credit'))
        <section class="sd-box">
            <h2>{{ __('db_week') }}</h2>
            @if ($week->isEmpty())<p class="sd-done">{{ __('db_week_none') }}</p>
            @else
                <p class="la-sub mb-0">{{ __('db_week_total', ['amount' => $money($week->sum('left'))]) }}</p>
                <ul class="db-lines">
                    @foreach ($week as $day)<li><span>{{ $day->day->isToday() ? __('db_today') : \Illuminate\Support\Str::ucfirst($day->day->translatedFormat('l j F')) }}</span><b>{{ $money($day->left) }} CDF</b><span class="la-sub">{{ trans_choice('db_installments', $day->installments, ['count' => $day->installments]) }}</span></li>@endforeach
                </ul>
            @endif
        </section>
        @endif
    </div>

    <div class="sd-two" id="money">
        <section class="sd-box">
            <h2>{{ __('db_money') }}</h2>
            <table class="db-money mt-2">
                <thead><tr><th>{{ __('sv_operation') }}</th><th class="num">{{ __('db_today') }}</th><th class="num">{{ __('db_month') }}</th><th class="num">{{ __('db_before') }}</th></tr></thead>
                <tbody>
                    @foreach (['saved', 'repaid', 'cards', 'withdrawn', 'lent', 'net'] as $kind)
                        @continue((in_array($kind, ['saved', 'withdrawn'], true) && ! offers('savings')) || (in_array($kind, ['repaid', 'lent'], true) && ! offers('credit')))
                        <tr>
                            <td data-label="{{ __('sv_operation') }}">{{ __("db_{$kind}") }}</td>
                            @foreach (['today' => 'db_today', 'month' => 'db_month', 'before' => 'db_before'] as $period => $label)
                                <td data-label="{{ __($label) }}" class="num"><span class="money">{{ in_array($kind, ['withdrawn', 'lent'], true) && $flows[$period][$kind] > 0 ? '− ' : '' }}{{ $money($flows[$period][$kind]) }} CDF</span></td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        <section class="sd-box">
            <h2>{{ __('db_team') }}</h2>
            @if ($team->isEmpty())<p class="sd-done">{{ __('cl_best_none') }}</p>
            @else
                <ul class="db-lines">
                    @foreach ($team as $line)
                        <li>
                            @if ($line->person && ! $line->person->trashed())<a href="{{ route('admin.users.show', $line->person) }}">{{ $line->person->name }}</a>@else<span>{{ $line->person?->name ?? __('ad_deleted') }}</span>@endif
                            <b>{{ $money($line->month) }} CDF</b>
                            <span class="db-meter" style="--part: {{ round($line->month / max(1, $team[0]->month) * 100, 1) }}%" aria-hidden="true"></span>
                            <span class="la-sub">{{ __('cl_today_is', ['amount' => $money($line->today) . ' CDF']) }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="db-half">
        @foreach (['savings' => ['db_chart_savings', ['ad_deposits' => 'deposits', 'ad_withdrawals' => 'withdrawals'], 'db_chart_savings_none'], 'loans' => ['db_chart_loans', ['db_given' => 'lent', 'db_repaid_short' => 'repaid'], 'db_chart_loans_none']] as $chart => [$title, $series, $none])
            @continue(! offers($chart === 'loans' ? 'credit' : 'savings'))
            <section class="sd-box">
                <h2>{{ __($title) }}</h2>
                @if ($months->sum(fn ($row) => $row[array_values($series)[0]] + $row[array_values($series)[1]]) > 0)
                    @include('admin.reports.partials.chart', ['id' => "{$chart}-chart", 'title' => __($title), 'labels' => $months->map(fn ($row) => strtok($row['label'], ' ')), 'series' => collect($series)->map(fn ($key, $label) => [__($label), $months->pluck($key)])->values()])
                    <details>
                        <summary>{{ __('ad_table') }}</summary>
                        <table>
                            <thead><tr><th>{{ __('ad_month') }}</th>@foreach ($series as $label => $key)<th class="num">{{ __($label) }}</th>@endforeach</tr></thead>
                            <tbody>
                                @foreach ($months as $row)<tr><td data-label="{{ __('ad_month') }}">{{ $row['label'] }}</td>@foreach ($series as $label => $key)<td data-label="{{ __($label) }}" class="num">{{ $money($row[$key]) }} CDF</td>@endforeach</tr>@endforeach
                            </tbody>
                        </table>
                    </details>
                @else<p class="sd-done">{{ __($none) }}</p>@endif
            </section>
        @endforeach
    </div>

    <div class="db-half" id="loans">
        @if (offers('credit'))
        <section class="sd-box">
            <div class="sd-top"><h2>{{ __('ad_loans_title') }}</h2><a href="{{ route('admin.loans.index') }}">{{ __('ad_all_loans') }}</a></div>
            @if ($used->isNotEmpty())
                <ul class="sd-bars">
                    @foreach ($stages as $stage => $page)
                        @continue(! isset($used[$stage]))
                        <li><a href="{{ route("admin.loans.{$page}") }}"><span>{{ __("ad_stage_{$stage}") }}<span class="la-sub">{{ $money($used[$stage]->amount) }} CDF</span></span><b>{{ $used[$stage]->total }}</b><i style="--part: {{ round($used[$stage]->total / $most * 100, 1) }}%" aria-hidden="true"></i></a></li>
                    @endforeach
                </ul>
            @else<p class="sd-done">{{ __('ad_loans_empty') }}</p>@endif
        </section>
        @endif

        @if (offers('credit'))
        <section class="sd-box">
            <h2>{{ __('db_health') }}</h2>
            @if (! $running && ! $month->asked)<p class="sd-done">{{ __('db_health_none') }}</p>
            @else
                <h3>{{ __('db_paid_title') }}</h3>
                @if ($month->asked > 0)
                    <p class="db-big mt-1"><b>{{ $month->part }} %</b>{{ __('db_paid') }}</p>
                    <div class="db-meter" style="--part: {{ $month->part }}%" aria-hidden="true"></div>
                    <p class="la-sub mb-0">{{ __('db_paid_text', ['paid' => $money($month->paid), 'asked' => $money($month->asked)]) }}</p>
                @else<p class="la-sub mb-0">{{ __('db_paid_none') }}</p>@endif
                <h3>{{ __('db_ages') }}</h3>
                @if ($lateCount)
                    <p class="la-sub mb-0">{{ __('db_risk', ['part' => str_replace('.', ',', (string) $risk)]) }}</p>
                    <ul class="db-lines">
                        @foreach ($ages as $age => $group)<li><span>{{ __("db_age_{$age}") }}</span><b @class(['la-warn' => $age === 'more' && $group->loans])>{{ $money($group->left) }} CDF</b><span class="la-sub">{{ trans_choice('db_loans', $group->loans, ['count' => $group->loans]) }}</span></li>@endforeach
                    </ul>
                @else<p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('ad_late_none') }}</p>@endif
            @endif
        </section>
        @endif
    </div>

    @if (offers('credit') && $lateLoans->isNotEmpty())
        <section class="sd-box">
            <div class="sd-top"><h2>{{ __('db_late_title') }}</h2><a href="{{ route('admin.loans.defaulters') }}">{{ __('db_late_all') }}</a></div>
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('phone') }}</th><th>{{ __('ad_delay') }}</th><th class="num">{{ __('ad_late_amount') }}</th><th>{{ __('lo_follow') }}</th></tr></thead>
                <tbody>
                    @foreach ($lateLoans as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $loan->application_number }}</span></div></td>
                            <td data-label="{{ __('phone') }}"><span class="la-nw">{{ $loan->user?->phone_number ?: __('ul_no_phone') }}</span></td>
                            <td data-label="{{ __('ad_delay') }}"><span class="sd-late">{{ __('ad_late_days', ['count' => $loan->late_days]) }}</span></td>
                            <td data-label="{{ __('ad_late_amount') }}" class="num"><strong class="money">{{ $money($loan->late_amount) }} CDF</strong></td>
                            <td data-label="{{ __('lo_follow') }}">{{ __(($step = $loan->defaulterTracking?->status ?? 'new') === 'new' ? 'lo_not_followed' : $step) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif

    <div class="sd-two" id="zones">
        <section class="sd-box">
            <div class="sd-top"><h2>{{ __('db_zones') }}</h2><a href="{{ route('admin.zones.index') }}">{{ __('ul_zones_all') }} ({{ $zones->count() }})</a></div>
            @if ($zones->isEmpty())<p class="sd-done">{{ __('ul_zones_none') }}</p>
            @else
                <table class="la-table db-zones">
                    <thead><tr><th>{{ __('zone') }}</th><th class="num">{{ __('ul_members') }}</th><th class="num">{{ __('db_zone_savings') }}</th><th class="num">{{ __('zn_left') }}</th></tr></thead>
                    <tbody>
                        @foreach ($zones->take(12) as $zone)
                            <tr>
                                <td data-label="{{ __('zone') }}"><div><a href="{{ route('admin.zones.show', $zone) }}">{{ $zone->name }}</a><span @class(['la-sub', 'la-warn' => $zone->collectors->isEmpty()])>{{ $zone->collectors->pluck('name')->implode(', ') ?: __('ul_no_collector') }}</span></div></td>
                                <td data-label="{{ __('ul_members') }}" class="num">{{ $zone->figures->members }}</td>
                                <td data-label="{{ __('db_zone_savings') }}" class="num"><span class="money">{{ $money($zone->figures->savings) }} CDF</span></td>
                                <td data-label="{{ __('zn_left') }}" class="num"><div><span class="money">{{ $money($zone->figures->left) }} CDF</span>@if ($zone->figures->late)<span class="la-sub la-warn">{{ trans_choice('cl_late', $zone->figures->late, ['count' => $zone->figures->late]) }}</span>@endif</div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="sd-box">
            <div class="sd-top"><h2>{{ __('db_accounts') }}</h2><a href="{{ route('admin.users.index', ['role' => 'member']) }}">{{ __('ad_all_members') }}</a></div>
            @if (! $accounts['all'])<p class="sd-done">{{ __('ad_members_empty') }}</p>
            @else
                <ul class="db-lines mt-0">
                    @foreach ($gaps as $gap => $link)
                        @php $missing = $accounts['all'] - $accounts[$gap]; @endphp
                        <li>
                            <span>{{ __("db_with_{$gap}") }}</span><b>{{ __('db_of', ['count' => $accounts[$gap], 'all' => $accounts['all']]) }}</b>
                            <span class="db-meter" style="--part: {{ round($accounts[$gap] / $accounts['all'] * 100, 1) }}%" aria-hidden="true"></span>
                            <span class="la-sub">@if ($missing){{ __("ul_todo_{$gap}_text") }}. <a href="{{ $link }}">{{ trans_choice('db_missing', $missing, ['count' => $missing]) }}</a>@else{{ __('db_complete') }}@endif</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="sd-box" id="latest">
        <div class="sd-top"><h2>{{ __('db_operations') }}</h2>@if ($operations->isNotEmpty())<span class="sd-actions"><a href="{{ route('admin.payments.history') }}">{{ __('db_all_payments') }}</a>@if (offers('savings'))<a href="{{ route('admin.savings.index') }}">{{ __('db_all_savings') }}</a>@endif </span>@endif</div>
        @if ($operations->isEmpty())<p class="sd-done">{{ __('db_operations_none') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ad_amount') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($operations as $line)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><strong>{{ $line->member?->name ?? __('ad_deleted') }}</strong><span class="la-sub">{{ $line->member?->membership_number }}</span></div></td>
                            <td data-label="{{ __('ph_when') }}">{{ $line->date?->format('d/m/Y') }}</td>
                            <td data-label="{{ __('sv_operation') }}"><a href="{{ $line->link }}">{{ __($line->kind) }}</a></td>
                            <td data-label="{{ __('ad_amount') }}" class="num"><strong class="money">{{ $line->out ? '−' : '+' }} {{ format_amount($line->amount) }} CDF</strong></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $line->status === 'pending', 'off' => $line->status === 'rejected'])>{{ translate_status($line->status) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <div class="sd-two">
        @if (offers('credit'))
        <section class="sd-box">
            <div class="sd-top"><h2>{{ __('ad_recent_loans') }}</h2><a href="{{ route('admin.loans.applications') }}">{{ __('sd_all_requests') }}</a></div>
            @if ($recentLoans->isNotEmpty())
                <table class="la-table">
                    <thead><tr><th>{{ __('ad_member') }}</th><th class="num">{{ __('ad_amount') }}</th><th>{{ __('ad_date') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                    <tbody>
                        @foreach ($recentLoans as $loan)
                            <tr>
                                <td data-label="{{ __('ad_member') }}"><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a></td>
                                <td data-label="{{ __('ad_amount') }}" class="num"><span class="money">{{ $money($loan->amount_applied) }} CDF</span></td>
                                <td data-label="{{ __('ad_date') }}">{{ $loan->created_at->format('d/m/Y') }}</td>
                                <td data-label="{{ __('sd_status') }}">{{ translate_status($loan->status) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else<p class="sd-done">{{ __('ad_loans_empty') }}</p>@endif
        </section>
        @endif

        <section class="sd-box">
            <h2>{{ __('ad_recent_members') }}</h2>
            @if ($recentMembers->isEmpty())<p class="sd-done">{{ __('ad_members_empty') }}</p>
            @else
                <ul class="db-lines">
                    @foreach ($recentMembers as $member)<li><a href="{{ route('admin.users.show', $member) }}">{{ $member->name }}</a><span>{{ $member->created_at->format('d/m/Y') }}</span><span class="la-sub">{{ $member->membership_number }}{{ $member->zone ? ' · ' . $member->zone->name : '' }}</span></li>@endforeach
                </ul>
            @endif
        </section>
    </div>
</div>
@endsection
