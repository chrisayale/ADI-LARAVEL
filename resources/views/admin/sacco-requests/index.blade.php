@extends('layouts.app')

@section('title', __('sacco_requests') . ' - ADI-digital')

@include('partials.dashboard-styles')

@push('styles')
<style>
    .rq-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; margin-bottom: 10px; }
    .rq-tabs { display: flex; flex-wrap: wrap; gap: 8px; }
    .rq-tabs a { display: inline-flex; align-items: center; gap: 9px; min-height: 44px; padding: 8px 16px; border: 1px solid var(--line); border-radius: 10px; color: #17231c; font-weight: 500; text-decoration: none; }
    .rq-tabs a:hover { background: #eff6e4; }
    .rq-tabs a[aria-current] { background: var(--green); border-color: var(--green); color: #fff; font-weight: 600; }
    .rq-tabs b { font-variant-numeric: tabular-nums; }
    .rq-search { display: flex; gap: 8px; flex: 0 1 380px; }
    .rq-search input { flex: 1; min-height: 46px; padding: 8px 14px; border: 1px solid #8b9a91; border-radius: 10px; color: #17231c; }
    .rq-search input::placeholder { color: var(--muted); }
    .rq-search input:focus-visible { outline: 3px solid #8ed60a; outline-offset: 1px; }
    .rq-search .sd-btn { border: 0; }
    .rq td span.sub { display: block; color: var(--muted); font-size: .92rem; }
    .rq td .sd-btn { min-height: 44px; padding: 8px 18px; color: #fff; }
    .rq td .sd-btn.light { color: var(--green); }
    .rq td .sd-btn:hover { text-decoration: none; }
    .rq .act { text-align: right; padding-right: 0; }
    .sd-state.pending::before { background: #d99a00; }
    .rq-empty { padding: 44px 16px 32px; text-align: center; }
    .rq-empty > i { display: grid; place-items: center; width: 64px; height: 64px; margin: 0 auto 18px; border-radius: 18px; background: #e6f3d0; color: var(--green); font-size: 1.6rem; }
    .rq-empty p { max-width: 46ch; margin: 8px auto 22px; color: var(--muted); }
    .rq-pages { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding-top: 18px; border-top: 1px solid var(--line); color: var(--muted); }
    .rq-pages div { display: flex; gap: 8px; }
    .rq td { overflow-wrap: break-word; }
    .rq td::before { flex-shrink: 0; }
    @media (min-width: 641px) and (max-width: 1250px) { .rq .mm { display: none; } }
    @media (max-width: 640px) {
        .rq-tabs { display: grid; grid-template-columns: 1fr 1fr; width: 100%; }
        .rq-tabs a { justify-content: space-between; }
        .rq-search { flex: 1 0 100%; }
        .rq td.act { display: block; padding-top: 10px; }
        .rq td.act::before { content: none; }
        .rq td.act .sd-btn { display: flex; }
    }
</style>
@endpush

@section('content')
<div class="sd rq">
    <div class="sd-head">
        <div>
            <h1>{{ __('sacco_requests') }}</h1>
            <p>{{ trans_choice('rq_intro', $waiting) }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('request-sacco.create') }}" target="_blank" rel="noopener"><i class="fas fa-arrow-up-right-from-square" aria-hidden="true"></i>{{ __('rq_open_form') }}</a>
    </div>

    <div class="sd-box">
        <div class="rq-bar">
            <nav class="rq-tabs" aria-label="{{ __('filter_by_status') }}">
                @foreach ($counts as $key => $count)
                    <a href="{{ route('admin.request-sacco.index', array_filter(['status' => $key, 'q' => $search])) }}" @if ($key === $status) aria-current="page" @endif>{{ __("rq_tab_{$key}") }} <b>{{ $count }}</b></a>
                @endforeach
            </nav>
            <form class="rq-search" method="GET" action="{{ route('admin.request-sacco.index') }}" role="search">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ __('rq_search') }}" aria-label="{{ __('rq_search') }}">
                <button class="sd-btn" type="submit" aria-label="{{ __('rq_search_button') }}"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></button>
            </form>
        </div>

        @if ($requests->isEmpty())
            <div class="rq-empty">
                <i class="fas {{ $search !== '' ? 'fa-magnifying-glass' : 'fa-inbox' }}" aria-hidden="true"></i>
                @if ($search !== '')
                    <h2>{{ __('rq_no_match', ['search' => $search]) }}</h2>
                    <p>{{ __('rq_no_match_text') }}</p>
                    <a class="sd-btn light" href="{{ route('admin.request-sacco.index', ['status' => $status]) }}">{{ __('rq_clear') }}</a>
                @else
                    <h2>{{ __("rq_empty_{$status}") }}</h2>
                    <p>{{ __('rq_empty_text') }}</p>
                @endif
            </div>
        @else
            <table>
                <thead><tr><th>{{ __('rq_sacco') }}</th><th>{{ __('applicant') }}</th><th class="mm">{{ __('rq_mobile_money') }}</th><th>{{ __('rq_received') }}</th><th>{{ __('status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($requests as $item)
                        <tr>
                            <td data-label="{{ __('rq_sacco') }}"><div><strong>{{ $item->name }}</strong><span class="sub">{{ collect([$item->city_village, $item->province])->filter()->implode(', ') }}</span></div></td>
                            <td data-label="{{ __('applicant') }}"><div>{{ $item->applicant_name ?: __('rq_not_given') }}<span class="sub money">{{ $item->applicant_phone }}</span></div></td>
                            <td class="mm" data-label="{{ __('rq_mobile_money') }}"><span class="money">{{ $item->phone_number ?: __('rq_not_given') }}</span></td>
                            <td data-label="{{ __('rq_received') }}"><div class="money">{{ $item->created_at->format('d/m/Y') }}<span class="sub">{{ $item->created_at->locale(app()->getLocale())->diffForHumans() }}</span></div></td>
                            <td data-label="{{ __('status') }}"><span @class(['sd-state', 'pending' => $item->status === 'pending', 'off' => $item->status === 'rejected'])>{{ __("rq_status_{$item->status}") }}</span></td>
                            <td class="act"><a @class(['sd-btn', 'light' => $item->status !== 'pending']) href="{{ route('admin.request-sacco.show', $item) }}" aria-label="{{ __($item->status === 'pending' ? 'sd_review' : 'rq_see') }} : {{ $item->name }}">{{ __($item->status === 'pending' ? 'sd_review' : 'rq_see') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($requests->hasPages())
                <div class="rq-pages">
                    <span>{{ __('showing_entries', ['first' => $requests->firstItem(), 'last' => $requests->lastItem(), 'total' => $requests->total()]) }}</span>
                    <div>
                        @if ($requests->previousPageUrl())<a class="sd-btn light" rel="prev" href="{{ $requests->previousPageUrl() }}">{{ __('rq_previous') }}</a>@endif
                        @if ($requests->nextPageUrl())<a class="sd-btn light" rel="next" href="{{ $requests->nextPageUrl() }}">{{ __('rq_next') }}</a>@endif
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
