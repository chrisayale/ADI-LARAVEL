@extends('layouts.app')

@section('title', __('loan_defaulters'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('loan_defaulters') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_dashboard') }}
            </a>
            <button type="button" class="btn btn-primary" onclick="exportDefaulterList()" style="min-height: 44px;">
                <i class="fas fa-download"></i> {{ __('export_list') }}
            </button>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                {{ __('total_defaulters') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalDefaulters ?? $defaulters->total() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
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
                                {{ __('total_overdue_amount') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totalOverdue ?? 0, 2) }}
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
                                {{ __('average_overdue_days') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ round($avgOverdueDays ?? 0) }} {{ __('days') }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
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
                                {{ __('highest_risk') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $highRiskCount ?? 0 }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exclamation-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_defaulters') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.loans.defaulters') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-3">
                    <label for="search" class="form-label visually-hidden">{{ __('search_member') }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request('search') }}" placeholder="{{ __('search_member_placeholder') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-3">
                    <label for="status" class="form-label visually-hidden">{{ __('follow_up_status') }}</label>
                    <select class="form-select" id="status" name="status" style="min-height: 44px;">
                        <option value="all">{{ __('all_status') }}</option>
                        <option value="new" {{ request('status') == 'new' ? 'selected' : '' }}>{{ __('new') }}</option>
                        <option value="follow_up_1" {{ request('status') == 'follow_up_1' ? 'selected' : '' }}>{{ __('follow_up_1') }}</option>
                        <option value="follow_up_2" {{ request('status') == 'follow_up_2' ? 'selected' : '' }}>{{ __('follow_up_2') }}</option>
                        <option value="final_notice" {{ request('status') == 'final_notice' ? 'selected' : '' }}>{{ __('final_notice') }}</option>
                        <option value="legal_action" {{ request('status') == 'legal_action' ? 'selected' : '' }}>{{ __('legal_action') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="assigned_to" class="form-label visually-hidden">{{ __('assigned_to') }}</label>
                    <select class="form-select" id="assigned_to" name="assigned_to" style="min-height: 44px;">
                        <option value="all">{{ __('all_treasurers') }}</option>
                        @foreach($treasurers ?? [] as $treasurer)
                            <option value="{{ $treasurer->id }}" {{ request('assigned_to') == $treasurer->id ? 'selected' : '' }}>
                                {{ $treasurer->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __('filter') }}
                    </button>
                    <a href="{{ route('admin.loans.defaulters') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Defaulters Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('defaulters_list') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                            <th data-label="{{ __('loan_details') }}">{{ __('loan_details') }}</th>
                            <th data-label="{{ __('overdue_amount') }}">{{ __('overdue_amount') }}</th>
                            <th data-label="{{ __('days_overdue') }}">{{ __('days_overdue') }}</th>
                            <th data-label="{{ __('last_payment') }}">{{ __('last_payment') }}</th>
                            <th data-label="{{ __('follow_up_status') }}">{{ __('follow_up_status') }}</th>
                            <th data-label="{{ __('assigned_to') }}">{{ __('assigned_to') }}</th>
                            <th data-label="{{ __('last_follow_up') }}">{{ __('last_follow_up') }}</th>
                            <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($defaulters as $index => $defaulter)
                        <tr>
                            <td data-label="#">{{ $defaulters->firstItem() + $index }}</td>
                            <td data-label="{{ __('member') }}">
                                <div class="d-flex align-items-center flex-wrap gap-2">
                                    @if($defaulter->user->profile_photo)
                                        <img src="{{ asset('storage/' . $defaulter->user->profile_photo) }}"
                                             class="rounded-circle" width="40" height="40" alt="{{ __('profile') }}">
                                    @else
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                                             style="width: 40px; height: 40px;">
                                            {{ strtoupper(substr($defaulter->user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $defaulter->user->name }}</strong><br>
                                        <small class="text-muted">{{ $defaulter->user->membership_number ?? __('n_a') }}</small>
                                        <br>
                                        <small>{{ $defaulter->user->phone_number ?? __('no_phone') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="{{ __('loan_details') }}">
                                <strong>{{ $defaulter->loanApplication->application_number }}</strong><br>
                                <small>{{ __('amount') }}: CDF {{ number_format($defaulter->loanApplication->amount_approved, 2) }}</small><br>
                                <small>{{ __('monthly') }}: CDF {{ number_format($defaulter->loanApplication->monthly_repayment, 2) }}</small>
                            </td>
                            <td data-label="{{ __('overdue_amount') }}">
                                <span class="badge bg-danger px-3 py-2">
                                    CDF {{ number_format($defaulter->amount_overdue, 2) }}
                                </span>
                            </td>
                            <td data-label="{{ __('days_overdue') }}">
                                <span class="badge bg-{{ $defaulter->days_overdue >= 90 ? 'danger' : ($defaulter->days_overdue >= 60 ? 'warning' : 'info') }} px-3 py-2">
                                    {{ $defaulter->days_overdue }} {{ __('days') }}
                                </span>
                            </td>
                            <td data-label="{{ __('last_payment') }}">
                                @php
                                    $lastRepayment = $defaulter->loanApplication->repayments()
                                        ->where('amount_paid', '>', 0)
                                        ->latest('paid_date')
                                        ->first();
                                @endphp
                                @if($lastRepayment)
                                    {{ $lastRepayment->paid_date->translatedFormat('d M Y') }}<br>
                                    <small>CDF {{ number_format($lastRepayment->amount_paid, 2) }}</small>
                                @else
                                    <span class="text-muted">{{ __('never') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('follow_up_status') }}">
                                @php
                                    $statusColors = [
                                        'new' => 'danger',
                                        'follow_up_1' => 'warning',
                                        'follow_up_2' => 'warning',
                                        'final_notice' => 'danger',
                                        'legal_action' => 'dark'
                                    ];
                                    $statusLabels = [
                                        'new' => __('new'),
                                        'follow_up_1' => __('follow_up_1'),
                                        'follow_up_2' => __('follow_up_2'),
                                        'final_notice' => __('final_notice'),
                                        'legal_action' => __('legal_action')
                                    ];
                                @endphp
                                <span class="badge bg-{{ $statusColors[$defaulter->status] ?? 'secondary' }} px-3 py-2">
                                    {{ $statusLabels[$defaulter->status] ?? ucfirst($defaulter->status) }}
                                </span>
                            </td>
                            <td data-label="{{ __('assigned_to') }}">
                                @if($defaulter->assignedTo)
                                    {{ $defaulter->assignedTo->name }}
                                @else
                                    <span class="text-muted">{{ __('unassigned') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('last_follow_up') }}">
                                @if($defaulter->last_follow_up)
                                    {{ $defaulter->last_follow_up->translatedFormat('d M Y') }}
                                    @if($defaulter->next_follow_up)
                                        <br>
                                        <small>{{ __('next') }}: {{ $defaulter->next_follow_up->translatedFormat('d M Y') }}</small>
                                    @endif
                                @else
                                    <span class="text-muted">{{ __('not_followed_up') }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __('actions') }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <button type="button" class="btn btn-outline-primary" title="{{ __('follow_up') }}"
                                            onclick="openFollowUpModal({{ $defaulter->id }})" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-phone-alt"></i>
                                    </button>

                                    <button type="button" class="btn btn-outline-info" title="{{ __('assign') }}"
                                            onclick="openAssignModal({{ $defaulter->id }})" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-user-tie"></i>
                                    </button>

                                    <a href="{{ route('admin.loans.show', $defaulter->loanApplication) }}"
                                       class="btn btn-outline-secondary" title="{{ __('view_loan') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="10" class="text-center py-4">{{ __('no_defaulters_found') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $defaulters->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

<!-- Follow Up Modal -->
<div class="modal fade" id="followUpModal" tabindex="-1" role="dialog" aria-labelledby="followUpModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="followUpForm" method="POST">
                @csrf
                <div class="modal-header bg-primary text-white">
                    <h5 class="modal-title" id="followUpModalLabel">
                        <i class="fas fa-phone-alt"></i> {{ __('record_follow_up') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="follow_up_notes" class="form-label">{{ __('follow_up_notes') }}</label>
                        <textarea class="form-control" id="follow_up_notes" name="follow_up_notes"
                                  rows="4" required placeholder="{{ __('follow_up_notes_placeholder') }}" style="min-height: 44px;"></textarea>
                    </div>

                    <div class="form-group mb-3">
                        <label for="next_follow_up" class="form-label">{{ __('next_follow_up_date') }}</label>
                        <input type="date" class="form-control" id="next_follow_up" name="next_follow_up"
                               min="{{ now()->format('Y-m-d') }}" style="min-height: 44px;">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px;">{{ __('save_follow_up') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Treasurer Modal -->
<div class="modal fade" id="assignDefaulterModal" tabindex="-1" role="dialog" aria-labelledby="assignDefaulterModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="assignDefaulterForm" method="POST">
                @csrf
                <div class="modal-header bg-info text-white">
                    <h5 class="modal-title" id="assignDefaulterModalLabel">
                        <i class="fas fa-user-tie"></i> {{ __('assign_defaulter_follow_up') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="assigned_to" class="form-label">{{ __('select_treasurer') }}</label>
                        <select class="form-select" id="assigned_to" name="assigned_to" required style="min-height: 44px;">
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
    function openFollowUpModal(defaulterId) {
        const form = document.getElementById('followUpForm');
        form.action = `/admin/loans/defaulters/${defaulterId}/follow-up`;
        const modal = new bootstrap.Modal(document.getElementById('followUpModal'));
        modal.show();
    }

    function openAssignModal(defaulterId) {
        const form = document.getElementById('assignDefaulterForm');
        form.action = `/admin/loans/defaulters/${defaulterId}/assign`;
        const modal = new bootstrap.Modal(document.getElementById('assignDefaulterModal'));
        modal.show();
    }

    function exportDefaulterList() {
        const params = new URLSearchParams(window.location.search);
        window.location.href = '{{ route("admin.loans.export-report") }}?type=defaulters&' + params.toString();
    }

    // Auto-submit form when filters change
    document.getElementById('status')?.addEventListener('change', function() {
        this.form.submit();
    });
    document.getElementById('assigned_to')?.addEventListener('change', function() {
        this.form.submit();
    });
</script>
@endpush

@push('styles')
<style>
    .border-left-primary { border-left: 0.25rem solid #4e73df !important; }
    .border-left-success { border-left: 0.25rem solid #1cc88a !important; }
    .border-left-info { border-left: 0.25rem solid #36b9cc !important; }
    .border-left-warning { border-left: 0.25rem solid #f6c23e !important; }
    .border-left-danger { border-left: 0.25rem solid #e74a3b !important; }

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