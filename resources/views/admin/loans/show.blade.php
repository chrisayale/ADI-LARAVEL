@extends('layouts.app')

@section('title', $loan->application_number . ' - ADI-digital')

@include('admin.loans.partials.styles')
@include('admin.partials.list-styles')
@include('partials.form-styles')
@include('partials.detail-styles')

@php
    $member = $loan->user;
    $units = ['daily' => ['days', 'ls_day'], 'weekly' => ['weeks', 'ls_week'], 'monthly' => ['months', 'ls_month']];
    [$many, $one] = $units[$loan->repayment_frequency ?? 'monthly'] ?? $units['monthly'];
    $length = $loan->duration_value ?? $loan->duration_months;
    $payment = (float) ($loan->adjusted_daily_amount ?: $loan->monthly_repayment ?: $loan->theoretical_daily_amount);
    $granted = in_array($loan->status, \App\Models\LoanApplication::GRANTED, true);
    $unpaid = $loan->repayments->where('status', '!=', 'paid');
    $next = $running ? $unpaid->first() : null;
    $done = $running && $loan->repayments->isNotEmpty() && $unpaid->isEmpty();
    $canReject = in_array($loan->status, ['pending', 'under_verification', 'verified', 'approved'], true) && ! $loan->incomplete;
    $tone = ['pending' => 'pending', 'under_verification' => 'pending', 'rejected' => 'off', 'defaulted' => 'off'][$loan->status] ?? '';
    $path = array_filter([
        ['ls_asked', $loan->created_at, $loan->creator?->name],
        $loan->treasurer ? ['ls_given_to', $loan->assigned_at, $loan->treasurer->name] : null,
        $loan->verified_at ? ['ls_verified', $loan->verified_at, $loan->verifier?->name] : null,
        $loan->approved_at ? ['ls_approved', $loan->approved_at, $loan->approver?->name] : null,
        $loan->disbursed_at ? ['ls_paid_out', $loan->disbursed_at, $loan->disburser?->name] : null,
        $loan->status === 'completed' ? ['ls_finished', $loan->repayments->max('paid_date'), null] : null,
        $loan->status === 'rejected' ? ['ls_rejected', $loan->rejected_at, $loan->rejector?->name] : null,
    ]);
@endphp

@push('styles')
<style>
    .ls-muted { color: var(--muted); }
    .ls-bar { height: 10px; border-radius: 5px; background: linear-gradient(#3f9a0c, #3f9a0c) no-repeat left / var(--part) 100% #e6ece8; }
    .ls-rows.long { max-height: 640px; overflow-y: auto; }
    .ls-rows.long:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    .ls-rows.long thead th { position: sticky; top: 0; background: #fff; box-shadow: inset 0 -1px var(--line); }
    .ls-rows.long tfoot > tr > * { position: sticky; bottom: 0; background: #fff; }
    .ls-rows .num { padding-right: 18px; }
    .ls-rows tfoot td { white-space: nowrap; }
    .ls-rows .num .la-sub { white-space: normal; }
    .ls-rows .la-sub span { white-space: nowrap; }
    .ls-n { white-space: nowrap; }
    .ls-n span { display: none; }
    .sd-box > h2 + .la-table { margin-top: 10px; }
    .sd tfoot th, .sd tfoot td { border-top: 2px solid #17231c; color: #17231c; font-weight: 700; font-size: 1rem; }
    .ls-late td { background: #fdf6f5; }
    .ls-next { border-color: #a9c98a; background: #f7fbf0; }
    .ls-next p { margin: 8px 0 18px; }
    .ls-path { margin: 14px 0 0; padding: 0; list-style: none; }
    .fm-side .ls-path li { display: block; position: relative; padding: 0 0 18px 28px; border: 0; }
    .ls-path li::before { content: ''; position: absolute; left: 2px; top: 6px; width: 13px; height: 13px; border-radius: 50%; background: #3f9a0c; }
    .ls-path li:not(:last-child)::after { content: ''; position: absolute; left: 8px; top: 22px; bottom: -4px; width: 1px; background: #a9b8af; }
    .ls-path li.off::before { background: #b42318; }
    .fm-side .ls-path li:last-child { padding-bottom: 0; }
    .ls-path strong, .ls-path span { display: block; }
    .ls-path span { color: var(--muted); }
    .ls-quote { margin: 18px 0 0; padding: 14px 18px; border-radius: 10px; background: #f1f5f2; overflow-wrap: anywhere; }
    .ls-quote strong { display: block; }
    .ls-quote.off { background: #fdf1f0; }
    @media (max-width: 640px) {
        .ls-next .sd-actions .sd-btn { width: 100%; }
        .ls-rows .num { padding-right: 0; }
        .ls-n { font-weight: 700; }
        .ls-n span { display: inline; }
        .ls-rows.long tfoot > tr > * { position: static; }
        .sd tfoot .ls-total { display: block; border: 0; } .sd tfoot .ls-blank { display: none; }
        .sd tfoot td { border: 0; }
        .ls-late { padding-inline: 10px !important; background: #fdf6f5; }
    }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ $member?->name ?? __('ad_deleted') }}</h1>
            <p><span class="sd-state {{ $tone }}">{{ $loan->incomplete ? __('lr_incomplete') : translate_status($loan->status) }}</span> · {{ $loan->application_number }} · {{ $loan->created_at->format('d/m/Y') }}@if ($lateDays) · <span class="ul-late">{{ __('lo_late_since', ['count' => $lateDays]) }}</span>@endif</p>
        </div>
        <a class="sd-btn light" href="{{ route($granted ? 'admin.loans.index' : 'admin.loans.applications') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
    </div>

    @include('admin.loans.partials.figures', ['figures' => $granted ? [
        __('la_lent') => [$loan->amount_approved, 'CDF'],
        __('la_repaid') => [$sums['paid'], 'CDF'],
        __('la_left') => [$sums['remaining'], 'CDF'],
        __('penalties') => [$sums['penalties'], 'CDF'],
    ] : [
        __('la_asked') => [$loan->amount_applied, 'CDF'],
        __('ls_every') => [$payment, 'CDF'],
        __('duration') => [$length ?? 0, __($many)],
    ]])

    <div class="fm">
        <div>
            <section class="sd-box ls-next">
                <h2>{{ __('ls_next') }}</h2>
                @if ($loan->status === 'pending' && $loan->incomplete)
                    <p>{{ __('ls_do_complete') }}</p>
                    <div class="sd-actions"><a class="sd-btn" href="{{ route('admin.loans.complete', $loan) }}">{{ __('lr_complete') }}</a></div>
                @elseif ($loan->status === 'pending')
                    <p>{{ __('ls_do_assign') }}</p>
                    <div class="sd-actions"><button type="button" class="sd-btn" data-assign="{{ route('admin.loans.assign-treasurer', $loan) }}" data-name="{{ $member?->name }}">{{ __('assign_treasurer') }}</button>
                @elseif ($loan->status === 'under_verification')
                    <p>{{ __('ls_do_verify', ['name' => $loan->treasurer?->name ?? __('treasurer')]) }}</p>
                    <div class="sd-actions"><button type="button" class="sd-btn" data-bs-toggle="modal" data-bs-target="#verify-modal">{{ __('ls_verify') }}</button>
                        <button type="button" class="sd-btn light" data-assign="{{ route('admin.loans.assign-treasurer', $loan) }}" data-name="{{ $member?->name }}">{{ __('assign_treasurer') }}</button>
                @elseif ($loan->status === 'verified')
                    <p>{{ __('ls_do_decide') }}</p>
                    <div class="sd-actions"><button type="button" class="sd-btn" data-bs-toggle="modal" data-bs-target="#approveModal{{ $loan->id }}">{{ __('ls_approve') }}</button>
                @elseif ($loan->status === 'approved')
                    <p>{{ __('ls_do_pay_out') }}</p>
                    <div class="sd-actions"><button type="button" class="sd-btn" data-bs-toggle="modal" data-bs-target="#disburse-modal">{{ __('ls_pay_out') }}</button>
                @elseif ($done && $loan->status === 'disbursed')
                    <p>{{ __('ls_do_close') }}</p>
                    <form method="POST" action="{{ route('admin.loans.mark-completed', $loan) }}" onsubmit="return confirm({{ \Illuminate\Support\Js::from(__('are_you_sure_mark_completed')) }})">@csrf<button type="submit" class="sd-btn">{{ __('ls_close') }}</button></form>
                @elseif ($running)
                    <p>@if ($lateDays){{ __('ls_do_late', ['days' => $lateDays, 'amount' => format_amount($loan->repayments->filter->is_overdue->sum('principal_balance'))]) }}@elseif ($next){{ __('ls_do_collect', ['amount' => format_amount($next->principal_balance), 'date' => $next->due_date->format('d/m/Y')]) }}@endif</p>
                    <div class="sd-actions">
                        <a class="sd-btn" href="{{ route('admin.payments.collect', ['user_id' => $loan->user_id]) }}">{{ __('pn_collect') }}</a>
                        @if ($lateDays)<a class="sd-btn light" href="{{ route('admin.loans.defaulters', ['search' => $loan->application_number]) }}">{{ __('ls_follow') }}</a>@endif
                    </div>
                @else<p style="margin-bottom: 0">{{ __($loan->status === 'rejected' ? 'ls_refused' : 'ls_nothing') }}</p>@endif
                @if ($canReject)
                        <button type="button" class="sd-btn light danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $loan->id }}">{{ __('ls_reject') }}</button>
                    </div>
                @endif
                @if ($loan->rejection_reason)<div class="ls-quote off"><strong>{{ __('rejection_reason') }}</strong>{{ $loan->rejection_reason }}</div>@endif
            </section>

            @if ($loan->repayments->isNotEmpty())
                @include('admin.loans.partials.schedule')
                <section class="sd-box">
                    <h2>{{ __('ls_payments') }}</h2>
                    @if ($payments->isEmpty())<p class="sd-done">{{ __('ls_no_payments') }}</p>
                    @else
                        <table class="la-table">
                            <thead><tr><th>{{ __('ph_when') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('ph_method') }}</th><th>{{ __('ph_by') }}</th><th>{{ __('receipt') }}</th></tr></thead>
                            <tbody>
                                @foreach ($payments as $line)
                                    <tr>
                                        <td data-label="{{ __('ph_when') }}">{{ $line->payment_date?->format('d/m/Y') }}</td>
                                        <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ format_amount($line->amount) }} CDF</strong></td>
                                        <td data-label="{{ __('ph_method') }}">{{ __($line->payment_method) }}</td>
                                        <td data-label="{{ __('ph_by') }}">{{ $line->recorder?->name ?? '-' }}</td>
                                        <td data-label="{{ __('receipt') }}"><a href="{{ route('admin.payments.receipt', $line) }}" title="{{ __('ls_receipt') }}">{{ $line->receipt_number }}</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </section>
                @include('partials.loan-surplus')
            @endif

            <section class="sd-box">
                <h2>{{ __('ls_terms') }}</h2>
                @include('partials.details', ['facts' => array_filter([
                    __('la_asked') => format_amount($loan->amount_applied) . ' CDF',
                    __('la_lent') => $loan->amount_approved > 0 ? format_amount($loan->amount_approved) . ' CDF' : null,
                    __('duration') => $length ? $length . ' ' . __($many) : null,
                    __('ls_every') => $payment > 0 ? __('ls_of', ['amount' => format_amount($payment), 'period' => __($one)]) : null,
                    __('interest_rate') => $loan->interest_rate > 0 ? format_amount($loan->interest_rate) . ' %' : null,
                    __('amortization_method') => $loan->amortization_method ? __($loan->amortization_method . '_method') : null,
                    __('total_repayable') => $loan->total_repayable > 0 ? format_amount($loan->total_repayable) . ' CDF' : null,
                    __('first_payment') => $loan->first_payment_date?->format('d/m/Y'),
                    __('ls_last_date') => $loan->maturity_date?->format('d/m/Y'),
                    __('rp_penalty') => $granted ? ($loan->apply_late_penalty ? __('ls_penalty_rule', ['amount' => format_amount($loan->late_penalty_amount), 'period' => __($one)]) : __('ls_no_penalty')) : null,
                ]) + [__('purpose') => $loan->purpose]])
                @foreach (['verification_notes', 'approval_notes'] as $note)
                    @if ($loan->{$note})<div class="ls-quote"><strong>{{ __($note) }}</strong>{{ $loan->{$note} }}</div>@endif
                @endforeach
            </section>

            <section class="sd-box">
                <h2>{{ __('guarantors') }}</h2>
                @if ($loan->guarantors->isEmpty())<p class="dt-text">{{ __('ls_no_guarantor') }}</p>
                @else
                    <table class="la-table">
                        <thead><tr><th>{{ __('name') }}</th><th>{{ __('phone') }}</th><th>{{ __('id_number') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                        <tbody>
                            @foreach ($loan->guarantors as $person)
                                <tr>
                                    <td data-label="{{ __('name') }}"><div>{{ $person->name }}<span class="la-sub">{{ $person->relationship }}</span></div></td>
                                    <td data-label="{{ __('phone') }}">@if ($person->phone)<a class="la-nw" href="tel:{{ $person->phone }}">{{ $person->phone }}</a>@else - @endif</td>
                                    <td data-label="{{ __('id_number') }}">{{ $person->id_number ?: '-' }}</td>
                                    <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => ($person->status ?? 'pending') === 'pending', 'off' => $person->status === 'rejected'])>{{ translate_status($person->status ?? 'pending') }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>

            @if ($loan->has_collateral)
                <section class="sd-box">
                    <h2>{{ __('collateral_information') }}</h2>
                    @include('partials.details', ['facts' => [
                        __('type') => $loan->collateral_type ? __($loan->collateral_type) : null,
                        __('value') => $loan->collateral_value > 0 ? format_amount($loan->collateral_value) . ' CDF' : null,
                        __('description') => $loan->collateral_description,
                    ]])
                </section>
            @endif

            <section class="sd-box">
                <h2>{{ __('supporting_documents') }}</h2>
                @if ($loan->documents->isEmpty())<p class="dt-text">{{ __('ls_no_document') }}</p>
                @else
                    <table class="la-table">
                        <thead><tr><th>{{ __('document') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                        <tbody>
                            @foreach ($loan->documents as $document)
                                <tr>
                                    <td data-label="{{ __('document') }}"><div>{{ $document->document_name }}<span class="la-sub">{{ implode(' · ', array_filter([$document->guarantor?->name, $document->formatted_size, $document->description])) }}</span></div></td>
                                    <td data-label="{{ __('ph_when') }}">{{ $document->created_at->format('d/m/Y') }}</td>
                                    <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $document->verification_status === 'pending', 'off' => $document->verification_status === 'rejected'])>{{ translate_status($document->verification_status ?? 'pending') }}</span></td>
                                    <td><div class="la-acts"><a class="sd-btn light" href="{{ route('loans.download-document', $document) }}" aria-label="{{ __('ls_open_doc') }} {{ $document->document_name }}">{{ __('ls_open_doc') }}</a></div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
        </div>

        <aside class="fm-side">
            <section class="sd-box dt-side">
                <h2>{{ __('ls_member') }}</h2>
                @if ($member)
                    @include('partials.details', ['facts' => [
                        __('name') => [$member->name, $member->trashed() ? null : route('admin.users.show', $member)],
                        __('membership_number') => $member->membership_number,
                        __('phone') => [$member->phone_number, 'tel:' . $member->phone_number],
                        __('zone') => $member->zone?->name,
                        __('physical_address') => $member->address,
                    ]])
                @else<p>{{ __('ad_deleted') }}</p>@endif
            </section>
            <section class="sd-box">
                <h2>{{ __('ls_path') }}</h2>
                <ol class="ls-path">
                    @foreach ($path as [$step, $at, $who])<li @class(['off' => $step === 'ls_rejected'])><strong>{{ __($step) }}</strong><span>{{ implode(' · ', array_filter([$at?->format('d/m/Y'), $who])) }}</span></li>@endforeach
                </ol>
            </section>
            @if ($lateDays && $track = $loan->defaulterTracking)
                <section class="sd-box dt-side">
                    <h2>{{ __('lo_follow') }}</h2>
                    @include('partials.details', ['facts' => [
                        __('sd_status') => __($track->status === 'new' ? 'lo_not_followed' : $track->status),
                        __('treasurer') => $track->assignedTo?->name,
                        __('next_follow_up_date') => $track->next_follow_up?->format('d/m/Y'),
                        __('follow_up_notes') => $track->follow_up_notes,
                    ]])
                </section>
            @endif
        </aside>
    </div>
</div>

@if (in_array($loan->status, ['pending', 'under_verification'], true)) @include('admin.loans.partials.assign-modal') @endif
@if ($canReject) @include('admin.loans.partials.decision-modals', ['loans' => collect([$loan])]) @endif

@if ($loan->status === 'under_verification')
<div class="modal fade" id="verify-modal" tabindex="-1" aria-labelledby="verify-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content sd" style="padding-top: 0" method="POST" action="{{ route('admin.loans.verify', $loan) }}">
            @csrf
            <div class="modal-header"><h2 class="modal-title" id="verify-title">{{ __('verify_loan_application') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button></div>
            <div class="modal-body">
                @foreach (['guarantors' => 'i_confirm_all_guarantors_verified_valid', 'collateral' => 'i_confirm_collateral_verified_valued_correctly', 'documents' => 'i_confirm_all_documents_reviewed_valid'] as $what => $text)
                    <div class="form-check mb-3"><input type="checkbox" class="form-check-input" id="{{ $what }}_verified" name="{{ $what }}_verified" value="1" required><label class="form-check-label" for="{{ $what }}_verified">{{ __($text) }}</label></div>
                @endforeach
                <label for="verification_notes" class="form-label">{{ __('verification_notes') }}</label>
                <textarea class="form-control" id="verification_notes" name="verification_notes" rows="4" maxlength="500" required placeholder="{{ __('please_provide_details_of_verification') }}">{{ old('verification_notes') }}</textarea>
            </div>
            <div class="modal-footer"><button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button><button type="submit" class="sd-btn">{{ __('verify_loan') }}</button></div>
        </form>
    </div>
</div>
@elseif ($loan->status === 'approved')
<div class="modal fade" id="disburse-modal" tabindex="-1" aria-labelledby="disburse-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content sd" style="padding-top: 0" method="POST" action="{{ route('admin.loans.disburse', $loan) }}">
            @csrf
            <div class="modal-header"><h2 class="modal-title" id="disburse-title">{{ __('disburse_loan') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button></div>
            <div class="modal-body">
                <p>{{ __('la_disburse_sure', ['amount' => format_amount($loan->amount_approved), 'name' => $member?->name]) }}</p>
                <label for="disbursement_method" class="form-label">{{ __('disbursement_method') }}</label>
                <select class="form-select mb-3" id="disbursement_method" name="disbursement_method" required style="min-height: 46px">
                    @foreach (['cash', 'mobile_money', 'bank_transfer'] as $method)<option value="{{ $method }}">{{ __($method) }}</option>@endforeach
                </select>
                <label for="disbursement_notes" class="form-label">{{ __('notes') }}</label>
                <textarea class="form-control" id="disbursement_notes" name="disbursement_notes" rows="3"></textarea>
            </div>
            <div class="modal-footer"><button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button><button type="submit" class="sd-btn">{{ __('confirm_disburse') }}</button></div>
        </form>
    </div>
</div>
@endif
@endsection
