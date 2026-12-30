@extends('layouts.app')

@section('title', __('tn_new') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('partials.form-styles')
@include('partials.group-styles')

@php
    $fields = [
        'name' => ['text', auth()->user()->sacco?->name, ['maxlength' => 255]],
        'amount' => ['number', '', ['min' => '0.01', 'step' => '0.01', 'inputmode' => 'decimal']],
        'currency' => [['CDF' => 'CDF', 'USD' => 'USD'], 'CDF', []],
        'frequency' => [collect(\App\Models\Tontine::FREQUENCIES)->mapWithKeys(fn ($value) => [$value => __("tn_{$value}")])->all(), 'monthly', []],
        'starts_on' => ['date', today()->format('Y-m-d'), []],
        'receiver_pays' => [['1' => __('tn_receiver_pays_yes'), '0' => __('tn_receiver_pays_no')], '1', []],
        'needs_project' => [['0' => __('tn_needs_project_no'), '1' => __('tn_needs_project_yes')], '0', []],
        'late_fine' => ['number', 0, ['min' => 0, 'step' => '0.01', 'inputmode' => 'decimal']],
    ];
@endphp

@section('content')
<div class="sd">
    <div class="sd-head"><div><h1>{{ __('tn_new') }}</h1><p>{{ __('tn_new_intro') }}</p></div><a class="sd-btn light" href="{{ route('tontines.index') }}">{{ __('tn_all') }}</a></div>
    @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif
    <form class="fm gr-form" method="POST" action="{{ route('tontines.store') }}">
        @csrf
        <section class="sd-box">
            <h2>{{ __('av_s_rules') }}</h2>
            <div class="gr-three" style="margin-top: 20px">
                @foreach ($fields as $name => [$type, $default, $attributes])
                    <div>
                        <label for="{{ $name }}">{{ __("tn_{$name}") }} <b aria-hidden="true">*</b></label>
                        @if (is_array($type))<select class="fm-input" id="{{ $name }}" name="{{ $name }}" required>@foreach ($type as $value => $text)<option value="{{ $value }}" @selected((string) old($name, $default) === (string) $value)>{{ $text }}</option>@endforeach</select>
                        @else<input class="fm-input" type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $default) }}" required @foreach ($attributes as $key => $value) {{ $key }}="{{ $value }}" @endforeach @error($name) aria-invalid="true" @enderror>@endif
                        @error($name)<p class="fm-error">{{ $message }}</p>@enderror
                    </div>
                @endforeach
            </div>
        </section>
        @include('partials.pick-members', ['text' => __('tn_members_text'), 'hands' => []])
        <div class="fm-send"><button class="sd-btn" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ __('tn_create') }}</button><a class="sd-btn light" href="{{ route('tontines.index') }}">{{ __('cancel') }}</a></div>
    </form>
</div>
@endsection
@include('partials.send-once')
