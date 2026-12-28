{{-- The terms, guarantors, collateral and documents of $loan; $checking: the treasurer accepts or refuses them one by one --}}
@php
    $checking ??= false;
    $units = ['daily' => ['days', 'ls_day'], 'weekly' => ['weeks', 'ls_week'], 'monthly' => ['months', 'ls_month']];
    [$many, $one] = $units[$loan->repayment_frequency ?? 'monthly'] ?? $units['monthly'];
    $length = $loan->duration_value ?? $loan->duration_months;
    $payment = (float) ($loan->adjusted_daily_amount ?: $loan->monthly_repayment ?: $loan->theoretical_daily_amount);
    $granted = in_array($loan->status, \App\Models\LoanApplication::GRANTED, true);
@endphp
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
                    <table @class(['la-table', 'la-tight' => $checking])>
                        <thead><tr><th>{{ __('name') }}</th><th>{{ __('phone') }}</th>@unless ($checking)<th>{{ __('id_number') }}</th>@endunless<th>{{ __('sd_status') }}</th>@if ($checking)<th><span class="visually-hidden">{{ __('actions') }}</span></th>@endif</tr></thead>
                        <tbody>
                            @foreach ($loan->guarantors as $person)
                                <tr>
                                    <td data-label="{{ __('name') }}"><div>{{ $person->name }}<span class="la-sub">{{ $person->relationship }}</span>@if ($checking && $person->id_number)<span class="la-sub">{{ __('id_number') }} : {{ $person->id_number }}</span>@endif</div></td>
                                    <td data-label="{{ __('phone') }}">@if ($person->phone)<a class="la-nw" href="tel:{{ $person->phone }}">{{ $person->phone }}</a>@else - @endif</td>
                                    @unless ($checking)<td data-label="{{ __('id_number') }}">{{ $person->id_number ?: '-' }}</td>@endunless
                                    <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => ($person->status ?? 'pending') === 'pending', 'off' => $person->status === 'rejected'])>{{ translate_status($person->status ?? 'pending') }}</span></td>
                                    @if ($checking)<td><div class="la-acts">@include('treasurer.verifications.check', ['url' => route('treasurer.verifications.verify-guarantor', $person), 'field' => 'status', 'accepted' => 'approved', 'current' => $person->status, 'name' => $person->name])</div></td>@endif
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
                    <table @class(['la-table', 'la-tight' => $checking])>
                        <thead><tr><th>{{ __('document') }}</th><th>{{ __('ph_when') }}</th><th>{{ __('sd_status') }}</th><th><span class="visually-hidden">{{ __('actions') }}</span></th></tr></thead>
                        <tbody>
                            @foreach ($loan->documents as $document)
                                <tr>
                                    <td data-label="{{ __('document') }}"><div>{{ $document->document_name }}<span class="la-sub">{{ implode(' · ', array_filter([$document->guarantor?->name, $document->formatted_size, $document->description])) }}</span></div></td>
                                    <td data-label="{{ __('ph_when') }}"><span class="la-nw">{{ $document->created_at->format('d/m/Y') }}</span></td>
                                    <td data-label="{{ __('sd_status') }}"><span @class(['sd-state', 'pending' => $document->verification_status === 'pending', 'off' => $document->verification_status === 'rejected'])>{{ translate_status($document->verification_status ?? 'pending') }}</span></td>
                                    <td><div class="la-acts"><a class="sd-btn light" href="{{ route('loans.download-document', $document) }}" aria-label="{{ __('ls_open_doc') }} {{ $document->document_name }}">{{ __('ls_open_doc') }}</a>@if ($checking)@include('treasurer.verifications.check', ['url' => route('treasurer.verifications.verify-document', $document), 'field' => 'verification_status', 'accepted' => 'verified', 'current' => $document->verification_status, 'name' => $document->document_name])@endif</div></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </section>
