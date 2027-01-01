{{-- The repayment booklet of $loan, and how the member repays it ($score, null when nothing fell due) --}}
@php $booklet = $loan->booklet; @endphp
@if ($booklet || in_array($loan->status, \App\Models\LoanBooklet::LOANS, true))
    <section class="sd-box dt-side" id="booklet">
        <h2>{{ __('bkt_title') }}</h2>
        @if ($booklet)
            <p>{{ $booklet->printed_at ? __('bkt_printed_on', ['date' => $booklet->printed_at->format('d/m/Y')]) : __('bkt_to_print') }}</p>
            <div class="sd-actions" style="margin-top: 14px">@include('admin.cards.booklet-links')</div>
            <p class="fm-help">{{ __('bkt_how') }}</p>
        @else
            <p>{{ __('bkt_not_paid') }}</p>
            <div class="sd-actions" style="margin-top: 14px"><a class="sd-btn" href="{{ route('admin.cards.create', ['user_id' => $loan->user_id, 'loan' => $loan->id]) }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('bkt_pay') }}</a></div>
        @endif
    </section>
@endif
@if ($score)
    <section class="sd-box dt-side">
        <h2>{{ __('bkt_score') }}</h2>
        <p style="margin: 0 0 12px"><strong style="font: 800 2rem Montserrat, sans-serif">{{ $score['grade'] }}</strong> · {{ $score['score'] }} / 100 · {{ __("bkt_grade_{$score['grade']}") }}</p>
        @include('partials.details', ['facts' => [
            __('bkt_on_time') => __('bkt_of', ['count' => $score['on_time'], 'total' => $score['due']]),
            __('bkt_longest') => $score['longest'] ? trans_choice('bkt_days', $score['longest'], ['count' => $score['longest']]) : __('bkt_never'),
            __('rp_penalty') => format_amount($score['penalties']) . ' CDF',
        ]])
        <p class="fm-help">{{ __($score['final'] ? 'bkt_score_final' : 'bkt_score_now') }}</p>
    </section>
@endif
