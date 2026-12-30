@extends('layouts.app')

@section('title', __('tn_mine') . ' - ADI-digital')

@include('admin.loans.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head"><div><h1>{{ __('tn_mine') }}</h1><p>{{ __('tn_mine_text') }}</p></div></div>
    @forelse ($tontines as $tontine)
        <section class="sd-box">
            <div class="sd-top"><h2>{{ $tontine->name }}@if ($tontine->cycle > 1) · {{ __('tn_cycle', ['number' => $tontine->cycle]) }}@endif</h2><span @class(['sd-state', 'off' => $tontine->status === 'finished'])>{{ __("tn_status_{$tontine->status}") }}</span></div>
            @if ($tontine->mine->count() > 1)<p>{{ __('tn_my_hands', ['count' => $tontine->mine->count(), 'amount' => $tontine->money($tontine->amount * $tontine->mine->count())]) }}</p>@endif
            @foreach ($tontine->mine as $mine)<p>{{ __('tn_my_turn', ['number' => $mine->position, 'date' => $tontine->dateOf($mine->position)->format('d/m/Y'), 'amount' => $tontine->money($tontine->pot($tontine->lines->count()))]) }}@if ($mine->project)<br>{{ __('tn_my_project', ['project' => $mine->project, 'state' => __("tn_state_{$mine->project_state}")]) }}@endif</p>@endforeach
            @if ($tontine->decided_by)<p>{{ __('tn_decided_was', ['how' => __("tn_by_{$tontine->decided_by}")]) }}</p>@endif
            @if ($tontine->mine_owed > 0)<p class="la-warn">{{ __('tn_i_owe', ['amount' => $tontine->money($tontine->mine_owed)]) }}</p>@endif
            <table class="la-table">
                <thead><tr><th>{{ __('tn_round') }}</th><th>{{ __('ad_date') }}</th><th>{{ __('tn_receiver') }}</th><th>{{ __('tn_my_payment') }}</th></tr></thead>
                <tbody>
                    @foreach ($tontine->lines as $line)
                        @php
                            $payments = $tontine->paid[$line->number] ?? collect();
                            $due = $tontine->mine->filter(fn ($mine) => $tontine->owes($mine->position, $line->number))->count();
                            $missing = $due - $payments->count();
                        @endphp
                        <tr>
                            <td data-label="{{ __('tn_round') }}">{{ $line->number }}</td><td data-label="{{ __('ad_date') }}">{{ $line->date->format('d/m/Y') }}</td>
                            <td data-label="{{ __('tn_receiver') }}">{{ $line->member->label() }}@if ($line->given > 0 && $line->member->user_id === auth()->id()) · {{ __('tn_i_received', ['amount' => $tontine->money($line->given)]) }}@endif</td>
                            <td data-label="{{ __('tn_my_payment') }}">@if ($due && ! $missing){{ __('tn_i_paid', ['date' => $payments->last()->paid_on->format('d/m/Y')]) }}@elseif (! $due){{ __('tn_nothing_to_pay') }}@elseif ($line->date < today())<span class="la-warn">{{ __('tn_i_am_late', ['amount' => $tontine->money($tontine->amount * $missing)]) }}</span>@else{{ __('tn_to_come') }}@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @empty
        <div class="sd-box">@include('admin.loans.partials.empty', ['action' => 'member.tontines', 'icon' => 'fa-rotate', 'title' => __('tn_mine_none'), 'text' => __('tn_mine_none_text'), 'filtered' => false])</div>
    @endforelse
</div>
@endsection
