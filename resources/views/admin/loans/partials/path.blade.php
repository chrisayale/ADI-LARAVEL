{{-- What happened to $loan, step by step; $names: false hides who did it --}}
@php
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
            <section class="sd-box">
                <h2>{{ __('ls_path') }}</h2>
                <ol class="ls-path">
                    @foreach ($path as [$step, $at, $who])<li @class(['off' => $step === 'ls_rejected'])><strong>{{ __($step) }}</strong><span>{{ implode(' · ', array_filter([$at?->format('d/m/Y'), ($names ?? true) ? $who : null])) }}</span></li>@endforeach
                </ol>
            </section>
