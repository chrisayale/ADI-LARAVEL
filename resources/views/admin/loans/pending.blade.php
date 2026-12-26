@extends('layouts.app')

@section('title', __('pending_loan_applications') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('pending_loan_applications') }}</h1>
            <p>{{ __('lo_pending_intro') }}</p>
        </div>
        <a class="sd-btn" href="{{ route('admin.loans.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('new_loan_application') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('la_total') => $count,
        __('la_amount') => [$amount, 'CDF'],
        __('lo_oldest') => [$oldestDays, __('lo_days')],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.pending'])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.pending', 'icon' => 'fa-circle-check', 'title' => __('lo_pending_none'), 'text' => __('lo_pending_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('lo_waiting') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr>
                            @include('admin.loans.partials.member')
                            <td data-label="{{ __('la_request') }}"><div>
                                <span class="la-nw">{{ $loan->application_number }}</span>
                                <span class="la-sub">{{ $loan->created_at->format('d/m/Y') }}@if ($loan->incomplete) · <b>{{ __('lr_incomplete') }}</b>@endif @if ($loan->purpose) · <span title="{{ $loan->purpose }}">{{ \Illuminate\Support\Str::limit($loan->purpose, 40) }}</span>@endif</span>
                            </div></td>
                            <td data-label="{{ __('la_asked') }}" class="num"><span class="money">{{ $money($loan->amount_applied) }} CDF</span></td>
                            <td data-label="{{ __('lo_waiting') }}"><span class="la-nw">{{ (int) $loan->created_at->copy()->startOfDay()->diffInDays(today()) ?: '< 1' }} {{ __('lo_days') }}</span></td>
                            <td><div class="la-acts">
                                @if ($loan->incomplete)
                                    <a class="sd-btn" href="{{ route('admin.loans.complete', $loan) }}">{{ __('lr_complete') }}</a>
                                @else
                                    <button type="button" class="sd-btn" data-assign="{{ route('admin.loans.assign-treasurer', $loan) }}" data-name="{{ $loan->user?->name }}">{{ __('la_assign') }}</button>
                                @endif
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
