@extends('layouts.app')

@section('title', __('tn_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('tn_title') }}</h1><p>{{ __('tn_intro') }}</p></div>
        @if (auth()->user()->hasRole('admin'))<a class="sd-btn" href="{{ route('tontines.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('tn_new') }}</a>@endif
    </div>
    <div class="sd-box">
        @if ($tontines->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'tontines.index', 'icon' => 'fa-rotate', 'title' => __('tn_none'), 'text' => __('tn_none_text'), 'filtered' => false])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('tn_name') }}</th><th>{{ __('tn_frequency') }}</th><th class="num">{{ __('tn_amount') }}</th><th class="num">{{ __('tn_pot') }}</th><th class="num">{{ __('tn_rounds') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                <tbody>
                    @foreach ($tontines as $tontine)
                        <tr>
                            <td data-label="{{ __('tn_name') }}"><div><a href="{{ route('tontines.show', $tontine) }}">{{ $tontine->name }}</a><span class="la-sub">@if ($tontine->cycle > 1){{ __('tn_cycle', ['number' => $tontine->cycle]) }} · @endif{{ __('tn_from', ['date' => $tontine->starts_on->format('d/m/Y')]) }}</span></div></td>
                            <td data-label="{{ __('tn_frequency') }}">{{ __("tn_{$tontine->frequency}") }}</td>
                            <td data-label="{{ __('tn_amount') }}" class="num"><span class="money">{{ $tontine->money($tontine->amount) }}</span></td>
                            <td data-label="{{ __('tn_pot') }}" class="num"><span class="money">{{ $tontine->money($tontine->pot($tontine->members_count)) }}</span></td>
                            <td data-label="{{ __('tn_rounds') }}" class="num">{{ $tontine->given }} / {{ $tontine->members_count }}</td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $tontine->status === 'draft', 'off' => $tontine->status === 'finished'])>{{ __("tn_status_{$tontine->status}") }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @include('admin.loans.partials.pages', ['list' => $tontines])
        @endif
    </div>
</div>
@endsection
