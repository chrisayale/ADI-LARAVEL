{{-- One field of a form, with its help and its error; needs partials.form-styles --}}
@props(['name', 'label', 'type' => 'text', 'value' => null, 'help' => null, 'wide' => false, 'options' => null, 'blank' => null])
@php
    $secret = $type === 'password';
    $value = $secret ? null : old($name, $value);
    $bad = $errors->has($name);
    $described = trim(($help ? "{$name}-help " : '') . ($bad ? "{$name}-error" : ''));
    $attributes = $attributes->merge(['id' => $name, 'name' => $name, 'class' => 'fm-input', 'aria-describedby' => $described ?: false, 'aria-invalid' => $bad ? 'true' : false]);
@endphp
<div @class(['fm-wide' => $wide])>
    <label for="{{ $name }}">{{ $label }}@if ($attributes->get('required')) <b aria-hidden="true">*</b>@endif</label>
    @if ($options !== null)
        <select {{ $attributes }}>
            @if ($blank)<option value="">{{ $blank }}</option>@endif
            @foreach ($options as $key => $text)<option value="{{ $key }}" @selected((string) $value === (string) $key)>{{ $text }}</option>@endforeach
        </select>
    @elseif ($type === 'textarea')<textarea {{ $attributes }} rows="2">{{ $value }}</textarea>
    @else<input type="{{ $type }}" {{ $attributes }} value="{{ $value }}">@endif
    @if ($help)<p class="fm-help" id="{{ $name }}-help">{{ $help }}</p>@endif
    @if ($bad)<p class="fm-error" id="{{ $name }}-error">{{ $errors->first($name) }}</p>@endif
</div>
