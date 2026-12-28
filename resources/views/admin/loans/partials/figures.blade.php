{{-- $figures: [label => number, or [amount, 'CDF']]; [amount, 'CDF', 'exact' => true] keeps the cents --}}
<dl class="sd-figures {{ count($figures) === 4 ? 'four' : 'three' }}">
    @foreach ($figures as $label => $value)
        <div><dt>{{ $label }}</dt><dd class="money">{{ is_array($value) && ($value['exact'] ?? false) ? format_amount($value[0]) : number_format(is_array($value) ? $value[0] : $value, 0, ',', ' ') }}@if (is_array($value))<small>{{ $value[1] }}</small>@endif</dd></div>
    @endforeach
    <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 8c320 24 780 26 1200-8v34H0z"/><path fill="#8ed60a" d="M0 18c320 18 780 18 1200-8v24H0z"/></svg>
</dl>
@if ($errors->any()) <p class="la-error" role="alert">{{ $errors->first() }}</p> @endif
