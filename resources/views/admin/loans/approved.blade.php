@extends('layouts.app')

@section('title', __('approved_loans'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('approved_loans') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_dashboard') }}
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('total_approved') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalApproved ?? $approvedLoans->total() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('total_amount') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totalApprovedAmount ?? 0, 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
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
                                {{ __('awaiting_disbursement') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $awaitingDisbursement ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                                {{ __('total_interest') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totalInterest ?? 0, 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-percent fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_approved_loans') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.loans.approved') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label visually-hidden">{{ __('search_member') }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request('search') }}" placeholder="{{ __('search_member_placeholder') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-3">
                    <label for="date_range" class="form-label visually-hidden">{{ __('approval_date') }}</label>
                    <select class="form-select" id="date_range" name="date_range" style="min-height: 44px;">
                        <option value="all">{{ __('all_time') }}</option>
                        <option value="today" {{ request('date_range') == 'today' ? 'selected' : '' }}>{{ __('today') }}</option>
                        <option value="week" {{ request('date_range') == 'week' ? 'selected' : '' }}>{{ __('this_week') }}</option>
                        <option value="month" {{ request('date_range') == 'month' ? 'selected' : '' }}>{{ __('this_month') }}</option>
                        <option value="quarter" {{ request('date_range') == 'quarter' ? 'selected' : '' }}>{{ __('this_quarter') }}</option>
                        <option value="year" {{ request('date_range') == 'year' ? 'selected' : '' }}>{{ __('this_year') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __('filter') }}
                    </button>
                    <a href="{{ route('admin.loans.approved') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Approved Loans Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('approved_loans_list') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('application_no') }}">{{ __('application_no') }}</th>
                            <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                            <th data-label="{{ __('membership_no') }}">{{ __('membership_no') }}</th>
                            <th data-label="{{ __('amount_approved') }}">{{ __('amount_approved') }}</th>
                            <th data-label="{{ __('interest_rate') }}">{{ __('interest_rate') }}</th>
                            <th data-label="{{ __('duration') }}">{{ __('duration') }}</th>
                            <th data-label="{{ __('periodic_payment') }}">{{ __('periodic_payment') }}</th>
                            <th data-label="{{ __('total_repayable') }}">{{ __('total_repayable') }}</th>
                            <th data-label="{{ __('approved_date') }}">{{ __('approved_date') }}</th>
                            <th data-label="{{ __('approved_by') }}">{{ __('approved_by') }}</th>
                            <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($approvedLoans as $index => $loan)
                        <tr>
                            <td data-label="#">{{ $approvedLoans->firstItem() + $index }}</td>
                            <td data-label="{{ __('application_no') }}">
                                <strong>{{ $loan->application_number }}</strong>
                            </td>
                            <td data-label="{{ __('member') }}">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    @if($loan->user->profile_photo)
                                        <img src="{{ asset('storage/' . $loan->user->profile_photo) }}"
                                             class="rounded-circle" width="40" height="40" alt="{{ __('profile') }}">
                                    @else
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                                             style="width: 40px; height: 40px;">
                                            {{ strtoupper(substr($loan->user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $loan->user->name }}</strong><br>
                                        <small class="text-muted">{{ $loan->user->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="{{ __('membership_no') }}">{{ $loan->user->membership_number ?? __('n_a') }}</td>
                            <td data-label="{{ __('amount_approved') }}" class="text-end"><strong>CDF {{ number_format($loan->amount_approved, 2) }}</strong></td>
                            <td data-label="{{ __('interest_rate') }}">
                                @if($loan->interest_rate_label)
                                    {{ $loan->interest_rate_label }}
                                @else
                                    {{ number_format($loan->interest_rate, 2) }}%
                                @endif
                            </td>
                            <td data-label="{{ __('duration') }}">
                                @if($loan->duration_value && $loan->duration_period_label)
                                    {{ $loan->duration_value }} {{ $loan->duration_period_label }}
                                @elseif($loan->duration_months)
                                    {{ $loan->duration_months }} {{ __('months') }}
                                @else
                                    {{ __('n_a') }}
                                @endif
                            </td>
                            <td data-label="{{ __('periodic_payment') }}">
                                @php
                                    $paymentLabel = match($loan->repayment_frequency) {
                                        'daily' => __('daily_payment'),
                                        'weekly' => __('weekly_payment'),
                                        default => __('monthly_payment')
                                    };
                                    $paymentAmount = $loan->monthly_repayment;
                                @endphp
                                <span class="fw-bold">{{ $paymentLabel }}</span>
                                <span class="text-muted small ms-1">:</span>
                                <span class="ms-1"><strong>CDF {{ number_format($paymentAmount, 2) }}</strong></span>
                            </td>
                            <td data-label="{{ __('total_repayable') }}" class="text-end">
                                <strong>CDF {{ number_format($loan->total_repayable, 2) }}</strong>
                            </td>
                            <td data-label="{{ __('approved_date') }}">{{ $loan->approved_at->translatedFormat('d M Y') }}</td>
                            <td data-label="{{ __('approved_by') }}">{{ $loan->approver->name ?? __('n_a') }}</td>
                            <td data-label="{{ __('actions') }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-outline-info"
                                       title="{{ __('view_details') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    @if($loan->status == 'approved')
                                    <form action="{{ route('admin.loans.disburse', $loan) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-outline-success" title="{{ __('disburse_loan') }}"
                                                onclick="return confirm('{{ __('confirm_disburse') }}')" style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-hand-holding-usd"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="12" class="text-center py-4">{{ __('no_approved_loans_found') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $approvedLoans->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .border-left-primary { border-left: 0.25rem solid #4e73df !important; }
    .border-left-success { border-left: 0.25rem solid #1cc88a !important; }
    .border-left-info { border-left: 0.25rem solid #36b9cc !important; }
    .border-left-warning { border-left: 0.25rem solid #f6c23e !important; }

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