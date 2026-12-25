@extends('layouts.app')

@section('title', __('loan_applications'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('loan_applications') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.loans.applications') }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-file-alt"></i> {{ __('all_applications') }}
            </a>
            <a href="{{ route('admin.loans.approved') }}" class="btn btn-success" style="min-height: 44px;">
                <i class="fas fa-check-circle"></i> {{ __('approved') }}
            </a>
            <a href="{{ route('admin.loans.disbursed') }}" class="btn btn-primary" style="min-height: 44px;">
                <i class="fas fa-hand-holding-usd"></i> {{ __('disbursed') }}
            </a>
            <a href="{{ route('admin.loans.defaulters') }}" class="btn btn-warning" style="min-height: 44px;">
                <i class="fas fa-exclamation-triangle"></i> {{ __('defaulters') }}
            </a>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_loans') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.loans.index') }}" class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label visually-hidden">{{ __('search_member') }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request('search') }}" placeholder="{{ __('search_member_placeholder') }}"
                           style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-3">
                    <label for="status" class="form-label visually-hidden">{{ __('status') }}</label>
                    <select class="form-select" id="status" name="status" style="min-height: 44px;">
                        <option value="all">{{ __('all_status') }}</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('pending') }}</option>
                        <option value="under_verification" {{ request('status') == 'under_verification' ? 'selected' : '' }}>{{ __('under_verification') }}</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>{{ __('approved') }}</option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>{{ __('rejected') }}</option>
                        <option value="disbursed" {{ request('status') == 'disbursed' ? 'selected' : '' }}>{{ __('disbursed') }}</option>
                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>{{ __('completed') }}</option>
                        <option value="defaulted" {{ request('status') == 'defaulted' ? 'selected' : '' }}>{{ __('defaulted') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="date_from" class="form-label visually-hidden">{{ __('date_from') }}</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="{{ request('date_from') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __('filter') }}
                    </button>
                    <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Status Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-2">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('total_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalLoans ?? $loans->total() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                {{ __('pending') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $pendingCount ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('under_verification') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $verificationCount ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-search fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('approved_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $approvedCount ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('disbursed_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $disbursedCount ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-2">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                {{ __('defaulters') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $defaultedCount ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loans Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('loan_applications_list') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                            <th data-label="{{ __('membership_no') }}">{{ __('membership_no') }}</th>
                            <th data-label="{{ __('amount_applied') }}">{{ __('amount_applied') }}</th>
                            <th data-label="{{ __('amount_approved') }}">{{ __('amount_approved') }}</th>
                            <th data-label="{{ __('interest_rate') }}">{{ __('interest_rate') }}</th>
                            <th data-label="{{ __('duration') }}">{{ __('duration') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                            <th data-label="{{ __('treasurer') }}">{{ __('treasurer') }}</th>
                            <th data-label="{{ __('applied_date') }}">{{ __('applied_date') }}</th>
                            <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($loans as $index => $loan)
                        <tr>
                            <td data-label="#">{{ $loans->firstItem() + $index }}</td>
                            <td data-label="{{ __('member') }}">
                                <div class="d-flex align-items-center">
                                    @if($loan->user->profile_photo)
                                        <img src="{{ asset('storage/' . $loan->user->profile_photo) }}"
                                             class="rounded-circle me-2" width="40" height="40" alt="{{ __('profile') }}">
                                    @else
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2"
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
                            <td data-label="{{ __('amount_applied') }}">CDF {{ number_format($loan->amount_applied, 2) }}</td>
                            <td data-label="{{ __('amount_approved') }}">
                                @if($loan->amount_approved)
                                    CDF {{ number_format($loan->amount_approved, 2) }}
                                @else
                                    <span class="text-muted">{{ __('n_a') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('interest_rate') }}">
                                @if($loan->interest_rate)
                                    @if($loan->interest_rate_label)
                                        {{ $loan->interest_rate_label }}
                                    @else
                                        {{ number_format($loan->interest_rate, 2) }}%
                                    @endif
                                @else
                                    <span class="text-muted">{{ __('n_a') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('duration') }}">
                                @if($loan->duration_months)
                                    {{ $loan->duration_months }} {{ __('months') }}
                                @else
                                    <span class="text-muted">{{ __('n_a') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('status') }}">
    @php
        $statusColors = [
            'pending' => 'secondary',
            'under_verification' => 'info',
            'approved' => 'success',
            'rejected' => 'danger',
            'disbursed' => 'primary',
            'completed' => 'success',
            'defaulted' => 'danger'
        ];
        $color = $statusColors[$loan->status] ?? 'secondary';
    @endphp

    <span class="badge bg-{{ $color }} px-3 py-2">
        {{ translate_status($loan->status) }}
    </span>
</td>

                            <td data-label="{{ __('treasurer') }}">
                                @if($loan->treasurer)
                                    {{ $loan->treasurer->name }}
                                @else
                                    <span class="text-muted">{{ __('not_assigned') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('applied_date') }}">{{ $loan->created_at->translatedFormat('d M Y') }}</td>
                            <td data-label="{{ __('actions') }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-outline-primary"
                                       title="{{ __('view_details') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    @if($loan->status == 'pending')
                                    <button type="button" class="btn btn-outline-primary" title="{{ __('assign_treasurer') }}"
                                            onclick="openAssignTreasurerModal({{ $loan->id }})"
                                            style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-user-tie"></i>
                                    </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="11" class="text-center py-4">{{ __('no_loan_applications_found') }}</td>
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