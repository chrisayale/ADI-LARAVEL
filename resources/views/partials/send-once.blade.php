@push('scripts')
<script>
    // Never record the same operation twice
    document.addEventListener('submit', ({ target, defaultPrevented }) => { if (! defaultPrevented) target.querySelectorAll('[type=submit]').forEach((button) => setTimeout(() => button.disabled = true)); });
    window.addEventListener('pageshow', () => document.querySelectorAll('form [type=submit]').forEach((button) => button.disabled = false));
</script>
@endpush
