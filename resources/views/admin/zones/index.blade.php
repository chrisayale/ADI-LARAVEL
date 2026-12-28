@extends('layouts.app')

@section('title', __('zn_title') . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')

@php
    $money = fn ($amount) => number_format($amount, 0, ',', ' ');
    $owing = $zones->filter(fn ($zone) => $zone->figures->left > 0)->sortByDesc(fn ($zone) => $zone->figures->left)->take(6);
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('zn_title') }}</h1><p>{{ __('zn_intro') }}</p></div>
        <div class="sd-actions"><a class="sd-btn" href="{{ route('admin.zones.create') }}"><i class="fas fa-plus" aria-hidden="true"></i>{{ __('zn_add') }}</a></div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('zn_title') => $total,
        __('zn_members') => $members,
        __('zn_savings') => [$savings, 'CDF'],
        __('zn_left') => [$left, 'CDF'],
    ]])

    <div class="sd-two ul-two">
        <section class="sd-box ul-todo">
            @include('admin.partials.todo', ['none' => __('zn_todo_none'), 'items' => collect($todo)->map(fn ($count, $key) => match ($key) {
                'late' => ['fa-calendar-xmark', __('zn_todo_late'), $count, __('zn_todo_late_text'), route('admin.users.index', ['need' => 'late', 'role' => 'member']) . '#list', __('ul_see')],
                'collector' => ['fa-user-slash', __('cl_todo_empty'), $count, __('cl_todo_empty_text'), route('admin.zones.index', ['need' => 'collector']) . '#list', __('ul_see')],
                'homeless' => ['fa-location-dot', __('ul_todo_zone'), $count, __('ul_todo_zone_text'), route('admin.users.index', ['zone' => 'none', 'role' => 'member']) . '#list', __('ul_see')],
                'empty' => ['fa-map', __('zn_todo_empty'), $count, __('zn_todo_empty_text'), route('admin.zones.index', ['need' => 'member']) . '#list', __('ul_see')],
            })])
        </section>
        <section class="sd-box">
            <h2>{{ __('zn_compare') }}</h2>
            @if ($owing->isEmpty())<p class="sd-done">{{ __('zn_compare_none') }}</p>
            @else
                <ul class="sd-bars">
                    @foreach ($owing as $zone)
                        <li><a href="{{ route('admin.zones.show', $zone) }}"><span>{{ $zone->name }}</span><b class="money">{{ $money($zone->figures->left) }} CDF</b><i style="--part: {{ round($zone->figures->left / $owing->first()->figures->left * 100) }}%" aria-hidden="true"></i></a></li>
                    @endforeach
                </ul>
            @endif
        </section>
    </div>

    <div class="sd-box" id="list" style="scroll-margin-top: 110px">
        @include('admin.loans.partials.filter', ['action' => 'admin.zones.index', 'hint' => __('zn_hint'), 'anchor' => '#list',
            'hidden' => $status !== 'all' ? ['status' => $status] : [], 'blanks' => ['sort' => __('ul_sort_name'), 'need' => __('ul_all_zones')],
            'selects' => [
                'need' => [__('ul_show'), ['collector' => __('zn_need_collector'), 'member' => __('zn_need_member')], $need],
                'sort' => [__('ul_sort'), ['members' => __('zn_sort_members'), 'savings' => __('zn_sort_savings'), 'left' => __('zn_sort_left')], $sort],
            ]])
        @include('admin.loans.partials.tabs', ['action' => 'admin.zones.index', 'param' => 'status', 'current' => $status, 'keep' => array_filter(['search' => $search, 'need' => $need, 'sort' => $sort]), 'anchor' => '#list',
            'tabs' => ['all' => [__('ul_all_zones'), $counts['all']], 'active' => [__('zn_active'), $counts['active']], 'inactive' => [__('zn_inactive'), $counts['inactive']]]])
        @if ($zones->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'admin.zones.index', 'icon' => 'fa-map', 'title' => __('zn_none'), 'text' => __('zn_none_text'), 'filtered' => $filtered || $status !== 'all'])
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('zone') }}</th><th>{{ __('zn_collectors') }}</th><th class="num">{{ __('cl_members') }}</th><th class="num">{{ __('savings') }}</th><th class="num">{{ __('zn_left') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($zones as $zone)
                        <tr>
                            <td data-label="{{ __('zone') }}"><div><a href="{{ route('admin.zones.show', $zone) }}">{{ $zone->name }}</a><span class="la-sub">{{ $zone->code }}@if ($zone->description) · {{ $zone->description }}@endif</span></div></td>
                            <td data-label="{{ __('zn_collectors') }}">@if ($zone->collectors->isNotEmpty()){{ $zone->collectors->pluck('name')->implode(', ') }}@else<span class="ul-none">{{ __('ul_no_collector') }}</span>@endif</td>
                            <td data-label="{{ __('cl_members') }}" class="num"><div>
                                {{ $zone->figures->members }}
                                @if ($zone->figures->late)<br><span class="ul-late">{{ trans_choice('cl_late', $zone->figures->late, ['count' => $zone->figures->late]) }}</span>@endif
                            </div></td>
                            <td data-label="{{ __('savings') }}" class="num"><span class="money">{{ $money($zone->figures->savings) }} CDF</span></td>
                            <td data-label="{{ __('zn_left') }}" class="num"><span class="money">{{ $money($zone->figures->left) }} CDF</span></td>
                            <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'off' => ! $zone->is_active])>{{ __($zone->is_active ? 'active' : 'inactive') }}</span></td>
                            <td><div class="la-acts">
                                <a class="sd-btn light" href="{{ route('admin.zones.show', $zone) }}" aria-label="{{ __('open') }} {{ $zone->name }}">{{ __('open') }}</a>
                                <div class="dropdown ul-menu">
                                    <button type="button" class="sd-btn light" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" aria-label="{{ __('ul_more', ['name' => $zone->name]) }}"><i class="fas fa-ellipsis-vertical" aria-hidden="true"></i></button>
                                    <div class="dropdown-menu dropdown-menu-end">
                                        <a class="dropdown-item" href="{{ route('admin.users.index', ['zone' => $zone->id, 'role' => 'member']) }}#list"><i class="fas fa-users" aria-hidden="true"></i>{{ __('zn_see_members') }}</a>
                                        <a class="dropdown-item" href="{{ route('admin.zones.edit', $zone) }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('edit') }}</a>
                                        <form method="POST" action="{{ route('admin.zones.toggle-status', $zone) }}" @if ($zone->is_active) onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('zn_sure_off', ['name' => $zone->name])) }})" @endif>
                                            @csrf
                                            <button type="submit" class="dropdown-item"><i class="fas {{ $zone->is_active ? 'fa-ban' : 'fa-check' }}" aria-hidden="true"></i>{{ __($zone->is_active ? 'deactivate' : 'activate') }}</button>
                                        </form>
                                        {{-- A zone in use cannot be deleted --}}
                                        @if ($zone->collectors->isEmpty() && ! $zone->figures->members)
                                            <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('zn_sure_delete', ['name' => $zone->name])) }})">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item danger"><i class="fas fa-trash" aria-hidden="true"></i>{{ __('delete') }}</button>
                                            </form>
                                        @endif
                                    </div>
                                </div>
                            </div></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection
