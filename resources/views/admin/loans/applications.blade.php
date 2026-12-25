@extends('layouts.app')

@section('title', __('all_loan_applications'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('all_loan_applications') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.loans.create') }}" class="btn btn-primary" style="min-height: 44px;">
                <i class="fas fa-plus"></i> {{ __('new_loan_application') }}
            </a>
            <a href="{{ route('admin.loans.index') }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_dashboard') }}
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('total_applications') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $applications->total() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div}
            </div>
        </div>

        <div class="col-6 col-xl-3">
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
                    </div}
                </div}
            </div>
        </div>

        <div class="col-6 col-xl-3">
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
                    </div}
                </div}
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('total_amount') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totalAmount ?? 0, 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div}
                </div}
            </div>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_applications') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.loans.applications') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label visually-hidden">{{ __('search_member') }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request('search') }}" placeholder="{{ __('search_member_placeholder') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-3">
                    <label for="status" class="form-label visually-hidden">{{ __('application_status') }}</label>
                    <select class="form-select" id="status" name="status" style="min-height: 44px;">
                        <option value="all">{{ __('all_status') }}</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('pending') }}</option>
                        <option value="under_verification" {{ request('status') == 'under_verification' ? 'selected' : '' }}>{{ __('under_verification') }}</option>
                        <option value="verified" {{ request('status') == 'verified' ? 'selected' : '' }}>{{ __('verified') }}</option>
                        <option value="approved" {{ request('status') == 'approved' ? 'selected' : '' }}>{{ __('approved') }}</option>
                        <option value="rejected" {{ request('status') == 'rejected' ? 'selected' : '' }}>{{ __('rejected') }}</option>
                        <option value="disbursed" {{ request('status') == 'disbursed' ? 'selected' : '' }}>{{ __('disbursed') }}</option>
                        <option value="completed" {{ request('status') == 'completed' ? 'selected' : '' }}>{{ __('completed') }}</option>
                        <option value="defaulted" {{ request('status') == 'defaulted' ? 'selected' : '' }}>{{ __('defaulted') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="date_range" class="form-label visually-hidden">{{ __('date_range') }}</label>
                    <select class="form-select" id="date_range" name="date_range" style="min-height: 44px;">
                        <option value="">{{ __('all_time') }}</option>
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
                    <a href="{{ route('admin.loans.applications') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Applications Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('applications_list') }}</h6>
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
                            <th data-label="{{ __('amount_applied') }}">{{ __('amount_applied') }}</th>
                            <th data-label="{{ __('amount_approved') }}">{{ __('amount_approved') }}</th>
                            <th data-label="{{ __('purpose') }}">{{ __('purpose') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                            <th data-label="{{ __('treasurer') }}">{{ __('treasurer') }}</th>
                            <th data-label="{{ __('applied_date') }}">{{ __('applied_date') }}</th>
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
                            <td data-label="{{ __('member') }}">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    @if($application->user->profile_photo)
                                        <img src="{{ asset('storage/' . $application->user->profile_photo) }}"
                                             class="rounded-circle" width="40" height="40" alt="{{ __('profile') }}">
                                    @else
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                                             style="width: 40px; height: 40px;">
                                            {{ strtoupper(substr($application->user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $application->user->name }}</strong><br>
                                        <small class="text-muted">{{ $application->user->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="{{ __('membership_no') }}">{{ $application->user->membership_number ?? __('n_a') }}</td>
                            <td data-label="{{ __('amount_applied') }}" class="text-end">CDF {{ number_format($application->amount_applied, 2) }}</td>
                            <td data-label="{{ __('amount_approved') }}" class="text-end">
                                @if($application->amount_approved)
                                    CDF {{ number_format($application->amount_approved, 2) }}
                                @else
                                    <span class="text-muted">{{ __('n_a') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('purpose') }}">
                                <span title="{{ $application->purpose }}">
                                    {{ Str::limit($application->purpose, 30) }}
                                </span>
                            </td>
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
                                        'defaulted' => 'danger'
                                    ];
                                    $color = $statusColors[$application->status] ?? 'secondary';
                                @endphp
                                <span class="badge bg-{{ $color }} px-3 py-2">
                                    {{ translate_status($application->status) }}
                                </span>
                            </td>
                            <td data-label="{{ __('treasurer') }}">
                                @if($application->treasurer)
                                    {{ $application->treasurer->name }}
                                @else
                                    <span class="text-muted">{{ __('not_assigned') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('applied_date') }}">{{ $application->created_at->translatedFormat('d M Y') }}</td>
                            <td data-label="{{ __('actions') }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route('admin.loans.show', $application) }}" class="btn btn-outline-info"
                                       title="{{ __('view_details') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>

                                    @if($application->status == 'pending')
                                        <button type="button" class="btn btn-outline-primary" title="{{ __('assign_treasurer') }}"
                                                onclick="openAssignTreasurerModal({{ $application->id }})" style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-user-tie"></i>
                                        </button>
                                    @endif

                                    @if($application->status == 'approved')
                                        <form action="{{ route('admin.loans.disburse', $application) }}" method="POST" class="d-inline">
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
                            <td colspan="11" class="text-center py-4">{{ __('no_applications_found') }}</td>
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

<!-- Assign Treasurer Modal -->
<div class="modal fade" id="assignTreasurerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="assignTreasurerForm" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('assign_treasurer') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="treasurer_id" class="form-label">{{ __('select_treasurer') }}</label>
                        <select class="form-select" id="treasurer_id" name="treasurer_id" required style="min-height: 44px;">
                            <option value="">{{ __('choose_treasurer') }}</option>
                            @foreach($treasurers ?? [] as $treasurer)
                                <option value="{{ $treasurer->id }}">{{ $treasurer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px;">{{ __('assign') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
    function openAssignTreasurerModal(loanId) {
        const form = document.getElementById('assignTreasurerForm');
        form.action = `/admin/loans/${loanId}/assign-treasurer`;
        const modal = new bootstrap.Modal(document.getElementById('assignTreasurerModal'));
        modal.show();
    }

    // Auto-submit form when filters change
    document.getElementById('status')?.addEventListener('change', function() {
        this.form.submit();
    });

    document.getElementById('date_range')?.addEventListener('change', function() {
        this.form.submit();
    });
</script>
@endpush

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