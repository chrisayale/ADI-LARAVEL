@extends('layouts.app')

@section('title', __('dashboard') . ' - ADI-digital')

@push('styles')
<link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@700&display=swap" rel="stylesheet">
<style>
    .sd { --green: #0b5a2f; --deep: #063d20; --line: #dde6e0; --muted: #55635b; max-width: 1240px; margin: 0 auto; padding-top: 12px; color: #17231c; line-height: 1.5; }
    .sd * { min-width: 0; }
    .sd h1, .sd h2, .sd-figures dd { font-family: Montserrat, sans-serif; font-weight: 700; }
    .sd a:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .sd-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; margin-bottom: 24px; }
    .sd-head h1 { margin: 0 0 4px; font-size: clamp(1.55rem, 3vw, 2.1rem); }
    .sd-head p { margin: 0; color: var(--muted); }
    .sd-btn { display: inline-flex; align-items: center; justify-content: center; gap: 10px; min-height: 46px; padding: 10px 20px; border-radius: 10px; font-weight: 600; text-decoration: none; background: var(--green); color: #fff; white-space: nowrap; }
    .sd-btn:hover { background: var(--deep); color: #fff; }
    .sd-btn.light { background: #fff; color: var(--green); border: 1px solid #a9b8af; }
    .sd-btn.light:hover { background: #eff6e4; }

    .sd-figures { position: relative; overflow: hidden; display: grid; grid-template-columns: repeat(3, 1fr); margin: 0 0 24px; padding: 28px 0 46px; border-radius: 16px; background: var(--deep); color: #fff; }
    .sd-figures div { position: relative; z-index: 1; padding: 0 clamp(16px, 3vw, 34px); display: flex; flex-direction: column-reverse; justify-content: flex-end; }
    .sd-figures div + div { border-left: 1px solid #2b6343; }
    .sd-figures dt { font-weight: 400; color: #d5e6db; }
    .sd-figures dd { margin: 0; font-size: clamp(1.8rem, 4vw, 2.6rem); line-height: 1.15; }
    .sd-figures svg { position: absolute; inset: auto 0 -1px; width: 100%; height: 34px; }

    .sd-box { background: #fff; border: 1px solid var(--line); border-radius: 16px; padding: clamp(18px, 2.5vw, 28px); margin-bottom: 24px; }
    .sd-top { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 6px 20px; margin-bottom: 8px; }
    .sd h2 { margin: 0; font-size: 1.25rem; }
    .sd-top a { display: inline-flex; align-items: center; min-height: 44px; color: var(--green); font-weight: 600; text-decoration: none; }
    .sd-top a:hover, .sd td a:hover { text-decoration: underline; text-underline-offset: 3px; }
    .sd-todo { list-style: none; margin: 0; padding: 0; }
    .sd-todo li { display: grid; grid-template-columns: 46px 1fr auto; gap: 16px; align-items: center; padding: 15px 0; border-top: 1px solid var(--line); }
    .sd-todo li > i { width: 46px; height: 46px; border-radius: 13px; display: grid; place-items: center; background: #e6f3d0; color: var(--green); }
    .sd-todo li.warn > i { background: #fff1b8; color: #6b5100; }
    .sd-todo strong, .sd-todo span { display: block; overflow-wrap: anywhere; }
    .sd-todo span { color: var(--muted); font-size: .95rem; }
    .sd-done { display: flex; align-items: center; gap: 14px; margin: 0; padding: 18px 0 6px; color: var(--muted); }
    .sd-done i { color: #3f9a0c; font-size: 1.4rem; }

    .sd table { width: 100%; border-collapse: collapse; }
    .sd th { padding: 10px 12px 10px 0; color: var(--muted); font-weight: 500; font-size: .92rem; text-align: left; }
    .sd td { padding: 14px 12px 14px 0; border-top: 1px solid var(--line); overflow-wrap: anywhere; }
    .sd .num { text-align: right; font-variant-numeric: tabular-nums; padding-right: 28px; }
    .sd td a { display: inline-block; padding: 6px 0; color: var(--green); font-weight: 600; text-decoration: none; }
    .sd-state { display: inline-flex; align-items: center; gap: 8px; white-space: nowrap; }
    .sd-state::before { content: ''; width: 10px; height: 10px; border-radius: 50%; background: #3f9a0c; }
    .sd-state.off::before { background: #b42318; }

    @media (max-width: 640px) {
        .sd-head .sd-btn { width: 100%; }
        .sd-figures dt { font-size: .86rem; line-height: 1.3; }
        .sd-figures div { padding: 0 14px; }
        .sd-todo li { grid-template-columns: 46px 1fr; }
        .sd-todo .sd-btn { grid-column: 1 / -1; }
        .sd thead { display: none; }
        .sd tr { display: block; padding: 10px 0; border-top: 1px solid var(--line); }
        .sd td, .sd .num { display: flex; justify-content: space-between; align-items: center; gap: 16px; padding: 4px 0; border: 0; text-align: right; }
        .sd td::before { content: attr(data-label); color: var(--muted); font-size: .92rem; }
    }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('sd_hello', ['name' => \Illuminate\Support\Str::before(auth()->user()->name, ' ')]) }}</h1>
            <p>{{ __('sd_intro') }}</p>
        </div>
        <a class="sd-btn" href="{{ route('super-admin.sacos.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('sd_create') }}</a>
    </div>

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
