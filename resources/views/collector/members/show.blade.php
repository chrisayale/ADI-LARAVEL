@extends('layouts.app')

@section('title', $member->name . ' - ADI-digital')

@include('collector.partials.styles')
@include('partials.form-styles')
@include('partials.photo-styles')
@include('partials.profile-styles')
@include('partials.detail-styles')

@php
    $initials = collect(preg_split('/[\s\-]+/u', trim($member->name)))->filter()->take(2)->map(fn ($word) => mb_strtoupper(mb_substr($word, 0, 1)))->implode('');
    $states = ['pending' => 'pending', 'under_verification' => 'pending', 'rejected' => 'off', 'defaulted' => 'off', 'inactive' => 'off', 'suspended' => 'off'];
    $active = $member->status === 'active';
@endphp

@push('styles')
<style>
    .cp-photo { cursor: default; } .cp-photo span { color: #fff; }
    .pf-hero .sd-state { color: #fff; margin-left: 8px; } .pf-hero .cp-tel { color: #fff; }
    .pf-who .sd-actions { justify-content: flex-end; }
    .pf-who .sd-btn.light { background: transparent; color: #fff; border: 1px solid #7fa68e; } .pf-who .sd-btn.light:hover { background: #0b5a2f; }
    .cp-balance { margin: 6px 0 0; font: 700 1.7rem Montserrat, sans-serif; }
    @media (max-width: 760px) { .pf-who .sd-actions { width: 100%; } }
</style>
@endpush

@section('content')
<div class="sd">
    <header class="pf-hero">
        <div class="pf-who">
            <div class="pf-photo cp-photo">@if ($member->profile_photo)<img src="{{ asset('storage/' . $member->profile_photo) }}" alt="">@else<span aria-hidden="true">{{ $initials }}</span>@endif</div>
            <div>
                <h1>{{ $member->name }}</h1>
                <p>{{ $member->membership_number }} · {{ $member->zone?->name }}<span class="sd-state {{ $states[$member->status] ?? '' }}">{{ translate_status($member->status) }}</span></p>
                <p>@include('collector.partials.tel', ['person' => $member])</p>
            </div>
            <div class="sd-actions cp-buttons">
                @if (offers('credit'))@if ($active && $owed['total'] > 0)<a class="sd-btn" href="{{ route('collector.payments.collect', ['user_id' => $member->id]) }}"><i class="fas fa-hand-holding-dollar" aria-hidden="true"></i>{{ __('pc_collect') }}</a>@endif @endif
                @if (offers('savings'))@if ($active)<a class="sd-btn" href="{{ route('collector.savings.create', ['user_id' => $member->id]) }}"><i class="fas fa-piggy-bank" aria-hidden="true"></i>{{ __('pc_savings') }}</a>@endif @endif
                <a class="sd-btn light" href="{{ route('collector.members.index') }}"><i class="fas fa-arrow-left" aria-hidden="true"></i>{{ __('back_to_list') }}</a>
            </div>
        </div>
        @if ($loans->isNotEmpty())
            @include('admin.loans.partials.figures', ['figures' => [
                __('pc_paid') => [$owed['paid'], 'CDF', 'exact' => true],
                __('pc_balance') => [$owed['remaining'], 'CDF', 'exact' => true],
                __('cp_penalties') => [$owed['penalties'], 'CDF', 'exact' => true],
                __('cp_total') => [$owed['total'], 'CDF', 'exact' => true],
            ]])
        @endif
    </header>

    <div class="fm">
        <div>
            @forelse ($loans as $loan)
                @include('admin.loans.partials.schedule', ['sums' => $loan->collectionSummary(), 'anchor' => "loan-{$loan->id}", 'title' => __('pc_loan', ['number' => $loan->application_number ?? $loan->id])])
            @empty
                <section class="sd-box"><h2>{{ __('pn_loans') }}</h2><p class="sd-done">{{ __('pc_no_loan_text') }}</p></section>
            @endforelse

            @if ($payments->isNotEmpty())
                <section class="sd-box">
                    <h2>{{ __('pn_payments') }}</h2>
                    <table class="la-table">
                        <thead><tr><th>{{ __('ph_when') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('ph_method') }}</th><th>{{ __('ph_by') }}</th></tr></thead>
                        <tbody>
                            @foreach ($payments as $line)
                                <tr>
                                    {{-- A collector only opens the receipts of their own payments --}}
                                    <td data-label="{{ __('ph_when') }}"><div>@if ($line->recorded_by === auth()->id())<a href="{{ route('collector.payments.receipt', $line) }}">{{ $line->payment_date?->format('d/m/Y') }}</a>@else<strong>{{ $line->payment_date?->format('d/m/Y') }}</strong>@endif<span class="la-sub">{{ $line->receipt_number }}</span></div></td>
                                    <td data-label="{{ __('ph_paid') }}" class="num"><strong class="money">{{ format_amount($line->amount) }} CDF</strong></td>
                                    <td data-label="{{ __('ph_method') }}">{{ __($line->payment_method) }}</td>
                                    <td data-label="{{ __('ph_by') }}">{{ $line->recorder?->name ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif

            <section class="sd-box">
                <h2>{{ __('recent_savings_transactions') }}</h2>
                @include('collector.partials.savings', ['recent' => $savings, 'none' => __('pn_no_savings')])
            </section>

            @if ($others->isNotEmpty())
                <section class="sd-box">
                    <h2>{{ __('cp_other_loans') }}</h2>
                    <table class="la-table">
                        <thead><tr><th>{{ __('application_no') }}</th><th>{{ __('ph_when') }}</th><th class="num">{{ __('ph_paid') }}</th><th>{{ __('sd_status') }}</th></tr></thead>
                        <tbody>
                            @foreach ($others as $loan)
                                <tr>
                                    <td data-label="{{ __('application_no') }}"><strong>{{ $loan->application_number }}</strong></td>
                                    <td data-label="{{ __('ph_when') }}">{{ $loan->created_at->format('d/m/Y') }}</td>
                                    <td data-label="{{ __('ph_paid') }}" class="num"><span class="money">{{ format_amount((float) $loan->amount_approved ?: $loan->amount_applied) }} CDF</span></td>
                                    <td data-label="{{ __('sd_status') }}"><span class="sd-state {{ $states[$loan->status] ?? '' }}">{{ translate_status($loan->status) }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </section>
            @endif
        </div>

        <aside class="fm-side">
            <section class="sd-box dt-side">
                <h2>{{ __('sn_now') }}</h2>
                <p class="cp-balance">{{ format_amount($balance) }} CDF</p>
            </section>
            <section class="sd-box dt-side">
                <h2>{{ __('personal_information') }}</h2>
                @include('partials.details', ['facts' => [
                    __('physical_address') => $member->address,
                    __('email_address') => [$member->email, "mailto:{$member->email}"],
                    __('gender') => $member->gender ? __($member->gender) : null,
                    __('biz_activity') => $member->activity,
                    __('birth_date') => $member->birth_date ? \Carbon\Carbon::parse($member->birth_date)->format('d/m/Y') : null,
                    __('cp_doc_number') => $member->id_document_number ?: $member->national_id,
                    __('membership_date') => ($member->membership_date ?? $member->created_at)?->format('d/m/Y'),
                ]])
            </section>
        </aside>
    </div>
</div>
@endsection
