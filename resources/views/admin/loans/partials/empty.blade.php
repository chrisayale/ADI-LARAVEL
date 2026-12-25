<div class="la-empty">
    <i class="fas {{ $icon ?? 'fa-file-lines' }}" aria-hidden="true"></i>
    @if ($filtered)
        <strong>{{ __('la_none_match') }}</strong>
        <p>{{ __('la_none_match_text') }}</p>
        <a class="sd-btn light" href="{{ route($action) }}">{{ __('la_see_whole') }}</a>
    @else
        <strong>{{ $title }}</strong>
        <p>{{ $text }}</p>
    @endif
</div>
