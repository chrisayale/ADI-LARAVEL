@extends('layouts.app')

@section('title', $cycle->name . ' - ' . __('av_meeting_number', ['number' => $meeting->number]))

@include('admin.loans.partials.styles')
@include('partials.form-styles')
@include('partials.group-styles')

@php
    $open = $meeting->closed_at === null;
    $first = $meeting->number === 1 && $cycle->previous_cycle_id;
    $withSocial = $cycle->social_contribution > 0;
    $lending = $meeting->number >= $cycle->first_loan_meeting;
    $line = fn ($member, $type) => ($sheet[$member->id] ?? collect())->firstWhere('type', $type);
    $url = fn ($action) => route("avec.meetings.{$action}", [$cycle, $meeting]);
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('av_meeting_number', ['number' => $meeting->number]) }}</h1><p>{{ $cycle->name }} · {{ $meeting->held_on->format('d/m/Y') }} · {{ __($open ? 'av_in_progress' : 'av_meeting_closed') }}</p></div>
        <a class="sd-btn light" href="{{ route('avec.show', $cycle) }}">{{ __('av_back') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('av_credit_before') => [$before?->credit_balance ?? 0, $cycle->currency, 'exact' => true],
        __($open ? 'av_credit_now' : 'av_fund_credit') => [$credit, $cycle->currency, 'exact' => true],
        __('av_social_before') => [$before?->social_balance ?? 0, $cycle->currency, 'exact' => true],
        __($open ? 'av_social_now' : 'av_fund_social') => [$social, $cycle->currency, 'exact' => true],
    ]])

    @if ($open)<p class="gr-note">{{ __('av_recall') }}</p>@endif

    <section class="sd-box" id="sheet">
        <h2>{{ __('av_step_sheet') }}</h2>
        <p class="fm-intro">{{ $first ? __('av_sheet_first') : __('av_sheet_text', ['price' => $cycle->money($cycle->share_price), 'max' => $cycle->max_shares]) }}</p>
        <form class="fm gr-form" method="POST" action="{{ $url('sheet') }}">
            @csrf
            @method('PUT')
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('av_presence') }}</th>@if ($withSocial)<th>{{ __('av_contributions') }}</th>@endif<th>{{ __('av_shares_bought') }}</th><th class="num">{{ __('av_shares_held') }}</th></tr></thead>
                <tbody>
                    @foreach ($open ? $active : $members as $member)
                        @php
                            $presence = $meeting->attendance[$member->id] ?? ($open ? 'present' : 'absent');
                            $bought = $line($member, 'shares')?->shares ?? 0;
                            $paid = $withSocial ? (int) round(($line($member, 'social')?->amount ?? 0) / $cycle->social_contribution) : 0;
                            if ($open && $meeting->attendance === null) { $paid = 1; }
                        @endphp
                        <tr>
                            <td data-label="{{ __('ad_member') }}"><div><strong>{{ $member->number }}. {{ $member->user->name }}</strong>@if ($open && $withSocial && $member->arrears)<span class="la-sub la-warn">{{ trans_choice('av_arrears', $member->arrears, ['count' => $member->arrears]) }}</span>@endif</div></td>
                            @if ($open)
                                <td data-label="{{ __('av_presence') }}"><select class="fm-input gr-in" name="lines[{{ $member->id }}][presence]" aria-label="{{ __('av_presence') }} {{ $member->user->name }}">@foreach (\App\Models\AvecMeeting::PRESENCE as $value)<option value="{{ $value }}" @selected(old("lines.{$member->id}.presence", $presence) === $value)>{{ __("av_presence_{$value}") }}</option>@endforeach</select></td>
                                @if ($withSocial)<td data-label="{{ __('av_contributions') }}"><input class="fm-input gr-small" type="number" min="0" max="{{ $member->arrears + 1 }}" name="lines[{{ $member->id }}][social]" value="{{ old("lines.{$member->id}.social", $paid) }}" aria-label="{{ __('av_contributions') }} {{ $member->user->name }}"></td>@endif
                                <td data-label="{{ __('av_shares_bought') }}"><input class="fm-input gr-small" type="number" min="0" @unless ($first) max="{{ $cycle->max_shares }}" @endunless name="lines[{{ $member->id }}][shares]" value="{{ old("lines.{$member->id}.shares", $bought) }}" aria-label="{{ __('av_shares_bought') }} {{ $member->user->name }}"></td>
                            @else
                                <td data-label="{{ __('av_presence') }}">{{ __("av_presence_{$presence}") }}</td>
                                @if ($withSocial)<td data-label="{{ __('av_contributions') }}">{{ $paid }}</td>@endif
                                <td data-label="{{ __('av_shares_bought') }}">{{ $bought }}</td>
                            @endif
                            <td data-label="{{ __('av_shares_held') }}" class="num">{{ (int) $member->held }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            @if ($open)<div class="fm-send" style="margin: 20px 0 0"><button class="sd-btn" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ __('av_save_sheet') }}</button></div>@endif
        </form>
    </section>

    @if ($open)
        <section class="sd-box gr-tools" id="loans">
            <h2>{{ __('av_step_loans') }}</h2>
            <details @if ($loans->isNotEmpty()) open @endif>
                <summary>{{ __('av_repay') }} ({{ $loans->count() }})</summary>
                @forelse ($loans as $loan)
                    @php $payoff = $loan->payoff($meeting->held_on); $same = $loan->avec_meeting_id === $meeting->id; @endphp
                    <form class="fm gr-form" method="POST" action="{{ $url('repay') }}">
                        @csrf
                        <input type="hidden" name="loan_id" value="{{ $loan->id }}">
                        <label for="repay_{{ $loan->id }}">{{ $loan->member->user->name }} · {{ __('av_owes', ['amount' => $cycle->money($loan->balance()), 'date' => $loan->due_on->format('d/m/Y')]) }}</label>
                        @if ($loan->late_periods)<p class="fm-error">{{ __('av_late_added', ['amount' => $cycle->money($loan->late_fees)]) }}</p>@endif
                        @if ($same)<p class="fm-help">{{ __('av_e_same_meeting') }}</p>
                        @else
                            <div class="fm-with"><input class="fm-input" style="max-width: 240px" type="number" id="repay_{{ $loan->id }}" name="amount" min="0.01" max="{{ $payoff }}" step="0.01" inputmode="decimal" required><button class="sd-btn" type="submit">{{ __('av_received_money') }}</button></div>
                            <p class="fm-help">{{ __('av_to_close', ['amount' => $cycle->money($payoff)]) }}@if ($payoff < $loan->balance()) {{ __('av_rebate', ['amount' => $cycle->money($loan->balance() - $payoff)]) }}@endif</p>
                        @endif
                    </form>
                @empty<p class="sd-done">{{ __('av_no_loan') }}</p>@endforelse
            </details>
            <details>
                <summary>{{ __('av_lend') }}</summary>
                @if (! $lending)<p class="sd-done">{{ __('av_e_first_loan', ['number' => $cycle->first_loan_meeting]) }}</p>
                @else
                    <p class="fm-intro">{{ __('av_lend_text', ['amount' => $cycle->money($credit), 'times' => $cycle->loan_multiple]) }}</p>
                    <form class="fm gr-form" method="POST" action="{{ $url('lend') }}">
                        @csrf
                        <div class="fm-grid">
                            <div><label for="lend_member">{{ __('ad_member') }}</label><select class="fm-input" id="lend_member" name="member_id" required><option value="">{{ __('sr_choose') }}</option>@foreach ($active->whereNotIn('id', $loans->pluck('avec_member_id')) as $member)@if ($member->held > 0)<option value="{{ $member->id }}">{{ $member->user->name }} · {{ __('av_max', ['amount' => $cycle->money($member->held * $cycle->share_price * $cycle->loan_multiple)]) }}</option>@endif @endforeach</select></div>
                            <div><label for="lend_amount">{{ __('ad_amount') }} ({{ $cycle->currency }})</label><input class="fm-input" type="number" id="lend_amount" name="amount" min="0.01" step="0.01" inputmode="decimal" required></div>
                            <div><label for="lend_months">{{ __('av_months') }}</label><select class="fm-input" id="lend_months" name="months">@for ($i = $cycle->max_loan_months; $i >= 1; $i--)<option value="{{ $i }}">{{ trans_choice('av_count_months', $i, ['count' => $i]) }}@if ($cycle->monthly_fee > 0) · {{ __('av_fee_of', ['part' => format_amount($cycle->monthly_fee * $i)]) }}@endif</option>@endfor</select></div>
                            <div><label for="lend_purpose">{{ __('av_purpose') }}</label><input class="fm-input" id="lend_purpose" name="purpose" maxlength="255"></div>
                        </div>
                        <div class="fm-send" style="margin: 18px 0 0"><button class="sd-btn" type="submit">{{ __('av_give_loan') }}</button></div>
                    </form>
                @endif
            </details>
        </section>

        <section class="sd-box gr-tools" id="others">
            <h2>{{ __('av_step_others') }}</h2>
            @foreach (['fine' => true, 'grant' => $withSocial || $social > 0, 'withdraw' => true, 'leave' => true] as $action => $shown)
                @continue(! $shown)
                <details>
                    <summary>{{ __("av_do_{$action}") }}</summary>
                    <p class="fm-intro">{{ __("av_do_{$action}_text") }}</p>
                    <form class="fm gr-form" method="POST" action="{{ $url($action) }}" @if ($action === 'leave') onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('av_leave_sure')) }})" @endif>
                        @csrf
                        <div class="gr-three">
                            <div><label for="{{ $action }}_member">{{ __('ad_member') }}</label><select class="fm-input" id="{{ $action }}_member" name="member_id" required><option value="">{{ __('sr_choose') }}</option>@foreach ($active as $member)<option value="{{ $member->id }}">{{ $member->user->name }}@if ($action === 'withdraw') · {{ trans_choice('av_count_shares', (int) $member->held, ['count' => (int) $member->held]) }}@endif</option>@endforeach</select></div>
                            @if ($action === 'withdraw')<div><label for="withdraw_shares">{{ __('av_shares') }}</label><input class="fm-input" type="number" id="withdraw_shares" name="shares" min="1" required></div>@endif
                            @if ($action === 'fine')<div><label for="fine_reason">{{ __('av_reason') }}</label><input class="fm-input" id="fine_reason" name="reason" maxlength="255" list="fine_reasons" required><datalist id="fine_reasons">@foreach (\App\Models\AvecCycle::FINES as $fine)<option value="{{ __("av_fine_{$fine}") }}">{{ isset($cycle->rules['fines'][$fine]) ? $cycle->money($cycle->rules['fines'][$fine]) : '' }}</option>@endforeach</datalist></div>@endif
                            @if ($action === 'grant')<div><label for="grant_reason">{{ __('av_reason') }}</label><input class="fm-input" id="grant_reason" name="reason" maxlength="255" required></div>@endif
                            @if (in_array($action, ['fine', 'grant'], true))<div><label for="{{ $action }}_amount">{{ __('ad_amount') }} ({{ $cycle->currency }})</label><input class="fm-input" type="number" id="{{ $action }}_amount" name="amount" min="0.01" step="0.01" inputmode="decimal" required></div>@endif
                        </div>
                        <div class="fm-send" style="margin: 18px 0 0"><button class="sd-btn" type="submit">{{ __('av_save') }}</button></div>
                    </form>
                </details>
            @endforeach
        </section>
    @endif

    <section class="sd-box" id="done">
        <h2>{{ __('av_operations') }}</h2>
        @if ($operations->isEmpty())<p class="sd-done">{{ __('av_no_operation') }}</p>
        @else
            <table class="la-table">
                <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('sv_operation') }}</th><th class="num">{{ __('ad_amount') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                <tbody>
                    @foreach ($operations as $entry)
                        <tr>
                            <td data-label="{{ __('ad_member') }}">{{ isset($members[$entry->avec_member_id]) ? $members[$entry->avec_member_id]->user->name : '-' }}</td>
                            <td data-label="{{ __('sv_operation') }}"><div>{{ __("av_type_{$entry->type}") }}<span class="la-sub">{{ collect([__("av_fund_{$entry->fund}"), $entry->note])->filter()->implode(' · ') }}</span></div></td>
                            <td data-label="{{ __('ad_amount') }}" class="num"><strong class="money">{{ $entry->amount < 0 ? '−' : '+' }} {{ $cycle->money(abs($entry->amount)) }}</strong></td>
                            <td>@if ($open && in_array($entry->type, \App\Models\AvecEntry::UNDOABLE, true) && isset($members[$entry->avec_member_id]) && ! $members[$entry->avec_member_id]->left_on)<form class="la-acts" method="POST" action="{{ route('avec.meetings.undo', [$cycle, $meeting, $entry]) }}">@csrf @method('DELETE')<button class="gr-x" type="submit">{{ __('av_undo') }}</button></form>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </section>

    @if ($open)
        <section class="sd-box">
            <h2>{{ __('av_step_close') }}</h2>
            <p class="fm-intro">{{ __('av_step_close_text') }}</p>
            <form class="fm gr-form" method="POST" action="{{ $url('close') }}">
                @csrf
                <div class="gr-three">
                    <div><label for="credit">{{ __('av_counted_credit') }}</label><input class="fm-input" type="number" id="credit" name="credit" min="0" step="0.01" inputmode="decimal" value="{{ old('credit') }}" required><p class="fm-help">{{ __('av_expected', ['amount' => $cycle->money($credit)]) }}</p></div>
                    @if ($withSocial || $social > 0)<div><label for="social">{{ __('av_counted_social') }}</label><input class="fm-input" type="number" id="social" name="social" min="0" step="0.01" inputmode="decimal" value="{{ old('social') }}" required><p class="fm-help">{{ __('av_expected', ['amount' => $cycle->money($social)]) }}</p></div>@endif
                    <div><label for="note">{{ __('av_note') }}</label><input class="fm-input" id="note" name="note" maxlength="255" value="{{ old('note') }}"><p class="fm-help">{{ __('av_note_help') }}</p></div>
                </div>
                <div class="fm-send" style="margin: 20px 0 0"><button class="sd-btn" type="submit"><i class="fas fa-lock" aria-hidden="true"></i>{{ __('av_close_meeting') }}</button></div>
            </form>
        </section>
    @endif
</div>
@endsection
@include('partials.send-once')
