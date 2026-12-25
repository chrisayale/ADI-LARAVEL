@extends('layouts.app')

@section('title', __('my_loans'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('my_loans') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('member.loans.apply') }}" class="btn btn-success" style="min-height: 44px;">
                <i class="fas fa-plus"></i> {{ __('new_application') }}
            </a>
            <a href="{{ route('member.loans.applications') }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-file-invoice"></i> {{ __('all_applications') }}
            </a>
        </div>
    </div>

    <!-- Active Loans Summary -->
    <div class="row g-3 mb-4">
        @php
            $totalActiveBalance = 0;
            $totalMonthlyPayment = 0;
            $activeLoanCount = 0;

            foreach($loans as $loan) {
                if(in_array($loan->status, ['approved', 'disbursed'])) {
                    $totalActiveBalance += $loan->balance;
                    $totalMonthlyPayment += $loan->monthly_repayment ?? 0;
                    $activeLoanCount++;
                }
            }
        @endphp

        <div class="col-6 col-xl-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('active_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeLoanCount }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('outstanding_balance') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalActiveBalance, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('monthly_obligation') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalMonthlyPayment, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loans Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('my_loans') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('application_no') }}">{{ __('application_no') }}</th>
                            <th data-label="{{ __('amount_approved') }}">{{ __('amount_approved') }}</th>
                            <th data-label="{{ __('interest_rate') }}">{{ __('interest_rate') }}</th>
                            <th data-label="{{ __('duration') }}">{{ __('duration') }}</th>
                            <th data-label="{{ __('monthly_payment') }}">{{ __('monthly_payment') }}</th>
                            <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                            <th data-label="{{ __('progress') }}">{{ __('progress') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                            <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loans as $index => $loan)
                        <tr>
                            <td data-label="#">{{ $loans->firstItem() + $index }}</td>
                            <td data-label="{{ __('application_no') }}">
                                <strong>{{ $loan->application_number }}</strong>
                            </td>
                            <td data-label="{{ __('amount_approved') }}" class="text-end">
                                <strong>CDF {{ number_format($loan->amount_approved, 2) }}</strong>
                            </td>
                            <td data-label="{{ __('interest_rate') }}" class="text-center">
                                @if($loan->interest_rate_label)
                                    {{ $loan->interest_rate_label }}
                                @else
                                    {{ number_format($loan->interest_rate, 2) }}%
                                @endif
                            </td>
                            <td data-label="{{ __('duration') }}" class="text-center">
                                @if($loan->duration_value && $loan->duration_period_label)
                                    {{ $loan->duration_value }} {{ $loan->duration_period_label }}
                                @elseif($loan->duration_months)
                                    {{ $loan->duration_months }} {{ __('months') }}
                                @else
                                    {{ __('n_a') }}
                                @endif
                            </td>
                            <td data-label="{{ __('monthly_payment') }}" class="text-end">CDF {{ number_format($loan->monthly_repayment, 2) }}</td>
                            <td data-label="{{ __('balance') }}" class="text-end {{ $loan->balance > 0 ? 'text-danger' : 'text-success' }}">
                                <strong>CDF {{ number_format($loan->balance, 2) }}</strong>
                            </td>
                            <td data-label="{{ __('progress') }}" style="min-width: 150px;">
                                <div class="progress" style="height: 8px;">
                                    <div class="progress-bar bg-success" role="progressbar"
                                         style="width: {{ $loan->progress_percentage }}%"></div>
                                </div>
                                <small class="text-muted">{{ $loan->progress_percentage }}% {{ __('paid') }}</small>
                            </td>
                            <td data-label="{{ __('status') }}">
                                @php
                                    $statusColors = [
                                        'approved' => 'success',
                                        'disbursed' => 'primary',
                                        'completed' => 'success',
                                    ];
                                @endphp
                                <span class="badge bg-{{ $statusColors[$loan->status] ?? 'secondary' }} px-3 py-2">
                                    {{ translate_status($loan->status) }}
                                </span>
                            </td>
                            <td data-label="{{ __('actions') }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route('member.loans.show', $loan) }}" class="btn btn-outline-info"
                                       title="{{ __('view') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('member.loans.repayment-schedule', $loan) }}"
                                       class="btn btn-outline-success" title="{{ __('repayment_schedule') }}"
                                       style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-calendar"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4">
                                <i class="fas fa-hand-holding-usd fa-3x text-muted mb-3"></i>
                                <p class="text-muted">{{ __('no_loans_found') }}</p>
                                <a href="{{ route('member.loans.apply') }}" class="btn btn-primary" style="min-height: 44px;">{{ __('apply_for_loan') }}</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $loans->withQueryString()->links() }}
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