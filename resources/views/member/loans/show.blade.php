@extends('layouts.app')

@section('title', __('loan_details') . ' - ' . $loan->application_number)

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('loan_details') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('member.loans.applications') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_applications') }}
            </a>
            @if(in_array($loan->status, ['approved', 'disbursed']))
                <a href="{{ route('member.loans.repayment-schedule', $loan) }}" class="btn btn-success" style="min-height: 44px;">
                    <i class="fas fa-calendar"></i> {{ __('repayment_schedule') }}
                </a>
            @endif
        </div>
    </div>

    <!-- Status Banner -->
    <div class="row mb-4">
        <div class="col-12">
            @php
                $statusColors = [
                    'pending' => 'secondary',
                    'under_verification' => 'info',
                    'verified' => 'primary',
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'disbursed' => 'primary',
                    'completed' => 'success',
                ];
            @endphp
            <div class="alert alert-{{ $statusColors[$loan->status] ?? 'secondary' }} mb-0">
                <strong>{{ __('status') }}:</strong> {{ translate_status($loan->status) }}
                @if($loan->status == 'approved' && $loan->approved_at)
                    - {{ __('approved_on') }} {{ $loan->approved_at->format('d M Y') }}
                @elseif($loan->status == 'disbursed' && $loan->disbursed_at)
                    - {{ __('disbursed_on') }} {{ $loan->disbursed_at->format('d M Y') }}
                @elseif($loan->status == 'rejected' && $loan->rejected_at)
                    - {{ __('rejected_on') }} {{ $loan->rejected_at->format('d M Y') }}
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Loan Information -->
        <div class="col-12 col-lg-8">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('loan_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless mb-0">
                                <tbody>
                                    <tr>
                                        <th data-label="{{ __('application_number') }}">{{ __('application_number') }}:</th>
                                        <td data-label="{{ __('application_number') }}"><strong>{{ $loan->application_number }}</strong></td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('application_date') }}">{{ __('application_date') }}:</th>
                                        <td data-label="{{ __('application_date') }}">{{ $loan->created_at->format('d M Y') }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('loan_purpose') }}">{{ __('loan_purpose') }}:</th>
                                        <td data-label="{{ __('loan_purpose') }}">{{ $loan->purpose ?? __('not_specified') }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('amount_applied') }}">{{ __('amount_applied') }}:</th>
                                        <td data-label="{{ __('amount_applied') }}"><strong>CDF {{ number_format($loan->amount_applied, 2) }}</strong></td>
                                    </tr>
                                    @if($loan->amount_approved)
                                    <tr>
                                        <th data-label="{{ __('amount_approved') }}">{{ __('amount_approved') }}:</th>
                                        <td data-label="{{ __('amount_approved') }}"><strong class="text-success">CDF {{ number_format($loan->amount_approved, 2) }}</strong></td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless mb-0">
                                <tbody>
                                    @if($loan->interest_rate)
                                    <tr>
                                        <th data-label="{{ __('interest_rate') }}">{{ __('interest_rate') }}:</th>
                                        <td data-label="{{ __('interest_rate') }}">
                                            @if($loan->interest_rate_label)
                                                {{ $loan->interest_rate_label }}
                                            @else
                                                {{ number_format($loan->interest_rate, 2) }}% {{ __('per_annum') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @endif
                                    @if($loan->amortization_method)
                                    <tr>
                                        <th data-label="{{ __('amortization_method') }}">{{ __('amortization_method') }}:</th>
                                        <td data-label="{{ __('amortization_method') }}">
                                            <span class="badge bg-info px-3 py-2">
                                                @if($loan->amortization_method == 'pato_ndogo')
                                                    {{ __('pato_ndogo_method') }}
                                                @elseif($loan->amortization_method == 'french')
                                                    {{ __('french_method') }}
                                                @elseif($loan->amortization_method == 'flat_rate')
                                                    {{ __('flat_rate_method') }}
                                                @elseif($loan->amortization_method == 'constant_capital')
                                                    {{ __('constant_capital_method') }}
                                                @else
                                                    {{ ucfirst($loan->amortization_method) }}
                                                @endif
                                            </span>
                                        </td>
                                    </tr>
                                    @endif
                                    @if($loan->repayment_frequency)
                                    <tr>
                                        <th data-label="{{ __('repayment_frequency') }}">{{ __('repayment_frequency') }}:</th>
                                        <td data-label="{{ __('repayment_frequency') }}">
                                            <span class="badge bg-info px-3 py-2">
                                                @if($loan->repayment_frequency == 'daily')
                                                    {{ __('daily') }}
                                                @elseif($loan->repayment_frequency == 'weekly')
                                                    {{ __('weekly') }}
                                                @else
                                                    {{ __('monthly') }}
                                                @endif
                                            </span>
                                        </td>
                                    </tr>
                                    @endif
                                    @if($loan->duration_value)
                                    <tr>
                                        <th data-label="{{ __('duration') }}">{{ __('duration') }}:</th>
                                        <td data-label="{{ __('duration') }}">
                                            {{ $loan->duration_value }}
                                            @if($loan->repayment_frequency == 'daily')
                                                {{ __('days') }}
                                            @elseif($loan->repayment_frequency == 'weekly')
                                                {{ __('weeks') }}
                                            @else
                                                {{ __('months') }}
                                            @endif
                                        </td>
                                    </tr>
                                    @elseif($loan->duration_months)
                                    <tr>
                                        <th data-label="{{ __('duration') }}">{{ __('duration') }}:</th>
                                        <td data-label="{{ __('duration') }}">{{ $loan->duration_months }} {{ __('months') }}</td>
                                    </tr>
                                    @endif
                                    @if($loan->monthly_repayment)
                                    <tr>
                                        <th data-label="{{ __('periodic_payment') }}">{{ __('periodic_payment') }}:</th>
                                        <td data-label="{{ __('periodic_payment') }}"><strong>CDF {{ number_format($loan->monthly_repayment, 2) }}</strong>
                                            @if($loan->repayment_frequency)
                                                <small class="text-muted ms-2">
                                                    ({{ $loan->repayment_frequency == 'daily' ? __('daily') : ($loan->repayment_frequency == 'weekly' ? __('weekly') : __('monthly')) }})
                                                </small>
                                            @endif
                                        </td>
                                    </tr>
                                    @endif
                                    @if($loan->total_repayable)
                                    <tr>
                                        <th data-label="{{ __('total_repayable') }}">{{ __('total_repayable') }}:</th>
                                        <td data-label="{{ __('total_repayable') }}"><strong>CDF {{ number_format($loan->total_repayable, 2) }}</strong></td>
                                    </tr>
                                    @endif
                                    @if($loan->apply_late_penalty !== null)
                                    <tr>
                                        <th data-label="{{ __('apply_late_penalty') }}">{{ __('apply_late_penalty') }}:</th>
                                        <td data-label="{{ __('apply_late_penalty') }}">
                                            <span class="badge bg-{{ $loan->apply_late_penalty ? 'success' : 'secondary' }} px-3 py-2">
                                                {{ $loan->apply_late_penalty ? __('yes') : __('no') }}
                                            </span>
                                        </td>
                                    </tr>
                                    @endif
                                    @if($loan->late_penalty_amount)
                                    <tr>
                                        <th data-label="{{ __('late_penalty_amount') }}">{{ __('late_penalty_amount') }}:</th>
                                        <td data-label="{{ __('late_penalty_amount') }}"><strong>CDF {{ number_format($loan->late_penalty_amount, 2) }}</strong></td>
                                    </tr>
                                    @endif
                                    @if($loan->first_payment_date)
                                    <tr>
                                        <th data-label="{{ __('first_payment') }}">{{ __('first_payment') }}:</th>
                                        <td data-label="{{ __('first_payment') }}">{{ $loan->first_payment_date->format('d M Y') }}</td>
                                    </tr>
                                    @endif
                                    @if($loan->maturity_date)
                                    <tr>
                                        <th data-label="{{ __('maturity_date') }}">{{ __('maturity_date') }}:</th>
                                        <td data-label="{{ __('maturity_date') }}">{{ $loan->maturity_date->format('d M Y') }}</td>
                                    </tr>
                                    @endif
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if($loan->approval_notes)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-info">
                                <strong>{{ __('approval_notes') }}:</strong><br>
                                {{ $loan->approval_notes }}
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($loan->verification_notes)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-warning">
                                <strong>{{ __('verification_notes') }}:</strong><br>
                                {{ $loan->verification_notes }}
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($loan->rejection_reason)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-danger">
                                <strong>{{ __('rejection_reason') }}:</strong><br>
                                {{ $loan->rejection_reason }}
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Guarantors -->
            @if($loan->guarantors && $loan->guarantors->count() > 0)
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('guarantors') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('name') }}">{{ __('name') }}</th>
                                    <th data-label="{{ __('id_number') }}">{{ __('id_number') }}</th>
                                    <th data-label="{{ __('phone') }}">{{ __('phone') }}</th>
                                    <th data-label="{{ __('relationship') }}">{{ __('relationship') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->guarantors as $guarantor)
                                <tr>
                                    <td data-label="{{ __('name') }}">{{ $guarantor->name }}</td>
                                    <td data-label="{{ __('id_number') }}">{{ $guarantor->id_number ?? 'N/A' }}</td>
                                    <td data-label="{{ __('phone') }}">{{ $guarantor->phone ?? 'N/A' }}</td>
                                    <td data-label="{{ __('relationship') }}">{{ $guarantor->relationship ?? 'N/A' }}</td>
                                    <td data-label="{{ __('status') }}">
                                        @php
                                            $statusColors = [
                                                'pending' => 'warning',
                                                'approved' => 'success',
                                                'rejected' => 'danger'
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $statusColors[$guarantor->status] ?? 'secondary' }} px-3 py-2">
                                            {{ translate_status($guarantor->status ?? 'pending') }}
                                        </span>
                                        @if($guarantor->verified_at)
                                            <br><small class="text-muted">{{ __('verified_on') }}: {{ $guarantor->verified_at->format('d M Y') }}</small>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            <!-- Collateral Information -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('collateral_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <strong>{{ __('collateral_status') }}:</strong>
                            @if($loan->has_collateral)
                                <span class="badge bg-success ms-2">{{ __('with_collateral') }}</span>
                            @else
                                <span class="badge bg-secondary ms-2">{{ __('without_collateral') }}</span>
                            @endif
                        </div>
                        @if($loan->has_collateral)
                        <div class="col-12 col-md-4">
                            <strong>{{ __('collateral_type') }}:</strong> {{ ucfirst($loan->collateral_type) }}
                        </div>
                        <div class="col-12 col-md-4">
                            <strong>{{ __('collateral_value') }}:</strong> CDF {{ number_format($loan->collateral_value, 2) }}
                        </div>
                        @endif
                    </div>
                    @if($loan->has_collateral && $loan->collateral_description)
                    <div class="row mt-3">
                        <div class="col-12">
                            <strong>{{ __('collateral_description') }}:</strong>
                            <p class="mb-0">{{ $loan->collateral_description }}</p>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Documents -->
            @if($loan->documents && $loan->documents->count() > 0)
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('uploaded_documents') }}</h6>
                    <a href="{{ route('member.loans.documents', $loan) }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_all') }}</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('document') }}">{{ __('document') }}</th>
                                    <th data-label="{{ __('category') }}">{{ __('category') }}</th>
                                    <th data-label="{{ __('size') }}">{{ __('size') }}</th>
                                    <th data-label="{{ __('uploaded') }}">{{ __('uploaded') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    <th data-label="{{ __('action') }}">{{ __('action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->documents as $document)
                                <tr>
                                    <td data-label="{{ __('document') }}">
                                        <i class="fas {{ $document->file_icon }} me-2"></i>
                                        {{ Str::limit($document->document_name, 30) }}
                                    </td>
                                    <td data-label="{{ __('category') }}">
                                        <span class="badge bg-info px-3 py-2">{{ str_replace('_', ' ', ucfirst($document->category)) }}</span>
                                    </td>
                                    <td data-label="{{ __('size') }}">{{ $document->formatted_size }}</td>
                                    <td data-label="{{ __('uploaded') }}">{{ $document->created_at->format('d M Y') }}</td>
                                    <td data-label="{{ __('status') }}">
                                        @php
                                            $docStatusColors = [
                                                'pending' => 'warning',
                                                'verified' => 'success',
                                                'rejected' => 'danger'
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $docStatusColors[$document->verification_status] ?? 'secondary' }} px-3 py-2">
                                            {{ translate_status($document->verification_status) }}
                                        </span>
                                    </td>
                                    <td data-label="{{ __('action') }}">
                                        <a href="{{ route('admin.loans.download-document', $document) }}"
                                           target="_blank"
                                           class="btn btn-sm btn-primary" style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-download"></i> {{ __('view') }}
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            <!-- Recent Repayments -->
            @if($loan->repayments && $loan->repayments->count() > 0)
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_repayments') }}</h6>
                    <a href="{{ route('member.loans.repayment-schedule', $loan) }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_full_schedule') }}</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th data-label="#">#</th>
                                    <th data-label="{{ __('due_date') }}">{{ __('due_date') }}</th>
                                    <th data-label="{{ __('amount_due') }}">{{ __('amount_due') }}</th>
                                    <th data-label="{{ __('amount_paid') }}">{{ __('amount_paid') }}</th>
                                    <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    <th data-label="{{ __('paid_date') }}">{{ __('paid_date') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->repayments->take(5) as $repayment)
                                <tr class="{{ $repayment->due_date < today() && $repayment->status != 'paid' ? 'table-danger' : '' }}">
                                    <td data-label="#">{{ $repayment->installment_number }}</td>
                                    <td data-label="{{ __('due_date') }}">{{ $repayment->due_date->format('d M Y') }}</td>
                                    <td data-label="{{ __('amount_due') }}" class="text-end">CDF {{ number_format($repayment->amount_due, 2) }}</td>
                                    <td data-label="{{ __('amount_paid') }}" class="text-end">CDF {{ number_format($repayment->amount_paid, 2) }}</td>
                                    <td data-label="{{ __('balance') }}" class="text-end">CDF {{ number_format($repayment->amount_due - $repayment->amount_paid, 2) }}</td>
                                    <td data-label="{{ __('status') }}">
                                        @php
                                            $repaymentStatusColors = [
                                                'pending' => 'secondary',
                                                'partial' => 'info',
                                                'paid' => 'success',
                                                'overdue' => 'danger'
                                            ];
                                        @endphp
                                        <span class="badge bg-{{ $repaymentStatusColors[$repayment->status] ?? 'secondary' }} px-3 py-2">
                                            {{ translate_status($repayment->status) }}
                                        </span>
                                    </td>
                                    <td data-label="{{ __('paid_date') }}">{{ $repayment->paid_date ? $repayment->paid_date->format('d M Y') : '-' }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar -->
        <div class="col-12 col-lg-4">
            <!-- Loan Summary Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('loan_summary') }}</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-gray-500">{{ __('total_paid') }}</div>
                        <div class="h5 mb-0 font-weight-bold text-success">
                            CDF {{ number_format($loan->repayments->sum('amount_paid'), 2) }}
                        </div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <div class="small text-gray-500">{{ __('outstanding_balance') }}</div>
                        <div class="h5 mb-0 font-weight-bold {{ $loan->balance > 0 ? 'text-danger' : 'text-success' }}">
                            CDF {{ number_format($loan->balance, 2) }}
                        </div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <div class="small text-gray-500">{{ __('progress') }}</div>
                        <div class="progress mb-2" style="height: 10px;">
                            <div class="progress-bar bg-success" role="progressbar"
                                 style="width: {{ $loan->progress_percentage }}%"></div>
                        </div>
                        <small class="text-muted">{{ $loan->progress_percentage }}% {{ __('paid') }}</small>
                    </div>
                </div>
            </div>

            <!-- Next Payment Card -->
            @php
                $nextPayment = $loan->repayments()
                    ->whereIn('status', ['pending', 'partial'])
                    ->orderBy('due_date')
                    ->first();
            @endphp
            @if($nextPayment)
            <div class="card shadow mb-4 border-warning">
                <div class="card-header bg-warning text-white">
                    <h6 class="m-0 font-weight-bold">{{ __('next_payment') }}</h6>
                </div>
                <div class="card-body">
                    <div class="text-center mb-3">
                        <h3 class="font-weight-bold">CDF {{ number_format($nextPayment->amount_due - $nextPayment->amount_paid, 2) }}</h3>
                        <p class="mb-0">{{ __('due') }}: {{ $nextPayment->due_date->format('d F Y') }}</p>
                        @if($nextPayment->due_date < today())
                            <span class="badge bg-danger mt-2">{{ __('overdue_badge') }}</span>
                        @endif
                    </div>
                    <div class="text-center">
                        <small class="text-muted">{{ __('installment') }} #{{ $nextPayment->installment_number }}</small>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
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
    }
</style>
@endpush