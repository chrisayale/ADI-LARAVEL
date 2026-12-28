{{-- Accepts or refuses one guarantor or document. $url, $field, $accepted, $current, $name --}}
<button type="button" class="sd-btn light tz-check" data-url="{{ $url }}" data-field="{{ $field }}" data-value="{{ $accepted }}" aria-label="{{ __('tz_accept') }} {{ $name }}" @disabled($current === $accepted)>{{ __('tz_accept') }}</button>
<button type="button" class="sd-btn light danger tz-check" data-url="{{ $url }}" data-field="{{ $field }}" data-value="rejected" aria-label="{{ __('tz_refuse') }} {{ $name }}" @disabled($current === 'rejected')>{{ __('tz_refuse') }}</button>
