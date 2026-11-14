@extends('layouts.app')

@section('title', __('members_management'))

@section('styles')
<style>
    .member-avatar {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 600;
        font-size: 0.875rem;
        color: #fff;
        flex-shrink: 0;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
    }

    .member-name {
        font-weight: 600;
        color: #1e293b;
        font-size: 0.9375rem;
        line-height: 1.3;
    }

    .member-meta {
        font-size: 0.75rem;
        color: #94a3b8;
        line-height: 1.4;
    }

    .member-meta span {
        display: inline-block;
        margin-right: 12px;
    }

    .zone-badge-pill {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        background: #f1f5f9;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 500;
        color: #475569;
    }

    .zone-badge-pill i {
        color: #198754;
        font-size: 0.7rem;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: capitalize;
    }

    .status-badge.active { background: #dcfce7; color: #166534; }
    .status-badge.inactive { background: #f1f5f9; color: #475569; }
    .status-badge.pending { background: #fef3c7; color: #9a3412; }
    .status-badge.suspended { background: #fee2e2; color: #991b1b; }

    .loan-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
    }

    .loan-badge.has-loan { background: #dcfce7; color: #166534; }
    .loan-badge.no-loan { background: #f1f5f9; color: #64748b; }
    .loan-badge.overdue { background: #fee2e2; color: #991b1b; animation: pulse-alert 1.5s infinite; }

    @keyframes pulse-alert {
        0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
        50% { box-shadow: 0 0 0 6px rgba(220, 38, 38, 0); }
        100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }

    .amount-cell {
        font-weight: 600;
        color: #1e293b;
    }

    .amount-cell.overdue {
        color: #dc2626;
    }

    /* Progress bar styles */
    .progress-sm {
        border-radius: 4px;
        background-color: #e2e8f0;
        overflow: hidden;
    }

    .progress-sm .progress-bar {
        border-radius: 4px;
        transition: width 0.6s ease;
    }

    .progress-bar-success {
        background-color: #198754 !important;
    }

    .progress-bar-danger {
        background-color: #dc2626 !important;
    }

    .table-responsive-custom {
        overflow-x: auto;
    }

    .search-highlight {
        background: #fef08a;
        padding: 0 2px;
        border-radius: 2px;
    }

    .filter-form .form-select,
    .filter-form .form-control {
        font-size: 0.875rem;
    }

    .btn-create-member {
        background: #198754;
        border: none;
        box-shadow: 0 2px 4px rgba(25, 135, 84, 0.2);
        transition: all 0.2s ease;
    }

    .btn-create-member:hover {
        background: #157347;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(25, 135, 84, 0.3);
    }

    .empty-state-icon {
        width: 80px;
        height: 80px;
        border-radius: 50%;
        background: #f1f5f9;
        display: flex;
        align-items: center;
        justify-content: center;
        margin: 0 auto 20px;
        color: #94a3b8;
        font-size: 1.75rem;
    }

    .card-header-custom {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    @media (max-width: 767px) {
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
</style>
@endsection

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <h5 class="m-0 font-weight-bold text-primary d-flex align-items-center gap-2">
                            <i class="fas fa-users"></i> {{ __('members_management') }}
                        </h5>
                    </div>
                    <a href="{{ route('collector.members.create') }}" class="btn btn-create-member text-white d-flex align-items-center gap-2">
                        <i class="fas fa-plus"></i> {{ __('new_member') }}
                    </a>
                </div>

                <div class="card-body p-4">
                    <!-- Filters -->
                    <form method="GET" action="{{ route('collector.members.index') }}" class="filter-form row g-3 mb-4" id="memberFiltersForm">
                        <div class="col-12 col-md-4">
                            <label for="search" class="form-label visually-hidden">{{ __('search_members') }}</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0"><i class="fas fa-search text-muted"></i></span>
                                <input type="text"
                                       name="search"
                                       id="search"
                                       class="form-control border-start-0"
                                       placeholder="{{ __('search_members') }}"
                                       value="{{ $search }}">
                            </div>
                        </div>

                        <div class="col-6 col-md-2">
                            <label for="zone_filter" class="form-label visually-hidden">{{ __('filter_by_zone') }}</label>
                            <select name="zone_id" id="zone_filter" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('all_zones') }}</option>
                                @foreach($zones as $zone)
                                    <option value="{{ $zone->id }}" {{ $selectedZoneId == $zone->id ? 'selected' : '' }}>
                                        {{ $zone->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-6 col-md-2">
                            <label for="status_filter" class="form-label visually-hidden">{{ __('filter_by_status') }}</label>
                            <select name="status" id="status_filter" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('all_statuses') }}</option>
                                <option value="active" {{ $statusFilter === 'active' ? 'selected' : '' }}>{{ __('active') }}</option>
                                <option value="inactive" {{ $statusFilter === 'inactive' ? 'selected' : '' }}>{{ __('inactive') }}</option>
                                <option value="pending" {{ $statusFilter === 'pending' ? 'selected' : '' }}>{{ __('pending') }}</option>
                                <option value="suspended" {{ $statusFilter === 'suspended' ? 'selected' : '' }}>{{ __('suspended') }}</option>
                            </select>
                        </div>

                        <div class="col-6 col-md-2">
                            <label for="loan_filter" class="form-label visually-hidden">{{ __('filter_by_loan') }}</label>
                            <select name="has_loan" id="loan_filter" class="form-select" onchange="this.form.submit()">
                                <option value="">{{ __('all_members') }}</option>
                                <option value="yes" {{ $loanFilter === 'yes' ? 'selected' : '' }}>{{ __('with_loans') }}</option>
                                <option value="no" {{ $loanFilter === 'no' ? 'selected' : '' }}>{{ __('without_loans') }}</option>
                            </select>
                        </div>

                        <div class="col-12 col-md-2 d-flex gap-2">
                            <button type="submit" class="btn btn-outline-primary flex-grow-1" style="min-height: 44px;">
                                <i class="fas fa-filter me-1"></i> {{ __('filter') }}
                            </button>
                            @if($search || $selectedZoneId || $statusFilter || $loanFilter)
                                <a href="{{ route('collector.members.index') }}" class="btn btn-outline-secondary" style="min-height: 44px; min-width: 44px;">
                                    <i class="fas fa-times"></i>
                                </a>
                            @endif
                        </div>
                    </form>

                    <!-- Members Table -->
                    @if($members->isNotEmpty())
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-hover" id="membersTable">
                            <thead>
                                <tr>
                                    <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                                    <th data-label="{{ __('zone') }}">{{ __('zone') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    <th data-label="{{ __('loans') }}">{{ __('loans') }}</th>
                                    <th data-label="{{ __('repayment_progress') }}">{{ __('repayment_progress') }}</th>
                                    <th data-label="{{ __('loan_balance') }}" class="text-end">{{ __('loan_balance') }} ({{ $collector->sacco->primary_currency ?? 'CDF' }})</th>
                                    <th data-label="{{ __('next_due') }}">{{ __('next_due') }}</th>
                                    <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($members as $member)
                                    @php
                                        $initials = collect(explode(' ', $member->name))
                                            ->map(fn($w) => mb_substr($w, 0, 1))
                                            ->take(2)
                                            ->implode('');
                                        $nameHash = crc32($member->name);
                                        $hue = $nameHash % 360;
                                        $avatarBg = "hsl($hue, 65%, 45%)";

                                        $statusClass = 'status-badge ' . $member->status;

                                        // Determine loan badge class and text (in French)
                                        $loanBadgeClass = $member->active_loans_count > 0
                                            ? ($member->has_overdue ? 'loan-badge overdue' : 'loan-badge has-loan')
                                            : 'loan-badge no-loan';

                                        if ($member->active_loans_count > 0) {
                                            if ($member->has_overdue) {
                                                $loanBadgeText = $member->active_loans_count === 1
                                                    ? __('1_pret_en_retard')
                                                    : __(':count prêts en retard', ['count' => $member->active_loans_count]);
                                            } else {
                                                $loanBadgeText = $member->active_loans_count === 1
                                                    ? __('1_pret_actif')
                                                    : __(':count prêts actifs', ['count' => $member->active_loans_count]);
                                            }
                                        } else {
                                            $loanBadgeText = __('no_loan');
                                        }

                                        // Determine progress bar color based on percentage
                                        $progress = $member->repayment_progress ?? 0;
                                        $progressBarColor = $progress >= 70 ? 'bg-success' : ($member->has_overdue ? 'bg-danger' : 'bg-primary');
                                        $progressBarVariant = $progress >= 70 ? 'progress-bar-success' : ($member->has_overdue ? 'progress-bar-danger' : '');

                                        $amountClass = 'amount-cell' . ($member->has_overdue ? ' overdue' : '');
                                    @endphp
                                    <tr class="member-row"
                                        data-member-name="{{ strtolower($member->name) }}"
                                        data-member-number="{{ strtolower($member->membership_number ?? '') }}"
                                        data-member-phone="{{ $member->phone_number }}"
                                        data-member-email="{{ strtolower($member->email ?? '') }}"
                                        data-zone="{{ strtolower($member->zone->name ?? '') }}">
                                        <td class="member-cell" data-label="{{ __('member') }}">
                                            <div class="d-flex align-items-center">
                                                <div class="member-avatar me-3" style="background: {{ $avatarBg }};">
                                                    {{ $initials }}
                                                </div>
                                                <div class="member-info">
                                                    <span class="member-name">{{ $member->name }}</span>
                                                    <div class="member-meta">
                                                        <span><i class="fas fa-id-card me-1"></i> {{ $member->membership_number }}</span>
                                                        <span><i class="fas fa-phone me-1"></i> {{ $member->phone_number }}</span>
                                                        @if($member->email)
                                                            <span><i class="fas fa-envelope me-1"></i> {{ $member->email }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="{{ __('zone') }}">
                                            @if($member->zone)
                                                <span class="zone-badge-pill">
                                                    <i class="fas fa-map-marker-alt"></i> {{ $member->zone->name }}
                                                </span>
                                            @else
                                                <span class="zone-badge-pill" style="background: #fee2e2; color: #991b1b;">
                                                    <i class="fas fa-map-marker-alt"></i> {{ __('no_zone') }}
                                                </span>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('status') }}">
                                            <span class="{{ $statusClass }}">{{ __($member->status) }}</span>
                                        </td>
                                        <td data-label="{{ __('loans') }}">
                                            <div class="d-flex flex-column gap-2">
                                                <span class="{{ $loanBadgeClass }}">{{ $loanBadgeText }}</span>
                                                @if($member->active_loans_count > 0)
                                                    <div class="progress progress-sm" style="height: 8px; min-width: 120px;" title="{{ $progress }}% {{ __('repayment_progress') }}">
                                                        <div class="progress-bar {{ $progressBarColor }} {{ $progressBarVariant }}"
                                                             role="progressbar"
                                                             style="width: {{ $progress }}%"
                                                             aria-valuenow="{{ $progress }}"
                                                             aria-valuemin="0"
                                                             aria-valuemax="100">
                                                        </div>
                                                    </div>
                                                    <small class="text-muted text-center d-block">
                                                        {{ $progress }}% {{ __('repaid') }}
                                                    </small>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-end {{ $amountClass }}" data-label="{{ __('loan_balance') }}">
                                            @if($member->total_loan_balance > 0)
                                                <div class="fw-bold">{{ number_format($member->total_loan_balance, 2) }}</div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('next_due') }}">
                                            @if($member->next_due_date)
                                                <div class="d-flex flex-column">
                                                    <span class="{{ $member->has_overdue ? 'text-danger fw-bold' : 'fw-medium' }}">
                                                        {{ \Carbon\Carbon::parse($member->next_due_date)->format('d/m/Y') }}
                                                    </span>
                                                    <small class="text-muted">
                                                        @if($member->has_overdue)
                                                            <i class="fas fa-exclamation-triangle me-1"></i> {{ __('overdue') }}
                                                        @else
                                                            {{ __('next_payment') }}
                                                        @endif
                                                    </small>
                                                </div>
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('actions') }}">
                                            <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                                <a href="{{ route('collector.members.show', $member) }}"
                                                   class="btn btn-outline-primary"
                                                   title="{{ __('view_details') }}"
                                                   data-bs-toggle="tooltip"
                                                   style="min-height: 44px; min-width: 44px;">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="{{ route('collector.payments.collect') }}?search={{ $member->membership_number }}"
                                                   class="btn btn-outline-success"
                                                   title="{{ __('collect_payment') }}"
                                                   data-bs-toggle="tooltip"
                                                   style="min-height: 44px; min-width: 44px;">
                                                    <i class="fas fa-hand-holding-usd"></i>
                                                </a>
                                                <a href="{{ route('collector.savings.create') }}?member={{ $member->id }}"
                                                   class="btn btn-outline-info"
                                                   title="{{ __('make_deposit_withdrawal') }}"
                                                   data-bs-toggle="tooltip"
                                                   style="min-height: 44px; min-width: 44px;">
                                                    <i class="fas fa-piggy-bank"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="mt-4 d-flex justify-content-center">
                        {{ $members->links() }}
                    </div>
                    @else
                    <div class="text-center py-5">
                        <div class="empty-state-icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <h5 class="text-gray-800 mb-2">{{ __('no_members_found') }}</h5>
                        <p class="text-muted mb-4">{{ __('no_members_in_zones') }}</p>
                        <a href="{{ route('collector.members.create') }}" class="btn btn-success">
                            <i class="fas fa-plus me-2"></i> {{ __('create_first_member') }}
                        </a>
                    </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
$(document).ready(function() {
    // Initialize tooltips
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    var tooltipList = tooltipTriggerList.map(function (tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });

    // Client-side search highlight (real-time feedback)
    $('#search').on('input', function() {
        const searchTerm = $(this).val().toLowerCase().trim();
        const rows = $('#membersTable tbody tr');

        rows.each(function() {
            const $row = $(this);
            const memberName = $row.data('member-name') || '';
            const memberNumber = $row.data('member-number') || '';
            const memberPhone = $row.data('member-phone') || '';
            const memberEmail = $row.data('member-email') || '';
            const zone = $row.data('zone') || '';

            const matches = !searchTerm ||
                memberName.includes(searchTerm) ||
                memberNumber.includes(searchTerm) ||
                memberPhone.includes(searchTerm) ||
                memberEmail.includes(searchTerm) ||
                zone.includes(searchTerm);

            if (matches) {
                $row.show();
            } else {
                $row.hide();
            }
        });
    });

    // Highlight search terms in table cells
    function highlightSearchTerms() {
        const searchTerm = $('#search').val().trim();
        if (!searchTerm) return;

        const regex = new RegExp('(' + searchTerm.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + ')', 'gi');
        $('#membersTable tbody tr:visible td').each(function() {
            const $cell = $(this);
            // Skip action buttons
            if ($cell.find('.btn-group').length) return;

            const text = $cell.text();
            if (regex.test(text)) {
                $cell.html(text.replace(regex, '<mark class="search-highlight">$1</mark>'));
            }
        });
    }

    // Call highlight on load if search has value
    if ($('#search').val()) {
        highlightSearchTerms();
    }
});
</script>
@endpush