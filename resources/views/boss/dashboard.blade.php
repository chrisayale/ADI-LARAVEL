@extends('layouts.app')

@section('title', __('dashboard') . ' - ADI-digital')

@include('partials.dashboard-styles')

@php($money = \App\Services\WhatsApp\Notifier::money(...))

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ $sacco->name }}</h1>
            <p>{{ __('bs_intro', ['date' => $day->format('d/m/Y')]) }}</p>
        </div>
        <form method="GET" action="{{ route('boss.dashboard') }}" class="sd-actions">
            <input type="date" name="date" value="{{ $day->format('Y-m-d') }}" max="{{ today()->format('Y-m-d') }}" aria-label="{{ __('bs_day') }}" style="min-height: 46px; padding: 8px 12px; border: 1px solid #a9b8af; border-radius: 10px">
            <button type="submit" class="sd-btn">{{ __('bs_show') }}</button>
        </form>
    </div>

    <dl class="sd-figures">
        <div><dt>{{ __('bs_in') }}</dt><dd>{{ $money($report['in']) }}</dd></div>
        <div><dt>{{ __('bs_out') }}</dt><dd>{{ $money($report['out']) }}</dd></div>
        <div><dt>{{ __('bs_net') }}</dt><dd>{{ $money($report['net']) }}</dd></div>
        <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 8c320 24 780 26 1200-8v34H0z"/><path fill="#8ed60a" d="M0 18c320 18 780 18 1200-8v24H0z"/></svg>
    </dl>

    @include('partials.group-services')

    <div class="sd-box">
        <h2>{{ __('bs_money') }}</h2>
        <table>
            <thead><tr><th>{{ __('bs_operation') }}</th><th class="num">{{ __('bs_count') }}</th><th class="num">{{ __('amount') }}</th></tr></thead>
            <tbody>
                @foreach ($report['money'] as $kind => $line)
                    <tr><td>{{ __("bs_{$kind}") }}</td><td class="num">{{ $line['count'] }}</td><td class="num money">{{ $money($line['amount']) }}</td></tr>
                @endforeach
            </tbody>
        </table>
        @if ($report['unapproved']['count'])<p style="margin: 12px 0 0">{{ __('bs_unapproved', ['count' => $report['unapproved']['count'], 'amount' => $money($report['unapproved']['amount'])]) }}</p>@endif
        @if ($report['other_days']['count'])<p style="margin: 12px 0 0">{{ __('bs_other_days', ['count' => $report['other_days']['count'], 'amount' => $money($report['other_days']['amount'])]) }}</p>@endif
    </div>

    <div class="sd-box">
        <h2>{{ __('bs_agents') }}</h2>
        @if ($report['agents']->isEmpty())
            <p class="sd-done">{{ __('bs_nothing') }}</p>
        @else
            <table>
                <thead><tr><th>{{ __('bs_agent') }}</th><th class="num">{{ __('bs_count') }}</th><th class="num">{{ __('bs_collected') }}</th></tr></thead>
                <tbody>@foreach ($report['agents'] as $agent)<tr><td>{{ $agent['name'] }}</td><td class="num">{{ $agent['count'] }}</td><td class="num money">{{ $money($agent['amount']) }}</td></tr>@endforeach</tbody>
            </table>
        @endif
    </div>

    @if ($report['zones']->isNotEmpty())
        <div class="sd-box">
            <h2>{{ __('bs_zones') }}</h2>
            <table>
                <thead><tr><th>{{ __('zone') }}</th><th class="num">{{ __('sd_members_short') }}</th><th class="num">{{ __('bs_collected') }}</th><th class="num">{{ __('bs_left') }}</th></tr></thead>
                <tbody>@foreach ($report['zones'] as $zone)<tr><td>{{ $zone['name'] ?: __('wa_no_zone') }}</td><td class="num">{{ $zone['members'] }}</td><td class="num money">{{ $money($zone['collected']) }}</td><td class="num money">{{ $money($zone['left']) }}</td></tr>@endforeach</tbody>
            </table>
        </div>
    @endif

    <div class="sd-two">
        <div class="sd-box">
            <h2>{{ __('bs_now') }}</h2>
            <table><tbody>
                @foreach (['members' => $report['members'], 'savings' => $money($report['savings']), 'credit' => $money($report['credit']), 'late' => $report['late'], 'to_collect' => $money($report['to_collect']), 'penalties' => $money($report['penalties'])] as $key => $value)
                    <tr><td>{{ __("bs_now_{$key}") }}</td><td class="num money">{{ $value }}</td></tr>
                @endforeach
            </tbody></table>
        </div>
        <div class="sd-box">
            <h2>{{ __('bs_requests') }}</h2>
            <table><tbody>
                @foreach (['requested', 'approved', 'rejected', 'new_members', 'waiting_savings', 'waiting_loans', 'waiting_members'] as $key)
                    <tr><td>{{ __("bs_{$key}") }}</td><td class="num">{{ $report[$key] }}</td></tr>
                @endforeach
            </tbody></table>
        </div>
    </div>
</div>
@endsection
