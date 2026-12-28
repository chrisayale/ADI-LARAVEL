@extends('layouts.app')

@section('title', __('my_loans') . ' - ADI-digital')

@include('member.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('my_loans') }}</h1><p>{{ __('mb_loans_intro') }}</p></div>
        <div class="sd-actions cp-buttons">
            <a class="sd-btn" href="{{ route('member.loans.apply') }}"><i class="fas fa-file-pen" aria-hidden="true"></i>{{ __('mb_ask') }}</a>
            <a class="sd-btn light" href="{{ route('member.loans.applications') }}">{{ __('my_applications') }}</a>
        </div>
    </div>

    @include('admin.loans.partials.figures', ['figures' => [
        __('mb_received') => [$lent, 'CDF', 'exact' => true],
        __('la_repaid') => [$owed['paid'], 'CDF', 'exact' => true],
        __('la_left') => [$owed['remaining'], 'CDF', 'exact' => true],
        __('penalties') => [$owed['penalties'], 'CDF', 'exact' => true],
    ]])

    @forelse ($loans as $loan)
        @php $debt = (array) $loan->owed; @endphp
        <section @class(['sd-box mb-loan', 'mb-box-late' => $debt['late_days'] > 0])>
            <div class="sd-top" style="margin: 0"><h2>{{ $loan->application_number }}</h2>@include('member.partials.state')</div>
            <p class="mb-muted">{{ implode(' · ', array_filter([$loan->disbursed_at ? __('mb_received_on', ['date' => $loan->disbursed_at->format('d/m/Y')]) : null, $loan->maturity_date ? __('mb_ends_on', ['date' => $loan->maturity_date->format('d/m/Y')]) : null])) }}</p>
            @if ($loan->status !== 'approved' && $loan->repayments->isNotEmpty()) @include('member.partials.numbers', ['owed' => $debt]) @endif
            <p @class(['mb-say', 'late' => $debt['late_days'] > 0])>@include('member.partials.message', ['owed' => $debt])</p>
            <div class="sd-actions">
                @if ($loan->repayments->isNotEmpty())<a class="sd-btn" href="{{ route('member.loans.repayment-schedule', $loan) }}" aria-label="{{ __('ls_schedule') }} {{ $loan->application_number }}">{{ __('ls_schedule') }}</a>@endif
                <a class="sd-btn light" href="{{ route('member.loans.show', $loan) }}" aria-label="{{ __('mb_details') }} {{ $loan->application_number }}">{{ __('mb_details') }}</a>
            </div>
        </section>
    @empty
        <section class="sd-box">@include('admin.loans.partials.empty', ['action' => 'member.loans.my-loans', 'icon' => 'fa-hand-holding-dollar', 'title' => __('mb_no_loan'), 'text' => __('mb_no_loan_text'), 'filtered' => false])</section>
    @endforelse
    @include('admin.loans.partials.pages', ['list' => $loans])
</div>
@endsection
