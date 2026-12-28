@extends('layouts.app')

@section('title', __('rt_loans') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@php $money = fn ($amount) => number_format($amount, 0, ',', ' '); @endphp

@section('content')
<div class="sd rp">
    @include('admin.reports.partials.head', ['current' => 'admin.reports.loans', 'title' => __('rt_loans'), 'intro' => __('rt_loans_intro') . ' ' . __('rt_period', ['from' => $dateFrom->format('d/m/Y'), 'to' => $dateTo->format('d/m/Y')]) . '.',
        'query' => ['date_from' => $dateFrom->toDateString(), 'date_to' => $dateTo->toDateString(), 'status' => $status]])
    @include('admin.reports.partials.period', ['action' => 'admin.reports.loans', 'name' => 'status', 'label' => __('sd_status'), 'blank' => __('rt_all_statuses'), 'value' => $status,
        'choices' => collect($statuses)->mapWithKeys(fn ($name) => [$name => translate_status($name)])])

    @include('admin.loans.partials.figures', ['figures' => [
        __('rt_asked') => [$summary['asked'], 'CDF'],
        __('rt_granted') => [$summary['granted'], 'CDF'],
        __('rt_repaid') => [$summary['repaid'], 'CDF'],
        __('rt_left') => [$summary['left'], 'CDF'],
    ], 'errors' => new \Illuminate\Support\ViewErrorBag])

    <div class="sd-two">
        <section class="sd-box">
            <h2>{{ __('rt_loans_trend') }}</h2>
            @if ($chart->isEmpty())<p class="sd-done">{{ __('rt_nothing') }}</p>
            @else @include('admin.reports.partials.chart', ['id' => 'loans-chart', 'title' => __('rt_loans_trend'), 'labels' => $chart->pluck('label'), 'series' => [[__('rt_asked'), $chart->pluck('asked')], [__('rt_granted'), $chart->pluck('granted')]]])
            @endif
        </section>
        <section class="sd-box">
            <h2>{{ __('rt_by_status') }}</h2>
            @if ($statusCounts->isEmpty())<p class="sd-done">{{ __('rt_nothing') }}</p>
            @else
                <ul class="sd-bars">
                    @foreach ($statusCounts as $name => $count)<li><a href="{{ route('admin.reports.loans', ['date_from' => $dateFrom->toDateString(), 'date_to' => $dateTo->toDateString(), 'status' => $name]) }}"><span>{{ translate_status($name) }}</span><b>{{ $count }}</b><i style="--part: {{ round($count / $loans->count() * 100) }}%" aria-hidden="true"></i></a></li>@endforeach
                </ul>
            @endif
        </section>
    </div>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('rt_detail') }}</h2><span class="la-sub">{{ trans_choice('rt_rows', $loans->count(), ['count' => $loans->count()]) }}@if ($summary['late']) · <span class="la-warn">{{ trans_choice('cl_late', $summary['late'], ['count' => $summary['late']]) }}</span>@endif</span></div>
        @if ($loans->isEmpty())<p class="sd-done">{{ __('rt_nothing') }}</p>
        @else
            @if ($loans->count() > $shown)<p class="ul-count">{{ __('rt_more', ['shown' => $shown]) }}</p>@endif
            <table class="la-table rp-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('ph_when') }}</th><th class="num">{{ __('rt_asked') }}</th><th class="num">{{ __('rt_granted') }}</th><th class="num">{{ __('rt_repaid') }}</th><th class="num">{{ __('rt_left') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($loans->take($shown) as $loan)
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('admin.loans.show', $loan) }}">{{ $loan->user?->name ?? __('ad_deleted') }}</a><span class="la-sub">{{ $loan->application_number }}</span></div></td>
                            <td data-label="{{ __('ph_when') }}">{{ $loan->created_at->format('d/m/Y') }}</td>
                            <td data-label="{{ __('rt_asked') }}" class="num"><span class="money">{{ $money($loan->amount_applied) }} CDF</span></td>
                            <td data-label="{{ __('rt_granted') }}" class="num">@if ((float) $loan->amount_approved)<span class="money">{{ $money($loan->amount_approved) }} CDF</span>@else - @endif</td>
                            <td data-label="{{ __('rt_repaid') }}" class="num"><span class="money">{{ $money($loan->repaid ?? 0) }} CDF</span></td>
                            <td data-label="{{ __('rt_left') }}" class="num"><div><span class="money">{{ $money($loan->left) }} CDF</span>@if ($loan->late_days)<br><span class="ul-late">{{ __('lo_late_since', ['count' => $loan->late_days]) }}</span>@endif</div></td>
                            <td data-label="{{ __('sd_status') }}">{{ translate_status($loan->status) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>
</div>
@endsection
