@extends('layouts.app')

@php $title = $zone->exists ? __('pn_edit', ['name' => $zone->name]) : __('zs_new'); $back = $zone->exists ? route('admin.zones.show', $zone) : route('admin.zones.index'); @endphp

@section('title', $title . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.form-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ $title }}</h1><p>{{ __('pn_new_text') }}</p></div>
        <a class="sd-btn light" href="{{ $back }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
    </div>
    @if ($errors->any())<p class="fm-alert" role="alert">{{ __('sr_fix_errors') }}</p>@endif

    <form class="fm" style="grid-template-columns: minmax(0, 760px)" method="POST" action="{{ $zone->exists ? route('admin.zones.update', $zone) : route('admin.zones.store') }}">
        @csrf
        @if ($zone->exists) @method('PUT') @endif
        <div>
            <section class="sd-box">
                <div class="fm-grid">
                    <x-field name="name" :label="__('zone_name')" :value="$zone->name" wide required maxlength="255" autocomplete="off" :autofocus="! $zone->exists" />
                    <x-field name="code" :label="__('zone_code')" :value="$zone->code" :help="__($zone->exists ? 'zs_code_edit' : 'zs_code_help')" :required="$zone->exists" maxlength="50" autocomplete="off" style="text-transform: uppercase" />
                    <x-field name="description" type="textarea" :label="__('zone_description')" :value="$zone->description" wide />
                    <div class="fm-wide">
                        <input type="hidden" name="is_active" value="0">
                        <label class="fm-option"><input type="checkbox" name="is_active" value="1" aria-describedby="active-help" @checked(old('is_active', $zone->is_active))>{{ __('zs_active') }}</label>
                        <p class="fm-help" id="active-help">{{ __('zs_active_help') }}</p>
                    </div>
                </div>
            </section>
            <div class="fm-send">
                <button class="sd-btn" type="submit">{{ __('pn_save') }}</button>
                <a class="sd-btn light" href="{{ $back }}">{{ __('cancel') }}</a>
            </div>
        </div>
    </form>
</div>
@endsection
