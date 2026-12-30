{{-- $services: the ones proposed; $current: the ones already chosen --}}
@php $current = old('services', $current ?? []); @endphp
<section class="sd-box">
    <fieldset>
        <legend><h2>{{ __('fs_title') }} <b aria-hidden="true">*</b></h2></legend>
        <p class="fm-intro">{{ __('fs_intro') }}</p>
        <input type="hidden" name="services_shown" value="1">
        <div class="gr-services">
            @foreach ($services as $service)
                <label class="gr-service"><input type="checkbox" name="services[]" value="{{ $service }}" @checked(in_array($service, (array) $current, true))><span><strong>{{ __("fs_{$service}") }}</strong><span>{{ __("fs_{$service}_text") }}</span></span></label>
            @endforeach
        </div>
        @if ($errors->has('services') || $errors->has('services.*'))<p class="fm-error" role="alert">{{ $errors->first('services') ?: $errors->first('services.*') }}</p>@endif
    </fieldset>
</section>
