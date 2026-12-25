{{-- $facts: label => value, or label => [value, link] --}}
<dl class="dt">
    @foreach ($facts as $label => $fact)
        @php [$value, $link] = is_array($fact) ? $fact : [$fact, null]; @endphp
        <dt>{{ $label }}</dt>
        <dd>
            @if (blank($value))<span class="none">{{ __('rq_not_given') }}</span>
            @elseif ($link)<a href="{{ $link }}">{{ $value }}</a>
            @else{{ $value }}@endif
        </dd>
    @endforeach
</dl>
