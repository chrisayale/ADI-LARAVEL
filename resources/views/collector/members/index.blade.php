@extends('layouts.app')

@section('title', __('cp_members') . ' - ADI-digital')

@include('collector.partials.styles')

@php
    $filtered = $search !== '' || $zone || $show !== 'all';
    $letters = fn (string $name) => collect(preg_split('/[\s\-]+/u', trim($name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('cp_members') }}</h1><p>{{ __('cp_members_intro') }}</p></div>
        @if ($zones->isNotEmpty())<a class="sd-btn" href="{{ route('collector.members.create') }}"><i class="fas fa-user-plus" aria-hidden="true"></i>{{ __('cp_add') }}</a>@endif
    </div>

    @if ($zones->isEmpty())
        @include('collector.partials.no-zone')
    @else
        <div class="sd-box cp-members" id="list" style="scroll-margin-top: 110px">
            @include('admin.loans.partials.filter', ['action' => 'collector.members.index', 'hint' => __('ms_hint'), 'anchor' => '#list', 'hidden' => $show !== 'all' ? ['show' => $show] : [],
                'selects' => $zones->count() > 1 ? ['zone_id' => [__('zone'), $zones->pluck('name', 'id'), $zone?->id]] : [], 'blanks' => ['zone_id' => __('cp_all_zones')]])
            @include('admin.loans.partials.tabs', ['action' => 'collector.members.index', 'param' => 'show', 'current' => $show, 'anchor' => '#list', 'tabsLabel' => __('ul_show'),
                'keep' => array_filter(['search' => $search, 'zone_id' => $zone?->id]),
                'tabs' => $counts->map(fn ($count, $name) => [__("cp_tab_{$name}"), $count])->all()])
            @if ($members->isEmpty())
                @include('admin.loans.partials.empty', ['action' => 'collector.members.index', 'icon' => 'fa-users', 'title' => __('cp_members_none'), 'text' => __('cp_members_none_text')])
            @else
                <table class="la-table">
                    <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('phone') }}</th><th class="num">{{ __('pc_savings') }}</th><th class="num">{{ __('cp_left') }}</th><th class="num">{{ __('cp_due_now') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                    <tbody>
                        @foreach ($members as $member)
                            @php $owed = $member->owed; @endphp
                            <tr>
                                <td data-label="{{ __('ad_member') }}"><div class="ul-who">
                                    @if ($member->profile_photo)<img class="ul-face" src="{{ asset('storage/' . $member->profile_photo) }}" alt="">@else<span class="ul-face" aria-hidden="true">{{ $letters($member->name) }}</span>@endif
                                    <div><a href="{{ route('collector.members.show', $member) }}">{{ $member->name }}</a><span class="la-sub">{{ $member->membership_number }} · {{ $member->zone?->name }}</span></div>
                                </div></td>
                                <td data-label="{{ __('phone') }}">@include('collector.partials.tel', ['person' => $member])</td>
                                <td data-label="{{ __('pc_savings') }}" class="num"><span class="money">{{ format_amount($member->deposited - $member->withdrawn) }} CDF</span></td>
                                <td data-label="{{ __('cp_left') }}" @class(['num', 'cp-none' => $owed->total <= 0])><div>@if ($owed->total > 0)<span class="money">{{ format_amount($owed->remaining) }} CDF</span>@if ($owed->penalties > 0)<span class="la-sub la-warn">{{ __('la_penalties', ['amount' => format_amount($owed->penalties)]) }}</span>@endif @else<span class="la-sub">{{ __('ul_loan_none') }}</span>@endif</div></td>
                                <td data-label="{{ __('cp_due_now') }}" @class(['num', 'cp-none' => $owed->total <= 0])><div>@if ($owed->due > 0)<strong class="money">{{ format_amount($owed->due) }} CDF</strong>@if ($owed->late_days)<br><span class="ul-late">{{ __('lo_late_since', ['count' => $owed->late_days]) }}</span>@endif @elseif ($owed->next)<span class="la-sub">{{ __('cp_next', ['date' => $owed->next->format('d/m/Y')]) }}</span>@else - @endif</div></td>
                                <td><div class="la-acts">
                                    @if (offers('credit'))@if ($owed->total > 0)<a class="sd-btn light" href="{{ route('collector.payments.collect', ['user_id' => $member->id]) }}" aria-label="{{ __('pc_collect') }} {{ $member->name }}">{{ __('pc_collect') }}</a>@endif @endif
                                    @if (offers('savings'))<a class="sd-btn light" href="{{ route('collector.savings.create', ['user_id' => $member->id]) }}" aria-label="{{ __('pc_savings') }} {{ $member->name }}">{{ __('pc_savings') }}</a>@endif
                                </div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @include('admin.loans.partials.pages', ['list' => $members])
            @endif
        </div>
    @endif
</div>
@endsection
