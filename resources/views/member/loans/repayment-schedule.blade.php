@extends('layouts.app')

@section('title', __('repayment_schedule') . ' - ' . $loan->application_number)

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('repayment_schedule') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('member.loans.show', $loan) }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-eye"></i> {{ __('loan_details') }}
            </a>
            <a href="{{ route('member.loans.my-loans') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_my_loans') }}
            </a>
        </div>
    </div>

    <!-- Loan Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('loan_amount') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($loan->amount_approved, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('total_paid') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalPaid, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('outstanding') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($loan->balance, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                {{ __('periodic_payment') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($loan->monthly_repayment, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Progress Bar -->
    <div class="card shadow mb-4">
        <div class="card-body">
            <div class="row align-items-center flex-wrap gap-3">
                <div class="col-12 col-md-3">
                    <h6 class="mb-0 font-weight-bold">{{ __('repayment_progress') }}</h6>
                </div>
                <div class="col-12 col-md-7">
                    <div class="progress" style="height: 20px;">
                        <div class="progress-bar bg-success" role="progressbar"
                             style="width: {{ $loan->progress_percentage }}%;"
                             aria-valuenow="{{ $loan->progress_percentage }}"
                             aria-valuemin="0"
                             aria-valuemax="100">
                            {{ $loan->progress_percentage }}%
                        </div>
                    </div>
                </div>
                <div class="col-12 col-md-2 text-md-end">
                    <span class="badge bg-success px-3 py-2">{{ $loan->repayments->where('status', 'paid')->count() }}/{{ $loan->repayments->count() }} {{ __('payments') }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Next Payment Alert -->
    @if($nextPayment)
    <div class="alert alert-{{ $nextPayment->due_date < today() ? 'danger' : 'info' }} mb-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
            <div>
                <i class="fas fa-{{ $nextPayment->due_date < today() ? 'exclamation-circle' : 'info-circle' }} me-2"></i>
                <strong>{{ __('next_payment') }}:</strong>
                CDF {{ number_format($nextPayment->amount_due - $nextPayment->amount_paid, 2) }}
                {{ __('due_on') }} {{ $nextPayment->due_date->translatedFormat('d F Y') }}
                @if($nextPayment->due_date < today())
                    <span class="badge bg-danger ms-2">{{ __('overdue_badge') }}</span>
                @endif
            </div>
            <small class="text-muted">{{ __('installment') }} #{{ $nextPayment->installment_number }}</small>
        </div>
    </div>
    @endif

    <!-- Repayment Schedule Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('complete_repayment_schedule') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('due_date') }}">{{ __('due_date') }}</th>
                            <th data-label="{{ __('amount_due') }}">{{ __('amount_due') }}</th>
                            <th data-label="{{ __('amount_paid') }}">{{ __('amount_paid') }}</th>
                            <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                            <th data-label="{{ __('paid_date') }}">{{ __('paid_date') }}</th>
                            <th data-label="{{ __('receipt') }}">{{ __('receipt') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($loan->repayments as $repayment)
                        @php
                            $balance = $repayment->amount_due - $repayment->amount_paid;
                            $isOverdue = $repayment->due_date < today() && $repayment->status != 'paid';
                            $rowClass = $isOverdue ? 'table-danger' : ($repayment->status == 'paid' ? 'table-success' : '');
                        @endphp
                        <tr class="{{ $rowClass }}">
                            <td data-label="#">{{ $repayment->installment_number }}</td>
                            <td data-label="{{ __('due_date') }}">
                                {{ $repayment->due_date->translatedFormat('d M Y') }}
                                @if($isOverdue)
                                    <br><span class="badge bg-danger">{{ __('overdue_badge') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('amount_due') }}" class="text-end">CDF {{ number_format($repayment->amount_due, 2) }}</td>
                            <td data-label="{{ __('amount_paid') }}" class="text-end">CDF {{ number_format($repayment->amount_paid, 2) }}</td>
                            <td data-label="{{ __('balance') }}" class="text-end"><strong>CDF {{ number_format($balance, 2) }}</strong></td>
                            <td data-label="{{ __('status') }}">
                                @php
                                    $statusColors = [
                                        'pending' => 'secondary',
                                        'partial' => 'info',
                                        'paid' => 'success',
                                        'overdue' => 'danger'
                                    ];
                                @endphp
                                <span class="badge bg-{{ $statusColors[$repayment->status] ?? 'secondary' }} px-3 py-2">
                                    {{ translate_status($repayment->status) }}
                                </span>
                            </td>
                            <td data-label="{{ __('paid_date') }}">{{ $repayment->paid_date ? $repayment->paid_date->translatedFormat('d M Y') : '-' }}</td>
                            <td data-label="{{ __('receipt') }}">{{ $repayment->receipt_number ?? '-' }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-light">
                        <tr>
                            <th data-label="#" colspan="2" class="text-end">{{ __('totals') }}:</th>
                            <th data-label="{{ __('amount_due') }}" class="text-end">CDF {{ number_format($loan->repayments->sum('amount_due'), 2) }}</th>
                            <th data-label="{{ __('amount_paid') }}" class="text-end">CDF {{ number_format($loan->repayments->sum('amount_paid'), 2) }}</th>
                            <th data-label="{{ __('balance') }}" class="text-end">CDF {{ number_format($loan->repayments->sum('balance'), 2) }}</th>
                            <th data-label="{{ __('status') }}" colspan="3"></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Payment Summary Cards -->
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <small>{{ __('paid_installments') }}</small>
                    <h4>{{ $loan->repayments->where('status', 'paid')->count() }}/{{ $loan->repayments->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <small>{{ __('pending') }}</small>
                    <h4>{{ $loan->repayments->where('status', 'pending')->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <small>{{ __('partial') }}</small>
                    <h4>{{ $loan->repayments->where('status', 'partial')->count() }}</h4>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <small>{{ __('overdue') }}</small>
                    <h4>{{ $loan->repayments->where('due_date', '<', today())->where('status', '!=', 'paid')->count() }}</h4>
                </div>
            </div>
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