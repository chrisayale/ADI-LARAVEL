@extends('layouts.app')

@section('title', __('collect_payment'))

@section('styles')
<style>
    /* QR Scanner Modal Styles */
    #qr-reader {
        width: 100%;
        max-width: 400px;
        margin: 0 auto;
    }
    #qr-reader video {
        width: 100% !important;
        border-radius: 8px;
    }
    .qr-scanner-overlay {
        position: relative;
    }
    .qr-scanner-overlay::before {
        content: '';
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        border: 3px solid rgba(78, 115, 223, 0.8);
        border-radius: 8px;
        box-shadow: 0 0 0 9999px rgba(0,0,0,0.5);
        pointer-events: none;
        z-index: 10;
    }

    /* Progress bar styles */
    .progress-sm {
        border-radius: 4px;
        background-color: #e2e8f0;
        overflow: hidden;
        height: 8px;
    }

    .progress-sm .progress-bar {
        border-radius: 4px;
        transition: width 0.6s ease;
    }

    /* Status badges */
    .status-badge-dynamic {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
        text-transform: capitalize;
    }

    .status-badge-dynamic.paid { background: #dcfce7; color: #166534; }
    .status-badge-dynamic.partial { background: #fef3c7; color: #9a3412; }
    .status-badge-dynamic.overdue { background: #fee2e2; color: #991b1b; animation: pulse-alert 1.5s infinite; }
    .status-badge-dynamic.pending { background: #f1f5f9; color: #475569; }

    @keyframes pulse-alert {
        0% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0.4); }
        50% { box-shadow: 0 0 0 6px rgba(220, 38, 38, 0); }
        100% { box-shadow: 0 0 0 0 rgba(220, 38, 38, 0); }
    }

    /* Summary cards enhancement */
    .summary-card {
        border-radius: 12px;
        box-shadow: 0 2px 8px rgba(0,0,0,0.08);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .summary-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 16px rgba(0,0,0,0.12);
    }
    .summary-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
    }

    /* Overdue days badge */
    .overdue-days-badge {
        display: inline-flex;
        align-items: center;
        gap: 4px;
        padding: 3px 8px;
        border-radius: 16px;
        font-size: 0.7rem;
        font-weight: 600;
    }
    .overdue-days-badge.high { background: #fee2e2; color: #991b1b; }
    .overdue-days-badge.medium { background: #fef3c7; color: #9a3412; }
    .overdue-days-badge.low { background: #fef3c7; color: #9a3412; }
    .overdue-days-badge.none { background: #dcfce7; color: #166534; }

    /* Table enhancements */
    .table-installments th, .table-installments td {
        vertical-align: middle;
    }
    .amount-cell {
        font-weight: 600;
        color: #1e293b;
        white-space: nowrap;
    }
    .amount-cell.overdue { color: #dc2626; }
    .amount-cell.paid { color: #166534; }
    .amount-cell.penalty { color: #dc2626; }

    .progress-cell { min-width: 120px; }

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

    /* Better spacing for stats cards on mobile */
    @media (max-width: 767.98px) {
        .row.g-3 > [class*="col-"] {
            padding-left: 8px;
            padding-right: 8px;
        }
        .card-body {
            padding: 1rem;
        }
    }

    /* Select2 custom styles for mobile */
    .select2-container--default .select2-selection--single {
        height: 44px;
        border: 1px solid #d1d3e2;
        border-radius: 0.35rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px;
    }
</style>
@endsection

@section('content')
<div class="container-fluid">
    <div class="row">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header py-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <h5 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-money-bill-wave"></i> {{ __('collect_payment') }}
                        </h5>
                        <div>
                            <a href="{{ route('collector.transactions.index') }}" class="btn btn-sm btn-outline-secondary me-2">
                                <i class="fas fa-history me-1"></i> {{ __('view_transactions') }}
                            </a>
                            <a href="{{ route('collector.savings.create') }}" class="btn btn-sm btn-outline-success">
                                <i class="fas fa-piggy-bank me-1"></i> {{ __('make_deposit_withdrawal') }}
                            </a>
                        </div>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Summary Cards -->
                    <div class="row mb-4 g-3">
                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card border-left-primary shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                                {{ __('today_collections') }}
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                {{ number_format($todayCollections, 2) }} {{ $sacco->primary_currency ?? 'CDF' }}
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-calendar-day fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card border-left-success shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                                {{ __('monthly_collections') }}
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                {{ number_format($monthlyCollections, 2) }} {{ $sacco->primary_currency ?? 'CDF' }}
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-calendar-alt fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card border-left-warning shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                                {{ __('pending_repayments') }}
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                {{ $pendingRepayments->count() }}
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="col-12 col-md-6 col-xl-3">
                            <div class="card border-left-info shadow h-100 py-2">
                                <div class="card-body">
                                    <div class="row no-gutters align-items-center">
                                        <div class="col mr-2">
                                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                                {{ __('total_overdue_amount') }}
                                            </div>
                                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                                {{ isset($globalSummary) ? number_format($globalSummary['total_balance'] ?? 0, 2) : '0.00' }} {{ $sacco->primary_currency ?? 'CDF' }}
                                            </div>
                                        </div>
                                        <div class="col-auto">
                                            <i class="fas fa-exclamation-triangle fa-2x text-gray-300"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Global Summary Cards (when member selected) -->
                    @if(isset($member) && isset($globalSummary) && $globalSummary['installments_count'] > 0)
                    <div class="row mb-4">
                        <div class="col-12">
                            <div class="card shadow-sm border-0 mb-3">
                                <div class="card-header bg-light border-bottom">
                                    <h6 class="m-0 font-weight-bold text-primary">
                                        <i class="fas fa-chart-bar me-2"></i> {{ __('collection_summary') }}
                                    </h6>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-6 col-md-4 col-xl-2 mb-3">
                                            <div class="summary-card bg-light p-3 text-center rounded">
                                                <div class="summary-icon bg-primary bg-opacity-10 text-primary mx-auto mb-2">
                                                    <i class="fas fa-list-ol"></i>
                                                </div>
                                                <div class="h4 mb-0 font-weight-bold text-gray-800">{{ $globalSummary['installments_count'] }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('total_installments') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl-2 mb-3">
                                            <div class="summary-card bg-light p-3 text-center rounded">
                                                <div class="summary-icon bg-success bg-opacity-10 text-success mx-auto mb-2">
                                                    <i class="fas fa-check-circle"></i>
                                                </div>
                                                <div class="h4 mb-0 font-weight-bold text-success">{{ $globalSummary['paid_count'] }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('paid') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl-2 mb-3">
                                            <div class="summary-card bg-light p-3 text-center rounded">
                                                <div class="summary-icon bg-warning bg-opacity-10 text-warning mx-auto mb-2">
                                                    <i class="fas fa-half"></i>
                                                </div>
                                                <div class="h4 mb-0 font-weight-bold text-warning">{{ $globalSummary['partial_count'] }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('partial') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl-2 mb-3">
                                            <div class="summary-card bg-light p-3 text-center rounded">
                                                <div class="summary-icon bg-danger bg-opacity-10 text-danger mx-auto mb-2">
                                                    <i class="fas fa-exclamation-triangle"></i>
                                                </div>
                                                <div class="h4 mb-0 font-weight-bold text-danger">{{ $globalSummary['overdue_count'] }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('overdue') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl-2 mb-3">
                                            <div class="summary-card bg-light p-3 text-center rounded">
                                                <div class="summary-icon bg-danger bg-opacity-10 text-danger mx-auto mb-2">
                                                    <i class="fas fa-clock"></i>
                                                </div>
                                                <div class="h4 mb-0 font-weight-bold text-danger">{{ $globalSummary['total_overdue_days'] }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('total_overdue_days') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-4 col-xl-2 mb-3">
                                            <div class="summary-card bg-light p-3 text-center rounded">
                                                <div class="summary-icon bg-secondary bg-opacity-10 text-secondary mx-auto mb-2">
                                                    <i class="fas fa-calendar-alt"></i>
                                                </div>
                                                <div class="h4 mb-0 font-weight-bold text-secondary">{{ $globalSummary['avg_overdue_days'] }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('avg_overdue_days') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="row g-3 mt-2">
                                        <div class="col-6 col-md-3 mb-2">
                                            <div class="summary-card bg-light p-3 text-center rounded border-start border-3 border-danger">
                                                <div class="h5 mb-0 font-weight-bold text-danger">{{ number_format($globalSummary['total_penalties'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('total_penalties') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 mb-2">
                                            <div class="summary-card bg-light p-3 text-center rounded border-start border-3 border-success">
                                                <div class="h5 mb-0 font-weight-bold text-success">{{ number_format($globalSummary['total_paid'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('total_paid') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 mb-2">
                                            <div class="summary-card bg-light p-3 text-center rounded border-start border-3 border-primary">
                                                <div class="h5 mb-0 font-weight-bold text-primary">{{ number_format($globalSummary['total_due'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('total_due') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3 mb-2">
                                            <div class="summary-card bg-light p-3 text-center rounded border-start border-3 border-warning">
                                                <div class="h5 mb-0 font-weight-bold text-warning">{{ number_format($globalSummary['total_balance'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}</div>
                                                <div class="text-xs text-muted text-uppercase">{{ __('total_outstanding') }}</div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Member Search -->
                    <div class="row mb-4">
                        <div class="col-12">
                            <form method="GET" action="{{ route('collector.payments.collect') }}" class="mb-4" id="memberSearchForm">
                                <div class="d-flex flex-column gap-2">
                                    <input type="text"
                                           name="search"
                                           id="search-input"
                                           class="form-control form-control-lg w-100"
                                           placeholder="{{ __('search_payment_member_placeholder') }}"
                                           value="{{ $search }}"
                                           autofocus
                                           style="min-height: 44px;">
                                    <div class="d-flex flex-column flex-md-row gap-2 w-100">
                                        <button type="button" class="btn btn-outline-primary d-flex align-items-center justify-content-center px-4 w-100" id="btn-qr-scanner"
                                                title="{{ __('scan_member_qr_code') }}" data-toggle="tooltip"
                                                style="min-width: 56px; min-height: 44px;">
                                            <i class="fas fa-qrcode fa-lg"></i>
                                        </button>
                                        <button class="btn btn-success d-flex align-items-center justify-content-center px-4 w-100 flex-grow-1" type="submit"
                                                style="min-height: 44px;">
                                            <i class="fas fa-search mr-2"></i> {{ __('find_member') }}
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                    </div>

                    <!-- Member Portfolio Table (when no member searched) -->
                    @if(!isset($member) && isset($membersWithLoans) && $membersWithLoans->isNotEmpty())
                    <div class="card shadow-sm mb-4">
                        <div class="card-header bg-light border-bottom d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary">
                                <i class="fas fa-briefcase me-2"></i> {{ __('member_portfolio') }}
                            </h6>
                            <span class="badge bg-primary bg-opacity-10 text-primary px-3 py-2">
                                {{ $membersWithLoans->count() }} {{ __('members_with_active_loans') }}
                            </span>
                        </div>
                        <div class="card-body p-0">
                            <div class="table-responsive table-responsive-custom">
                                <table class="table table-hover mb-0" id="memberPortfolioTable">
                                    <thead class="table-light">
                                        <tr>
                                            <th width="50" data-label="#">#</th>
                                            <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                                            <th data-label="{{ __('zone') }}">{{ __('zone') }}</th>
                                            <th class="text-end" data-label="{{ __('amount_due') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('amount_due') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                            <th class="text-end" data-label="{{ __('amount_already_paid') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('amount_already_paid') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                            <th class="text-end" data-label="{{ __('left_to_pay') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('left_to_pay') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                            <th class="text-end" data-label="{{ __('penalties_to_pay') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('penalties_to_pay') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                            <th class="text-end" data-label="{{ __('total_to_collect') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('total_to_collect') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                            <th class="text-center" style="min-width: 150px;" data-label="{{ __('repayment_progress') }}">{{ __('repayment_progress') }}</th>
                                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                            <th width="120" data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($membersWithLoans as $index => $portfolioMember)
                                            @php
                                                // Calculate member portfolio data
                                                $initials = collect(explode(' ', $portfolioMember->name))
                                                    ->map(fn($w) => mb_substr($w, 0, 1))
                                                    ->take(2)
                                                    ->implode('');
                                                $nameHash = crc32($portfolioMember->name);
                                                $hue = $nameHash % 360;
                                                $avatarBg = "hsl($hue, 65%, 45%)";

                                                // Aggregate loan data
                                                $totalAmountDue = 0;
                                                $summaries = $portfolioMember->activeLoans->pluck('summary');
                                                $totalInstallments = 0;
                                                $paidInstallments = 0;
                                                $hasOverdue = false;
                                                $maxOverdueDays = 0;

                                                foreach ($portfolioMember->activeLoans as $loanData) {
                                                    $loan = $loanData['loan'];
                                                    foreach ($loan->repayments as $repayment) {
                                                        $effectiveDue = $repayment->effective_amount_due ?? $repayment->amount_due;
                                                        $currentPenalty = $repayment->charged_penalty;
                                                        $totalDue = $effectiveDue + $currentPenalty;
                                                        $totalPaid = $repayment->total_paid ?? $repayment->amount_paid;
                                                        $balance = max(0, $totalDue - $totalPaid);

                                                        $totalAmountDue += $effectiveDue;
                                                        $totalInstallments++;

                                                        if ($repayment->status === 'paid') {
                                                            $paidInstallments++;
                                                        }

                                                        if ($repayment->due_date < today() && $repayment->status != 'paid') {
                                                            $hasOverdue = true;
                                                            $daysOverdue = (int) \Carbon\Carbon::parse($repayment->due_date)->diffInDays(now());
                                                            if ($daysOverdue > $maxOverdueDays) {
                                                                $maxOverdueDays = (int) $daysOverdue;
                                                            }
                                                        }
                                                    }
                                                }

                                                $progressPercentage = $totalInstallments > 0 ? round(($paidInstallments / $totalInstallments) * 100) : 0;

                                                // Progress bar color
                                                if ($progressPercentage >= 100) {
                                                    $progressClass = 'bg-success';
                                                } elseif ($hasOverdue) {
                                                    $progressClass = 'bg-danger';
                                                } elseif ($progressPercentage > 0) {
                                                    $progressClass = 'bg-warning';
                                                } else {
                                                    $progressClass = 'bg-primary';
                                                }

                                                // Overdue days badge class
                                                if ($maxOverdueDays > 30) {
                                                    $overdueBadgeClass = 'high';
                                                } elseif ($maxOverdueDays > 15) {
                                                    $overdueBadgeClass = 'medium';
                                                } elseif ($maxOverdueDays > 0) {
                                                    $overdueBadgeClass = 'low';
                                                } else {
                                                    $overdueBadgeClass = 'none';
                                                }

                                                // Status badge
                                                if ($progressPercentage >= 100) {
                                                    $statusClass = 'status-badge-dynamic paid';
                                                    $statusLabel = __('paid');
                                                    $statusIcon = 'fas fa-check-circle';
                                                } elseif ($hasOverdue) {
                                                    $statusClass = 'status-badge-dynamic overdue';
                                                    $statusLabel = __('overdue');
                                                    $statusIcon = 'fas fa-exclamation-triangle';
                                                } elseif ($progressPercentage > 0) {
                                                    $statusClass = 'status-badge-dynamic partial';
                                                    $statusLabel = __('partial');
                                                    $statusIcon = 'fas fa-half';
                                                } else {
                                                    $statusClass = 'status-badge-dynamic pending';
                                                    $statusLabel = __('pending');
                                                    $statusIcon = 'fas fa-clock';
                                                }
                                            @endphp
                                            <tr>
                                                <td class="text-muted" data-label="#">{{ $index + 1 }}</td>
                                                <td class="member-cell" data-label="{{ __('member') }}">
                                                    <div class="d-flex align-items-center">
                                                        <div class="member-avatar me-3" style="background: {{ $avatarBg }};">
                                                            {{ $initials }}
                                                        </div>
                                                        <div class="member-info">
                                                            <span class="member-name">{{ $portfolioMember->name }}</span>
                                                            <div class="member-meta">
                                                                <span><i class="fas fa-id-card me-1"></i> {{ $portfolioMember->membership_number }}</span>
                                                                <span><i class="fas fa-phone me-1"></i> {{ $portfolioMember->phone_number }}</span>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </td>
                                                <td data-label="{{ __('zone') }}">
                                                    @if($portfolioMember->zone)
                                                        <span class="zone-badge-pill">
                                                            <i class="fas fa-map-marker-alt"></i> {{ $portfolioMember->zone->name }}
                                                        </span>
                                                    @else
                                                        <span class="zone-badge-pill" style="background: #fee2e2; color: #991b1b;">
                                                            <i class="fas fa-map-marker-alt"></i> {{ __('no_zone') }}
                                                        </span>
                                                    @endif
                                                </td>
                                                <td class="text-end amount-cell font-weight-bold" data-label="{{ __('amount_due') }}">{{ number_format($totalAmountDue, 2) }}</td>
                                                <td class="text-end amount-cell font-weight-bold text-success" data-label="{{ __('amount_already_paid') }}">{{ number_format($summaries->sum('paid'), 2) }}</td>
                                                <td class="text-end amount-cell font-weight-bold " data-label="{{ __('left_to_pay') }}">{{ number_format($summaries->sum('remaining'), 2) }}</td>
                                                <td class="text-end amount-cell font-weight-bold penalty" data-label="{{ __('penalties_to_pay') }}">{{ number_format($summaries->sum('penalties'), 2) }}</td>
                                                <td class="text-end amount-cell font-weight-bold {{ $summaries->sum('total') > 0 ? 'text-danger' : 'text-success' }}" data-label="{{ __('total_to_collect') }}">{{ number_format($summaries->sum('total'), 2) }}</td>
                                                <td class="text-center" data-label="{{ __('repayment_progress') }}">
                                                    <div class="d-flex flex-column align-items-center">
                                                        <div class="progress progress-sm w-100" style="height: 8px; min-width: 120px;" title="{{ $progressPercentage }}% {{ __('repaid') }}">
                                                            <div class="progress-bar {{ $progressClass }}"
                                                                 role="progressbar"
                                                                 style="width: {{ $progressPercentage }}%"
                                                                 aria-valuenow="{{ $progressPercentage }}"
                                                                 aria-valuemin="0"
                                                                 aria-valuemax="100">
                                                            </div>
                                                        </div>
                                                        <small class="text-muted text-center d-block mt-1">{{ $progressPercentage }}% {{ __('repaid') }}</small>
                                                    </div>
                                                </td>
                                                <td data-label="{{ __('status') }}">
                                                    <span class="{{ $statusClass }}">
                                                        <i class="{{ $statusIcon }}"></i> {{ $statusLabel }}
                                                    </span>
                                                    @if($hasOverdue)
                                                    <div class="mt-1">
                                                        <span class="overdue-days-badge {{ $overdueBadgeClass }}">
                                                            <i class="fas fa-clock"></i> {{ $maxOverdueDays }} {{ __('days_overdue') }}
                                                        </span>
                                                    </div>
                                                    @endif
                                                </td>
                                                <td class="text-center" data-label="{{ __('actions') }}">
                                                    <a href="{{ route('collector.payments.collect') }}?search={{ $portfolioMember->membership_number }}"
                                                       class="btn btn-sm btn-outline-success w-100 w-md-auto" title="{{ __('collect_from_member') }}" style="min-height: 44px;">
                                                        <i class="fas fa-hand-holding-usd me-1"></i> {{ __('collect') }}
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

                    @if(isset($member))
                        <!-- Member Info -->
                        <div class="alert alert-info">
                            <div class="row">
                                <div class="col-12 col-md-6">
                                    <h5><i class="fas fa-user"></i> {{ $member->name }}</h5>
                                    <p class="mb-1"><strong>{{ __('membership_number') }}:</strong> {{ $member->membership_number }}</p>
                                    <p class="mb-1"><strong>{{ __('phone') }}:</strong> {{ $member->phone_number }}</p>
                                    <p class="mb-1"><strong>{{ __('zone') }}:</strong> {{ $member->collection_zone ?? 'N/A' }}</p>
                                </div>
                                <div class="col-12 col-md-6 d-flex flex-column flex-md-row justify-content-md-end gap-2 mt-3 mt-md-0">
                                    <button type="button" class="btn btn-sm btn-outline-primary w-100 w-md-auto" onclick="refreshMemberSummary({{ $member->id }})" style="min-height: 44px;">
                                        <i class="fas fa-sync-alt"></i> {{ __('refresh') }}
                                    </button>
                                    <a href="{{ route('collector.payments.collect') }}" class="btn btn-sm btn-outline-secondary w-100 w-md-auto" style="min-height: 44px;">
                                        <i class="fas fa-times"></i> {{ __('clear_search') }}
                                    </a>
                                </div>
                            </div>
                        </div>

                        @if($loans->isEmpty())
                            <div class="alert alert-warning">
                                <i class="fas fa-exclamation-triangle"></i>
                                {{ __('no_active_loans_found_for_member') }}
                            </div>
                        @else
                            @php
                                $loanSummaries = $loans->mapWithKeys(fn ($loan) => [$loan->id => $loan->collectionSummary()]);
                                $clientSummary = collect(['paid', 'remaining', 'penalties', 'total'])
                                    ->mapWithKeys(fn ($key) => [$key => $loanSummaries->sum($key)])->all();
                            @endphp
                            <div class="mb-3">
                                @include('collector.partials.collection-summary', ['summary' => $clientSummary, 'currency' => $sacco->primary_currency ?? 'CDF'])
                            </div>

                            <!-- Active Loans with Repayments -->
                            @foreach($loans as $loan)
                                @php
                                    $loanSummary = $loanSummaries[$loan->id];
                                    $hasOverdue = $loan->repayments->where('due_date', '<', today())->where('status', '!=', 'paid')->count() > 0;
                                @endphp
                                <div class="card mb-3 border-{{ $hasOverdue ? 'danger' : 'success' }}">
                                    <div class="card-header bg-{{ $hasOverdue ? 'danger' : 'success' }} text-white">
                                        <div class="d-flex justify-content-between align-items-center">
                                            <h5 class="mb-0">
                                                <i class="fas fa-file-invoice"></i>
                                                {{ __('loan') }} #{{ $loan->application_number }}
                                            </h5>
                                            <div class="text-right">
                                                <div class="small">
                                                    {{ __('amount_already_paid') }}: {{ number_format($loanSummary['paid'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}
                                                    <br>{{ __('left_to_pay') }}: {{ number_format($loanSummary['remaining'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}
                                                    @if($loanSummary['penalties'] > 0)
                                                        <br>{{ __('penalties_to_pay') }}: {{ number_format($loanSummary['penalties'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}
                                                    @endif
                                                </div>
                                                <span class="badge bg-light text-dark">
                                                    {{ __('total_to_collect') }}: {{ number_format($loanSummary['total'], 2) }} {{ $sacco->primary_currency ?? 'CDF' }}
                                                </span>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-body">
                                        <div class="table-responsive table-responsive-custom">
                                            <table class="table table-sm table-installments">
                                            <thead>
                                                <tr>
                                                    <th width="50" data-label="{{ __('select') }}">
                                                        <input type="checkbox"
                                                               class="select-all"
                                                               data-loan="{{ $loan->id }}"
                                                               style="min-width: 20px; min-height: 20px;">
                                                    </th>
                                                    <th data-label="{{ __('installment') }}">{{ __('installment') }}</th>
                                                    <th data-label="{{ __('due_date') }}">{{ __('due_date') }}</th>
                                                    <th data-label="{{ __('overdue_days') }}">{{ __('overdue_days') }}</th>
                                                    <th data-label="{{ __('amount_due') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('amount_due') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                                    <th data-label="{{ __('amount_paid') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('amount_paid') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                                    <th data-label="{{ __('penalty') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('penalty') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                                    <th data-label="{{ __('total_due') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('total_due') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                                    <th data-label="{{ __('balance') }} ({{ $sacco->primary_currency ?? 'CDF' }})">{{ __('balance') }} ({{ $sacco->primary_currency ?? 'CDF' }})</th>
                                                    <th class="progress-cell" data-label="{{ __('progress') }}">{{ __('progress') }}</th>
                                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($loan->repayments->each(fn ($repayment) => $repayment->setRelation('loanApplication', $loan))->filter(fn ($repayment) => $repayment->collectable_amount > 0) as $repayment)
                                                    @php
                                                        // Use enriched data from controller if available, otherwise calculate
                                                        $effectiveDue = $repayment->effective_due ?? $repayment->effective_amount_due;
                                                        $currentPenalty = $repayment->current_penalty ?? $repayment->charged_penalty;
                                                        $totalDue = $repayment->total_due_with_penalty ?? ($effectiveDue + $currentPenalty);
                                                        $totalPaid = $repayment->total_paid_amount ?? $repayment->total_paid;
                                                        $balance = $repayment->balance_with_penalty ?? max(0, $totalDue - $totalPaid);
                                                        $isOverdue = $repayment->is_overdue_flag ?? ($repayment->due_date < today() && $repayment->status != 'paid');
                                                        $daysOverdue = $repayment->days_overdue ?? ($isOverdue ? (int) \Carbon\Carbon::parse($repayment->due_date)->diffInDays(now()) : 0);
                                                        $isPartial = $repayment->is_partial_flag ?? ($repayment->status === 'partial' || ($totalPaid > 0 && $totalPaid < $totalDue));
                                                        $progressPercentage = $repayment->progress_percentage ?? ($totalDue > 0 ? min(100, round(($totalPaid / $totalDue) * 100, 1)) : 0);

                                                        // Dynamic badge class
                                                        if ($repayment->status === 'paid') {
                                                            // Listed only because its penalty is not paid
                                                            $badgeClass = 'bg-danger';
                                                            $badgeLabel = __('penalties_to_pay');
                                                            $badgeIcon = 'fas fa-exclamation-triangle';
                                                        } elseif ($isPartial) {
                                                            $badgeClass = 'bg-warning text-dark';
                                                            $badgeLabel = __('partial');
                                                            $badgeIcon = 'fas fa-half';
                                                        } elseif ($isOverdue) {
                                                            $badgeClass = 'bg-danger';
                                                            $badgeLabel = __('overdue');
                                                            $badgeIcon = 'fas fa-exclamation-triangle';
                                                        } else {
                                                            $badgeClass = 'bg-secondary';
                                                            $badgeLabel = __('pending');
                                                            $badgeIcon = 'fas fa-clock';
                                                        }

                                                        // Progress bar color
                                                        if ($progressPercentage >= 100) {
                                                            $progressClass = 'bg-success';
                                                        } elseif ($isOverdue) {
                                                            $progressClass = 'bg-danger';
                                                        } elseif ($isPartial) {
                                                            $progressClass = 'bg-warning';
                                                        } else {
                                                            $progressClass = 'bg-primary';
                                                        }

                                                        // Overdue days badge class
                                                        if ($daysOverdue > 30) {
                                                            $overdueBadgeClass = 'high';
                                                        } elseif ($daysOverdue > 15) {
                                                            $overdueBadgeClass = 'medium';
                                                        } elseif ($daysOverdue > 0) {
                                                            $overdueBadgeClass = 'low';
                                                        } else {
                                                            $overdueBadgeClass = 'none';
                                                        }
                                                    @endphp
                                                    <tr class="{{ $isOverdue ? 'table-danger' : '' }}">
                                                        <td data-label="{{ __('select') }}">
                                                            @if($balance > 0)
                                                            <input type="checkbox"
                                                                   class="repayment-checkbox loan-{{ $loan->id }}"
                                                                   name="repayments[]"
                                                                   value="{{ $repayment->id }}"
                                                                   data-amount="{{ $balance }}"
                                                                   data-loan="{{ $loan->id }}"
                                                                   style="min-width: 20px; min-height: 20px;">
                                                            @endif
                                                        </td>
                                                        <td data-label="{{ __('installment') }}">{{ $repayment->installment_number }}</td>
                                                        <td data-label="{{ __('due_date') }}">{{ $repayment->due_date->format('d/m/Y') }}</td>
                                                        <td data-label="{{ __('overdue_days') }}">
                                                            @if($daysOverdue > 0)
                                                                <span class="overdue-days-badge {{ $overdueBadgeClass }}">
                                                                    <i class="fas fa-clock"></i> {{ $daysOverdue }} {{ __('days') }}
                                                                </span>
                                                            @else
                                                                <span class="overdue-days-badge none">
                                                                    <i class="fas fa-check"></i> {{ __('on_time') }}
                                                                </span>
                                                            @endif
                                                        </td>
                                                        <td class="amount-cell" data-label="{{ __('amount_due') }}">{{ number_format($effectiveDue, 2) }}</td>
                                                        <td class="amount-cell" data-label="{{ __('amount_paid') }}">{{ number_format($repayment->amount_paid, 2) }}</td>
                                                        <td class="amount-cell penalty" data-label="{{ __('penalty') }}">
                                                            @if($currentPenalty > 0)
                                                                {{ number_format($currentPenalty, 2) }}
                                                                @if($repayment->total_paid > $repayment->amount_paid)
                                                                    <small class="text-success d-block">{{ __('amount_already_paid') }}: {{ number_format($repayment->total_paid - $repayment->amount_paid, 2) }}</small>
                                                                @endif
                                                                @if($repayment->notes)
                                                                    <small class="text-muted d-block" style="white-space: pre-line;">{{ $repayment->notes }}</small>
                                                                @endif
                                                                <details>
                                                                    <summary class="small text-primary">{{ __('add_penalty_note') }}</summary>
                                                                    <form method="POST" action="{{ route('collector.payments.penalty-note', $repayment) }}" class="mt-1">
                                                                        @csrf
                                                                        <textarea name="penalty_note" class="form-control form-control-sm" rows="2" maxlength="500" required aria-label="{{ __('add_penalty_note') }}"></textarea>
                                                                        <button type="submit" class="btn btn-sm btn-outline-primary mt-1">{{ __('save') }}</button>
                                                                    </form>
                                                                </details>
                                                            @else
                                                                <span class="text-muted">-</span>
                                                            @endif
                                                        </td>
                                                        <td class="amount-cell font-weight-bold" data-label="{{ __('total_due') }}">{{ number_format($totalDue, 2) }}</td>
                                                        <td class="amount-cell font-weight-bold {{ $balance > 0 ? 'text-danger' : 'text-success' }}" data-label="{{ __('balance') }}">
                                                            {{ number_format($balance, 2) }}
                                                        </td>
                                                        <td class="progress-cell" data-label="{{ __('progress') }}">
                                                            <div class="progress progress-sm" title="{{ $progressPercentage }}% {{ __('repaid') }}">
                                                                <div class="progress-bar {{ $progressClass }}"
                                                                     role="progressbar"
                                                                     style="width: {{ $progressPercentage }}%"
                                                                     aria-valuenow="{{ $progressPercentage }}"
                                                                     aria-valuemin="0"
                                                                     aria-valuemax="100">
                                                                </div>
                                                            </div>
                                                            <small class="text-muted d-block text-center mt-1">{{ $progressPercentage }}%</small>
                                                        </td>
                                                        <td data-label="{{ __('status') }}">
                                                            <span class="status-badge-dynamic {{ $repayment->status === 'paid' ? 'overdue' : ($isPartial ? 'partial' : ($isOverdue ? 'overdue' : 'pending')) }}">
                                                                <i class="{{ $badgeIcon }}"></i> {{ $badgeLabel }}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                            @endforeach

                            <!-- Payment Form -->
                            <div class="card mt-4 border-primary">
                                <div class="card-header bg-primary text-white">
                                    <h5 class="mb-0"><i class="fas fa-money-bill-wave"></i> {{ __('process_payment') }}</h5>
                                </div>
                                <div class="card-body">
                                    <form method="POST" action="{{ route('collector.payments.process') }}" id="paymentForm">
                                        @csrf
                                        <input type="hidden" name="user_id" value="{{ $member->id }}">
                                        <div id="selectedRepayments"></div>

                                        <div class="row">
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>{{ __('selected_installments') }}</label>
                                                    <div class="form-control bg-light" id="selectedCount">0</div>
                                                </div>
                                            </div>
                                            <div class="col-md-6">
                                                <div class="form-group">
                                                    <label>{{ __('total_amount_due') }}</label>
                                                    <div class="form-control bg-light font-weight-bold" id="totalAmount">0.00</div>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label for="amount">{{ __('payment_amount') }} <span class="text-danger">*</span></label>
                                                    <div class="input-group">
                                                        <div class="input-group-prepend">
                                                            <span class="input-group-text">{{ $sacco->primary_currency ?? 'CDF' }}</span>
                                                        </div>
                                                        <input type="number"
                                                               name="amount"
                                                               id="amount"
                                                               class="form-control form-control-lg"
                                                               required
                                                               step="0.01"
                                                               min="0.01"
                                                               style="min-height: 44px;">
                                                    </div>
                                                    @include('partials.overpayment-hint')
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label for="payment_method">{{ __('payment_method') }} <span class="text-danger">*</span></label>
                                                    <select name="payment_method" id="payment_method" class="form-control form-control-lg" required style="min-height: 44px;">
                                                        <option value="cash">{{ __('cash') }}</option>
                                                        <option value="mpesa">{{ __('mpesa') }}</option>
                                                        <option value="airtel_money">{{ __('airtel_money') }}</option>
                                                        <option value="bank_transfer">{{ __('bank_transfer') }}</option>
                                                        <option value="cheque">{{ __('cheque') }}</option>
                                                    </select>
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row g-3">
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label for="reference_number">{{ __('reference_number') }} ({{ __('optional') }})</label>
                                                    <input type="text"
                                                           name="reference_number"
                                                           id="reference_number"
                                                           class="form-control"
                                                           placeholder="{{ __('msg_e_g_transaction_id_cheque_number') }}"
                                                           style="min-height: 44px;">
                                                </div>
                                            </div>
                                            <div class="col-12 col-md-6">
                                                <div class="form-group">
                                                    <label for="notes">{{ __('notes') }} ({{ __('optional') }})</label>
                                                    <input type="text"
                                                           name="notes"
                                                           id="notes"
                                                           class="form-control"
                                                           placeholder="{{ __('any_additional_notes') }}"
                                                           style="min-height: 44px;">
                                                </div>
                                            </div>
                                        </div>

                                        <div class="row mt-3">
                                            <div class="col-12">
                                                <button type="submit" class="btn btn-success btn-lg w-100" id="submitBtn" disabled style="min-height: 52px;">
                                                    <i class="fas fa-check-circle"></i> {{ __('process_payment') }}
                                                </button>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @elseif($search)
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-circle"></i>
                            {{ __('no_member_found_with_search') }} "{{ $search }}". {{ __('please_try_again') }}.
                        </div>
                    @else
                        <div class="text-center py-5">
                            <i class="fas fa-hand-holding-usd fa-4x text-muted mb-3"></i>
                            <h4>{{ __('search_member_to_collect') }}</h4>
                            <p class="text-muted">{{ __('enter_membership_number_above') }}</p>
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
// ============================================
// QR CODE / MANUAL MEMBER SELECTION HANDLERS
// Global functions - must be defined outside document.ready for inline onclick handlers
// ============================================
let html5QrCodeScanner = null;
let isScanning = false;

// QR Code Scanner Modal HTML
const qrScannerModalHtml = `
    <div class="modal fade" id="qrScannerModal" tabindex="-1" role="dialog" aria-labelledby="qrScannerModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg border-0 rounded-lg">
                <div class="modal-header bg-primary text-white border-0 rounded-top-lg py-3 px-4">
                    <h5 class="modal-title mb-0" id="qrScannerModalLabel"><i class="fas fa-qrcode mr-2"></i>{{ __('scan_member_qr_code') }}</h5>
                    <button type="button" class="close text-white opacity-75 hover-opacity-100" data-dismiss="modal" aria-label="{{ __('close') }}" onclick="stopQrScanner(); $('#qrScannerModal').modal('hide');" style="font-size: 1.5rem; line-height: 1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div id="qr-reader" class="mx-auto" style="width: 100%; max-width: 360px;"></div>
                    <div class="mt-4 text-center">
                        <div class="alert alert-info" id="qr-scanner-status" style="display: none;"></div>
                        <div class="alert alert-warning" id="https-warning" style="display: none;">
                            <i class="fas fa-exclamation-triangle mr-2"></i> <strong>HTTPS requis :</strong> La caméra nécessite une connexion sécurisée (HTTPS).
                            <br>Sur localhost, utilisez <a href="#" onclick="showManualInputModal(); return false;" class="alert-link font-weight-bold">{{ __('manual_input') }}</a> ou configurez HTTPS local.
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 bg-light rounded-bottom-lg py-3 px-4">
                    <div class="w-100 d-flex justify-content-between gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-lg px-4 py-2 rounded-pill shadow-sm" data-dismiss="modal" onclick="stopQrScanner(); $('#qrScannerModal').modal('hide');">
                            <i class="fas fa-times mr-2"></i>{{ __('cancel') }}
                        </button>
                        <button type="button" class="btn btn-primary btn-lg px-4 py-2 rounded-pill shadow-sm" onclick="showManualInputModal(); stopQrScanner();">
                            <i class="fas fa-keyboard mr-2"></i>{{ __('manual_input') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
`;

// Manual Input Modal HTML
const manualInputModalHtml = `
    <div class="modal fade" id="manualInputModal" tabindex="-1" role="dialog" aria-labelledby="manualInputModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered" role="document">
            <div class="modal-content shadow-lg border-0 rounded-lg">
                <div class="modal-header bg-secondary text-white border-0 rounded-top-lg py-3 px-4">
                    <h5 class="modal-title mb-0" id="manualInputModalLabel"><i class="fas fa-keyboard mr-2"></i>{{ __('manual_qr_code_entry') }}</h5>
                    <button type="button" class="close text-white opacity-75 hover-opacity-100" data-dismiss="modal" aria-label="{{ __('close') }}" onclick="$('#manualInputModal').modal('hide');" style="font-size: 1.5rem; line-height: 1;">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body p-4">
                    <div class="form-group">
                        <label for="manual_qr_code" class="font-weight-bold text-gray-700 mb-2">{{ __('membership_number_or_qr') }}</label>
                        <input type="text" class="form-control form-control-lg text-center border-0 shadow-sm rounded-lg py-3" id="manual_qr_code"
                               placeholder="Ex: MEM-2024-001" autocomplete="off" autofocus
                               style="font-size: 1.25rem; letter-spacing: 0.1em;">
                        <small class="text-muted d-block mt-2">{{ __('enter_member_number_or_qr') }}</small>
                    </div>
                    <div class="alert alert-info mt-3" id="manual-input-status" style="display: none;"></div>
                </div>
                <div class="modal-footer border-0 bg-light rounded-bottom-lg py-3 px-4">
                    <div class="w-100 d-flex justify-content-between gap-2">
                        <button type="button" class="btn btn-outline-secondary btn-lg px-4 py-2 rounded-pill shadow-sm" data-dismiss="modal" onclick="$('#manualInputModal').modal('hide');">
                            <i class="fas fa-times mr-2"></i>{{ __('cancel') }}
                        </button>
                        <button type="button" class="btn btn-primary btn-lg px-4 py-2 rounded-pill shadow-sm" onclick="searchMemberByManualCode()">
                            <i class="fas fa-search mr-2"></i>{{ __('search') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>
`;

// Global function: Show manual input modal
function showManualInputModal() {
    $('#manualInputModal').modal('show');
    setTimeout(() => {
        const input = document.getElementById('manual_qr_code');
        if (input) input.focus();
    }, 300);
}

// Global function: Stop QR scanner
function stopQrScanner() {
    if (html5QrCodeScanner && isScanning) {
        html5QrCodeScanner.clear().catch(err => console.warn('QR Scanner clear error:', err));
        isScanning = false;
    }
    $('#qrScannerModal').modal('hide');
}

// Global function: Search member by manual code input
function searchMemberByManualCode() {
    const input = document.getElementById('manual_qr_code');
    const statusDiv = document.getElementById('manual-input-status');
    const qrCode = input?.value?.trim();

    if (!qrCode) {
        if (statusDiv) {
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> {{ __('enter_member_code') }}';
            statusDiv.className = 'alert alert-warning';
            statusDiv.style.display = 'block';
        }
        input?.focus();
        return;
    }

    if (statusDiv) {
        statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> {{ __('searching_member') }}...';
        statusDiv.className = 'alert alert-info';
        statusDiv.style.display = 'block';
    }

    fetch('{{ route("collector.payments.find-member-qr") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ qr_code: qrCode })
    })
    .then(response => {
        if (!response.ok) {
            let errorMsg = '';
            switch (response.status) {
                case 404:
                    errorMsg = '{{ __('route_not_found') }}';
                    break;
                case 422:
                    errorMsg = '{{ __('invalid_data_sent') }}';
                    break;
                case 500:
                    errorMsg = '{{ __('server_error') }}';
                    break;
                case 419:
                    errorMsg = '{{ __('session_expired') }}';
                    break;
                default:
                    errorMsg = '{{ __('server_communication_error') }} (' + response.status + ').';
            }
            return response.json().catch(() => ({})).then(err => {
                throw new Error(errorMsg + (err.message ? ' - ' + err.message : ''));
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.member) {
            selectMember(data.member);
            $('#manualInputModal').modal('hide');
            showToast('success', '{{ __('member_found') }} ' + data.member.name);
        } else {
            throw new Error(data.message || '{{ __('member_not_found') }}');
        }
    })
    .catch(error => {
        console.error('Manual Search error:', error);
        let msg = error.message || '{{ __('search_error') }}';

        if (msg.includes('{{ __('no_member_found_with_search') }}')) {
            msg = '{{ __('no_member_found_verify') }}';
        }

        if (statusDiv) {
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + msg;
            statusDiv.className = 'alert alert-danger';
            statusDiv.style.display = 'block';
        }
    });
}

// Global function: Check camera permission and HTTPS requirement
function checkCameraPermission() {
    const statusDiv = document.getElementById('qr-scanner-status');
    const httpsWarning = document.getElementById('https-warning');
    const readerDiv = document.getElementById('qr-reader');

    // If elements don't exist, fail silently (modal not ready or not our modal)
    if (!statusDiv || !httpsWarning || !readerDiv) {
        console.debug('QR scanner modal elements not found');
        return;
    }

    const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
    const isSecureContext = window.isSecureContext || window.location.protocol === 'https:';

    if (!isSecureContext && isLocalhost) {
        // Show HTTPS warning
        httpsWarning.style.display = 'block';
        readerDiv.style.display = 'none';
        statusDiv.style.display = 'none';
        return;
    } else {
        httpsWarning.style.display = 'none';
        readerDiv.style.display = 'block';
    }

    // Try to start scanner
    startQrScanner();
}

// Global function: Start QR Code Scanner using html5-qrcode library
function startQrScanner() {
    if (isScanning) return;

    // Check if html5-qrcode is available
    if (typeof Html5QrcodeScanner === 'undefined') {
        // Load the library dynamically
        const script = document.createElement('script');
        script.src = 'https://unpkg.com/html5-qrcode@2.3.8/minified/html5-qrcode.min.js';
        script.onload = () => initQrScanner();
        script.onerror = () => {
            const statusDiv = document.getElementById('qr-scanner-status');
            const readerDiv = document.getElementById('qr-reader');
            if (statusDiv) {
                statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> {{ __('scanner_load_error') }}';
                statusDiv.style.display = 'block';
            }
            if (readerDiv) {
                readerDiv.style.display = 'none';
            }
        };
        document.head.appendChild(script);
    } else {
        initQrScanner();
    }
}

// Global function: Initialize QR Scanner
function initQrScanner() {
    const readerDiv = document.getElementById('qr-reader');
    const statusDiv = document.getElementById('qr-scanner-status');

    if (!readerDiv) return;

    // Check camera permission before initializing
    if (navigator.mediaDevices && navigator.mediaDevices.getUserMedia) {
        navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } })
            .then(stream => {
                // Stop the test stream
                stream.getTracks().forEach(track => track.stop());
                initHtml5QrCodeScanner();
            })
            .catch(err => {
                console.error('Camera access error:', err);
                if (statusDiv) {
                    let msg = '{{ __('camera_access_error') }} ';
                    if (err.name === 'NotAllowedError' || err.name === 'PermissionDeniedError') {
                        msg += '{{ __('camera_permission_denied') }}';
                    } else if (err.name === 'NotFoundError' || err.name === 'DevicesNotFoundError') {
                        msg += '{{ __('no_camera_detected') }}';
                    } else if (err.name === 'NotReadableError' || err.name === 'TrackStartError') {
                        msg += '{{ __('camera_in_use') }}';
                    } else if (err.name === 'OverconstrainedError') {
                        msg += '{{ __('camera_config_error') }}';
                    } else {
                        msg += '{{ __('error') }}: ' + err.message;
                    }
                    msg += ' <button type="button" class="btn btn-sm btn-outline-primary ml-2" onclick="showManualInputModal(); stopQrScanner();"><i class="fas fa-keyboard"></i> {{ __('manual_input') }}</button>';
                    statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + msg;
                    statusDiv.className = 'alert alert-danger';
                    statusDiv.style.display = 'block';
                }
                if (readerDiv) {
                    readerDiv.style.display = 'none';
                }
            });
    } else {
        // Fallback if getUserMedia not available
        initHtml5QrCodeScanner();
    }

    function initHtml5QrCodeScanner() {
        html5QrCodeScanner = new Html5QrcodeScanner(
            "qr-reader",
            {
                fps: 10,
                qrbox: { width: 250, height: 250 },
                aspectRatio: 1.0,
                rememberLastUsedCamera: true,
                showTorchButtonIfSupported: true,
                showZoomSliderIfSupported: true
            },
            false
        );

        html5QrCodeScanner.render(
            onQrScanSuccess,
            onQrScanFailure
        );

        isScanning = true;
        if (statusDiv) statusDiv.style.display = 'none';
        readerDiv.style.display = 'block';
    }
}

// Global function: QR Scan Success Callback
function onQrScanSuccess(decodedText, decodedResult) {
    // Stop scanner after successful scan
    stopQrScanner();

    // Search for member
    searchMemberByQrCode(decodedText);
}

// Global function: QR Scan Failure Callback
function onQrScanFailure(error) {
    // Silently handle scan failures (continuous scanning)
    // Only show if it's a permission error
    if (error && error.name === 'NotAllowedError') {
        const statusDiv = document.getElementById('qr-scanner-status');
        if (statusDiv) {
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> {{ __('camera_access_denied') }}';
            statusDiv.className = 'alert alert-danger';
            statusDiv.style.display = 'block';
        }
        stopQrScanner();
    }
}

// Global function: Search member by QR code (AJAX)
function searchMemberByQrCode(qrCode) {
    const statusDiv = document.getElementById('qr-scanner-status');
    if (statusDiv) {
        statusDiv.innerHTML = '<i class="fas fa-spinner fa-spin"></i> {{ __('searching_member') }}...';
        statusDiv.className = 'alert alert-info';
        statusDiv.style.display = 'block';
    }

    fetch('{{ route("collector.payments.find-member-qr") }}', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': '{{ csrf_token() }}',
            'Accept': 'application/json'
        },
        body: JSON.stringify({ qr_code: qrCode })
    })
    .then(response => {
        // Handle HTTP errors (404, 500, etc.) with user-friendly messages
        if (!response.ok) {
            let errorMsg = '';
            switch (response.status) {
                case 404:
                    errorMsg = '{{ __('route_not_found') }}';
                    break;
                case 422:
                    errorMsg = '{{ __('invalid_data_sent') }}';
                    break;
                case 500:
                    errorMsg = '{{ __('server_error') }}';
                    break;
                case 419:
                    errorMsg = '{{ __('session_expired') }}';
                    break;
                default:
                    errorMsg = '{{ __('server_communication_error') }} (' + response.status + ').';
            }
            return response.json().catch(() => ({})).then(err => {
                throw new Error(errorMsg + (err.message ? ' - ' + err.message : ''));
            });
        }
        return response.json();
    })
    .then(data => {
        if (data.success && data.member) {
            selectMember(data.member);
            $('#qrScannerModal').modal('hide');
            showToast('success', '{{ __('member_found') }} ' + data.member.name);
        } else {
            throw new Error(data.message || '{{ __('member_not_found') }}');
        }
    })
    .catch(error => {
        console.error('QR Search error:', error);
        let msg = error.message || '{{ __('search_error') }}';

        // Don't show technical 404 message for "member not found" (that's expected)
        if (msg.includes('{{ __('no_member_found_with_search') }}')) {
            msg = '{{ __('no_member_found_verify') }}';
        }

        if (statusDiv) {
            statusDiv.innerHTML = '<i class="fas fa-exclamation-circle"></i> ' + msg;
            statusDiv.className = 'alert alert-danger';
            statusDiv.style.display = 'block';
        }
        // Don't hide modal, let user retry or switch to manual
    });
}

// Global function: Fill search input and submit form
function selectMember(member) {
    const searchInput = document.getElementById('search-input');
    if (!searchInput) return;

    // Fill the search input with membership number
    searchInput.value = member.membership_number || member.id;

    // Visual feedback
    searchInput.classList.add('is-valid');
    searchInput.classList.remove('is-invalid');
    setTimeout(() => searchInput.classList.remove('is-valid'), 2000);

    // Submit the form
    const form = searchInput.closest('form');
    if (form) {
        form.submit();
    }
}

// Global function: Toast notification helper
function showToast(type, message) {
    // Create toast if not exists
    let toastContainer = document.getElementById('toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.id = 'toast-container';
        toastContainer.style.cssText = 'position: fixed; top: 20px; right: 20px; z-index: 9999;';
        document.body.appendChild(toastContainer);
    }

    const toast = document.createElement('div');
    toast.className = `alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show`;
    toast.style.cssText = 'min-width: 300px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);';
    toast.innerHTML = `
        ${message}
        <button type="button" class="close" data-dismiss="alert">&times;</button>
    `;
    toastContainer.appendChild(toast);

    // Auto remove after 4 seconds
    setTimeout(() => {
        if (toast.parentNode) {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 300);
        }
    }, 4000);
}

$(document).ready(function() {

    // Check if we're on localhost (insecure context for camera)
    const isLocalhost = window.location.hostname === 'localhost' || window.location.hostname === '127.0.0.1';
    const isSecureContext = window.isSecureContext || window.location.protocol === 'https:';

    // Inject modals into DOM
    document.body.insertAdjacentHTML('beforeend', qrScannerModalHtml);
    document.body.insertAdjacentHTML('beforeend', manualInputModalHtml);

    // Open QR Scanner Modal
    document.getElementById('btn-qr-scanner')?.addEventListener('click', function() {
        $('#qrScannerModal').modal('show');
    });

    // Check camera permission and HTTPS requirement - called when modal is fully shown
    $('#qrScannerModal').on('shown.bs.modal', function() {
        checkCameraPermission();
    });

    // Clean up scanner when modals are hidden
    $('#qrScannerModal').on('hidden.bs.modal', function() {
        stopQrScanner();
    });

    $('#manualInputModal').on('hidden.bs.modal', function() {
        const input = document.getElementById('manual_qr_code');
        const statusDiv = document.getElementById('manual-input-status');
        if (input) input.value = '';
        if (statusDiv) {
            statusDiv.style.display = 'none';
            statusDiv.textContent = '';
        }
    });

    // Explicit cancel button handlers (fallback for data-bs-dismiss)
    document.querySelectorAll('#qrScannerModal .btn-secondary[data-dismiss="modal"]').forEach(btn => {
        btn.addEventListener('click', function() {
            stopQrScanner();
            $('#qrScannerModal').modal('hide');
        });
    });

    document.querySelectorAll('#manualInputModal .btn-secondary[data-dismiss="modal"]').forEach(btn => {
        btn.addEventListener('click', function() {
            $('#manualInputModal').modal('hide');
        });
    });

    // Allow Enter key in manual input
    document.getElementById('manual_qr_code')?.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            searchMemberByManualCode();
        }
    });

    // ============================================
    // PAYMENT COLLECTION LOGIC
    // ============================================
    let selectedRepayments = new Map();

    // ===============================
    // Handle checkbox changes
    // ===============================
    $('.repayment-checkbox').change(function() {
        const repaymentId = $(this).val();
        const amount = parseFloat($(this).data('amount'));
        const loanId = $(this).data('loan');

        if ($(this).is(':checked')) {
            // One payment is recorded on one loan
            if ([...selectedRepayments.values()].some((value) => value.loanId !== loanId)) {
                $(this).prop('checked', false);
                $('#overpaymentHint').removeClass('text-info').addClass('text-danger').text(@json(__('payment_single_loan_only')));
                return;
            }

            selectedRepayments.set(repaymentId, {
                id: repaymentId,
                amount: parseFloat(amount.toFixed(2)), // FIX rounding
                loanId: loanId
            });
        } else {
            selectedRepayments.delete(repaymentId);
        }

        updateSelectedInputs();
        updateTotals();
    });

    // ===============================
    // Select all per loan
    // ===============================
    $('.select-all').change(function() {
        const loanId = $(this).data('loan');
        const isChecked = $(this).is(':checked');

        $(`.repayment-checkbox.loan-${loanId}`).each(function() {
            $(this).prop('checked', isChecked).trigger('change');
        });
    });

    // ===============================
    // Update hidden inputs
    // ===============================
    function updateSelectedInputs() {
        const container = $('#selectedRepayments');
        container.empty();

        selectedRepayments.forEach((value, key) => {
            container.append(`<input type="hidden" name="repayment_ids[]" value="${key}">`);
        });

        $('#selectedCount').text(selectedRepayments.size);

        $('#submitBtn').prop('disabled', selectedRepayments.size === 0);
    }

    // ===============================
    // Update totals (SAFE MONEY CALCULATION)
    // ===============================
    function updateTotals() {
        let total = 0;

        selectedRepayments.forEach((value) => {
            total = parseFloat((total + value.amount).toFixed(2)); // FIX
        });

        $('#totalAmount').text(total.toFixed(2));

        validateAmount();
    }

    // ===============================
    // Validate payment amount
    // ===============================
    function validateAmount() {
        const amount = parseFloat((parseFloat($('#amount').val()) || 0).toFixed(2));
        const selectedTotal = parseFloat($('#totalAmount').text()) || 0;
        const balance = loanBalance([...selectedRepayments.values()].map((value) => value.loanId));
        const valid = amount > 0 && amount <= balance;

        // The excess over the selected installments is carried over to the next ones
        $('#amount').attr('max', balance.toFixed(2));
        $('#amount').toggleClass('is-invalid', !valid && $('#amount').val() !== '');
        $('#submitBtn').prop('disabled', !valid);
        showOverpaymentHint(amount, selectedTotal, balance);
    }

    $('#amount').on('input', validateAmount);

    // Prevent a double click from sending the payment twice
    $('#paymentForm').on('submit', function() {
        $('#submitBtn').prop('disabled', true).html('<i class="fas fa-spinner fa-spin"></i> {{ __('processing') }}...');
    });

    // ===============================
    // Refresh member summary (AJAX)
    // ===============================
    window.refreshMemberSummary = function(memberId) {
        const btn = $(`button[onclick="refreshMemberSummary(${memberId})"]`);
        const originalHtml = btn.html();
        btn.html('<i class="fas fa-spinner fa-spin"></i>').prop('disabled', true);

        $.ajax({
            url: '{{ route("collector.payments.get-member-details") }}',
            method: 'GET',
            data: { member_id: memberId },
            success: function(response) {
                if (response.success) {
                    location.reload();
                } else {
                    showToast('error', response.message || '{{ __('error_occurred') }}');
                }
            },
            error: function() {
                showToast('error', '{{ __('error_occurred') }}');
            },
            complete: function() {
                btn.html(originalHtml).prop('disabled', false);
            }
        });
    };

});
</script>
@endpush