{{-- $tabs: [value => [text, count]]; $current; $action; $param; $keep --}}
<nav class="la-tabs" aria-label="{{ $tabsLabel ?? __('sd_status') }}">
    @foreach ($tabs as $value => [$text, $count])
        <a href="{{ route($action, ($value === 'all' ? [] : [$param => $value]) + $keep) . ($anchor ?? '') }}" @if ($current === $value) aria-current="page" @endif>{{ $text }} <b>{{ $count }}</b></a>
    @endforeach
</nav>

@push('scripts')
<script>
    // On a phone, the chosen tab may be out of sight
    (function () {
        const tab = document.querySelector('.la-tabs [aria-current]');
        if (tab) tab.parentElement.scrollLeft = tab.offsetLeft - tab.parentElement.offsetLeft - 18;
    })();
</script>
@endpush
