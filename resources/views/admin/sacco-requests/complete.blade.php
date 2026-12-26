{{-- A request from WhatsApp only has a name, a number of members and a place: the rest is asked here --}}
@php
    $fields = [
        'name' => [__('sacco_name'), 'text', 255],
        'phone_number' => [__('official_mobile_money_number'), 'tel', 20],
        'email' => [__('official_email_optional'), 'email', 255],
        'province' => [__('province'), 'select', 100],
        'territory' => [__('territory_commune'), 'text', 100],
        'city_village' => [__('city_village_quarter'), 'text', 100],
        'address' => [__('detailed_address_optional'), 'text', 255],
        'applicant_name' => [__('sc_contact_name'), 'text', 255],
        'applicant_role' => [__('applicant_role'), 'text', 100],
        'applicant_phone' => [__('sc_contact_phone'), 'tel', 20],
        'applicant_email' => [__('email'), 'email', 255],
    ];
@endphp
<section class="sd-box">
    <h2>{{ __('rv_complete_title') }}</h2>
    <p class="fm-intro">{{ __('rv_complete_intro', ['phone' => $requestSacco->applicant_phone]) }}</p>
    <div class="fm-grid">
        @foreach ($fields as $name => [$label, $type, $max])
            @php
                $required = str_starts_with(\App\Models\RequestSacco::RULES[$name], 'required');
                $value = old($name, $requestSacco->$name);
            @endphp
            <div>
                <label for="{{ $name }}">{{ $label }}@if ($required) <b>*</b>@endif</label>
                @if ($type === 'select')
                    <select class="fm-input" id="{{ $name }}" name="{{ $name }}" required @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                        <option value="">{{ __('sr_choose') }}</option>
                        @foreach (config('provinces') as $province)<option @selected($value === $province)>{{ $province }}</option>@endforeach
                    </select>
                @else
                    <input class="fm-input" type="{{ $type }}" id="{{ $name }}" name="{{ $name }}" value="{{ $value }}" maxlength="{{ $max }}" @required($required) @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>
                @endif
                @error($name)<p class="fm-error" id="{{ $name }}-error">{{ $message }}</p>@enderror
            </div>
        @endforeach
    </div>
</section>
