@extends('layouts.app')

@section('title', __('my_applications') . ' - ADI-digital')

@include('member.partials.styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div><h1>{{ __('my_applications') }}</h1><p>{{ __('mb_requests_intro') }}</p></div>
        <a class="sd-btn" href="{{ route('member.loans.apply') }}"><i class="fas fa-file-pen" aria-hidden="true"></i>{{ __('mb_ask') }}</a>
    </div>

    <section class="sd-box" id="list">
        @include('admin.loans.partials.tabs', [
            'tabs' => collect(['all' => 'mb_all', 'waiting' => 'mb_tab_waiting', 'approved' => 'mb_tab_approved', 'granted' => 'mb_tab_granted', 'rejected' => 'mb_tab_rejected'])->map(fn ($label, $key) => [__($label), $counts[$key]])->all(),
            'current' => $status, 'action' => 'member.loans.applications', 'param' => 'status', 'keep' => [],
        ])
        @if ($applications->isEmpty())
            @include('admin.loans.partials.empty', ['action' => 'member.loans.applications', 'title' => __('mb_no_request'), 'text' => __('mb_no_request_text'), 'filtered' => $status !== 'all'])
        @else
            @foreach ($applications as $loan)
                @php $step = ['pending' => 1, 'under_verification' => 1, 'verified' => 2, 'approved' => 3, 'disbursed' => 4, 'completed' => 4, 'defaulted' => 4][$loan->status] ?? 0; @endphp
                <article class="mb-item">
                    <div class="sd-top" style="margin: 0"><h3>{{ format_amount($loan->amount_applied) }} CDF</h3>@include('member.partials.state')</div>
                    <p class="mb-muted">{{ $loan->application_number }} · {{ $loan->created_at->format('d/m/Y') }}@if ($loan->amount_approved > 0 && (float) $loan->amount_approved !== (float) $loan->amount_applied) · {{ __('mb_granted', ['amount' => format_amount($loan->amount_approved)]) }}@endif</p>
                    @if ($loan->purpose)<p class="mt-2 mb-0" style="overflow-wrap: anywhere">{{ \Illuminate\Support\Str::limit($loan->purpose, 160) }}</p>@endif
                    @if ($step)
                        <ol class="mb-steps">@foreach (['mb_step_sent', 'mb_step_checked', 'mb_step_accepted', 'mb_step_paid'] as $i => $label)<li @class(['done' => $i < $step])>{{ __($label) }}</li>@endforeach</ol>
                    @endif
                    <p @class(['mb-say', 'late' => $loan->status === 'rejected'])>@include('member.partials.message', ['owed' => null])</p>
                    <div class="sd-actions">
                        @if ($loan->incomplete)<a class="sd-btn" href="{{ route('member.loans.apply') }}">{{ __('lr_complete') }}</a>@endif
                        <a class="sd-btn light" href="{{ route('member.loans.show', $loan) }}" aria-label="{{ __('mb_details') }} {{ $loan->application_number }}">{{ __('mb_details') }}</a>
                        @if ($step === 4)<a class="sd-btn light" href="{{ route('member.loans.repayment-schedule', $loan) }}" aria-label="{{ __('ls_schedule') }} {{ $loan->application_number }}">{{ __('ls_schedule') }}</a>@endif
                    </div>
                </article>
            @endforeach
            @include('admin.loans.partials.pages', ['list' => $applications])
        @endif
    </section>
</div>
@endsection
