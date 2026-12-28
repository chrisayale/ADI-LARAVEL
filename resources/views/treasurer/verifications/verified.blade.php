@extends('layouts.app')

@section('title', __('tz_checked_title') . ' - ADI-digital')

@include('collector.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('tz_checked_title') }}</h1><p>{{ __('tz_checked_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('treasurer.verifications.pending') }}">{{ __('tz_check_title') }}</a>
    </div>

    <div class="sd-box">
        @include('admin.loans.partials.filter', ['action' => 'treasurer.verifications.verified', 'filtered' => $search !== '', 'hidden' => $step !== 'all' ? ['step' => $step] : []])
        @include('admin.loans.partials.tabs', ['action' => 'treasurer.verifications.verified', 'param' => 'step', 'current' => $step, 'keep' => array_filter(['search' => $search]),
            'tabs' => collect(['all' => 'la_all', 'verified' => 'tz_step_verified', 'granted' => 'tz_step_granted', 'rejected' => 'tz_step_rejected'])->map(fn ($label, $name) => [__($label), $counts[$name]])->all()])
        @if ($loans->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'treasurer.verifications.verified', 'icon' => 'fa-clipboard-check', 'title' => __('tz_checked_none'), 'text' => __('tz_checked_none_text'), 'filtered' => $search !== '' || $step !== 'all'])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('la_request') }}</th><th class="num">{{ __('la_asked') }}</th><th>{{ __('tz_checked_on') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($loans as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('treasurer.verifications.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $loan->user?->membership_number }}</span></div></td>
                            <td data-label="{{ __('la_request') }}"><div><span class="la-nw">{{ $loan->application_number }}</span><span class="la-sub">{{ $loan->created_at->format('d/m/Y') }}</span></div></td>
                            <td data-label="{{ __('la_asked') }}" class="num"><div><strong class="money">{{ format_amount($loan->amount_applied) }} CDF</strong>@if ($loan->amount_approved > 0)<span class="la-sub">{{ __('la_granted', ['amount' => format_amount($loan->amount_approved)]) }}</span>@endif</div></td>
                            <td data-label="{{ __('tz_checked_on') }}"><div>{{ $loan->verified_at->format('d/m/Y') }}@if ($loan->verification_notes)<span class="la-sub" title="{{ $loan->verification_notes }}">{{ \Illuminate\Support\Str::limit($loan->verification_notes, 50) }}</span>@endif</div></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $loan->status === 'verified', 'off' => in_array($loan->status, ['rejected', 'defaulted'])])>{{ translate_status($loan->status) }}</span></td>
                            <td><div class="la-acts"><a class="sd-btn light" href="{{ route('treasurer.verifications.show', $loan) }}" aria-label="{{ __('open') }} {{ $loan->application_number }}">{{ __('open') }}</a></div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $loans])
        @endif
    </div>
</div>
@endsection
