@extends('layouts.app')

@section('title', __('verified_loan_applications_ready'))

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h3 class="card-title mb-0">{{ __('verified_loan_applications_ready') }}</h3>
                    <div class="card-tools d-flex flex-wrap gap-2">
                        <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary" style="min-height: 44px;">
                            <i class="fas fa-arrow-left"></i> {{ __('back_to_all_loans') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Summary Info -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-4">
                            <div class="small-box bg-success text-white shadow-sm rounded">
                                <div class="inner p-3">
                                    <h3 class="mb-1">{{ $loans->total() }}</h3>
                                    <p class="mb-0">{{ __('total_verified_applications') }}</p>
                                </div>
                                <div class="icon d-flex align-items-center justify-content-center">
                                    <i class="fas fa-check-circle fa-2x"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="small-box bg-info text-white shadow-sm rounded">
                                <div class="inner p-3">
                                    @php
                                        $totalAmount = $loans->sum('amount_applied');
                                    @endphp
                                    <h3 class="mb-1">{{ number_format($totalAmount, 2) }}</h3>
                                    <p class="mb-0">{{ __('total_amount_applied') }}</p>
                                </div>
                                <div class="icon d-flex align-items-center justify-content-center">
                                    <i class="fas fa-money-bill-wave fa-2x"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="small-box bg-warning text-white shadow-sm rounded">
                                <div class="inner p-3">
                                    @php
                                        $avgAmount = $loans->count() > 0 ? $totalAmount / $loans->count() : 0;
                                    @endphp
                                    <h3 class="mb-1">{{ number_format($avgAmount, 2) }}</h3>
                                    <p class="mb-0">{{ __('average_loan_amount') }}</p>
                                </div>
                                <div class="icon d-flex align-items-center justify-content-center">
                                    <i class="fas fa-chart-line fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search and Filter -->
                    <div class="row g-3 mb-4">
                        <div class="col-12">
                            <form method="GET" action="{{ route('admin.loans.verified') }}" class="row g-3 align-items-end">
                                <div class="col-12 col-md-4">
                                    <label for="search" class="form-label visually-hidden">{{ __('search_verified_placeholder') }}</label>
                                    <input type="text"
                                           name="search"
                                           id="search"
                                           class="form-control"
                                           placeholder="{{ __('search_verified_placeholder') }}"
                                           value="{{ request('search') }}" style="min-height: 44px;">
                                </div>
                                <div class="col-12 col-md-8 d-flex flex-wrap gap-2">
                                    <button class="btn btn-outline-secondary" type="submit" style="min-height: 44px;">
                                        <i class="fas fa-search"></i> {{ __('search') }}
                                    </button>
                                    @if(request('search') || request('treasurer_id') || request('date_from') || request('date_to'))
                                        <a href="{{ route('admin.loans.verified') }}" class="btn btn-outline-danger" style="min-height: 44px;">
                                            <i class="fas fa-times"></i> {{ __('clear_filters') }}
                                        </a>
                                    @endif
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Advanced Filters (Collapsible) -->
                    <div class="mb-4">
                        <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="collapse" data-bs-target="#advancedFilters" style="min-height: 44px;">
                            <i class="fas fa-filter"></i> {{ __('advanced_filters') }}
                        </button>
                        <div class="collapse {{ request('date_from') || request('date_to') || request('treasurer_id') ? 'show' : '' }}" id="advancedFilters">
                            <div class="card card-body bg-light">
                                <form method="GET" action="{{ route('admin.loans.verified') }}">
                                    @if(request('search'))
                                        <input type="hidden" name="search" value="{{ request('search') }}">
                                    @endif

                                    <div class="row g-3">
                                        <div class="col-12 col-md-3">
                                            <label for="date_from" class="form-label">{{ __('date_from') }}</label>
                                            <input type="date"
                                                   name="date_from"
                                                   id="date_from"
                                                   class="form-control"
                                                   value="{{ request('date_from') }}" style="min-height: 44px;">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label for="date_to" class="form-label">{{ __('date_to') }}</label>
                                            <input type="date"
                                                   name="date_to"
                                                   id="date_to"
                                                   class="form-control"
                                                   value="{{ request('date_to') }}" style="min-height: 44px;">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label for="min_amount" class="form-label">{{ __('min_amount') }}</label>
                                            <input type="number"
                                                   name="min_amount"
                                                   id="min_amount"
                                                   class="form-control"
                                                   value="{{ request('min_amount') }}"
                                                   step="0.01" style="min-height: 44px;">
                                        </div>
                                        <div class="col-12 col-md-3">
                                            <label for="max_amount" class="form-label">{{ __('max_amount') }}</label>
                                            <input type="number"
                                                   name="max_amount"
                                                   id="max_amount"
                                                   class="form-control"
                                                   value="{{ request('max_amount') }}"
                                                   step="0.01" style="min-height: 44px;">
                                        </div>
                                    </div>
                                    <div class="row g-3 mt-2">
                                        <div class="col-12 text-md-end">
                                            <button type="submit" class="btn btn-primary" style="min-height: 44px;">
                                                <i class="fas fa-filter"></i> {{ __('apply_filters') }}
                                            </button>
                                        </div>
                                    </div>
                                </form>
                            </div>
                        </div>
                    </div>

                    <!-- Loans Table -->
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered table-striped table-hover mb-0">
                            <thead class="bg-success text-white">
                                <tr>
                                    <th data-label="#">#</th>
                                    <th data-label="{{ __('application_number') }}">{{ __('application_number') }}</th>
                                    <th data-label="{{ __('member_details') }}">{{ __('member_details') }}</th>
                                    <th data-label="{{ __('loan_details') }}">{{ __('loan_details') }}</th>
                                    <th data-label="{{ __('verification_info') }}">{{ __('verification_info') }}</th>
                                    <th data-label="{{ __('guarantors') }}">{{ __('guarantors') }}</th>
                                    <th data-label="{{ __('documents') }}">{{ __('documents') }}</th>
                                    <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($loans as $index => $loan)
                                <tr>
                                    <td data-label="#">{{ $loans->firstItem() + $index }}</td>
                                    <td data-label="{{ __('application_number') }}">
                                        <strong>{{ $loan->application_number }}</strong>
                                        <br>
                                        <small class="text-muted">{{ __('applied') }}: {{ $loan->created_at->format('d/m/Y') }}</small>
                                    </td>
                                    <td data-label="{{ __('member_details') }}">
                                        <strong>{{ $loan->user->name }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-id-card"></i> {{ $loan->user->membership_number ?? __('n_a') }}
                                            <br>
                                            <i class="fas fa-phone"></i> {{ $loan->user->phone ?? __('n_a') }}
                                        </small>
                                    </td>
                                    <td data-label="{{ __('loan_details') }}">
                                        <strong class="text-primary">{{ number_format($loan->amount_applied, 2) }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-calendar"></i>
                                            @if($loan->duration_value)
                                                {{ $loan->duration_value }} {{ $loan->duration_period_label }}
                                            @elseif($loan->duration_months)
                                                {{ $loan->duration_months }} {{ __('months') }}
                                            @else
                                                {{ __('n_a') }}
                                            @endif
                                            <br>
                                            <span class="badge bg-success px-3 py-2">{{ __('verified') }}</span>
                                        </small>
                                    </td>
                                    <td data-label="{{ __('verification_info') }}">
                                        <strong>{{ __('verified_by') }}: {{ $loan->verifier->name ?? $loan->treasurer->name ?? __('n_a') }}</strong>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-clock"></i> {{ $loan->verified_at ? $loan->verified_at->format('d/m/Y H:i') : __('n_a') }}
                                        </small>
                                        @if($loan->verification_notes)
                                            <br>
                                            <span class="badge bg-info px-3 py-2" title="{{ $loan->verification_notes }}">
                                                <i class="fas fa-sticky-note"></i> {{ __('notes') }}
                                            </span>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('guarantors') }}">
                                        @php
                                            $verifiedCount = $loan->guarantors->where('status', 'verified')->count();
                                            $totalCount = $loan->guarantors->count();
                                            $allVerified = $totalCount > 0 && $verifiedCount == $totalCount;
                                        @endphp
                                        <span class="badge bg-{{ $allVerified ? 'success' : 'warning' }} px-3 py-2">
                                            {{ $verifiedCount }}/{{ $totalCount }} {{ \Illuminate\Support\Str::plural(__('verified'), $verifiedCount) }}
                                        </span>
                                        <br>
                                        <small class="text-muted">
                                            <i class="fas fa-user-check"></i>
                                            @if($totalCount == 0)
                                                {{ __('no_guarantors') }}
                                            @elseif($allVerified)
                                                {{ __('all_verified') }}
                                            @else
                                                {{ __('partially_verified') }}
                                            @endif
                                        </small>
                                    </td>
                                    <td data-label="{{ __('documents') }}">
                                        @php
                                            $docCount = $loan->documents->count();
                                            $verifiedDocCount = $loan->documents->where('verification_status', 'verified')->count();
                                        @endphp
                                        <span class="badge bg-{{ $docCount > 0 ? 'success' : 'secondary' }} px-3 py-2">
                                            {{ $docCount }} {{ \Illuminate\Support\Str::plural(__('file'), $docCount) }}
                                        </span>
                                        @if($docCount > 0)
                                            <br>
                                            <small class="text-muted">
                                                {{ $verifiedDocCount }} {{ \Illuminate\Support\Str::plural(__('verified'), $verifiedDocCount) }}
                                            </small>
                                        @endif
                                    </td>
                                   <td data-label="{{ __('actions') }}">
                                        <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                            <a href="{{ route('admin.loans.show', $loan) }}"
                                               class="btn btn-outline-info" title="{{ __('view_details') }}" style="min-height: 44px; min-width: 44px;">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                            <button type="button"
                                                    class="btn btn-outline-success dropdown-toggle dropdown-toggle-split"
                                                    data-bs-toggle="dropdown"
                                                    aria-expanded="false"
                                                    title="{{ __('actions') }}" style="min-height: 44px; min-width: 44px;">
                                                <span class="visually-hidden">{{ __('msg_more_actions') }}</span>
                                            </button>
                                            <div class="dropdown-menu">
                                                <a class="dropdown-item" href="{{ route('admin.loans.show', $loan) }}">
                                                    <i class="fas fa-eye text-info"></i> {{ __('view_details') }}
                                                </a>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#approveModal{{ $loan->id }}">
                                                    <i class="fas fa-check-circle text-success"></i> {{ __('approve_loan') }}
                                                </a>
                                                <a class="dropdown-item" href="#" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $loan->id }}">
                                                    <i class="fas fa-times-circle text-danger"></i> {{ __('reject_loan') }}
                                                </a>
                                                <div class="dropdown-divider"></div>
                                                <a class="dropdown-item" href="{{ route('admin.loans.show', $loan) }}#documents">
                                                    <i class="fas fa-file-alt text-warning"></i> {{ __('view_documents') }}
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-4">
                                        <i class="fas fa-inbox fa-3x text-muted mb-3"></i>
                                        <p class="text-muted mb-0">{{ __('no_verified_loan_applications_found') }}</p>
                                        <p class="text-muted small">{{ __('verified_loans_will_appear') }}</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-4">
                        {{ $loans->appends(request()->query())->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

<!-- Approve Modals -->
@foreach($loans as $loan)
<div class="modal fade" id="approveModal{{ $loan->id }}" tabindex="-1" role="dialog" aria-labelledby="approveModalLabel{{ $loan->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.approve', $loan) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="approveModalLabel{{ $loan->id }}">
                        <i class="fas fa-check-circle"></i> {{ __('approve_loan_application') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        {{ __('application_number') }}: <strong>{{ $loan->application_number }}</strong><br>
                        {{ __('member') }}: <strong>{{ $loan->user->name }}</strong><br>
                        {{ __('amount_applied') }}: <strong>{{ number_format($loan->amount_applied, 2) }}</strong>
                    </div>

                    <!-- Approved Amount -->
                    <div class="form-group mb-3">
                        <label for="amount_approved{{ $loan->id }}" class="form-label">{{ __('approved_amount') }} *</label>
                        <div class="input-group">
                            <div class="input-group-prepend">
                                <span class="input-group-text">CDF</span>
                            </div>
                            <input type="number"
                                   name="amount_approved"
                                   id="amount_approved{{ $loan->id }}"
                                   class="form-control"
                                   required
                                   step="0.01"
                                   min="1"
                                   max="{{ $loan->amount_applied }}"
                                   value="{{ $loan->amount_applied }}" style="min-height: 44px;">
                        </div>
                        <small class="text-muted">{{ __('maximum_amount') }}: {{ number_format($loan->amount_applied, 2) }}</small>
                    </div>

                    <!-- Interest Rate -->
                    <div class="form-group mb-3">
                        <label for="interest_rate{{ $loan->id }}" class="form-label">{{ __('interest_rate') }} (%) *</label>
                        <div class="input-group">
                            <input type="number"
                                   name="interest_rate"
                                   id="interest_rate{{ $loan->id }}"
                                   class="form-control"
                                   required
                                   step="any"
                                   min="0"
                                   max="100"
                                   value="{{ $loan->interest_rate ?? 12 }}" style="min-height: 44px;">
                            <div class="input-group-append">
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <small class="text-muted" id="ratePeriodLabel{{ $loan->id }}">{{ __('per_annum') }}</small>
                    </div>

                    <!-- Duration & Frequency & Amortization Method -->
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="duration_value{{ $loan->id }}" class="form-label">
                                    {{ __('duration') }} ({{ $loan->repayment_frequency == 'daily' ? __('days') : ($loan->repayment_frequency == 'weekly' ? __('weeks') : __('months')) }})
                                </label>
                                <input type="number"
                                       name="duration_value"
                                       id="duration_value{{ $loan->id }}"
                                       class="form-control"
                                   required
                                   min="1"
                                   max="365"
                                   value="{{ $loan->duration_value ?? ($loan->duration_months ?? 12) }}" style="min-height: 44px;">
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="repayment_frequency{{ $loan->id }}" class="form-label">{{ __('repayment_frequency') }} *</label>
                                <select name="repayment_frequency"
                                        id="repayment_frequency{{ $loan->id }}"
                                        class="form-select"
                                        required
                                        data-days="{{ __('days') }}"
                                        data-weeks="{{ __('weeks') }}"
                                        data-months="{{ __('months') }}"
                                        data-per30days="{{ __('per_30_days') }}"
                                        data-perannum="{{ __('per_annum') }}"
                                        data-duration="{{ __('duration') }}" style="min-height: 44px;">
                                    <option value="daily" {{ ($loan->repayment_frequency ?? 'daily') == 'daily' ? 'selected' : '' }}>{{ __('daily') }}</option>
                                    <option value="weekly" {{ ($loan->repayment_frequency ?? 'daily') == 'weekly' ? 'selected' : '' }}>{{ __('weekly') }}</option>
                                    <option value="monthly" {{ ($loan->repayment_frequency ?? 'daily') == 'monthly' ? 'selected' : '' }}>{{ __('monthly') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="amortization_method{{ $loan->id }}" class="form-label">{{ __('amortization_method') }} *</label>
                                <select name="amortization_method"
                                        id="amortization_method{{ $loan->id }}"
                                        class="form-select"
                                        required
                                        data-pato-ndogo="{{ __('pato_ndogo_method') }}"
                                        data-french="{{ __('french_method') }}"
                                        data-flat-rate="{{ __('flat_rate_method') }}"
                                        data-constant-capital="{{ __('constant_capital_method') }}" style="min-height: 44px;">
                                    <option value="pato_ndogo" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'pato_ndogo' ? 'selected' : '' }}>{{ __('pato_ndogo_method') }}</option>
                                    <option value="french" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'french' ? 'selected' : '' }}>{{ __('french_method') }}</option>
                                    <option value="flat_rate" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'flat_rate' ? 'selected' : '' }}>{{ __('flat_rate_method') }}</option>
                                    <option value="constant_capital" {{ ($loan->amortization_method ?? 'pato_ndogo') == 'constant_capital' ? 'selected' : '' }}>{{ __('constant_capital_method') }}</option>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Adjusted Amount (Pato Ndogo Daily) -->
                    <div class="form-group mb-3" id="adjustedAmountRow{{ $loan->id }}" style="display: none;">
                        <label for="adjusted_daily_amount{{ $loan->id }}" class="form-label">{{ __('adjusted_periodic_amount') }} <span class="text-info">*</span></label>
                        <input type="number"
                               name="adjusted_daily_amount"
                               id="adjusted_daily_amount{{ $loan->id }}"
                               class="form-control"
                               step="0.01"
                               min="1"
                               value="{{ $loan->adjusted_daily_amount ?? '' }}"
                               placeholder="{{ __('enter_adjusted_amount_placeholder') }}" style="min-height: 44px;">
                        <small class="text-muted">{{ __('adjust_periodic_amount_hint') }}</small>
                        <!-- Hidden fields for form submission -->
                        <input type="hidden" id="theoretical_daily_amount{{ $loan->id }}" name="theoretical_daily_amount" value="{{ $loan->theoretical_daily_amount ?? '' }}">
                        <input type="hidden" id="total_surplus_amount{{ $loan->id }}" name="total_surplus_amount" value="{{ $loan->total_surplus_amount ?? '' }}">
                        <input type="hidden" id="surplus_type{{ $loan->id }}" name="surplus_type" value="{{ $loan->surplus_type ?? '' }}">
                    </div>

                    <!-- Late Penalty Settings -->
                    <div class="form-group mb-3" id="latePenaltyRow{{ $loan->id }}" style="display: none;">
                        <div class="card border-warning">
                            <div class="card-header bg-warning text-dark py-2">
                                <h6 class="m-0 font-weight-bold"><i class="fas fa-exclamation-triangle"></i> {{ __('late_penalty_settings') }}</h6>
                            </div>
                            <div class="card-body">
                                <div class="row g-3">
                                    <div class="col-12 col-md-6">
                                        <div class="form-check">
                                            <input type="checkbox" class="form-check-input" id="apply_late_penalty{{ $loan->id }}" name="apply_late_penalty" value="1" {{ old('apply_late_penalty', true) ? 'checked' : '' }} style="min-height: 20px; min-width: 20px;">
                                            <label class="form-check-label" for="apply_late_penalty{{ $loan->id }}">
                                                <strong>{{ __('apply_late_penalty') }}</strong>
                                            </label>
                                        </div>
                                    </div>
                                    <div class="col-12 col-md-6">
                                        <div class="form-group mb-3">
                                            <label for="late_penalty_amount{{ $loan->id }}" class="form-label">{{ __('late_penalty_amount') }} (CDF)</label>
                                            <input type="number" step="1" class="form-control" id="late_penalty_amount{{ $loan->id }}" name="late_penalty_amount" value="{{ $loan->late_penalty_amount ?? 2000 }}" min="0" style="min-height: 44px;">
                                            <small class="text-muted">{{ __('late_penalty_hint') }}</small>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="approval_notes{{ $loan->id }}" class="form-label">{{ __('approval_notes') }}</label>
                        <textarea name="approval_notes"
                                  id="approval_notes{{ $loan->id }}"
                                  class="form-control"
                                  rows="3"
                                  placeholder="{{ __('approval_notes_placeholder') }}" style="min-height: 44px;"></textarea>
                    </div>

                    <!-- Calculated Summary -->
                    <div class="card bg-light mt-3">
                        <div class="card-body">
                            <h6>{{ __('loan_summary_calculated') }}</h6>
                            <div class="row g-2">
                                <div class="col-6">
                                    <span id="durationLabel{{ $loan->id }}">{{ __('duration') }}:</span>
                                </div>
                                <div class="col-6 text-end">
                                    <strong id="durationDisplay{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">
                                    <span id="paymentLabel{{ $loan->id }}">{{ __('periodic_payment') }}:</span>
                                </div>
                                <div class="col-6 text-end">
                                    <strong id="periodicPaymentDisplay{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('total_interest') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="interest{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('total_repayable') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="total{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('interest_rate_label') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="rateDisplay{{ $loan->id }}">-</strong>
                                </div>
                                <div class="col-6">{{ __('amortization_method_label') }}:</div>
                                <div class="col-6 text-end">
                                    <strong id="methodDisplay{{ $loan->id }}">-</strong>
                                </div>
                            </div>

                            <!-- Adjusted Amount & Gap (Pato Ndogo Daily) -->
                            <div class="row g-2 mt-2" id="adjustedSummaryRow{{ $loan->id }}" style="display: none;">
                                <div class="col-12">
                                    <hr class="my-2">
                                    <div class="row g-2">
                                        <div class="col-6">{{ __('adjusted_periodic_amount') }}:</div>
                                        <div class="col-6 text-end">
                                            <strong id="adjustedDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                        <div class="col-6">{{ __('theoretical_periodic_amount') }}:</div>
                                        <div class="col-6 text-end">
                                            <strong id="theoreticalDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                        <div class="col-6">
                                            <span class="text-muted" id="gapLabel{{ $loan->id }}">{{ __('gap') }}:</span>
                                        </div>
                                        <div class="col-6 text-end">
                                            <strong class="text-info" id="gapDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                        <div class="col-6">{{ __('total_gap_amount') }}:</div>
                                        <div class="col-6 text-end">
                                            <strong class="text-info" id="totalGapDisplay{{ $loan->id }}">-</strong>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">
                        <i class="fas fa-times"></i> {{ __('cancel') }}
                    </button>
                    <button type="submit" class="btn btn-success" style="min-height: 44px;">
                        <i class="fas fa-check-circle"></i> {{ __('approve_loan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal{{ $loan->id }}" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel{{ $loan->id }}" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.reject', $loan) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="rejectModalLabel{{ $loan->id }}">
                        <i class="fas fa-times-circle"></i> {{ __('reject_loan_application') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        {{ __('reject_action_warning') }}
                    </div>

                    <div class="form-group mb-3">
                        <label for="rejection_reason{{ $loan->id }}" class="form-label">{{ __('rejection_reason') }} *</label>
                        <textarea name="rejection_reason"
                                  id="rejection_reason{{ $loan->id }}"
                                  class="form-control"
                                  rows="4"
                                  required
                                  placeholder="{{ __('rejection_reason_placeholder') }}" style="min-height: 44px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">
                        <i class="fas fa-times"></i> {{ __('cancel') }}
                    </button>
                    <button type="submit" class="btn btn-danger" style="min-height: 44px;">
                        <i class="fas fa-times-circle"></i> {{ __('reject_loan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@push('scripts')
<script>
// Auto-calculate loan summary for each modal
@foreach($loans as $loan)
(function(loanId, maxAmount) {
    // Get translation strings from data attributes
    const translations = {
        days: $('#repayment_frequency' + loanId).data('days'),
        weeks: $('#repayment_frequency' + loanId).data('weeks'),
        months: $('#repayment_frequency' + loanId).data('months'),
        per30days: $('#repayment_frequency' + loanId).data('per30days'),
        perAnnum: $('#repayment_frequency' + loanId).data('perannum'),
        duration: $('#repayment_frequency' + loanId).data('duration'),
        patoNdogoMethod: $('#amortization_method' + loanId).data('pato-ndogo'),
        frenchMethod: $('#amortization_method' + loanId).data('french'),
        flatRateMethod: $('#amortization_method' + loanId).data('flat-rate'),
        constantCapitalMethod: $('#amortization_method' + loanId).data('constant-capital')
    };

    $('#amount_approved' + loanId + ', #interest_rate' + loanId + ', #duration_value' + loanId + ', #repayment_frequency' + loanId + ', #amortization_method' + loanId).on('input change', function() {
        calculateLoan(loanId);
    });

    // An adjusted amount only suits the amount and duration it was chosen for
    $('#amount_approved' + loanId + ', #duration_value' + loanId + ', #repayment_frequency' + loanId).on('input', function() {
        $('#adjusted_daily_amount' + loanId).val('');
        calculateLoan(loanId);
    });

    // Same rounding as LoanApplication::roundedDailyAmount
    function roundedDailyAmount(theoretical) {
        return Math.ceil(Number(theoretical.toFixed(2)) / 100) * 100;
    }

    // Amount typed by the admin or, when blank, the rounded theoretical amount
    function currentAdjustedAmount(theoretical) {
        const typed = parseFloat($('#adjusted_daily_amount' + loanId).val());
        return !isNaN(typed) && typed > 0 ? typed : roundedDailyAmount(theoretical);
    }

    // Handle adjusted amount change
    $('#adjusted_daily_amount' + loanId).on('input', function() {
        calculateLoan(loanId);
    });

    function calculateLoan(loanId) {
        let principal = parseFloat($('#amount_approved' + loanId).val()) || 0;
        let rate = parseFloat($('#interest_rate' + loanId).val()) || 0;
        let duration = parseInt($('#duration_value' + loanId).val()) || 1;
        let frequency = $('#repayment_frequency' + loanId).val() || 'monthly';
        let method = $('#amortization_method' + loanId).val() || 'pato_ndogo';

        // Pato Ndogo sets its own rate (10% per month of 30 days), above 100% for long loans
        const isPatoNdogo = method === 'pato_ndogo';
        $('#interest_rate' + loanId).prop('readonly', isPatoNdogo).prop('max', isPatoNdogo ? '' : 100);
        if (isPatoNdogo) {
            rate = duration * { daily: 1, weekly: 7, monthly: 30 }[frequency] / 30 * 10;
            $('#interest_rate' + loanId).val(rate.toFixed(2));
        }

        // Validate amount doesn't exceed max
        if (principal > maxAmount) {
            $('#amount_approved' + loanId).val(maxAmount);
            principal = maxAmount;
        }

        // Number formatting helper - French format with CDF
        function formatCDF(value) {
            if (isNaN(value)) return '-';
            return value.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' CDF';
        }

        // Update duration label and display
        const freqLabels = {
            'daily': translations.days,
            'weekly': translations.weeks,
            'monthly': translations.months
        };
        const paymentLabels = {
            'daily': translations.daily_payment,
            'weekly': translations.weekly_payment,
            'monthly': translations.monthly_payment
        };
        $('#durationLabel' + loanId).text(translations.duration + ':');
        $('#durationDisplay' + loanId).text(duration + ' ' + freqLabels[frequency]);
        $('#paymentLabel' + loanId).text(paymentLabels[frequency] + ' :');

        // Update rate period label - show full rate description
        const ratePeriodLabels = {
            'daily': translations.per30days,
            'weekly': translations.per30days,
            'monthly': translations.perAnnum
        };
        $('#ratePeriodLabel' + loanId).text(ratePeriodLabels[frequency]);
        $('#rateDisplay' + loanId).text(rate + ' % ' + ratePeriodLabels[frequency].toLowerCase());

        // Update amortization method display
        const methodLabels = {
            'pato_ndogo': translations.patoNdogoMethod,
            'french': translations.frenchMethod,
            'flat_rate': translations.flatRateMethod,
            'constant_capital': translations.constantCapitalMethod
        };
        $('#methodDisplay' + loanId).text(methodLabels[method]);

        // Calculate based on method and frequency
        let totalInterest = 0;
        let totalRepayable = 0;
        let periodicPayment = 0;

        // Pato Ndogo daily exact theoretical calculation (matches PHP model)
        function calculatePatoNdogoTheoretical(principal, duration) {
            // Theoretical rate = (duration in days / 30) * 10%
            const daysPerPeriod = { daily: 1, weekly: 7, monthly: 30 }[frequency];
            const theoreticalRate = (duration * daysPerPeriod / 30) * 0.10;
            const theoreticalTotalInterest = principal * theoreticalRate;
            const theoreticalTotalRepayable = principal + theoreticalTotalInterest;
            const theoreticalPeriodicPayment = theoreticalTotalRepayable / duration;
            return {
                periodicPayment: theoreticalPeriodicPayment,
                totalInterest: theoreticalTotalInterest,
                totalRepayable: theoreticalTotalRepayable,
                theoreticalRate: theoreticalRate
            };
        }

        if (method === 'pato_ndogo' || (frequency === 'daily' && method === 'flat_rate')) {
            // For daily flat rate / pato_ndogo: rate is per 30 days
            if (method === 'pato_ndogo') {
                const adjustedAmount = currentAdjustedAmount(calculatePatoNdogoTheoretical(principal, duration).periodicPayment);

                // Use adjusted daily amount
                periodicPayment = adjustedAmount;
                totalRepayable = periodicPayment * duration;
                totalInterest = totalRepayable - principal;

                // Calculate EXACT theoretical amount (Pato Ndogo formula)
                const theoretical = calculatePatoNdogoTheoretical(principal, duration);
                const theoreticalDaily = theoretical.periodicPayment;
                $('#theoretical_daily_amount' + loanId).val(theoreticalDaily.toFixed(6));

                // Calculate surplus/shortfall
                const difference = adjustedAmount - theoreticalDaily;
                const totalSurplus = difference * duration;
                $('#total_surplus_amount' + loanId).val(Math.abs(totalSurplus).toFixed(2));
                $('#surplus_type' + loanId).val(difference >= 0 ? 'surplus' : 'shortfall');
            } else {
                // Auto-calculate with EXACT Pato Ndogo theoretical formula
                const theoretical = calculatePatoNdogoTheoretical(principal, duration);
                periodicPayment = theoretical.periodicPayment;
                totalInterest = theoretical.totalInterest;
                totalRepayable = theoretical.totalRepayable;

                $('#theoretical_daily_amount' + loanId).val(periodicPayment.toFixed(6));
                $('#total_surplus_amount' + loanId).val('0');
                $('#surplus_type' + loanId).val('none');
            }
        } else {
            // For weekly/monthly or French method
            let periodsPerYear = frequency === 'monthly' ? 12 : (frequency === 'weekly' ? 52 : 365);
            let ratePerPeriod = rate / 100 / (periodsPerYear / 12); // Convert to per period
            let totalPeriods = frequency === 'monthly' ? duration : (frequency === 'weekly' ? duration : duration);

            if (method === 'french') {
                // French method (amortizing)
                if (ratePerPeriod > 0) {
                    periodicPayment = principal * (ratePerPeriod * Math.pow(1 + ratePerPeriod, totalPeriods)) / (Math.pow(1 + ratePerPeriod, totalPeriods) - 1);
                } else {
                    periodicPayment = principal / totalPeriods;
                }
                totalRepayable = periodicPayment * totalPeriods;
                totalInterest = totalRepayable - principal;
            } else if (method === 'flat_rate') {
                // Flat rate
                totalInterest = principal * (rate / 100) * (totalPeriods / periodsPerYear);
                totalRepayable = principal + totalInterest;
                periodicPayment = totalRepayable / totalPeriods;
            } else if (method === 'constant_capital') {
                // Constant capital (decreasing payments)
                const capitalPerPeriod = principal / totalPeriods;
                // Average payment for display
                const firstPayment = capitalPerPeriod + principal * ratePerPeriod;
                const lastPayment = capitalPerPeriod + capitalPerPeriod * ratePerPeriod;
                periodicPayment = (firstPayment + lastPayment) / 2;
                totalRepayable = (firstPayment + lastPayment) * totalPeriods / 2;
                totalInterest = totalRepayable - principal;
            }
        }

        // Update display
        $('#durationDisplay' + loanId).text(duration + ' ' + freqLabels[frequency]);
        $('#periodicPaymentDisplay' + loanId).text(formatCDF(periodicPayment));
        $('#interest' + loanId).text(formatCDF(totalInterest));
        $('#total' + loanId).text(formatCDF(totalRepayable));
        $('#rateDisplay' + loanId).text(method === 'pato_ndogo'
            ? '10 % ' + translations.per30days.toLowerCase()
            : rate + ' % ' + ratePeriodLabels[frequency].toLowerCase());

        // Show/hide adjusted amount row for pato_ndogo daily
        if (method === 'pato_ndogo') {
            $('#adjustedAmountRow' + loanId).show();

            // Update adjusted amount summary
            const theoreticalAmount = parseFloat($('#theoretical_daily_amount' + loanId).val());
            const adjustedAmount = currentAdjustedAmount(theoreticalAmount);

            if (!isNaN(adjustedAmount) && adjustedAmount > 0 && !isNaN(theoreticalAmount)) {
                $('#adjustedDisplay' + loanId).text(formatCDF(adjustedAmount));
                $('#theoreticalDisplay' + loanId).text(formatCDF(theoreticalAmount));

                const difference = adjustedAmount - theoreticalAmount;
                const totalSurplus = difference * duration;
                const gapLabel = difference >= 0 ? '(+) ' : '(-) ';
                $('#gapDisplay' + loanId).text(gapLabel + formatCDF(Math.abs(totalSurplus)).replace(' CDF', ''));
                $('#totalGapDisplay' + loanId).text(formatCDF(Math.abs(totalSurplus)));
                $('#gapLabel' + loanId).text(difference >= 0 ? '{{ __('surplus') }}:' : '{{ __('shortfall') }}:');
                $('#adjustedSummaryRow' + loanId).show();
            } else {
                $('#adjustedSummaryRow' + loanId).hide();
            }
        } else {
            $('#adjustedAmountRow' + loanId).hide();
            $('#adjustedSummaryRow' + loanId).hide();
        }

        // Show/hide late penalty row for daily flat_rate or pato_ndogo
        if (frequency === 'daily' && (method === 'flat_rate' || method === 'pato_ndogo')) {
            $('#latePenaltyRow' + loanId).show();
        } else {
            $('#latePenaltyRow' + loanId).hide();
        }
    }

    // Initial calculation
    calculateLoan(loanId);
})({{ $loan->id }}, {{ $loan->amount_applied }});
@endforeach
</script>
@endpush

@push('styles')
<style>
    .small-box {
        border-radius: 0.25rem;
        box-shadow: 0 0 1px rgba(0,0,0,.125), 0 1px 3px rgba(0,0,0,.2);
        display: block;
        margin-bottom: 20px;
        position: relative;
    }
    .small-box > .inner {
        padding: 10px;
    }
    .small-box h3 {
        font-size: 2.2rem;
        font-weight: 700;
        margin: 0 0 10px;
        padding: 0;
        white-space: nowrap;
    }
    .small-box p {
        font-size: 1rem;
    }
    .small-box .icon {
        color: rgba(0,0,0,.15);
        position: absolute;
        right: 10px;
        top: 10px;
        z-index: 0;
    }
    .small-box .icon i {
        font-size: 70px;
    }
    .table td {
        vertical-align: middle;
    }
    .btn-group .btn {
        margin-right: 2px;
    }

    /* Responsive table styles */
    @media (max-width: 767.98px) {
        .table-responsive-custom table thead {
            display: none;
        }

        .table-responsive-custom table tbody tr {
            display: block;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            margin-bottom: 12px;
            background: #fff;
        }

        .table-responsive-custom table tbody td {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 10px 16px;
            border-bottom: 1px solid #f1f5f9;
        }

        .table-responsive-custom table tbody td:last-child {
            border-bottom: none;
        }

        .table-responsive-custom table tbody td::before {
            content: attr(data-label);
            font-weight: 600;
            font-size: 0.75rem;
            color: #64748b;
            text-transform: uppercase;
        }
    }

    /* Touch-friendly buttons on mobile */
    @media (max-width: 767.98px) {
        .btn {
            min-height: 44px;
        }
        .btn-sm {
            min-height: 36px;
        }
        .btn-lg {
            min-height: 52px;
        }
        .form-control {
            min-height: 44px;
        }
        .form-select {
            min-height: 44px;
        }
        .form-check-input {
            min-height: 20px;
            min-width: 20px;
        }
    }
</style>
@endpush