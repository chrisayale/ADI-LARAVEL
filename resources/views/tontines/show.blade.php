@extends('layouts.app')

@section('title', $tontine->name . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('partials.form-styles')
@include('partials.group-styles')

@php
    $admin = auth()->user()->hasRole('admin');
    $running = $tontine->status === 'running';
    $payments = $entries['payment'] ?? collect();
    $unpaid = $members->reject(fn ($member) => isset($payments[$member->id]) || ! $tontine->owes($member->position, $round->number));
    $decisions = array_filter(\App\Models\Tontine::DECISIONS, fn ($how) => $how === $tontine->decided_by || ! in_array($how, \App\Models\Tontine::AUTOMATIC, true));
@endphp

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ $tontine->name }}</h1><p>{{ $tontine->money($tontine->amount) }} · {{ __("tn_{$tontine->frequency}") }} · {{ __("tn_status_{$tontine->status}") }}@if ($tontine->cycle > 1) · {{ __('tn_cycle', ['number' => $tontine->cycle]) }}@endif</p>@if ($tontine->decided_by)<p>{{ __('tn_decided_was', ['how' => __("tn_by_{$tontine->decided_by}")]) }}</p>@endif</div>
        <a class="sd-btn light" href="{{ route('tontines.index') }}">{{ __('tn_all') }}</a>
    </div>

    @if ($tontine->status === 'draft')
        @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif
        <section class="sd-box">
            <h2>{{ __('tn_order') }}</h2>
            <p class="fm-intro">{{ __('tn_order_text') }}</p>
            @if ($admin)
                <form class="fm gr-form" method="POST" action="{{ route('tontines.prepare', $tontine) }}">
                    @csrf
                    @method('PUT')
                    <table class="la-table">
                        <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('tn_round') }}</th><th>{{ __('tn_newcomer') }}</th><th>{{ __('tn_project') }}@if ($tontine->needs_project) <b aria-hidden="true">*</b>@endif</th></tr></thead>
                        <tbody>
                            @foreach ($members as $member)
                                @php $past = $pasts[$member->user_id] ?? null; $who = $member->label(); $line = "lines.{$member->id}"; $field = "lines[{$member->id}]"; @endphp
                                <tr>
                                    <td data-label="{{ __('ad_member') }}"><div><strong>{{ $who }}</strong>@if ($past)<span @class(['la-sub', 'la-warn' => $past->late > 0])>{{ $past->late ? trans_choice('tn_past_late', $past->late, ['count' => $past->late]) : __('tn_past_good') }}</span>@endif</div></td>
                                    <td data-label="{{ __('tn_round') }}"><div><input class="fm-input gr-small" type="number" min="1" max="{{ $members->count() }}" name="{{ $field }}[position]" value="{{ old("{$line}.position", $member->position) }}" required aria-label="{{ __('tn_round') }} {{ $who }}"><span class="la-sub">{{ $tontine->dateOf($member->position)->format('d/m/Y') }}</span></div></td>
                                    <td data-label="{{ __('tn_newcomer') }}">@if ($member->hand === 1)<label class="gr-tick"><input type="checkbox" name="{{ $field }}[newcomer]" value="1" @checked(old('lines') ? old("{$line}.newcomer") : $member->newcomer) aria-label="{{ __('tn_newcomer') }} {{ $member->user->name }}"></label>@else—@endif</td>
                                    <td data-label="{{ __('tn_project') }}"><div class="gr-project"><input class="fm-input gr-in" type="text" maxlength="255" name="{{ $field }}[project]" value="{{ old("{$line}.project", $member->project) }}" aria-label="{{ __('tn_project') }} {{ $who }}"><select class="fm-input gr-in" name="{{ $field }}[kind]" aria-label="{{ __('tn_project_kind') }} {{ $who }}">@foreach (\App\Models\Tontine::PROJECT_KINDS as $kind)<option value="{{ $kind }}" @selected(old("{$line}.kind", $member->project_kind) === $kind)>{{ __("tn_kind_{$kind}") }}</option>@endforeach</select></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    <p class="fm-intro" style="margin-top: 16px">{{ __('tn_newcomer_text') }}</p>
                    <label for="decided_by">{{ __('tn_decided_by') }} <b aria-hidden="true">*</b></label>
                    <select class="fm-input" id="decided_by" name="decided_by" required style="max-width: 420px"><option value="">{{ __('tn_choose') }}</option>@foreach ($decisions as $how)<option value="{{ $how }}" @selected(old('decided_by', $tontine->decided_by) === $how)>{{ __("tn_by_{$how}") }}</option>@endforeach</select>
                    <p class="fm-intro" style="margin-top: 8px">{{ __('tn_decided_text') }}</p>
                    <div class="sd-actions" style="margin-top: 20px">
                        <button class="sd-btn light" type="submit">{{ __('tn_save_order') }}</button>
                        <button class="sd-btn light" type="submit" name="then" value="draw" formnovalidate><i class="fas fa-shuffle" aria-hidden="true"></i>{{ __('tn_draw') }}</button>
                        <button class="sd-btn" type="submit" name="then" value="start" onclick="return ! this.form.reportValidity() ? false : confirm({{ \Illuminate\Support\Js::from(__('tn_start_sure')) }})">{{ __('tn_start') }}</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('tontines.destroy', $tontine) }}" style="margin-top: 14px" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('tn_delete_sure')) }})">@csrf @method('DELETE')<button class="gr-x" type="submit">{{ __('tn_delete') }}</button></form>
            @else
                <ol>@foreach ($members as $member)<li>{{ $member->label() }}</li>@endforeach</ol>
            @endif
        </section>
        @if ($admin)
            <form class="fm gr-form" method="POST" action="{{ route('tontines.members', $tontine) }}">
                @csrf
                @method('PUT')
                @include('partials.pick-members', ['members' => $choosable, 'selected' => $members->pluck('user_id')->unique()->all(), 'hands' => $members->countBy('user_id')->all(), 'text' => __('tn_change_members')])
                <div class="fm-send"><button class="sd-btn light" type="submit">{{ __('tn_save_members') }}</button></div>
            </form>
        @endif
    @else
        @if ($tontine->status === 'finished')
            <section class="sd-box">
                <h2>{{ __('tn_next_cycle') }}</h2>
                @if ($tontine->next)
                    <p><a href="{{ route('tontines.show', $tontine->next) }}">{{ __('tn_see_next', ['number' => $tontine->next->cycle]) }}</a></p>
                @elseif ($admin)
                    <p class="fm-intro">{{ __('tn_next_text') }}</p>
                    @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif
                    <form class="fm gr-form" method="POST" action="{{ route('tontines.renew', $tontine) }}">
                        @csrf
                        <div class="gr-services">
                            @foreach (['reverse', 'shift'] as $way)<label class="gr-service"><input type="radio" name="rotation" value="{{ $way }}" required @checked(old('rotation', 'reverse') === $way)><span><strong>{{ __("tn_{$way}") }}</strong><span>{{ __("tn_{$way}_text") }}</span></span></label>@endforeach
                        </div>
                        <label for="starts_on" style="margin-top: 18px">{{ __('tn_starts_on') }} <b aria-hidden="true">*</b></label>
                        <input class="fm-input" style="max-width: 260px" type="date" id="starts_on" name="starts_on" required value="{{ old('starts_on', max(today(), $tontine->dateOf($members->count() + 1))->format('Y-m-d')) }}">
                        <div class="fm-send" style="margin: 18px 0 0"><button class="sd-btn" type="submit"><i class="fas fa-rotate" aria-hidden="true"></i>{{ __('tn_renew') }}</button></div>
                    </form>
                @else
                    <p>{{ __('tn_next_admin') }}</p>
                @endif
            </section>
        @endif
        @include('admin.loans.partials.figures', ['figures' => [
            __('tn_pot') => [$round->pot, $tontine->currency, 'exact' => true],
            __('tn_collected') => [$round->collected, $tontine->currency, 'exact' => true],
            __('tn_given_already') => [$round->given, $tontine->currency, 'exact' => true],
            __('tn_fines') => [$rounds->sum('fines'), $tontine->currency, 'exact' => true],
        ]])

        <section class="sd-box">
            <h2>{{ __('tn_round_of', ['number' => $round->number, 'count' => $rounds->count(), 'name' => $round->member->label()]) }}</h2>
            <p class="fm-intro">{{ __('tn_round_date', ['date' => $round->date->format('d/m/Y')]) }} · {{ trans_choice('tn_payers', $payments->count(), ['count' => $payments->count(), 'all' => $round->payable]) }}</p>
            @if ($running && $round->left > 0 && ($behind = $standing->filter(fn ($line) => $line->member->user_id === $round->member->user_id)->sum('owed')) > 0)<p class="gr-note" role="note">{{ __('tn_receiver_owes', ['name' => $round->member->label(), 'amount' => $tontine->money($behind)]) }}</p>@endif

            @if ($running && $round->left > 0)
                <form class="fm gr-form" method="POST" action="{{ route('tontines.payout', $tontine) }}" style="margin-bottom: 24px" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('tn_give_sure', ['amount' => $tontine->money($round->left), 'name' => $round->member->label()])) }})">
                    @csrf
                    <input type="hidden" name="round" value="{{ $round->number }}">
                    <input type="hidden" name="expected" value="{{ $round->left }}">
                    @if ($round->collected < $round->pot)<label class="gr-check"><input type="checkbox" name="incomplete" value="1" required><span>{{ __('tn_incomplete', ['amount' => $tontine->money($round->pot - $round->collected)]) }}</span></label>@endif
                    <button @class(['sd-btn', 'light' => $round->collected < $round->pot]) type="submit"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('tn_give', ['amount' => $tontine->money($round->left)]) }}</button>
                </form>
            @endif

            @if ($running && $unpaid->isNotEmpty())
                <form class="fm gr-form" method="POST" action="{{ route('tontines.pay', $tontine) }}">
                    @csrf
                    <input type="hidden" name="round" value="{{ $round->number }}">
                    <h3 style="font-size: 1.05rem">{{ __('tn_who_paid') }}</h3>
                    <div class="gr-pick">@foreach ($unpaid as $member)<label><input type="checkbox" name="members[]" value="{{ $member->id }}"><span>{{ $member->label() }}</span><small>{{ $member->user->membership_number }}</small></label>@endforeach</div>
                    @if ($late && $tontine->late_fine > 0)<label class="gr-check"><input type="checkbox" name="fine" value="1" checked><span>{{ __('tn_with_fine', ['amount' => $tontine->money($tontine->late_fine)]) }}</span></label>@endif
                    <div class="fm-send" style="margin: 18px 0 0"><button class="sd-btn" type="submit"><i class="fas fa-check" aria-hidden="true"></i>{{ __('tn_save_payments', ['amount' => $tontine->money($tontine->amount)]) }}</button></div>
                </form>
            @endif

            @if ($payments->isNotEmpty())
                <table class="la-table" style="margin-top: 20px">
                    <thead><tr><th>{{ __('ad_member') }}</th><th>{{ __('tn_paid_on') }}</th><th class="num">{{ __('ad_amount') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                    <tbody>
                        @foreach ($members as $member)
                            @continue(! $payment = $payments[$member->id] ?? null)
                            @php $fine = $entries['fine'][$member->id] ?? null; @endphp
                            <tr>
                                <td data-label="{{ __('ad_member') }}"><strong>{{ $member->label() }}</strong></td>
                                <td data-label="{{ __('tn_paid_on') }}">{{ $payment->paid_on->format('d/m/Y') }}</td>
                                <td data-label="{{ __('ad_amount') }}" class="num"><div><span class="money">{{ $tontine->money($payment->amount) }}</span>@if ($fine)<span class="la-sub">{{ __('tn_plus_fine', ['amount' => $tontine->money($fine->amount)]) }}</span>@endif</div></td>
                                <td>@if ($running && $round->left >= $payment->amount)<form class="la-acts" method="POST" action="{{ route('tontines.cancel', [$tontine, $payment]) }}">@csrf @method('DELETE')<button class="gr-x" type="submit" aria-label="{{ __('av_undo') }} {{ $member->label() }}">{{ __('av_undo') }}</button></form>@endif</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </section>

        <section class="sd-box">
            <h2>{{ __('tn_standing') }}</h2>
            <p class="fm-intro">{{ __('tn_standing_text') }}</p>
            <form class="gr-form" method="POST" action="{{ route('tontines.projects', $tontine) }}">
                @csrf
                @method('PUT')
                <table class="la-table">
                    <thead><tr><th>{{ __('ad_member') }}</th><th class="num">{{ __('tn_has_paid') }}</th><th class="num">{{ __('tn_has_received') }}</th><th class="num">{{ __('tn_owes') }}</th>@if ($members->whereNotNull('project')->isNotEmpty())<th>{{ __('tn_project') }}</th>@endif</tr></thead>
                    <tbody>
                        @foreach ($standing as $line)
                            <tr>
                                <td data-label="{{ __('ad_member') }}"><div><strong>{{ $line->member->label() }}</strong><span class="la-sub">{{ __('tn_round') }} {{ $line->member->position }}@if ($line->member->newcomer) · {{ __('tn_newcomer') }}@endif</span></div></td>
                                <td data-label="{{ __('tn_has_paid') }}" class="num"><span class="money">{{ $tontine->money($line->paid) }}</span></td>
                                <td data-label="{{ __('tn_has_received') }}" class="num"><span class="money">{{ $tontine->money($line->received) }}</span></td>
                                <td data-label="{{ __('tn_owes') }}" class="num"><div><span @class(['money', 'la-warn' => $line->owed > 0])>{{ $tontine->money($line->owed) }}</span>@if ($line->owed > 0 && $standing->contains(fn ($other) => $other->member->user_id === $line->member->user_id && $other->received > 0))<span class="la-sub la-warn">{{ __('tn_already_received') }}</span>@endif</div></td>
                                @if ($members->whereNotNull('project')->isNotEmpty())
                                    <td data-label="{{ __('tn_project') }}">@if ($line->member->project)<div class="gr-project"><span>{{ $line->member->project }}<span class="la-sub">{{ __("tn_kind_{$line->member->project_kind}") }}</span></span><select class="fm-input gr-in" name="states[{{ $line->member->id }}]" aria-label="{{ __('tn_project_state') }} {{ $line->member->label() }}">@foreach (\App\Models\Tontine::PROJECT_STATES as $state)<option value="{{ $state }}" @selected($line->member->project_state === $state)>{{ __("tn_state_{$state}") }}</option>@endforeach</select></div>@else—@endif</td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($members->whereNotNull('project')->isNotEmpty())<div class="fm-send" style="margin: 18px 0 0"><button class="sd-btn light" type="submit">{{ __('tn_save_projects') }}</button></div>@endif
            </form>
        </section>

        <section class="sd-box">
            <h2>{{ __('tn_calendar') }}</h2>
            <table class="la-table">
                <thead><tr><th>{{ __('tn_round') }}</th><th>{{ __('ad_date') }}</th><th>{{ __('tn_receiver') }}</th><th class="num">{{ __('tn_collected') }}</th><th class="num">{{ __('tn_given_already') }}</th></tr></thead>
                <tbody>
                    @foreach ($rounds as $line)
                        <tr>
                            <td data-label="{{ __('tn_round') }}"><a href="{{ route('tontines.show', ['tontine' => $tontine, 'round' => $line->number]) }}" @if ($line->number === $round->number) aria-current="true" @endif>{{ __('tn_round') }} {{ $line->number }}</a></td>
                            <td data-label="{{ __('ad_date') }}">{{ $line->date->format('d/m/Y') }}</td>
                            <td data-label="{{ __('tn_receiver') }}">{{ $line->member->label() }}</td>
                            <td data-label="{{ __('tn_collected') }}" class="num"><span class="money">{{ $tontine->money($line->collected) }}</span></td>
                            <td data-label="{{ __('tn_given_already') }}" class="num"><span class="money">{{ $tontine->money($line->given) }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>
    @endif
</div>
@endsection
@include('partials.send-once')
