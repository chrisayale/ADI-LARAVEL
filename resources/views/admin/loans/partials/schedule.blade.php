{{-- Every installment of $loan, with today's penalties; $sums: LoanApplication::collectionSummary() --}}
@once
@push('styles')
<style>
    .ls-muted { color: var(--muted); }
    .ls-bar { height: 10px; border-radius: 5px; background: linear-gradient(#3f9a0c, #3f9a0c) no-repeat left / var(--part) 100% #e6ece8; }
    .ls-rows.long { max-height: 640px; overflow-y: auto; }
    .ls-rows.long:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .ls-rows.long thead th { position: sticky; top: 0; background: #fff; box-shadow: inset 0 -1px var(--line); }
    .ls-rows.long tfoot > tr > * { position: sticky; bottom: 0; background: #fff; }
    .ls-rows .num { padding-right: 18px; }
    .ls-rows tfoot td { white-space: nowrap; }
    .ls-rows .num .la-sub { white-space: normal; }
    .ls-rows .la-sub span { white-space: nowrap; }
    .ls-n { white-space: nowrap; }
    .ls-n span { display: none; }
    .sd tfoot th, .sd tfoot td { border-top: 2px solid #17231c; color: #17231c; font-weight: 700; font-size: 1rem; }
    .ls-late td { background: #fdf6f5; }
    @media (max-width: 640px) {
        .ls-rows .num { padding-right: 0; }
        .ls-n { font-weight: 700; }
        .ls-n span { display: inline; }
        .ls-rows.long tfoot > tr > * { position: static; }
        .sd tfoot .ls-total { display: block; border: 0; } .sd tfoot .ls-blank { display: none; }
        .sd tfoot td { border: 0; }
        .ls-late { padding-inline: 10px !important; background: #fdf6f5; }
    }
</style>
@endpush
@endonce
@php
    $rows = $loan->repayments;
    $all = $sums['paid'] + $sums['remaining'];
    $part = $all > 0 ? (int) floor($sums['paid'] / $all * 100) : 0;
    $charged = $rows->sum('penalty_amount');
@endphp
<section class="sd-box" id="{{ $anchor ?? 'schedule' }}">
    <div class="sd-top"><h2>{{ $title ?? __('ls_schedule') }}</h2><span class="ls-muted">{{ __('ls_paid_of', ['paid' => $rows->where('status', 'paid')->count(), 'total' => $rows->count()]) }}</span></div>
    <div class="ls-bar" style="--part: {{ $part }}%" role="img" aria-label="{{ __('ls_repaid_part', ['part' => $part]) }}"></div>
    <p class="ls-muted" style="margin: 6px 0 14px">{{ __('ls_repaid_part', ['part' => $part]) }}</p>
    <div @class(['ls-rows', 'long' => $rows->count() > 12]) @if ($rows->count() > 12) tabindex="0" role="region" aria-label="{{ __('ls_schedule') }}" @endif>
        <table class="la-table">
            <thead><tr><th>N°</th><th>{{ __('ph_when') }}</th><th class="num">{{ __('ls_to_pay') }}</th><th class="num">{{ __('paid') }}</th>@if ($charged > 0)<th class="num">{{ __('penalty') }}</th>@endif<th class="num">{{ __('la_left') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
            <tbody>
                @foreach ($rows as $row)
                    @php $late = $row->is_overdue; @endphp
                    <tr @class(['ls-late' => $late]) @if ($row->status !== 'paid') data-unpaid @endif>
                        <td data-label="N°" class="ls-n"><span>{{ __('ls_every') }} </span>{{ $row->installment_number }}</td>
                        <td data-label="{{ __('ph_when') }}"><span class="la-nw">{{ $row->due_date->format('d/m/Y') }}</span></td>
                        <td data-label="{{ __('ls_to_pay') }}" class="num"><div><span class="money">{{ format_amount($row->effective_amount_due) }}</span>@if ($row->principal_due > 0)<span class="la-sub"><span>{{ __('ls_principal') }} {{ format_amount($row->principal_due) }}</span> · <span>{{ __('ls_interest') }} {{ format_amount($row->interest_due) }}</span></span>@endif</div></td>
                        <td data-label="{{ __('paid') }}" class="num"><span class="money">{{ format_amount($row->amount_paid) }}</span></td>
                        @if ($charged > 0)<td data-label="{{ __('penalty') }}" class="num"><span @class(['money', 'la-warn' => $row->penalty_amount > 0])>{{ format_amount($row->penalty_amount) }}</span></td>@endif
                        <td data-label="{{ __('la_left') }}" class="num"><span class="money">{{ format_amount($row->status === 'paid' ? 0 : $row->principal_balance) }}</span></td>
                        <td data-label="{{ __('sd_status') }}"><div><span @class(['sd-state', 'off' => $late, 'pending' => ! $late && $row->status !== 'paid'])>{{ $late ? __('overdue') : __($row->status) }}</span>@if ($row->paid_date)<span class="la-sub la-nw">{{ $row->paid_date->format('d/m/Y') }}</span>@endif</div></td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot><tr><th colspan="2" class="ls-total">{{ __('ls_total') }} (CDF)</th><td data-label="{{ __('ls_to_pay') }}" class="num">{{ format_amount($rows->sum('effective_amount_due')) }}</td><td data-label="{{ __('paid') }}" class="num">{{ format_amount($sums['paid']) }}</td>@if ($charged > 0)<td data-label="{{ __('penalty') }}" class="num">{{ format_amount($charged) }}</td>@endif<td data-label="{{ __('la_left') }}" class="num">{{ format_amount($sums['remaining']) }}</td><td class="ls-blank"></td></tr></tfoot>
        </table>
    </div>
</section>

@once
@push('scripts')
<script>
    // A long list opens on the first installment to pay, with the one before it
    document.querySelectorAll('.ls-rows.long').forEach(function (box) {
        const row = box.querySelector('[data-unpaid]');
        if (row && row.previousElementSibling) box.scrollTop = row.previousElementSibling.getBoundingClientRect().top - box.getBoundingClientRect().top - box.querySelector('thead').offsetHeight;
    });
</script>
@endpush
@endonce
