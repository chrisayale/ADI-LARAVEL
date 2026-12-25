@extends('layouts.app')

@section('title', __('verified_loan_applications_ready') . ' - ADI-digital')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
@endphp

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('verified_loan_applications_ready') }}</h1>
            <p>{{ __('lo_verified_intro') }}</p>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('lo_to_decide') => $count,
        __('la_amount') => [$amount, 'CDF'],
        __('lo_average') => [$count > 0 ? $amount / $count : 0, 'CDF'],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'admin.loans.verified'])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.loans.verified', 'icon' => 'fa-circle-check', 'title' => __('lo_verified_none'), 'text' => __('lo_verified_none_text')])
        @else
            <table class="la-table la-tight">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('lo_checked') }}</th><th>{{ __('lo_guarantees') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr>
                            @include('admin.loans.partials.member')
                            <td data-label="{{ __('la_request') }}"><div>
                                <span class="la-nw">{{ $loan->application_number }}</span>
                                <span class="la-sub">{{ $loan->created_at->format('d/m/Y') }}@if ($loan->purpose) · <span title="{{ $loan->purpose }}">{{ \Illuminate\Support\Str::limit($loan->purpose, 40) }}</span>@endif</span>
                            </div></td>
                            <td data-label="{{ __('la_asked') }}" class="num"><span class="money">{{ $money($loan->amount_applied) }} CDF</span></td>
                            <td data-label="{{ __('lo_checked') }}"><div>
                                {{ $loan->verifier?->name ?? $loan->treasurer?->name ?? '-' }}
                                <span class="la-sub la-nw">{{ $loan->verified_at?->format('d/m/Y') }}</span>
                                @if ($loan->verification_notes) <span class="la-sub" title="{{ $loan->verification_notes }}">{{ \Illuminate\Support\Str::limit($loan->verification_notes, 50) }}</span> @endif
                            </div></td>
                            <td data-label="{{ __('lo_guarantees') }}"><div>
                                <span class="la-nw">{{ __('lo_guarantors', ['ok' => $loan->guarantors->where('status', 'verified')->count(), 'total' => $loan->guarantors->count()]) }}</span>
                                <span class="la-sub la-nw"><a href="{{ route('admin.loans.show', $loan) }}#documents">{{ __('lo_documents', ['count' => $loan->documents->count()]) }}</a></span>
                            </div></td>
                            <td><div class="la-acts">
                                <button type="button" class="sd-btn" data-bs-toggle="modal" data-bs-target="#approveModal{{ $loan->id }}">{{ __('lo_approve') }}</button>
                                <button type="button" class="sd-btn light danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $loan->id }}">{{ __('lo_reject') }}</button>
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

@include('admin.loans.partials.decision-modals')
@endsection
