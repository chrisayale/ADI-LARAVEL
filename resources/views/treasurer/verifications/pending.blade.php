@extends('layouts.app')

@section('title', __('tz_check_title') . ' - ADI-digital')

@include('collector.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('tz_check_title') }}</h1><p>{{ __('tz_check_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('treasurer.verifications.verified') }}">{{ __('tz_checked_title') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('la_total') => $count,
        __('la_amount') => [$amount, 'CDF'],
        __('lo_oldest') => [$oldest, __('lo_days')],
    ]])

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'treasurer.verifications.pending', 'filtered' => $search !== ''])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'treasurer.verifications.pending', 'icon' => 'fa-circle-check', 'title' => __('tz_check_none'), 'text' => __('tz_check_none_text'), 'filtered' => $search !== ''])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('tz_to_see') }}</th><th>{{ __('lo_since') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        @php $since = $loan->assigned_at ?? $loan->created_at; $days = (int) round($since->copy()->startOfDay()->diffInDays(today())); @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('treasurer.verifications.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $loan->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('la_request') }}"><div><span class="la-nw">{{ $loan->application_number }}</span><span class="la-sub">{{ $loan->created_at->format('d/m/Y') }}@if ($loan->purpose) · <span title="{{ $loan->purpose }}">{{ \Illuminate\Support\Str::limit($loan->purpose, 40) }}</span>@endif</span></div></td>
                            <td data-label="{{ __('la_asked') }}" class="num"><strong class="money">{{ format_amount($loan->amount_applied) }} CDF</strong></td>
                            <td data-label="{{ __('tz_to_see') }}"><div><span class="la-nw">{{ trans_choice('tz_guarantors', $loan->guarantors->count(), ['count' => $loan->guarantors->count()]) }}</span><span class="la-sub">{{ trans_choice('tz_documents', $loan->documents->count(), ['count' => $loan->documents->count()]) }}@if ($loan->has_collateral) · {{ __('tz_collateral') }}@endif</span></div></td>
                            <td data-label="{{ __('lo_since') }}"><div class="la-nw">{{ $since->format('d/m/Y') }}<span class="la-sub">{{ trans_choice('tz_days', $days, ['count' => $days]) }}</span></div></td>
                            <td><div class="la-acts"><a class="sd-btn" href="{{ route('treasurer.verifications.show', $loan) }}" aria-label="{{ __('tz_check') }} {{ $loan->application_number }}">{{ __('tz_check') }}</a></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $loans])
        @endif
    </div>
</div>
@endsection
