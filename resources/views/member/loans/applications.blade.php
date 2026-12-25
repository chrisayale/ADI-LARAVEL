@extends('layouts.app')

@section('title', __('my_loan_applications'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('my_loan_applications') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('member.loans.apply') }}" class="btn btn-success" style="min-height: 44px;">
                <i class="fas fa-plus"></i> {{ __('new_application') }}
            </a>
            <a href="{{ route('member.loans.my-loans') }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-hand-holding-usd"></i> {{ __('my_loans') }}
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                {{ __('pending') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $counts['pending'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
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
                                {{ __('approved') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $counts['approved'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div}
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('disbursed') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $counts['disbursed'] }}</div>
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
                                {{ __('completed') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $counts['completed'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-double fa-2x text-gray-300"></i>
                        </div>
                    </div}
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_applications') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('member.loans.applications') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="status" class="form-label visually-hidden">{{ __('status') }}</label>
                    <select class="form-select" id="status" name="status" style="min-height: 44px;">
                        <option value="all">{{ __('all_status') }}</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('pending') }}</option>
                        <option value="under_verification" {{ request('status') == 'under_verification' ? 'selected' : '' }}>{{ __('under_verification') }}</option>
                        <option value="verified" {{ request('status') == 'verified' ? 'selected' : '' }}>{{ __('verified') }}</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>{{ __('approved') }}</option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>{{ __('rejected') }}</option>
                        <option value="disbursed" {{ request('status') == 'disbursed' ? 'selected' : '' }}>{{ __('disbursed') }}</option>
                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>{{ __('completed') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-8 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __('filter') }}
                    </button>
                    <a href="{{ route('member.loans.applications') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('loan_applications') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('application_no') }}">{{ __('application_no') }}</th>
                            <th data-label="{{ __('amount_applied') }}">{{ __('amount_applied') }}</th>
                            <th data-label="{{ __('purpose') }}">{{ __('purpose') }}</th>
                            <th data-label="{{ __('applied_date') }}">{{ __('applied_date') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                            <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($applications as $index => $application)
                        <tr>
                            <td data-label="#">{{ $applications->firstItem() + $index }}</td>
                            <td data-label="{{ __('application_no') }}">
                                <strong>{{ $application->application_number }}</strong>
                            </td>
                            <td data-label="{{ __('amount_applied') }}" class="text-end">
                                <strong>CDF {{ number_format($application->amount_applied, 2) }}</strong>
                            </td>
                            <td data-label="{{ __('purpose') }}">{{ Str::limit($application->purpose, 30) }}</td>
                            <td data-label="{{ __('applied_date') }}">{{ $application->created_at->translatedFormat('d M Y') }}</td>
                            <td data-label="{{ __('status') }}">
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
                                <span class="badge bg-{{ $statusColors[$application->status] ?? 'secondary' }} px-3 py-2">
                                    {{ translate_status($application->status) }}
                                </span>
                            </td>
                            <td data-label="{{ __('actions') }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route('member.loans.show', $application) }}" class="btn btn-outline-info"
                                       title="{{ __('view') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if(in_array($application->status, ['approved', 'disbursed']))
                                        <a href="{{ route('member.loans.repayment-schedule', $application) }}"
                                           class="btn btn-outline-success" title="{{ __('repayment_schedule') }}"
                                           style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-calendar"></i>
                                        </a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-file-invoice fa-3x text-muted mb-3"></i>
                                <p class="text-muted">{{ __('no_loan_applications_found') }}</p>
                                <a href="{{ route('member.loans.apply') }}" class="btn btn-primary" style="min-height: 44px;">{{ __('apply_for_loan') }}</a>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $applications->withQueryString()->links() }}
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