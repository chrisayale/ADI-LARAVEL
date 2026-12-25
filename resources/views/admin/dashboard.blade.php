@extends('layouts.app')

@section('title', __('admin_dashboard') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    $todoLinks = [
        'pending' => ['fa-file-lines', route('admin.loans.pending')],
        'verified' => ['fa-clipboard-check', route('admin.loans.verified')],
        'approved' => ['fa-money-bill-wave', route('admin.loans.approved')],
        'savings' => ['fa-piggy-bank', route('admin.savings.index', ['status' => 'pending'])],
    ];
    $setupLinks = [
        'zone' => ['fa-map-location-dot', route('admin.zones.create')],
        'collector' => ['fa-user-tie', route('admin.collectors.create')],
        'treasurer' => ['fa-cash-register', route('admin.users.create')],
        'member' => ['fa-user-plus', route('admin.users.create')],
    ];
    $stages = [
        'pending' => 'pending', 'under_verification' => 'under-verification', 'verified' => 'verified', 'approved' => 'approved',
        'disbursed' => 'disbursed', 'completed' => 'completed', 'defaulted' => 'defaulters',
    ];
    $maxLoans = max(1, $loanCounts->max() ?? 0);
    $hasSavings = collect($months)->contains(fn ($month) => $month['deposits'] > 0 || $month['withdrawals'] > 0);
@endphp

@include('partials.dashboard-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('sd_hello', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')]) }}</h1>
            <p>{{ __('ad_intro', ['sacco' => auth()->user()->sacco?->name ?? __('ad_your_sacco')]) }}</p>
        </div>
        <div class="sd-actions">
            <a class="sd-btn light" href="{{ route('admin.reports.financial-summary') }}"><i class="fas fa-chart-column" aria-hidden="true"></i>{{ __('ad_report') }}</a>
            <a class="sd-btn" href="{{ route('admin.payments.collect') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('ad_collect') }}</a>
        </div>
    </div>

    <dl class="sd-figures four">
        <div><dt>{{ __('ad_savings') }}</dt><dd class="money">{{ $money($totalSavings) }}<small>CDF</small></dd></div>
        <div><dt>{{ __('ad_outstanding') }}</dt><dd class="money">{{ $money($outstanding) }}<small>CDF</small></dd></div>
        <div><dt>{{ __('ad_members') }}</dt><dd>{{ $money($memberCount) }}</dd></div>
        <div><dt>{{ __('ad_late') }}</dt><dd>{{ $money($lateCount) }}</dd></div>
        <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 8c320 24 780 26 1200-8v34H0z"/><path fill="#8ed60a" d="M0 18c320 18 780 18 1200-8v24H0z"/></svg>
    </dl>

    @if ($setup)
        <div class="sd-box">
            <div class="sd-top"><h2>{{ __('ad_setup_title') }}</h2></div>
            <ul class="sd-todo">
                @foreach ($setup as $step)
                    <li class="warn">
                        <i class="fas {{ $setupLinks[$step][0] }}" aria-hidden="true"></i>
                        <div><strong>{{ __("ad_setup_{$step}") }}</strong><span>{{ __("ad_setup_{$step}_text") }}</span></div>
                        <a class="sd-btn light" href="{{ $setupLinks[$step][1] }}" aria-label="{{ __("ad_setup_{$step}") }}">{{ __('ad_setup_go') }}</a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="sd-two">
        <div class="sd-box">
            <div class="sd-top"><h2>{{ __('sd_todo') }}</h2></div>
            @if ($todo)
                <ul class="sd-todo">
                    @foreach ($todo as $task => $count)
                        <li>
                            <i class="fas {{ $todoLinks[$task][0] }}" aria-hidden="true"></i>
                            <div><strong>{{ __("ad_todo_{$task}") }}</strong><span>{{ __('ad_waiting', ['count' => $count]) }}</span></div>
                            <a class="sd-btn" href="{{ $todoLinks[$task][1] }}" aria-label="{{ __('ad_open') }} : {{ __("ad_todo_{$task}") }}">{{ __('ad_open') }}</a>
                        </li>
                    @endforeach
                </ul>
            @else
                <p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('ad_nothing') }}</p>
            @endif
        </div>

        <div class="sd-box">
            <div class="sd-top"><h2>{{ __('ad_loans_title') }}</h2><a href="{{ route('admin.loans.index') }}">{{ __('ad_all_loans') }}</a></div>
            @if ($loanCounts->only(array_keys($stages))->sum() > 0)
                <ul class="sd-bars">
                    @foreach ($stages as $stage => $page)
                        @continue(empty($loanCounts[$stage]))
                        <li><a href="{{ route("admin.loans.{$page}") }}"><span>{{ __("ad_stage_{$stage}") }}</span><b>{{ $loanCounts[$stage] }}</b><i style="--part: {{ round($loanCounts[$stage] / $maxLoans * 100, 1) }}%"></i></a></li>
                    @endforeach
                </ul>
            @else
                <p class="sd-done">{{ __('ad_loans_empty') }}</p>
            @endif
        </div>
    </div>

    <div class="sd-box">
        <div class="sd-top"><h2>{{ __('ad_late_title') }}</h2></div>
        @if ($lateLoans->isNotEmpty())
            <table>
                <thead><tr><th>{{ __('ad_member') }}</th><th class="num">{{ __('ad_delay') }}</th><th class="num">{{ __('ad_late_amount') }}</th></tr></thead>
                <tbody>
                    @foreach ($lateLoans as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a></td>
                            <td data-label="{{ __('ad_delay') }}" class="num"><span class="sd-late">{{ __('ad_late_days', ['count' => $loan->late_days]) }}</span></td>
                            <td data-label="{{ __('ad_late_amount') }}" class="num"><span class="money">{{ $money($loan->late_amount) }} CDF</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('ad_late_none') }}</p>
        @endif
    </div>

    <div class="sd-box">
        <div class="sd-top"><h2>{{ __('ad_chart_title', ['year' => now()->year]) }}</h2></div>
        @if ($hasSavings)
            <div class="sd-key" aria-hidden="true"><span>{{ __('ad_deposits') }}</span><span>{{ __('ad_withdrawals') }}</span></div>
            <div class="sd-chart"><canvas id="savings-chart" role="img" aria-label="{{ __('ad_chart_title', ['year' => now()->year]) }}"></canvas></div>
            <details>
                <summary>{{ __('ad_table') }}</summary>
                <table>
                    <thead><tr><th>{{ __('ad_month') }}</th><th class="num">{{ __('ad_deposits') }}</th><th class="num">{{ __('ad_withdrawals') }}</th></tr></thead>
                    <tbody>
                        @foreach ($months as $month)
                            <tr><td data-label="{{ __('ad_month') }}">{{ $month['label'] }}</td><td data-label="{{ __('ad_deposits') }}" class="num">{{ $money($month['deposits']) }} CDF</td><td data-label="{{ __('ad_withdrawals') }}" class="num">{{ $money($month['withdrawals']) }} CDF</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </details>
        @else
            <p class="sd-done">{{ __('ad_chart_empty') }}</p>
        @endif
    </div>

    <div class="sd-two">
        <div class="sd-box">
            <div class="sd-top"><h2>{{ __('ad_recent_loans') }}</h2><a href="{{ route('admin.loans.applications') }}">{{ __('sd_all_requests') }}</a></div>
            @if ($recentLoans->isNotEmpty())
                <table>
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
            @else
                <p class="sd-done">{{ __('ad_loans_empty') }}</p>
            @endif
        </div>

        <div class="sd-box">
            <div class="sd-top"><h2>{{ __('ad_recent_members') }}</h2><a href="{{ route('admin.users.index', ['role' => 'member']) }}">{{ __('ad_all_members') }}</a></div>
            @if ($recentMembers->isNotEmpty())
                <table>
                    <thead><tr><th>{{ __('sd_name') }}</th><th>{{ __('ad_joined') }}</th></tr></thead>
                    <tbody>
                        @foreach ($recentMembers as $member)
                            <tr>
                                <td data-label="{{ __('sd_name') }}"><a href="{{ route('admin.users.show', $member) }}">{{ $member->name }}</a></td>
                                <td data-label="{{ __('ad_joined') }}">{{ $member->created_at->format('d/m/Y') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @else
                <p class="sd-done">{{ __('ad_members_empty') }}</p>
            @endif
        </div>
    </div>
</div>
@endsection

@if ($hasSavings)
@push('scripts')
<script>
    (function () {
        const months = {{ Illuminate\Support\Js::from($months) }};
        const full = new Intl.NumberFormat('{{ app()->getLocale() }}', { maximumFractionDigits: 0 });
        const short = new Intl.NumberFormat('{{ app()->getLocale() }}', { notation: 'compact', maximumFractionDigits: 1 });
        const bars = (label, key, color) => ({
            label, data: months.map(month => month[key]), backgroundColor: color, maxBarThickness: 24,
            borderRadius: { topLeft: 4, topRight: 4 }, borderSkipped: 'bottom', borderColor: '#fff', borderWidth: { left: 1, right: 1 },
        });
        new Chart(document.getElementById('savings-chart'), {
            type: 'bar',
            data: {
                labels: months.map(month => month.label),
                datasets: [bars(@js(__('ad_deposits')), 'deposits', '#1f8a3b'), bars(@js(__('ad_withdrawals')), 'withdrawals', '#2a78d6')],
            },
            options: {
                maintainAspectRatio: false,
                animation: matchMedia('(prefers-reduced-motion: reduce)').matches ? false : { duration: 400 },
                interaction: { mode: 'index', intersect: false },
                plugins: { legend: { display: false }, tooltip: { callbacks: { label: item => ` ${item.dataset.label} : ${full.format(item.raw)} CDF` } } },
                scales: {
                    x: { grid: { display: false }, ticks: { color: '#55635b' } },
                    y: { beginAtZero: true, border: { display: false }, grid: { color: '#e3eae6' }, ticks: { color: '#55635b', maxTicksLimit: 6, callback: value => short.format(value) } },
                },
            },
        });
    })();
</script>
@endpush
@endif
