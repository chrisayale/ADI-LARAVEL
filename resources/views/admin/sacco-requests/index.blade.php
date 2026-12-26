@extends('layouts.app')

@section('title', __('sacco_requests') . ' - ADI-digital')

@include('partials.dashboard-styles')

@include('partials.list-styles')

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
                            <td data-label="{{ __('status') }}"><span @class(['sd-state', 'pending' => $item->status === 'pending', 'off' => $item->status === 'rejected'])>{{ $item->isIncomplete() ? __('lr_incomplete') : __("rq_status_{$item->status}") }}</span></td>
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
