@extends('layouts.app')

@section('title', __('member_details'))

@section('styles')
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

    .member-avatar-lg {
        width: 80px;
        height: 80px;
        border-radius: 16px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 2rem;
        color: #fff;
        flex-shrink: 0;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    }

    .info-card {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 20px;
    }

    .info-label {
        font-size: 0.75rem;
        color: #94a3b8;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        margin-bottom: 4px;
    }

    .info-value {
        font-weight: 600;
        color: #1e293b;
        font-size: 1rem;
    }

    .loan-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        overflow: hidden;
        transition: all 0.2s ease;
    }

    .loan-card:hover {
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08);
    }

    .loan-card.overdue {
        border-left: 4px solid #dc2626;
    }

    .loan-header {
        padding: 16px 20px;
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .loan-body {
        padding: 20px;
    }

    .progress-bar-slim {
        height: 6px;
        border-radius: 3px;
        background: #e2e8f0;
        overflow: hidden;
    }

    .progress-bar-slim .progress-bar {
        height: 100%;
        border-radius: 3px;
        transition: width 0.4s ease;
    }

    .savings-card {
        background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        border-radius: 12px;
        padding: 24px;
    }

    .badge-lg {
        padding: 8px 16px;
        font-size: 0.8125rem;
        border-radius: 8px;
    }

    .status-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 6px 14px;
        border-radius: 20px;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: capitalize;
    }

    .status-badge.active { background: #dcfce7; color: #166534; }
    .status-badge.inactive { background: #f1f5f9; color: #475569; }
    .status-badge.pending { background: #fef3c7; color: #9a3412; }
    .status-badge.suspended { background: #fee2e2; color: #991b1b; }

    .transaction-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 12px 16px;
        border-bottom: 1px solid #f1f5f9;
    }

    .transaction-row:last-child {
        border-bottom: none;
    }

    .transaction-type-badge {
        padding: 4px 10px;
        border-radius: 20px;
        font-size: 0.7rem;
        font-weight: 600;
    }

    .transaction-type-badge.deposit { background: #dcfce7; color: #166534; }
    .transaction-type-badge.withdrawal { background: #fee2e2; color: #991b1b; }
    .transaction-type-badge.repayment { background: #e0e7ff; color: #3730a3; }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="row">
        <div class="col-12">
            <!-- Header with Back Button -->
            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
                <div class="col-12 col-md-auto">
                    <h5 class="m-0 font-weight-bold text-primary d-flex align-items-center gap-2">
                        <i class="fas fa-user"></i> {{ $member->name }}
                    </h5>
                    <p class="text-muted mb-0">{{ __('membership_number') }}: {{ $member->membership_number }}</p>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <a href="{{ route('collector.members.index') }}" class="btn btn-outline-secondary" style="min-height: 44px;">
                        <i class="fas fa-arrow-left me-2"></i> {{ __('back_to_list') }}
                    </a>
                    <a href="{{ route('collector.payments.collect') }}?search={{ $member->membership_number }}" class="btn btn-success" style="min-height: 44px;">
                        <i class="fas fa-hand-holding-usd me-2"></i> {{ __('collect_payment') }}
                    </a>
                    <a href="{{ route('collector.savings.create') }}?member={{ $member->id }}" class="btn btn-info text-white" style="min-height: 44px;">
                        <i class="fas fa-piggy-bank me-2"></i> {{ __('make_deposit_withdrawal') }}
                    </a>
                </div>
            </div>

            <div class="row g-4">
                <!-- Member Info Card -->
                <div class="col-12 col-xl-4">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body text-center p-4">
                            @php
                                $initials = collect(explode(' ', $member->name))
                                    ->map(fn($w) => mb_substr($w, 0, 1))
                                    ->take(2)
                                    ->implode('');
                                $nameHash = crc32($member->name);
                                $hue = $nameHash % 360;
                                $avatarBg = "hsl($hue, 65%, 45%)";
                            @endphp
                            <div class="member-avatar-lg mx-auto mb-3" style="background: {{ $avatarBg }};">
                                {{ $initials }}
                            </div>
                            <h4 class="mb-1">{{ $member->name }}</h4>
                            <p class="text-muted mb-3">{{ $member->membership_number }}</p>

                            <span class="status-badge {{ $member->status }}">{{ __($member->status) }}</span>

                            <div class="mt-4 p-3 bg-light rounded-lg">
                                <div class="info-label">{{ __('zone') }}</div>
                                <div class="info-value d-flex align-items-center justify-content-center gap-2">
                                    @if($member->zone)
                                        <i class="fas fa-map-marker-alt text-success"></i> {{ $member->zone->name }}
                                    @else
                                        <span class="text-muted">{{ __('no_zone') }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <div class="card-footer bg-white border-0">
                            <div class="row g-3 text-center">
                                <div class="col-4">
                                    <div class="info-label">{{ __('active_loans') }}</div>
                                    <div class="info-value">{{ $member->loanApplications->count() }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="info-label">{{ __('total_balance') }}</div>
                                    <div class="info-value text-danger">{{ number_format($loans->sum('remaining_balance'), 0, ',', ' ') }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                </div>
                                <div class="col-4">
                                    <div class="info-label">{{ __('net_savings') }}</div>
                                    <div class="info-value text-success">{{ number_format($netSavings, 0, ',', ' ') }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Details Card -->
                <div class="col-12 col-xl-8">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-header bg-white border-0">
                            <h6 class="m-0 font-weight-bold text-primary d-flex align-items-center gap-2">
                                <i class="fas fa-info-circle"></i> {{ __('member_details') }}
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-4">
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('full_name') }}</div>
                                        <div class="info-value">{{ $member->name }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('phone_number') }}</div>
                                        <div class="info-value">{{ $member->phone_number }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('email') }}</div>
                                        <div class="info-value">
                                            @if($member->email)
                                                {{ $member->email }}
                                            @else
                                                <span class="text-muted">{{ __('not_provided') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('membership_number') }}</div>
                                        <div class="info-value font-monospace">{{ $member->membership_number }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('address') }}</div>
                                        <div class="info-value">
                                            @if($member->address)
                                                {{ $member->address }}
                                            @else
                                                <span class="text-muted">{{ __('not_provided') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('birth_date') }}</div>
                                        <div class="info-value">
                                            @if($member->birth_date)
                                                {{ \Carbon\Carbon::parse($member->birth_date)->format('d/m/Y') }}
                                                <small class="text-muted ms-2">({{ $member->birth_date->age }} {{ __('years') }})</small>
                                            @else
                                                <span class="text-muted">{{ __('not_provided') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('gender') }}</div>
                                        <div class="info-value">
                                            @if($member->gender)
                                                @php
                                                    $genderMap = [
                                                        'M' => 'Masculin',
                                                        'F' => 'Féminin',
                                                        'male' => 'Masculin',
                                                        'female' => 'Féminin',
                                                        'other' => 'Autre',
                                                    ];
                                                    $genderLabel = $genderMap[$member->gender] ?? $member->gender;
                                                @endphp
                                                {{ $genderLabel }}
                                            @else
                                                <span class="text-muted">{{ __('not_provided') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('document_type') }}</div>
                                        <div class="info-value">
                                            @if($member->id_document_type)
                                                {{ __($member->id_document_type) }}
                                            @else
                                                <span class="text-muted">{{ __('not_provided') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('document_number') }}</div>
                                        <div class="info-value font-monospace">
                                            @if($member->id_document_number)
                                                {{ $member->id_document_number }}
                                            @else
                                                <span class="text-muted">{{ __('not_provided') }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('member_since') }}</div>
                                        <div class="info-value">{{ \Carbon\Carbon::parse($member->created_at)->format('d/m/Y') }}</div>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="info-card">
                                        <div class="info-label">{{ __('status') }}</div>
                                        <div class="info-value">
                                            <span class="status-badge {{ $member->status }}">{{ __($member->status) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Loans Section -->
            @if($loans->isNotEmpty())
            <div class="row g-4 mt-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-0 d-flex justify-content-between align-items-center">
                            <h6 class="m-0 font-weight-bold text-primary d-flex align-items-center gap-2">
                                <i class="fas fa-hand-holding-usd"></i> {{ __('active_loans') }} ({{ $loans->count() }})
                            </h6>
                        </div>
                        <div class="card-body p-0">
                            <div class="p-4">
                                @foreach($loans as $loan)
                                    <div class="loan-card {{ $loan->has_overdue ? 'overdue' : '' }} mb-3">
                                        <div class="loan-header d-flex justify-content-between align-items-center flex-wrap gap-3">
                                            <div class="d-flex align-items-center gap-3">
                                                <div class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 text-primary rounded-lg" style="width: 44px; height: 44px;">
                                                    <i class="fas fa-file-invoice-dollar"></i>
                                                </div>
                                                <div>
                                                    <h6 class="mb-1">{{ $loan->purpose ?? $loan->application_number }}</h6>
                                                    <small class="text-muted">{{ $loan->application_number }}</small>
                                                </div>
                                            </div>
                                            <div class="d-flex align-items-center gap-3">
                                                @if($loan->has_overdue)
                                                    <span class="badge bg-danger badge-lg">
                                                        <i class="fas fa-exclamation-triangle me-1"></i> {{ __('overdue') }}
                                                    </span>
                                                @elseif($loan->remaining_balance <= 0)
                                                    <span class="badge bg-success badge-lg">
                                                        <i class="fas fa-check me-1"></i> {{ __('completed') }}
                                                    </span>
                                                @else
                                                    <span class="badge bg-warning text-dark badge-lg">
                                                        <i class="fas fa-clock me-1"></i> {{ __('in_progress') }}
                                                    </span>
                                                @endif
                                            </div>
                                        </div>
                                        <div class="loan-body">
                                            <div class="row g-4">
                                                <div class="col-12 col-md-4">
                                                    <div class="info-label">{{ __('total_due') }}</div>
                                                    <div class="info-value fw-bold text-primary">{{ number_format($loan->total_due, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <div class="info-label">{{ __('amount_paid') }}</div>
                                                    <div class="info-value fw-bold text-success">{{ number_format($loan->paid_amount, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                                </div>
                                                <div class="col-12 col-md-4">
                                                    <div class="info-label">{{ __('remaining_balance') }}</div>
                                                    <div class="info-value fw-bold {{ $loan->remaining_balance > 0 ? 'text-danger' : 'text-success' }}">{{ number_format($loan->remaining_balance, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                                </div>
                                            </div>

                                            @if($loan->total_penalty > 0)
                                            <div class="row g-4 mt-2">
                                                <div class="col-md-6">
                                                    <div class="info-label">{{ __('penalties') }}</div>
                                                    <div class="info-value fw-bold text-warning">{{ number_format($loan->total_penalty, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="info-label">{{ __('total_due_with_penalty') }}</div>
                                                    <div class="info-value fw-bold text-danger">{{ number_format($loan->total_due + $loan->total_penalty, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                                </div>
                                            </div>
                                            @endif

                                            <!-- Progress Bar -->
                                            <div class="mt-3">
                                                <div class="d-flex justify-content-between mb-1">
                                                    <span class="info-label">{{ __('progress') }}</span>
                                                    @php
                                                        $progress = $loan->total_due > 0 ? min(100, round(($loan->paid_amount / ($loan->total_due + $loan->total_penalty)) * 100, 1)) : 0;
                                                        $progressClass = $progress >= 70 ? 'bg-success' : ($loan->has_overdue ? 'bg-warning' : 'bg-primary');
                                                    @endphp
                                                    <span class="info-value fw-bold {{ $progressClass === 'bg-success' ? 'text-success' : ($progressClass === 'bg-warning' ? 'text-warning' : 'text-primary') }}">{{ $progress }}%</span>
                                                </div>
                                                <div class="progress-bar-slim">
                                                    <div class="progress-bar {{ $progressClass }}" role="progressbar" style="width: {{ $progress }}%" aria-valuenow="{{ $progress }}" aria-valuemin="0" aria-valuemax="100"></div>
                                                </div>
                                            </div>

                                            <!-- Repayment Schedule -->
                                            @if($loan->repayments->isNotEmpty())
                                            <div class="mt-4">
                                                <h6 class="mb-3">{{ __('repayment_schedule') }}</h6>
                                                <div class="table-responsive table-responsive-custom">
                                                    <table class="table table-sm table-hover mb-0">
                                                        <thead class="table-light">
                                                            <tr>
                                                                <th data-label="{{ __('installment') }}">{{ __('installment') }}</th>
                                                                <th data-label="{{ __('due_date') }}">{{ __('due_date') }}</th>
                                                                <th data-label="{{ __('amount_due') }}">{{ __('amount_due') }}</th>
                                                                <th data-label="{{ __('penalty') }}">{{ __('penalty') }}</th>
                                                                <th data-label="{{ __('total_due') }}">{{ __('total_due') }}</th>
                                                                <th data-label="{{ __('amount_paid') }}">{{ __('amount_paid') }}</th>
                                                                <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                                                                <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            @foreach($loan->repayments as $repayment)
                                                                @php
                                                                    $effectiveDue = $repayment->effective_amount_due;
                                                                    $principalPaid = $repayment->amount_paid;
                                                                    $currentPenalty = $repayment->penalty_amount;
                                                                    $totalDue = $effectiveDue + $currentPenalty;
                                                                    $totalPaid = $repayment->total_paid;
                                                                    $balance = max(0, $totalDue - $totalPaid);
                                                                    $isOverdue = $repayment->due_date < today() && $repayment->status != 'paid';
                                                                @endphp
                                                                <tr class="{{ $isOverdue ? 'table-danger' : '' }}">
                                                                    <td data-label="{{ __('installment') }}">{{ $repayment->installment_number }}</td>
                                                                    <td data-label="{{ __('due_date') }}">{{ $repayment->due_date->format('d/m/Y') }}</td>
                                                                    <td data-label="{{ __('amount_due') }}">{{ number_format($effectiveDue, 2) }}</td>
                                                                    <td class="{{ $currentPenalty > 0 ? 'text-warning fw-bold' : '' }}" data-label="{{ __('penalty') }}">
                                                                        @if($currentPenalty > 0)
                                                                            {{ number_format($currentPenalty, 2) }}
                                                                        @else
                                                                            -
                                                                        @endif
                                                                    </td>
                                                                    <td class="fw-bold" data-label="{{ __('total_due') }}">{{ number_format($totalDue, 2) }}</td>
                                                                    <td data-label="{{ __('amount_paid') }}">{{ number_format($totalPaid, 2) }}</td>
                                                                    <td class="{{ $balance > 0 ? 'text-danger fw-bold' : 'text-success' }}" data-label="{{ __('balance') }}">{{ number_format($balance, 2) }}</td>
                                                                    <td data-label="{{ __('status') }}">
                                                                        @if($repayment->status == 'paid')
                                                                            <span class="badge bg-success">{{ __('paid') }}</span>
                                                                        @elseif($repayment->status == 'partial')
                                                                            <span class="badge bg-warning text-dark">{{ __('partial') }}</span>
                                                                        @elseif($isOverdue)
                                                                            <span class="badge bg-danger">{{ __('overdue') }}</span>
                                                                        @else
                                                                            <span class="badge bg-secondary">{{ __('pending') }}</span>
                                                                        @endif
                                                                    </td>
                                                                </tr>
                                                            @endforeach
                                                        </tbody>
                                                    </table>
                                                </div>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            @else
            <div class="row g-4 mt-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-body text-center py-5">
                            <div class="d-inline-flex align-items-center justify-content-center mb-3" style="width: 80px; height: 80px; border-radius: 50%; background: #f1f5f9;">
                                <i class="fas fa-file-invoice-dollar fa-2x text-muted"></i>
                            </div>
                            <h5 class="text-gray-800 mb-2">{{ __('no_active_loans') }}</h5>
                            <p class="text-muted">{{ __('member_has_no_active_loans') }}</p>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Savings Summary -->
            <div class="row g-4 mt-4">
                <div class="col-12">
                    <div class="card shadow-sm border-0">
                        <div class="card-header bg-white border-0">
                            <h6 class="m-0 font-weight-bold text-primary d-flex align-items-center gap-2">
                                <i class="fas fa-piggy-bank"></i> {{ __('savings_summary') }}
                            </h6>
                        </div>
                        <div class="card-body">
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <div class="savings-card text-center">
                                        <div class="d-flex align-items-center justify-content-center mb-2">
                                            <i class="fas fa-arrow-down text-success fs-3"></i>
                                        </div>
                                        <div class="info-label">{{ __('total_deposits') }}</div>
                                        <div class="info-value text-success fs-4">{{ number_format($totalDeposits, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="savings-card text-center" style="background: linear-gradient(135deg, #fef2f2 0%, #fee2e2 100%);">
                                        <div class="d-flex align-items-center justify-content-center mb-2">
                                            <i class="fas fa-arrow-up text-danger fs-3"></i>
                                        </div>
                                        <div class="info-label">{{ __('total_withdrawals') }}</div>
                                        <div class="info-value text-danger fs-4">{{ number_format($totalWithdrawals, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                    </div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <div class="savings-card text-center" style="background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);">
                                        <div class="d-flex align-items-center justify-content-center mb-2">
                                            <i class="fas fa-wallet text-primary fs-3"></i>
                                        </div>
                                        <div class="info-label">{{ __('net_savings') }}</div>
                                        <div class="info-value text-primary fs-4 fw-bold">{{ number_format($netSavings, 2) }} {{ $member->sacco->primary_currency ?? 'CDF' }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection