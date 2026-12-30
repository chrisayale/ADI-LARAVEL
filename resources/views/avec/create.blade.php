@extends('layouts.app')

@section('title', __('av_new') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('partials.form-styles')
@include('partials.group-styles')

@php
    $start = $previous && $previous->closed_at ? $previous->closed_at->copy()->addDay() : today();
    // Field: [type, default, attributes]
    $sections = [
        'av_s_cycle' => [
            'name' => ['text', $previous?->name ?? auth()->user()->sacco?->name, ['maxlength' => 255]],
            'currency' => [['CDF' => 'CDF', 'USD' => 'USD'], $previous?->currency ?? 'CDF', []],
            'meeting_days' => [['7' => __('av_weekly'), '14' => __('av_biweekly')], (string) ($previous?->meeting_days ?? 7), []],
            'starts_on' => ['date', $start->format('Y-m-d'), []],
            'ends_on' => ['date', $start->copy()->addYearNoOverflow()->format('Y-m-d'), []],
        ],
        'av_s_saving' => [
            'share_price' => ['number', $previous?->share_price, ['min' => '0.01', 'step' => '0.01']],
            'max_shares' => ['number', $previous?->max_shares ?? 5, ['min' => 1, 'max' => 5]],
            'social_contribution' => ['number', $previous?->social_contribution ?? 0, ['min' => 0, 'step' => '0.01']],
        ],
        'av_s_credit' => [
            'loan_multiple' => ['number', $previous?->loan_multiple ?? 3, ['min' => 1, 'max' => 3]],
            'max_loan_months' => ['number', $previous?->max_loan_months ?? 3, ['min' => 1, 'max' => 3]],
            'first_loan_meeting' => ['number', $previous?->first_loan_meeting ?? 4, ['min' => 1, 'max' => 20]],
            'monthly_fee' => ['number', $previous?->monthly_fee ?? 0, ['min' => 0, 'max' => 20, 'step' => '0.01']],
            'late_fee' => ['number', $previous?->late_fee ?? 0, ['min' => 0, 'max' => 50, 'step' => '0.01']],
        ],
    ];
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ $previous ? __('av_next', ['name' => $previous->name]) : __('av_new') }}</h1><p>{{ __('av_new_intro') }}</p></div>
        <a class="sd-btn light" href="{{ route('avec.index') }}">{{ __('av_all') }}</a>
    </div>
    @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif
    @if ($previous)<p class="gr-note">{{ __('av_carried', ['credit' => $previous->money($previous->balance('credit')), 'social' => $previous->money($previous->balance('social'))]) }}</p>@endif

    <form class="fm gr-form" method="POST" action="{{ route('avec.store') }}">
        @csrf
        @if ($previous)<input type="hidden" name="previous" value="{{ $previous->id }}">@endif
        @foreach ($sections as $title => $fields)
            <section class="sd-box">
                <h2>{{ __($title) }}</h2>
                <p class="fm-intro">{{ __("{$title}_text") }}</p>
                <div class="gr-three">
                    @foreach ($fields as $name => [$type, $default, $attributes])
                        <div>
                            <label for="{{ $name }}">{{ __("av_{$name}") }} <b aria-hidden="true">*</b></label>
                            @if (is_array($type))
                                <select class="fm-input" id="{{ $name }}" name="{{ $name }}" required>@foreach ($type as $value => $text)<option value="{{ $value }}" @selected((string) old($name, $default) === (string) $value)>{{ $text }}</option>@endforeach</select>
                            @else
                                <input class="fm-input" type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $default) }}" required @foreach ($attributes as $key => $value) {{ $key }}="{{ $value }}" @endforeach @error($name) aria-invalid="true" @enderror>
                            @endif
                            @error($name)<p class="fm-error">{{ $message }}</p>@else @if (trans()->has("av_{$name}_help"))<p class="fm-help">{{ __("av_{$name}_help") }}</p>@endif @enderror
                        </div>
                    @endforeach
                </div>
            </section>
        @endforeach

        @include('partials.pick-members', ['text' => __('av_members_text')])

        <section class="sd-box">
            <h2>{{ __('av_s_rules') }}</h2>
            <p class="fm-intro">{{ __('av_s_rules_text') }}</p>
            <div class="gr-three">
                @foreach (\App\Models\AvecCycle::FINES as $fine)
                    <div><label for="fine_{{ $fine }}">{{ __("av_fine_{$fine}") }}</label><input class="fm-input" type="number" min="0" step="0.01" id="fine_{{ $fine }}" name="fines[{{ $fine }}]" value="{{ old("fines.{$fine}", $previous?->rules['fines'][$fine] ?? '') }}"></div>
                @endforeach
            </div>
            <div class="fm-grid" style="margin-top: 20px">
                @foreach (['social' => 'av_social_rules', 'loans' => 'av_loan_rules', 'other' => 'av_other_rules'] as $key => $label)
                    @php $field = \Illuminate\Support\Str::after($label, 'av_'); @endphp
                    <div @class(['fm-wide' => $key === 'other'])><label for="{{ $field }}">{{ __($label) }}</label><textarea class="fm-input" id="{{ $field }}" name="{{ $field }}" rows="3" maxlength="2000" placeholder="{{ __("{$label}_example") }}">{{ old($field, $previous?->rules[$key] ?? '') }}</textarea></div>
                @endforeach
            </div>
        </section>
        <div class="fm-send"><button class="sd-btn" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ __('av_open') }}</button><a class="sd-btn light" href="{{ route('avec.index') }}">{{ __('cancel') }}</a></div>
    </form>
</div>
@endsection
@include('partials.send-once')
