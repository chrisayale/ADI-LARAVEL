@extends('layouts.app')

@section('title', __('av_share_out') . ' - ' . $cycle->name)

@include('admin.loans.partials.styles')
@include('partials.form-styles')
@include('partials.group-styles')

@section('content')
<div class="sd">
    <div class="sd-head"><div><h1>{{ __('av_share_out') }}</h1><p>{{ $cycle->name }} · {{ __('av_cycle', ['number' => $cycle->number]) }}</p></div><a class="sd-btn light" href="{{ route('avec.show', $cycle) }}">{{ __('av_back') }}</a></div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('av_fund_credit') => [$plan->cash, $cycle->currency, 'exact' => true],
        __('av_shares') => $plan->shares,
        __('av_to_members') => [$plan->paid, $cycle->currency, 'exact' => true],
        __('av_rest') => [$plan->rest, $cycle->currency, 'exact' => true],
    ]])
    @if ($openMeeting)<p class="gr-note">{{ __('av_e_close_meeting') }}</p>@endif
    @if ($cycle->ends_on > today())<p class="gr-note">{{ __('av_before_end', ['date' => $cycle->ends_on->format('d/m/Y')]) }}</p>@endif
    @if ($plan->rows->sum('lost') > 0)<p class="gr-note">{{ __('av_lost_note', ['amount' => $cycle->money($plan->rows->sum('lost'))]) }}</p>@endif

    <section class="sd-box">
        <h2>{{ __('av_value', ['value' => rtrim(rtrim(number_format($plan->value, 3, ',', ' '), '0'), ',') . ' ' . $cycle->currency]) }}</h2>
        <p class="fm-intro">{{ __('av_value_text', ['price' => $cycle->money($cycle->share_price)]) }}</p>
        <form class="fm gr-form" method="GET" action="{{ route('avec.closing', $cycle) }}">
            <label for="unit">{{ __('av_unit') }}</label>
            <div class="fm-with"><select class="fm-input" style="max-width: 240px" id="unit" name="unit">@foreach ($cycle->currency === 'USD' ? ['0.01', '1', '5'] : ['1', '50', '100', '500', '1000'] as $value)<option value="{{ $value }}" @selected($unit === (float) $value)>{{ $cycle->money($value) }}</option>@endforeach</select><button class="sd-btn light" type="submit">{{ __('av_recount') }}</button></div>
            @if ($cycle->social_contribution > 0)<label class="gr-check"><input type="checkbox" name="with_social" value="1" @checked($with_social)><span>{{ __('av_with_social') }}</span></label>@endif
        </form>
        <table class="la-table">
            <thead><tr><th>{{ __('ad_member') }}</th><th class="num">{{ __('av_shares') }}</th><th class="num">{{ __('av_debt') }}</th><th class="num">{{ __('av_cancelled') }}</th><th class="num">{{ __('av_receives') }}</th></tr></thead>
            <tbody>
                @foreach ($plan->rows as $row)
                    <tr>
                        <td data-label="{{ __('ad_member') }}"><strong>{{ $row->member->number }}. {{ $row->member->user->name }}</strong></td>
                        <td data-label="{{ __('av_shares') }}" class="num">{{ $row->shares }}</td>
                        <td data-label="{{ __('av_debt') }}" class="num">@if ($row->owed + $row->toSocial > 0)<span class="money">{{ $cycle->money($row->owed + $row->toSocial) }}</span>@else - @endif</td>
                        <td data-label="{{ __('av_cancelled') }}" class="num">{{ $row->cancelled ?: '-' }}</td>
                        <td data-label="{{ __('av_receives') }}" class="num"><strong class="money">{{ $cycle->money($row->total) }}</strong></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </section>

    <section class="sd-box">
        <h2>{{ __('av_confirm') }}</h2>
        <p class="fm-intro">{{ __('av_confirm_text', ['amount' => $cycle->money($cycle->balance('social'))]) }}</p>
        <form class="fm gr-form" method="POST" action="{{ route('avec.close', $cycle) }}">
            @csrf
            <input type="hidden" name="unit" value="{{ $unit }}">
            <input type="hidden" name="with_social" value="{{ $with_social ? 1 : 0 }}">
            <input type="hidden" name="expected" value="{{ $plan->paid }}">
            <fieldset><legend>{{ __('av_rest_where', ['amount' => $cycle->money($plan->rest)]) }}</legend><div class="fm-choice">@foreach (['social', 'credit'] as $where)<label class="fm-option"><input type="radio" name="rest" value="{{ $where }}" required @checked(old('rest', 'social') === $where)>{{ __("av_rest_{$where}") }}</label>@endforeach</div></fieldset>
            <label class="gr-check"><input type="checkbox" name="sure" value="1" required><span>{{ __('av_sure') }}</span></label>
            <button class="sd-btn" type="submit" @disabled($openMeeting)>{{ __('av_do_close') }}</button>
        </form>
    </section>
</div>
@endsection
@include('partials.send-once')
