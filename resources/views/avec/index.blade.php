@extends('layouts.app')

@section('title', __('av_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('av_title') }}</h1><p>{{ __('av_intro') }}</p></div>
        @if (auth()->user()->hasRole('admin'))<a class="sd-btn" href="{{ route('avec.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('av_new') }}</a>@endif
    </div>
    <div class="sd-box">
        @if ($cycles->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'avec.index', 'icon' => 'fa-people-group', 'title' => __('av_none'), 'text' => __('av_none_text'), 'filtered' => false])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('av_name') }}</th><th>{{ __('av_period') }}</th><th class="num">{{ __('gr_members') }}</th><th class="num">{{ __('av_meetings') }}</th><th class="num">{{ __('av_fund_credit') }}</th><th class="num">{{ __('av_fund_social') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($cycles as $cycle)
                        <tr>
                            <td data-label="{{ __('av_name') }}"><div><a href="{{ route('avec.show', $cycle) }}">{{ $cycle->name }}</a><span class="la-sub">{{ __('av_cycle', ['number' => $cycle->number]) }}</span></div></td>
                            <td data-label="{{ __('av_period') }}"><span class="la-nw">{{ $cycle->starts_on->format('d/m/Y') }} - {{ $cycle->ends_on->format('d/m/Y') }}</span></td>
                            <td data-label="{{ __('gr_members') }}" class="num">{{ $cycle->members_count }}</td>
                            <td data-label="{{ __('av_meetings') }}" class="num">{{ $cycle->meetings_count }}</td>
                            <td data-label="{{ __('av_fund_credit') }}" class="num"><span class="money">{{ $cycle->money($cycle->credit) }}</span></td>
                            <td data-label="{{ __('av_fund_social') }}" class="num"><span class="money">{{ $cycle->money($cycle->social) }}</span></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'off' => ! $cycle->isOpen()])>{{ __("av_status_{$cycle->status}") }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $cycles])
        @endif
    </div>
</div>
@endsection
