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
@endphp

@include('admin.loans.partials.record-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ $member?->name ?? __('ad_deleted') }}</h1>
            <p><span class="sd-state {{ $tone }}">{{ $loan->incomplete ? __('lr_incomplete') : translate_status($loan->status) }}</span> · {{ $loan->application_number }} · {{ $loan->created_at->format('d/m/Y') }}@if ($lateDays) · <span class="ul-late">{{ __('lo_late_since', ['count' => $lateDays]) }}</span>@include('partials.past-end', ['days' => $loan->past_end_days])@endif</p>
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

            @include('admin.loans.partials.request-facts')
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
            @include('admin.loans.partials.booklet')
            @include('admin.loans.partials.path')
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
