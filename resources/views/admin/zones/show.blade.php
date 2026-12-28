@extends('layouts.app')

@section('title', $zone->name . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@include('partials.form-styles')
@include('partials.detail-styles')

@php $money = fn ($amount) => number_format((float) $amount, 0, ',', ' '); $inUse = $figures->members || $zone->collectors->isNotEmpty(); @endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ $zone->name }}</h1>
            <p><span @class(['sd-state', 'off' => ! $zone->is_active])>{{ __($zone->is_active ? 'zs_state_on' : 'zs_state_off') }}</span> · {{ $zone->code }}@if ($zone->description) · {{ $zone->description }}@endif</p>
        </div>
        <div class="sd-actions">
            <a class="sd-btn light" href="{{ route('admin.zones.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
            <a class="sd-btn" href="{{ route('admin.zones.edit', $zone) }}"><i class="fas fa-pen" aria-hidden="true"></i>{{ __('edit') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('cl_members') => $figures->members,
        __('savings') => [$figures->savings, 'CDF'],
        __('zn_left') => [$figures->left, 'CDF'],
        __('zs_late') => $figures->late,
    ]])

    <div class="fm">
        <section class="sd-box">
            <div class="sd-top"><h2>{{ __('zs_members') }}</h2>@if ($figures->members)<a href="{{ route('admin.users.index', ['zone' => $zone->id, 'role' => 'member']) }}">{{ __('view_all') }}</a>@endif</div>
            @if ($members->isEmpty())<p class="sd-done">{{ __('zs_none') }}</p>
            @else
                <table class="la-table">
                    <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('phone') }}</th><th class="num">{{ __('savings') }}</th><th class="num">{{ __('zn_left') }}</th></tr></thead>
                    <tbody>
                        @foreach ($members as $member)
                            @php $late = (int) $member->loanApplications->max('late_days'); @endphp
                            <tr>
                                <td data-label="{{ __('ad_member') }}"><div><a href="{{ route('admin.users.show', $member) }}">{{ $member->name }}</a><span class="la-sub">{{ $member->membership_number }}@if ($member->status !== 'active') · {{ translate_status($member->status) }}@endif</span></div></td>
                                <td data-label="{{ __('phone') }}">@if ($member->phone_number)<a class="la-nw" href="tel:{{ $member->phone_number }}">{{ $member->phone_number }}</a>@else<span class="ul-none">{{ __('ul_no_phone') }}</span>@endif</td>
                                <td data-label="{{ __('savings') }}" class="num"><span class="money">{{ $money($member->approved_savings) }} CDF</span></td>
                                <td data-label="{{ __('zn_left') }}" class="num"><div><span class="money">{{ $money($member->loanApplications->sum(fn ($loan) => $loan->collectionSummary()['remaining'])) }} CDF</span>@if ($late)<br><span class="ul-late">{{ __('lo_late_since', ['count' => $late]) }}</span>@endif</div></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @include('admin.loans.partials.pages', ['list' => $members])
            @endif
        </section>

        <aside class="fm-side">
            <section class="sd-box dt-side">
                <h2>{{ __('zn_collectors') }}</h2>
                @forelse ($zone->collectors as $collector)
                    <div class="dt-links"><a href="{{ route('admin.collectors.show', $collector) }}">{{ $collector->name }}</a><p>{{ $collector->phone_number ?: __('ul_no_phone') }}@if ($collector->status !== 'active') · {{ translate_status($collector->status) }}@endif</p></div>
                @empty
                    <p>{{ __('zs_no_collector') }}</p>
                    <a class="sd-btn light" href="{{ route('admin.collectors.index') }}">{{ __('zs_choose') }}</a>
                @endforelse
            </section>
            <section class="sd-box dt-side">
                <h2>{{ __('actions') }}</h2>
                @if ($zone->is_active)<a class="sd-btn light" href="{{ route('admin.users.create', ['zone' => $zone->id]) }}">{{ __('zs_add') }}</a>@endif
                <form method="POST" action="{{ route('admin.zones.toggle-status', $zone) }}" @if ($zone->is_active) onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('zn_sure_off', ['name' => $zone->name])) }})" @endif>
                    @csrf
                    <button type="submit" class="sd-btn light">{{ __($zone->is_active ? 'deactivate' : 'activate') }}</button>
                </form>
                @if ($inUse)<p>{{ __('zs_kept') }}</p>
                @else
                    <form method="POST" action="{{ route('admin.zones.destroy', $zone) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('zn_sure_delete', ['name' => $zone->name])) }})">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="sd-btn light danger">{{ __('delete') }}</button>
                    </form>
                @endif
            </section>
        </aside>
    </div>
</div>
@endsection
