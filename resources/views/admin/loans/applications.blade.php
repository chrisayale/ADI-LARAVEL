@extends('layouts.app')

@section('title', __('all_loan_applications') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    $filtered = $search !== '' || $period !== '';
    // Keeps the search while the tab changes
    $keep = array_filter(['search' => $search, 'date_range' => $period]);
@endphp

@include('partials.dashboard-styles')

@push('styles')
<style>
    .la-filter { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 14px; margin: 0 0 20px; }
    .la-filter > div:first-child { flex: 1 1 280px; }
    .la-filter > div { flex: 0 1 200px; }
    .la-filter label { display: block; margin-bottom: 6px; font-weight: 500; }
    .la-filter input, .la-filter select { width: 100%; height: 46px; padding: 0 14px; border: 1px solid #a9b8af; border-radius: 10px; background-color: #fff; color: #17231c; }
    .la-filter input:focus, .la-filter select:focus { outline: 3px solid #8ed60a; outline-offset: 1px; }
    .sd button.sd-btn { border: 0; }
    .sd button.sd-btn.light { border: 1px solid #a9b8af; }
    .sd button:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .la-tabs { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 10px; }
    .la-tabs a { display: inline-flex; align-items: center; gap: 8px; min-height: 44px; padding: 0 14px; border: 1px solid var(--line); border-radius: 10px; color: #17231c; text-decoration: none; white-space: nowrap; }
    .la-tabs a:hover { border-color: var(--green); }
    .la-tabs b { color: var(--muted); font-variant-numeric: tabular-nums; }
    .la-tabs a[aria-current] { background: var(--green); border-color: var(--green); color: #fff; font-weight: 600; }
    .la-tabs a[aria-current] b { color: #fff; }
    .la-sub { display: block; color: var(--muted); font-size: .92rem; }
    .la-table td:first-child a { padding: 0; }
    .la-table .num .la-sub { white-space: nowrap; }
    .la-state::before { background: var(--dot); }
    .la-acts { display: flex; justify-content: flex-end; gap: 8px; }
    .la-acts form { margin: 0; }
    .la-acts .sd-btn { min-height: 44px; padding: 8px 14px; }
    .sd .la-acts a.sd-btn { padding: 8px 14px; display: inline-flex; color: var(--green); }
    .la-pages { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-top: 18px; border-top: 1px solid var(--line); color: var(--muted); }
    .la-pages div { display: flex; gap: 8px; }
    .la-empty { padding: 34px 0 20px; text-align: center; }
    .la-empty > i { width: 60px; height: 60px; border-radius: 16px; display: inline-grid; place-items: center; background: #e6f3d0; color: var(--green); font-size: 1.5rem; }
    .la-empty strong { display: block; margin: 14px 0 4px; font-size: 1.1rem; }
    .la-empty p { max-width: 46ch; margin: 0 auto 18px; color: var(--muted); }
    @media (max-width: 640px) {
        .la-filter > div, .la-filter > div:first-child, .la-filter .sd-btn { flex: 1 1 100%; }
        .la-tabs { flex-wrap: nowrap; overflow-x: auto; margin-inline: -18px; padding: 4px 18px 8px; }
        .la-tabs a { flex: none; }
        .sd .la-table td:last-child::before { content: none; }
        .la-acts, .la-acts form { flex: 1; }
        .la-acts .sd-btn { flex: 1; width: 100%; }
        .sd .la-table td::before { flex: none; }
    }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('all_loan_applications') }}</h1>
            <p>{{ __('la_intro') }}</p>
        </div>
        <a class="sd-btn" href="{{ route('admin.loans.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('new_loan_application') }}</a>
    </div>

    <dl class="sd-figures four">
        <div><dt>{{ __('la_total') }}</dt><dd>{{ $money($counts->sum()) }}</dd></div>
        <div><dt>{{ __('la_pending') }}</dt><dd>{{ $money($counts['pending'] ?? 0) }}</dd></div>
        <div><dt>{{ __('la_verification') }}</dt><dd>{{ $money($counts['under_verification'] ?? 0) }}</dd></div>
        <div><dt>{{ __('la_amount') }}</dt><dd class="money">{{ $money($totalAmount) }}<small>CDF</small></dd></div>
        <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 8c320 24 780 26 1200-8v34H0z"/><path fill="#8ed60a" d="M0 18c320 18 780 18 1200-8v24H0z"/></svg>
    </dl>

    <div class="sd-box">
        <form class="la-filter" method="GET" action="{{ route('admin.loans.applications') }}" role="search">
            @if ($status !== 'all') <input type="hidden" name="status" value="{{ $status }}"> @endif
            <div>
                <label for="search">{{ __('la_search') }}</label>
                <input type="search" id="search" name="search" value="{{ $search }}" maxlength="100" placeholder="{{ __('la_search_hint') }}">
            </div>
            <div>
                <label for="date_range">{{ __('la_period') }}</label>
                <select id="date_range" name="date_range" onchange="this.form.submit()">
                    <option value="">{{ __('la_always') }}</option>
                    @foreach (['today' => 'today', 'week' => 'this_week', 'month' => 'this_month', 'quarter' => 'this_quarter', 'year' => 'this_year'] as $value => $label)
                        <option value="{{ $value }}" @selected($period === $value)>{{ __($label) }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="sd-btn"><i class="fas fa-search" aria-hidden="true"></i>{{ __('search') }}</button>
            @if ($filtered) <a class="sd-btn light" href="{{ route('admin.loans.applications', $status !== 'all' ? ['status' => $status] : []) }}">{{ __('la_clear') }}</a> @endif
        </form>

        <nav class="la-tabs" aria-label="{{ __('sd_status') }}">
            <a href="{{ route('admin.loans.applications', $keep) }}" @if ($status === 'all') aria-current="page" @endif>{{ __('la_all') }} <b>{{ $counts->sum() }}</b></a>
            @foreach ($statuses as $name)
                {{-- Empty steps are hidden, except the one being looked at --}}
                @continue(empty($counts[$name]) && $status !== $name)
                <a href="{{ route('admin.loans.applications', ['status' => $name] + $keep) }}" @if ($status === $name) aria-current="page" @endif>{{ translate_status($name) }} <b>{{ $counts[$name] ?? 0 }}</b></a>
            @endforeach
        </nav>

        @if ($applications->isEmpty())
            <div class="la-empty">
                <i class="fas fa-file-lines" aria-hidden="true"></i>
                @if ($filtered || $status !== 'all')
                    <strong>{{ __('la_none_found') }}</strong>
                    <p>{{ __('la_none_found_text') }}</p>
                    <a class="sd-btn light" href="{{ route('admin.loans.applications') }}">{{ __('la_see_all') }}</a>
                @else
                    <strong>{{ __('la_none') }}</strong>
                    <p>{{ __('la_none_text') }}</p>
                    <a class="sd-btn light" href="{{ route('admin.loans.create') }}">{{ __('new_loan_application') }}</a>
                @endif
            </div>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('sd_status') }}</th><th>{{ __('treasurer') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($applications as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div>
                                <a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a>
                                <span class="la-sub">{{ $loan->user?->membership_number }}</span>
                            </div></td>
                            <td data-label="{{ __('la_request') }}"><div>
                                {{ $loan->application_number }}
                                <span class="la-sub">{{ $loan->created_at->format('d/m/Y') }}@if ($loan->purpose) · <span title="{{ $loan->purpose }}">{{ \Illuminate\Support\Str::limit($loan->purpose, 40) }}</span>@endif</span>
                            </div></td>
                            <td data-label="{{ __('la_asked') }}" class="num"><div>
                                <span class="money">{{ $money($loan->amount_applied) }} CDF</span>
                                @if ($loan->amount_approved > 0) <span class="la-sub">{{ __('la_granted', ['amount' => $money($loan->amount_approved)]) }}</span> @endif
                            </div></td>
                            <td data-label="{{ __('sd_status') }}"><span class="sd-state la-state" style="--dot: {{ match ($loan->status) {
                                'pending' => '#e0a100', 'under_verification', 'verified' => '#2a78d6', 'rejected', 'defaulted' => '#b42318', default => '#3f9a0c',
                            } }}">{{ translate_status($loan->status) }}</span></td>
                            <td data-label="{{ __('treasurer') }}">{{ $loan->treasurer?->name ?? __('not_assigned') }}</td>
                            <td><div class="la-acts">
                                @if ($loan->status === 'pending')
                                    <button type="button" class="sd-btn" data-assign="{{ route('admin.loans.assign-treasurer', $loan) }}" data-name="{{ $loan->user?->name }}">{{ __('la_assign') }}</button>
                                @elseif ($loan->status === 'approved')
                                    <form method="POST" action="{{ route('admin.loans.disburse', $loan) }}" onsubmit="return confirm(@js(__('la_disburse_sure', ['amount' => $money($loan->amount_approved), 'name' => $loan->user?->name])))">
                                        @csrf
                                        <button type="submit" class="sd-btn">{{ __('la_disburse') }}</button>
                                    </form>
                                @endif
                                <a class="sd-btn light" href="{{ route('admin.loans.show', $loan) }}" aria-label="{{ __('open') }} {{ $loan->application_number }}">{{ __('open') }}</a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($applications->hasPages())
                <nav class="la-pages" aria-label="{{ __('la_pages') }}">
                    <span>{{ __('la_range', ['from' => $applications->firstItem(), 'to' => $applications->lastItem(), 'total' => $applications->total()]) }}</span>
                    <div>
                        @if (! $applications->onFirstPage()) <a class="sd-btn light" rel="prev" href="{{ $applications->previousPageUrl() }}">{{ __('la_prev') }}</a> @endif
                        @if ($applications->hasMorePages()) <a class="sd-btn light" rel="next" href="{{ $applications->nextPageUrl() }}">{{ __('la_next') }}</a> @endif
                    </div>
                </nav>
            @endif
        @endif
    </div>
</div>

<div class="modal fade" id="assign-modal" tabindex="-1" aria-labelledby="assign-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content sd" method="POST" style="padding-top: 0">
            @csrf
            <div class="modal-header">
                <h2 class="modal-title" id="assign-title">{{ __('assign_treasurer') }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
            </div>
            <div class="modal-body">
                @if ($treasurers->isEmpty())
                    <p class="mb-0">{{ __('la_no_treasurer') }}</p>
                @else
                    <p>{{ __('la_assign_text') }} <strong id="assign-name"></strong></p>
                    <label for="treasurer_id" class="form-label">{{ __('treasurer') }}</label>
                    <select class="form-select" id="treasurer_id" name="treasurer_id" required style="min-height: 46px">
                        <option value="">{{ __('choose_treasurer') }}</option>
                        @foreach ($treasurers as $treasurer) <option value="{{ $treasurer->id }}">{{ $treasurer->name }}</option> @endforeach
                    </select>
                @endif
            </div>
            <div class="modal-footer">
                <button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button>
                @if ($treasurers->isEmpty())
                    <a class="sd-btn" href="{{ route('admin.users.create') }}">{{ __('ad_setup_treasurer') }}</a>
                @else
                    <button type="submit" class="sd-btn">{{ __('la_assign') }}</button>
                @endif
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.querySelectorAll('[data-assign]').forEach(function (button) {
        button.addEventListener('click', function () {
            const modal = document.getElementById('assign-modal');
            modal.querySelector('form').action = button.dataset.assign;
            const name = document.getElementById('assign-name');
            if (name) name.textContent = button.dataset.name;
            bootstrap.Modal.getOrCreateInstance(modal).show();
        });
    });
    // On a phone, the chosen tab may be out of sight
    const tab = document.querySelector('.la-tabs [aria-current]');
    if (tab) tab.parentElement.scrollLeft = tab.offsetLeft - tab.parentElement.offsetLeft - 18;
</script>
@endpush
