@extends('layouts.app')

@section('title', __('mk_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@include('partials.form-styles')

@php
    $money = fn ($amount) => format_amount($amount) . ' CDF';
    $date = fn ($day) => $day->format('d/m/Y');
@endphp

@push('styles')
<style>
    .mk-set { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 20px; align-items: start; }
    .mk-set + .fm-send { margin: 22px 0 0; }
    .mk-form { display: block; }
    @media (max-width: 900px) { .mk-set { grid-template-columns: minmax(0, 1fr); } }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('mk_title') }}</h1><p>{{ $settings['price'] ? __('mk_intro', ['price' => $money($settings['price']), 'months' => trans_choice('mk_months_count', $settings['months'], ['count' => $settings['months']])]) : __('mk_intro_no_price') }}</p></div>
        <div class="sd-actions">
            @if ($settings['price'])<a class="sd-btn" href="{{ route('admin.cards.create') }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('mk_pay') }}</a>@endif
            <a class="sd-btn light" href="#settings"><i class="fas fa-sliders" aria-hidden="true"></i>{{ __('mk_settings') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('mk_fig_none') => $totals['none'] + $totals['expired'],
        __('mk_fig_print') => $totals['to_print'],
        __('mk_fig_valid') => $totals['valid'] + $totals['soon'],
        __('mk_fig_month') => [$month, 'CDF'],
    ]])

    <div class="sd-box" id="list" style="scroll-margin-top: 110px">
        @include('admin.loans.partials.filter', ['action' => 'admin.cards.index', 'hint' => __('ms_hint'), 'anchor' => '#list', 'hidden' => $state === 'all' ? [] : ['status' => $state],
            'selects' => ['zone' => [__('zone'), $zones, $zone]]])
        @include('admin.loans.partials.tabs', ['action' => 'admin.cards.index', 'param' => 'status', 'current' => $state, 'anchor' => '#list', 'keep' => array_filter(['search' => $search, 'zone' => $zone]),
            'tabs' => ['all' => [__('mk_all'), $counts['all']]] + collect($states)->mapWithKeys(fn ($name) => [$name => [__("mk_state_{$name}"), $counts[$name]]])->all()])
        @if ($members->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.cards.index', 'icon' => 'fa-id-card', 'title' => __('mk_none'), 'text' => __('mk_none_text')])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('mk_card') }}</th><th>{{ __('mk_validity') }}</th><th class="num">{{ __('mk_price_paid') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($members as $member)
                        @php $card = $member->card; $reason = \App\Models\MemberCard::nextReason($card); @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('admin.cards.create', ['user_id' => $member->id]) }}">{{ $member->name }}</a><span class="la-sub">{{ collect([$member->membership_number, $member->zone?->name])->filter()->implode(' · ') }}</span></div></td>
                            <td data-label="{{ __('mk_card') }}"><div>@include('admin.cards.state')@if ($card?->printed_at)<span class="la-sub">{{ __('mk_printed_on', ['date' => $date($card->printed_at)]) }}</span>@endif</div></td>
                            <td data-label="{{ __('mk_validity') }}">@if ($card)<div class="la-nw">{{ $date($card->expires_at) }}<span class="la-sub">{{ __('mk_since', ['date' => $date($card->valid_from)]) }}</span></div>@else - @endif</td>
                            <td data-label="{{ __('mk_price_paid') }}" class="num">@if ($card)<div><strong class="money">{{ $money($card->price) }}</strong><span class="la-sub"><a href="{{ route('admin.payments.receipt', $card->payment_transaction_id) }}">{{ __('receipt') }}</a></span></div>@else - @endif</td>
                            <td><div class="la-acts">
                                @if (in_array($reason, ['new', 'renewal'], true))<a class="sd-btn light" href="{{ route('admin.cards.create', ['user_id' => $member->id]) }}" aria-label="{{ __($reason === 'new' ? 'mk_pay' : 'mk_renew') }} {{ $member->name }}">{{ __($reason === 'new' ? 'mk_pay' : 'mk_renew') }}</a>
                                @elseif ($reason === null)<a class="sd-btn" href="{{ route('admin.users.pvc-card', $member) }}" aria-label="{{ __('mk_print') }} {{ $member->name }}"><i class="fas fa-print" aria-hidden="true"></i>{{ __('mk_print') }}</a>
                                @else<a class="sd-btn light" href="{{ route('admin.users.pvc-card', $member) }}" aria-label="{{ __('mk_see') }} {{ $member->name }}">{{ __('mk_see') }}</a>@endif
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $members])
        @endif
    </div>

    <section class="sd-box" id="settings" style="scroll-margin-top: 110px">
        <h2>{{ __('mk_settings') }}</h2>
        <p class="fm-intro">{{ __('mk_settings_text') }}</p>
        <form class="fm mk-form" method="POST" action="{{ route('admin.cards.settings') }}">
            @csrf
            @method('PUT')
            <div class="mk-set">
                @foreach (['price' => [1, 10000000, '0.01'], 'months' => [1, 120, 1], 'warn' => [1, 180, 1]] as $name => [$min, $max, $step])
                    <div>
                        <label for="card_{{ $name }}">{{ __("mk_{$name}") }}</label>
                        <input class="fm-input" type="number" id="card_{{ $name }}" name="card_{{ $name }}" min="{{ $min }}" max="{{ $max }}" step="{{ $step }}" inputmode="decimal" required value="{{ old("card_{$name}", $settings[$name]) }}" @error("card_{$name}") aria-invalid="true" @enderror>
                        @error("card_{$name}")<p class="fm-error">{{ $message }}</p>@else<p class="fm-help">{{ __("mk_{$name}_help") }}</p>@enderror
                    </div>
                @endforeach
                <div>
                    <label for="booklet_price">{{ __('bkt_price') }}</label>
                    <input class="fm-input" type="number" id="booklet_price" name="booklet_price" min="1" max="10000000" step="0.01" inputmode="decimal" required value="{{ old('booklet_price', auth()->user()->sacco->bookletPrice()) }}" @error('booklet_price') aria-invalid="true" @enderror>
                    @error('booklet_price')<p class="fm-error">{{ $message }}</p>@else<p class="fm-help">{{ __('bkt_price_help') }}</p>@enderror
                </div>
            </div>
            <div class="fm-send"><button type="submit" class="sd-btn"><i class="fas fa-check" aria-hidden="true"></i>{{ __('mk_save') }}</button></div>
        </form>
        @if ($income > 0)<p class="fm-help">{{ __('mk_income', ['amount' => $money($income)]) }}</p>@endif
    </section>
</div>
@endsection
