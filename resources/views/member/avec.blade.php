@extends('layouts.app')

@section('title', __('av_mine') . ' - ADI-digital')

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head"><div><h1>{{ __('av_mine') }}</h1><p>{{ __('av_mine_text') }}</p></div></div>
    @forelse ($places as $place)
        @php $cycle = $place->cycle; $shares = $place->shares(); $loan = $place->loans->whereNull('closed_on')->first(); $payout = $place->entries->firstWhere('type', 'payout'); @endphp
        <div class="sd-top"><h2>{{ $cycle->name }} · {{ __('av_cycle', ['number' => $cycle->number]) }}</h2><span @class(['sd-state', 'off' => ! $cycle->isOpen()])>{{ __("av_status_{$cycle->status}") }}</span></div>
        @include('admin.loans.partials.figures', ['figures' => $cycle->isOpen() ? [
            __('av_shares') => $shares,
            __('av_savings') => [$shares * $cycle->share_price, $cycle->currency, 'exact' => true],
            __('av_loan_left') => [$loan?->balance() ?? 0, $cycle->currency, 'exact' => true],
        ] : [
            __('av_shares') => -($payout->shares ?? 0),
            __('av_received') => [-($payout->amount ?? 0), $cycle->currency, 'exact' => true],
            __('av_share_worth') => [$cycle->share_value, $cycle->currency, 'exact' => true],
        ]])
        <section class="sd-box">
            @if ($loan)<p><strong @class(['la-warn' => $loan->due_on < today()])>{{ \Illuminate\Support\Str::ucfirst(__('av_owes', ['amount' => $cycle->money($loan->balance()), 'date' => $loan->due_on->format('d/m/Y')])) }}</strong></p>@endif
            @if ($cycle->isOpen() && $arrears = $place->socialArrears())<p class="la-warn">{{ trans_choice('av_arrears', $arrears, ['count' => $arrears]) }}</p>@endif
            <h2>{{ __('av_passbook') }}</h2>
            @if ($place->entries->isEmpty())<p class="sd-done">{{ __('av_no_operation') }}</p>
            @else
                <table class="la-table">
                    <thead><tr><th>{{ __('ad_date') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('av_shares') }}</th><th class="num">{{ __('ad_amount') }}</th></tr></thead>
                    <tbody>@foreach ($place->entries as $entry)<tr><td data-label="{{ __('ad_date') }}">{{ ($entry->meeting?->held_on ?? $cycle->closed_at)?->format('d/m/Y') }}</td><td data-label="{{ __('sv_operation') }}"><div>{{ __("av_type_{$entry->type}") }}@if ($entry->note)<span class="la-sub">{{ $entry->note }}</span>@endif</div></td><td data-label="{{ __('av_shares') }}" class="num">{{ $entry->shares ? sprintf('%+d', $entry->shares) : '-' }}</td><td data-label="{{ __('ad_amount') }}" class="num"><span class="money">{{ $cycle->money(abs($entry->amount)) }}</span></td></tr>@endforeach</tbody>
                </table>
            @endif
        </section>
    @empty
        <div class="sd-box">@include('admin.loans.partials.empty', ['action' => 'member.avec', 'icon' => 'fa-people-group', 'title' => __('av_mine_none'), 'text' => __('av_mine_none_text'), 'filtered' => false])</div>
    @endforelse
</div>
@endsection
