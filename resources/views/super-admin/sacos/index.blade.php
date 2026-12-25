@extends('layouts.app')

@section('title', __('sl_title') . ' - ADI-digital')

@include('partials.dashboard-styles')
@include('partials.list-styles')

@section('content')
<div class="sd rq">
    <div class="sd-head">
        <div>
            <h1>{{ __('sl_title') }}</h1>
            <p>{{ trans_choice('sl_intro', $total) }}</p>
        </div>
        <a class="sd-btn" href="{{ route('super-admin.sacos.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('sd_create') }}</a>
    </div>

    <div class="sd-box">
        <div class="rq-bar">
            <nav class="rq-tabs" aria-label="{{ __('filter_by_status') }}">
                @foreach ($counts as $key => $count)
                    <a href="{{ route('super-admin.sacos.index', array_filter(['status' => $key, 'q' => $search])) }}" @if ($key === $status) aria-current="page" @endif>{{ __("sl_tab_{$key}") }} <b>{{ $count }}</b></a>
                @endforeach
            </nav>
            <form class="rq-search" method="GET" action="{{ route('super-admin.sacos.index') }}" role="search">
                <input type="hidden" name="status" value="{{ $status }}">
                <input type="search" name="q" value="{{ $search }}" maxlength="100" placeholder="{{ __('sl_search') }}" aria-label="{{ __('sl_search') }}">
                <button class="sd-btn" type="submit" aria-label="{{ __('rq_search_button') }}"><i class="fas fa-magnifying-glass" aria-hidden="true"></i></button>
            </form>
        </div>

        @if ($saccos->isEmpty())
            <div class="rq-empty">
                <i class="fas {{ $search !== '' ? 'fa-magnifying-glass' : 'fa-building-columns' }}" aria-hidden="true"></i>
                @if ($search !== '')
                    <h2>{{ __('rq_no_match', ['search' => $search]) }}</h2>
                    <p>{{ __('rq_no_match_text') }}</p>
                    <a class="sd-btn light" href="{{ route('super-admin.sacos.index', ['status' => $status]) }}">{{ __('rq_clear') }}</a>
                @else
                    <h2>{{ __('sl_empty') }}</h2>
                    <p>{{ __('sl_empty_text') }}</p>
                @endif
            </div>
        @else
            <table>
                <thead><tr><th>{{ __('sd_name') }}</th><th>{{ __('sl_admin') }}</th><th class="num">{{ __('sd_members_short') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($saccos as $sacco)
                        @php
                            $admin = $sacco->users->first();
                            $toggle = $sacco->isActive() ? 'deactivate' : 'activate';
                        @endphp
                        <tr>
                            <td data-label="{{ __('sd_name') }}"><div><strong>{{ $sacco->name }}</strong><span class="sub">{{ collect([$sacco->code, $sacco->city_quartier ?? $sacco->settings['city_village'] ?? null])->filter()->implode(' · ') }}</span></div></td>
                            <td data-label="{{ __('sl_admin') }}">
                                @if ($admin)
                                    <div>{{ $admin->email }}@if ($sacco->users->count() > 1)<span class="sub">{{ trans_choice('sl_others', $sacco->users->count() - 1) }}</span>@endif</div>
                                @else
                                    <a class="todo" href="{{ route('super-admin.sacos.official-account', $sacco) }}" aria-label="{{ __('sd_add_admin') }} : {{ $sacco->name }}"><i class="fas fa-user-plus" aria-hidden="true"></i> {{ __('sl_no_admin') }}</a>
                                @endif
                            </td>
                            <td data-label="{{ __('sd_members_short') }}" class="num">{{ $sacco->members_count }}</td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'off' => ! $sacco->isActive()])>{{ __("sd_status_{$sacco->status}") }}</span></td>
                            <td class="act">
                                <div class="rq-row">
                                    <a class="sd-btn light" href="{{ route('super-admin.sacos.show', $sacco) }}" aria-label="{{ __('sl_open') }} : {{ $sacco->name }}">{{ __('sl_open') }}</a>
                                    <div class="dropdown">
                                        <button class="sd-btn light rq-more" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('sl_more', ['name' => $sacco->name]) }}"><i class="fas fa-ellipsis-vertical" aria-hidden="true"></i></button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li><a class="dropdown-item" href="{{ route('super-admin.sacos.edit', $sacco) }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('sl_edit') }}</a></li>
                                            <li><a class="dropdown-item" href="{{ route('super-admin.sacos.official-account', $sacco) }}"><i class="fas fa-user-gear" aria-hidden="true"></i>{{ __('sl_account') }}</a></li>
                                            <li>
                                                <form method="POST" action="{{ route('super-admin.sacos.toggle-status', $sacco) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__("sl_confirm_{$toggle}", ['name' => $sacco->name])) }})">
                                                    @csrf
                                                    <button class="dropdown-item" type="submit"><i class="fas {{ $sacco->isActive() ? 'fa-ban' : 'fa-circle-check' }}" aria-hidden="true"></i>{{ __("sl_{$toggle}") }}</button>
                                                </form>
                                            </li>
                                            @if ($sacco->users_count === 0 && $sacco->id !== $defaultId)
                                                <li>
                                                    <form method="POST" action="{{ route('super-admin.sacos.destroy', $sacco) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('sl_confirm_delete', ['name' => $sacco->name])) }})">
                                                        @csrf
                                                        @method('DELETE')
                                                        <button class="dropdown-item danger" type="submit"><i class="fas fa-trash" aria-hidden="true"></i>{{ __('sl_delete') }}</button>
                                                    </form>
                                                </li>
                                            @endif
                                        </ul>
                                    </div>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($saccos->hasPages())
                <div class="rq-pages">
                    <span>{{ __('showing_entries', ['first' => $saccos->firstItem(), 'last' => $saccos->lastItem(), 'total' => $saccos->total()]) }}</span>
                    <div>
                        @if ($saccos->previousPageUrl())<a class="sd-btn light" rel="prev" href="{{ $saccos->previousPageUrl() }}">{{ __('rq_previous') }}</a>@endif
                        @if ($saccos->nextPageUrl())<a class="sd-btn light" rel="next" href="{{ $saccos->nextPageUrl() }}">{{ __('rq_next') }}</a>@endif
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
