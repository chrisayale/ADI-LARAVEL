@extends('layouts.app')

@section('title', $cycle->name . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('partials.form-styles')
@include('partials.detail-styles')
@include('partials.group-styles')

@php
    $admin = auth()->user()->hasRole('admin');
    $missing = collect(\App\Models\AvecMember::ROLES)->filter(fn ($count, $role) => $active->where('role', $role)->count() < $count);
    $rules = $cycle->rules ?? [];
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ $cycle->name }}</h1><p>{{ __('av_cycle', ['number' => $cycle->number]) }} · {{ $cycle->starts_on->format('d/m/Y') }} - {{ $cycle->ends_on->format('d/m/Y') }} · {{ __("av_status_{$cycle->status}") }}</p></div>
        <div class="sd-actions">
            @if ($openMeeting)<a class="sd-btn" href="{{ route('avec.meetings.show', [$cycle, $openMeeting]) }}">{{ __('av_continue', ['number' => $openMeeting->number]) }}</a>@endif
            @if ($admin && $cycle->isOpen() && ! $openMeeting && $meetings->isNotEmpty())<a class="sd-btn light" href="{{ route('avec.closing', $cycle) }}">{{ __('av_share_out') }}</a>@endif
            @if ($admin && ! $cycle->isOpen() && ! $cycle->next)<a class="sd-btn" href="{{ route('avec.create', ['previous' => $cycle->id]) }}">{{ __('av_start_next') }}</a>@endif
            <a class="sd-btn light" href="{{ route('avec.index') }}">{{ __('av_all') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('av_fund_credit') => [$credit, $cycle->currency, 'exact' => true],
        __('av_fund_social') => [$social, $cycle->currency, 'exact' => true],
        __('av_lent') => [$lent, $cycle->currency, 'exact' => true],
        __('av_shares') => $members->sum('held'),
    ]])

    @if ($cycle->isOpen())
        @if ($active->count() < 15 || $active->count() > 25)<p class="gr-note">{{ __('av_size', ['count' => $active->count()]) }}</p>@endif
        @if ($missing->isNotEmpty())<p class="gr-note">{{ __('av_missing_roles', ['roles' => $missing->keys()->map(fn ($role) => __("av_role_{$role}"))->implode(', ')]) }}</p>@endif
        @if (! $openMeeting)
            <section class="sd-box">
                <h2>{{ __('av_start_meeting') }}</h2>
                <form class="fm gr-form" method="POST" action="{{ route('avec.meetings.store', $cycle) }}">
                    @csrf
                    <label for="held_on">{{ __('av_held_on') }}</label>
                    <div class="fm-with"><input class="fm-input" style="max-width: 240px" type="date" id="held_on" name="held_on" max="{{ today()->format('Y-m-d') }}" value="{{ old('held_on', today()->format('Y-m-d')) }}" required><button class="sd-btn" type="submit">{{ __('av_open_meeting') }}</button></div>
                </form>
            </section>
        @endif
    @else
        <p class="gr-note">{{ __('av_closed_note', ['date' => $cycle->closed_at->format('d/m/Y'), 'value' => rtrim(rtrim(number_format($cycle->share_value, 3, ',', ' '), '0'), ',') . ' ' . $cycle->currency]) }}</p>
    @endif

    <section class="sd-box">
        <h2>{{ __('gr_members') }} ({{ $active->count() }})</h2>
        <table class="la-table">
            <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('av_role') }}</th>
                @if ($cycle->isOpen())<th class="num">{{ __('av_shares') }}</th><th class="num">{{ __('av_savings') }}</th><th class="num">{{ __('av_loan') }}</th>@else<th class="num">{{ __('av_received') }}</th>@endif</tr></thead>
            <tbody>
                @foreach ($members as $member)
                    @php $loan = $member->loans->first(); @endphp
                    <tr>
                        <td data-label="{{ __('ad_member') }}"><div><strong>{{ $member->number }}. {{ $member->user->name }}</strong><span class="la-sub">{{ $member->left_on ? __('av_left_on', ['date' => $member->left_on->format('d/m/Y')]) : $member->user->membership_number }}</span></div></td>
                        <td data-label="{{ __('av_role') }}">{{ $member->role ? __("av_role_{$member->role}") : '-' }}</td>
                        @if ($cycle->isOpen())
                            <td data-label="{{ __('av_shares') }}" class="num">{{ (int) $member->held }}</td>
                            <td data-label="{{ __('av_savings') }}" class="num"><span class="money">{{ $cycle->money($member->held * $cycle->share_price) }}</span></td>
                            <td data-label="{{ __('av_loan') }}" class="num">@if ($loan)<div><span class="money">{{ $cycle->money($loan->balance()) }}</span><span @class(['la-sub', 'la-warn' => $loan->due_on < today()])>{{ __('av_before', ['date' => $loan->due_on->format('d/m/Y')]) }}</span></div>@else - @endif</td>
                        @else
                            <td data-label="{{ __('av_received') }}" class="num">@if ($payout = $payouts[$member->id] ?? null)<div><strong class="money">{{ $cycle->money(-$payout->amount) }}</strong><span class="la-sub">{{ trans_choice('av_count_shares', -$payout->shares, ['count' => -$payout->shares]) }}</span></div>@else - @endif</td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
        @if ($admin && $candidates->isNotEmpty())
            <form class="fm gr-form" style="margin-top: 20px" method="POST" action="{{ route('avec.members', $cycle) }}">
                @csrf
                <label for="user_id">{{ __('av_add_member') }}</label>
                <div class="fm-with"><select class="fm-input" id="user_id" name="user_id" required><option value="">{{ __('sr_choose') }}</option>@foreach ($candidates as $person)<option value="{{ $person->id }}">{{ $person->name }} {{ $person->membership_number }}</option>@endforeach</select><button class="sd-btn light" type="submit">{{ __('av_add') }}</button></div>
            </form>
        @endif
    </section>

    @if ($admin && $cycle->isOpen())
        <section class="sd-box gr-tools">
            <details @if ($missing->isNotEmpty() && ! $openMeeting) open @endif>
                <summary>{{ __('av_committee') }}</summary>
                <p class="fm-intro">{{ __('av_committee_text') }}</p>
                <form class="fm gr-form" method="POST" action="{{ route('avec.roles', $cycle) }}">
                    @csrf
                    @method('PUT')
                    <div class="gr-three">
                        @foreach ($active as $member)
                            <div><label for="role_{{ $member->id }}">{{ $member->user->name }}</label><select class="fm-input" id="role_{{ $member->id }}" name="roles[{{ $member->id }}]"><option value="">{{ __('av_role_none') }}</option>@foreach (\App\Models\AvecMember::ROLES as $role => $count)<option value="{{ $role }}" @selected(old("roles.{$member->id}", $member->role) === $role)>{{ __("av_role_{$role}") }}</option>@endforeach</select></div>
                        @endforeach
                    </div>
                    <div class="fm-send" style="margin: 20px 0 0"><button class="sd-btn" type="submit">{{ __('av_save') }}</button></div>
                </form>
            </details>
        </section>
    @endif

    <section class="sd-box">
        <h2>{{ __('av_meetings') }}</h2>
        @if ($meetings->isEmpty())<p class="sd-done">{{ __('av_no_meeting') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('av_meeting') }}</th><th>{{ __('ad_date') }}</th><th class="num">{{ __('av_bought') }}</th><th class="num">{{ __('av_fund_credit') }}</th><th class="num">{{ __('av_fund_social') }}</th></tr></thead>
                <tbody>
                    @foreach ($meetings as $meeting)
                        <tr>
                            <td data-label="{{ __('av_meeting') }}"><a href="{{ route('avec.meetings.show', [$cycle, $meeting]) }}">{{ __('av_meeting_number', ['number' => $meeting->number]) }}</a></td>
                            <td data-label="{{ __('ad_date') }}">{{ $meeting->held_on->format('d/m/Y') }}</td>
                            <td data-label="{{ __('av_bought') }}" class="num"><span class="money">{{ $cycle->money($meeting->bought) }}</span></td>
                            @if ($meeting->closed_at)<td data-label="{{ __('av_fund_credit') }}" class="num"><span class="money">{{ $cycle->money($meeting->credit_balance) }}</span></td><td data-label="{{ __('av_fund_social') }}" class="num"><span class="money">{{ $cycle->money($meeting->social_balance) }}</span></td>
                            @else<td data-label="{{ __('sd_status') }}" colspan="2" class="num"><span class="sd-state pending">{{ __('av_in_progress') }}</span></td>@endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    <section class="sd-box">
        <div class="sd-top"><h2>{{ __('av_s_rules') }}</h2><a class="sd-btn light" href="{{ route('avec.rules', $cycle) }}" target="_blank" rel="noopener"><i class="fas fa-print" aria-hidden="true"></i>{{ __('av_print_rules') }}</a></div>
        <p class="fm-intro">{{ __('av_print_rules_text') }}</p>
        @include('partials.details', ['facts' => [
            __('av_meeting_days') => __($cycle->meeting_days === 7 ? 'av_weekly' : 'av_biweekly'),
            __('av_share_price') => $cycle->money($cycle->share_price) . ' · ' . __('av_rule_shares', ['max' => $cycle->max_shares]),
            __('av_social_contribution') => $cycle->social_contribution > 0 ? $cycle->money($cycle->social_contribution) : __('av_rule_no_social'),
            __('av_loan') => __('av_rule_loan', ['times' => $cycle->loan_multiple, 'months' => $cycle->max_loan_months, 'number' => $cycle->first_loan_meeting]),
            __('av_monthly_fee') => $cycle->monthly_fee > 0 ? format_amount($cycle->monthly_fee) . ' %' : __('av_rule_no_fee'),
            __('av_late_fee') => format_amount($cycle->late_fee) . ' %',
        ] + collect($rules['fines'] ?? [])->mapWithKeys(fn ($amount, $fine) => [__("av_fine_{$fine}") => $cycle->money($amount)])->all()])
        @foreach (['social' => 'av_social_rules', 'loans' => 'av_loan_rules', 'other' => 'av_other_rules'] as $key => $label)
            @if ($rules[$key] ?? null)<h3 style="margin: 20px 0 0; font-size: 1.05rem">{{ __($label) }}</h3><p class="gr-text">{{ $rules[$key] }}</p>@endif
        @endforeach
    </section>
</div>
@endsection
@include('partials.send-once')
