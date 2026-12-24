<footer class="bg-white border-top py-3 mt-4">
    <div class="container-fluid">
        <div class="d-flex flex-wrap justify-content-between gap-2 small text-muted">
            <span>&copy; {{ date('Y') }} ADI-digital</span>
            @unless (request()->secure())
                <span><i class="fas fa-exclamation-triangle text-warning me-1" aria-hidden="true"></i>{{ __('not_secure') }}</span>
            @endunless
        </div>
    </div>
</footer>
