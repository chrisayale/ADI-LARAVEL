@extends('layouts.app')

@section('title', __('all_loan_applications') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    // Keeps the search while the tab changes
    $keep = array_filter(['search' => $search, 'date_range' => $period]);
@endphp

@include('admin.loans.partials.styles')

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
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.applications', 'hidden' => $status !== 'all' ? ['status' => $status] : []])

        {{-- Empty steps are hidden, except the one being looked at --}}
        @include('admin.loans.partials.tabs', [
            'action' => 'admin.loans.applications', 'param' => 'status', 'current' => $status,
            'tabs' => ['all' => [__('la_all'), $counts->sum()]] + collect($statuses)->filter(fn ($name) => ! empty($counts[$name]) || $status === $name)
                ->mapWithKeys(fn ($name) => [$name => [translate_status($name), $counts[$name] ?? 0]])->all(),
        ])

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
                            } }}">{{ $loan->status === 'pending' && $loan->incomplete ? __('lr_incomplete') : translate_status($loan->status) }}</span></td>
                            <td data-label="{{ __('treasurer') }}">{{ $loan->treasurer?->name ?? __('not_assigned') }}</td>
                            <td><div class="la-acts">
                                @if ($loan->status === 'pending' && $loan->incomplete)
                                    <a class="sd-btn" href="{{ route('admin.loans.complete', $loan) }}">{{ __('lr_complete') }}</a>
                                @elseif ($loan->status === 'pending')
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
            @include('admin.loans.partials.pages', ['list' => $applications])
        @endif
    </div>
</div>

@include('admin.loans.partials.assign-modal')
@endsection
