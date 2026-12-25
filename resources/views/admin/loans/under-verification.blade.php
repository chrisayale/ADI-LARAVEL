@extends('layouts.app')

@section('title', __('loan_applications_under_verification') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('loan_applications_under_verification') }}</h1>
            <p>{{ __('lo_verif_intro') }}</p>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('la_total') => $count,
        __('la_amount') => [$amount, 'CDF'],
        __('lo_oldest') => [$oldestDays, __('lo_days')],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.under-verification', 'selects' => ['treasurer_id' => [__('treasurer'), $treasurers->pluck('name', 'id'), $treasurerId]]])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.under-verification', 'icon' => 'fa-circle-check', 'title' => __('lo_verif_none'), 'text' => __('lo_verif_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('treasurer') }}</th><th>{{ __('lo_since') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr>
                            @include('admin.loans.partials.member')
                            <td data-label="{{ __('la_request') }}"><div>
                                <span class="la-nw">{{ $loan->application_number }}</span>
                                <span class="la-sub">{{ $loan->created_at->format('d/m/Y') }}@if ($loan->purpose) · <span title="{{ $loan->purpose }}">{{ \Illuminate\Support\Str::limit($loan->purpose, 40) }}</span>@endif</span>
                            </div></td>
                            <td data-label="{{ __('la_asked') }}" class="num"><span class="money">{{ $money($loan->amount_applied) }} CDF</span></td>
                            <td data-label="{{ __('treasurer') }}">{{ $loan->treasurer?->name ?? __('not_assigned') }}</td>
                            <td data-label="{{ __('lo_since') }}"><span class="la-nw">{{ $loan->assigned_at?->format('d/m/Y') ?? '-' }}</span></td>
                            <td><div class="la-acts">
                                <button type="button" class="sd-btn light" data-assign="{{ route('admin.loans.assign-treasurer', $loan) }}" data-name="{{ $loan->user?->name }}">{{ __('lo_reassign') }}</button>
                                <a class="sd-btn light" href="{{ route('admin.loans.show', $loan) }}" aria-label="{{ __('open') }} {{ $loan->application_number }}">{{ __('open') }}</a>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $loans])
        @endif
    </div>
</div>

@include('admin.loans.partials.assign-modal')
@endsection
