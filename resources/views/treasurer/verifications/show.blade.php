@extends('layouts.app')

@section('title', $loan->application_number . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')
@include('partials.detail-styles')
@include('admin.loans.partials.record-styles')

@php $sent = in_array($loan->status, \App\Models\LoanApplication::GRANTED, true); @endphp

@push('styles')
<style>
    .tz-form label.tz-ok { display: flex; align-items: flex-start; gap: 12px; margin: 0; padding: 12px 0; border-top: 1px solid var(--line); cursor: pointer; }
    .tz-ok input { flex: none; width: 24px; height: 24px; accent-color: var(--green); }
    .tz-form .sd-btn { width: 100%; margin-top: 12px; }
    .tz-check:disabled { opacity: .45; cursor: not-allowed; }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('mb_request_title', ['number' => $loan->application_number]) }}</h1><p>{{ $loan->user?->name ?? __('ad_deleted') }} · {{ format_amount($loan->amount_applied) }} CDF</p></div>
        <a class="sd-btn light" href="{{ route($checking ? 'treasurer.verifications.pending' : 'treasurer.verifications.verified') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __($checking ? 'tz_check_title' : 'tz_checked_title') }}</a>
    </div>

    @if ($errors->any())<p class="la-error" role="alert">{{ $errors->first() }}</p>@endif

    <div class="fm">
        <div>
            <section class="sd-box">
                <h2>{{ __('ad_member') }}</h2>
                @include('partials.details', ['facts' => [
                    __('name') => $loan->user?->name,
                    __('ad_number') => $loan->user?->membership_number,
                    __('phone') => $loan->user?->phone_number ? [$loan->user->phone_number, 'tel:' . preg_replace('/[^\d+]/', '', $loan->user->phone_number)] : null,
                    __('zone') => $loan->user?->zone?->name,
                    __('address') => $loan->user?->address,
                    __('pc_savings') => format_amount($savings) . ' CDF',
                    __('tz_other_loans') => $others->map(fn ($other) => $other->application_number . ' (' . translate_status($other->status) . ')')->implode(', ') ?: __('tz_first_loan'),
                ]])
            </section>
            @include('admin.loans.partials.request-facts')
        </div>
        <aside class="fm-side">
            @if ($checking)
                <form class="sd-box ls-next tz-form" method="POST" action="{{ route('treasurer.verifications.verify', $loan) }}" onsubmit="this.querySelector('[type=submit]').disabled = true">
                    @csrf
                    <h2>{{ __('tz_decide') }}</h2>
                    <p>{{ __('tz_decide_text') }}</p>
                    @foreach (array_filter(['guarantors' => $loan->guarantors->isNotEmpty(), 'collateral' => $loan->has_collateral, 'documents' => $loan->documents->isNotEmpty()]) as $what => $has)
                        <label class="tz-ok"><input type="checkbox" name="{{ $what }}_verified" value="1" required @checked(old("{$what}_verified"))><span>{{ __("tz_ok_{$what}") }}</span></label>
                    @endforeach
                    <label for="verification_notes" class="mt-3">{{ __('verification_notes') }}</label>
                    <textarea class="fm-input" id="verification_notes" name="verification_notes" maxlength="1000" rows="4" required placeholder="{{ __('tz_notes_hint') }}">{{ old('verification_notes') }}</textarea>
                    <button type="submit" class="sd-btn"><i class="fas fa-check" aria-hidden="true"></i>{{ __('tz_send') }}</button>
                    <button type="button" class="sd-btn light danger" data-bs-toggle="modal" data-bs-target="#send-back">{{ __('tz_send_back') }}</button>
                </form>
            @else
                <section class="sd-box ls-next"><h2>{{ __('tz_done') }}</h2><p>{{ __($sent ? 'tz_done_granted' : ($loan->status === 'rejected' ? 'tz_done_rejected' : 'tz_done_waiting')) }}</p>
                    @if ($sent)<a class="sd-btn" href="{{ route('treasurer.repayments.loan-repayments', $loan) }}">{{ __('tz_open_loan') }}</a>@endif</section>
            @endif
            @include('admin.loans.partials.path')
        </aside>
    </div>
</div>

@if ($checking)
<div class="modal fade ul-modal" id="send-back" tabindex="-1" aria-labelledby="send-back-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="POST" action="{{ route('treasurer.verifications.reject', $loan) }}">
            @csrf
            <div class="modal-header"><h2 id="send-back-title">{{ __('tz_send_back') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button></div>
            <div class="modal-body">
                <p>{{ __('tz_send_back_text') }}</p>
                <label for="rejection_reason">{{ __('tz_reason') }}</label>
                <textarea class="fm-input" id="rejection_reason" name="rejection_reason" maxlength="1000" rows="4" required>{{ old('rejection_reason') }}</textarea>
            </div>
            <div class="modal-footer"><button type="button" class="sd-btn light" data-bs-dismiss="modal">{{ __('cancel') }}</button><button type="submit" class="sd-btn danger">{{ __('tz_send_back_yes') }}</button></div>
        </form>
    </div>
</div>
@endif
@endsection

@if ($checking)
@push('scripts')
<script>
    // One guarantor or document at a time, without leaving the page
    (function () {
        const text = {{ Js::from(['approved' => translate_status('approved'), 'verified' => translate_status('verified'), 'rejected' => translate_status('rejected'), 'why' => __('tz_why'), 'failed' => __('tz_failed')]) }};
        document.querySelectorAll('.tz-check').forEach(button => button.addEventListener('click', async () => {
            const refused = button.dataset.value === 'rejected', note = refused ? prompt(text.why) : '';
            if (note === null) return;
            const pair = button.parentElement.querySelectorAll('.tz-check');
            pair.forEach(one => { one.disabled = true; });
            try {
                const answer = await fetch(button.dataset.url, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': {{ Js::from(csrf_token()) }} }, body: JSON.stringify({ [button.dataset.field]: button.dataset.value, verification_notes: note.slice(0, 500) }) });
                if (!answer.ok) throw new Error();
                const state = button.closest('tr').querySelector('.sd-state');
                state.textContent = text[button.dataset.value];
                state.classList.toggle('off', refused); state.classList.remove('pending');
                pair.forEach(one => { one.disabled = one === button; });
            } catch (error) {
                pair.forEach(one => { one.disabled = false; });
                alert(text.failed);
            }
        }));
    })();
</script>
@endpush
@endif
