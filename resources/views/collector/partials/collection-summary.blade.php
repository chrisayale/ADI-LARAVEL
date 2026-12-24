{{-- What a client paid, still owes, and owes in penalties. Expects $summary and $currency. --}}
<div class="row g-2 text-center">
    @foreach([
        [__('amount_already_paid'), $summary['paid'], 'text-success'],
        [__('left_to_pay'), $summary['remaining'], 'text-primary'],
        [__('penalties_to_pay'), $summary['penalties'], $summary['penalties'] > 0 ? 'text-danger' : 'text-muted'],
        [__('total_to_collect'), $summary['total'], 'text-dark'],
    ] as [$label, $value, $class])
        <div class="col-6 col-lg-3">
            <div class="border rounded bg-white p-2 h-100">
                <small class="text-muted d-block">{{ $label }}</small>
                <strong class="{{ $class }}">{{ number_format($value, 2) }} {{ $currency }}</strong>
            </div>
        </div>
    @endforeach
</div>
