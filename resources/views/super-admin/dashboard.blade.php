@extends('layouts.app')

@section('title', __('dashboard') . ' - ADI-digital')

@include('partials.dashboard-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('sd_hello', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')]) }}</h1>
            <p>{{ __('sd_intro') }}</p>
        </div>
        <a class="sd-btn" href="{{ route('super-admin.sacos.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('sd_create') }}</a>
    </div>

    @php $all = \App\Services\WhatsApp\Gateway::pausedSince(); $paused = $all ?? \App\Services\WhatsApp\Gateway::firstPausedSince(); @endphp
    @if ($paused)
        <div class="sd-box" role="alert" style="border-color: #b42318">
            <h2 style="color: #b42318">{{ __($all ? 'wp_paused' : 'wp_first_paused', ['date' => $paused->timezone(config('app.timezone'))->format('d/m/Y H:i')]) }}</h2>
            <p style="margin: 8px 0 14px; max-width: 70ch">{{ __($all ? 'wp_paused_text' : 'wp_first_paused_text') }}</p>
            <a class="sd-btn light" href="{{ route('super-admin.whatsapp.index') }}">WhatsApp</a>
        </div>
    @endif

    <dl class="sd-figures">
        <div><dt>{{ __('sd_pending') }}</dt><dd>{{ $pendingCount }}</dd></div>
        <div><dt>{{ __('sd_active', ['total' => $saccoCount]) }}</dt><dd>{{ $activeCount }}</dd></div>
        <div><dt>{{ __('sd_members') }}</dt><dd>{{ number_format($memberCount, 0, ',', ' ') }}</dd></div>
        <svg viewBox="0 0 1200 34" preserveAspectRatio="none" aria-hidden="true"><path fill="#4fae12" d="M0 8c320 24 780 26 1200-8v34H0z"/><path fill="#8ed60a" d="M0 18c320 18 780 18 1200-8v24H0z"/></svg>
    </dl>

    <div class="sd-box">
        <div class="sd-top">
            <h2>{{ __('sd_todo') }}</h2>
            <a href="{{ route('admin.request-sacco.index') }}">{{ __('sd_all_requests') }}</a>
        </div>
        @if ($requests->isEmpty() && $withoutAdmin->isEmpty())
            <p class="sd-done"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('sd_nothing') }}</p>
        @else
            <ul class="sd-todo">
                @foreach ($requests as $item)
                    <li>
                        <i class="fas fa-file-lines" aria-hidden="true"></i>
                        <div><strong>{{ $item->name }}</strong><span>{{ __('sd_request_from', ['name' => $item->applicant_name ?: __('sd_unknown'), 'date' => $item->created_at?->format('d/m/Y')]) }}</span></div>
                        <a class="sd-btn" href="{{ route('admin.request-sacco.show', $item) }}" aria-label="{{ __('sd_review') }} : {{ $item->name }}">{{ __('sd_review') }}</a>
                    </li>
                @endforeach
                @foreach ($withoutAdmin as $sacco)
                    <li class="warn">
                        <i class="fas fa-user-plus" aria-hidden="true"></i>
                        <div><strong>{{ $sacco->name }}</strong><span>{{ __('sd_no_admin') }}</span></div>
                        <a class="sd-btn light" href="{{ route('super-admin.sacos.official-account', $sacco) }}" aria-label="{{ __('sd_add_admin') }} : {{ $sacco->name }}">{{ __('sd_add_admin') }}</a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    <div class="sd-box">
        <div class="sd-top">
            <h2>{{ __('sd_saccos') }}</h2>
            <a href="{{ route('super-admin.sacos.index') }}">{{ __('sd_all_saccos') }}</a>
        </div>
        <table>
            <thead><tr><th>{{ __('sd_name') }}</th><th>{{ __('sd_code') }}</th><th>{{ __('sd_status') }}</th><th class="num">{{ __('sd_members_short') }}</th><th class="num">{{ __('sd_admins') }}</th></tr></thead>
            <tbody>
                @foreach ($saccos as $sacco)
                    <tr>
                        <td data-label="{{ __('sd_name') }}"><a href="{{ route('super-admin.sacos.show', $sacco) }}">{{ $sacco->name }}</a></td>
                        <td data-label="{{ __('sd_code') }}">{{ $sacco->code }}</td>
                        <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'off' => $sacco->status !== 'active'])>{{ __("sd_status_{$sacco->status}") }}</span></td>
                        <td data-label="{{ __('sd_members_short') }}" class="num">{{ $sacco->members_count }}</td>
                        <td data-label="{{ __('sd_admins') }}" class="num">{{ $sacco->admins_count }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
