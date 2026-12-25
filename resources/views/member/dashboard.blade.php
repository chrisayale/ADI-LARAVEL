{{-- resources/views/member/dashboard.blade.php --}}
@extends('layouts.app')

@section('title', __('member_dashboard'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('member_dashboard') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('member.loans.apply') }}" class="btn btn-success" style="min-height: 44px;">
                <i class="fas fa-plus"></i> {{ __('apply_for_loan') }}
            </a>
            <a href="{{ route('member.savings.my-savings') }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-piggy-bank"></i> {{ __('my_savings') }}
            </a>
        </div>
    </div>

    <!-- Welcome Banner -->
    <div class="alert alert-primary mb-4">
        <h4 class="alert-heading">{{ __('welcome_back', ['name' => $user->name]) }}</h4>
        <p class="mb-0">{{ __('account_activity') }}</p>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3">
        <div class="col-6 col-xl-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('total_savings_short') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ __('ugx') }} {{ number_format($stats['total_savings'], 2) }}</div>
                            <small class="text-muted">{{ __('pending') }}: {{ __('ugx') }} {{ number_format($stats['pending_savings'], 2) }}</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-piggy-bank fa-2x text-gray-300"></i>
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
                                {{ __('active_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['active_loans'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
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
                                {{ __('pending_loans_short') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['pending_loans'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div}
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('total_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_loans'] }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Recent Transactions -->
        <div class="col-12 col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_savings_transactions') }}</h6>
                    <a href="{{ route('member.savings.transactions') }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_all') }}</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                                    <th data-label="{{ __('type') }}">{{ __('type') }}</th>
                                    <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                    <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stats['recent_transactions'] as $transaction)
                                <tr>
                                    <td data-label="{{ __('date') }}">{{ $transaction->created_at->translatedFormat('d M Y') }}</td>
                                    <td data-label="{{ __('type') }}">
                                        <span class="badge bg-{{ $transaction->type_color }} px-3 py-2">
                                            {{ ucfirst($transaction->transaction_type) }}
                                        </span>
                                    </td>
                                    <td data-label="{{ __('amount') }}" class="text-end">{{ __('ugx') }} {{ number_format($transaction->amount, 2) }}</td>
                                    <td data-label="{{ __('balance') }}" class="text-end">{{ __('ugx') }} {{ number_format($transaction->balance_after, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-3">{{ __('no_data') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Loan Applications -->
        <div class="col-12 col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_loan_applications_short') }}</h6>
                    <a href="{{ route('member.loans.my-loans') }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_all') }}</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                                    <th data-label="{{ __('application_no') }}">{{ __('application_no') }}</th>
                                    <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($stats['recent_loans'] as $loan)
                                <tr>
                                    <td data-label="{{ __('date') }}">{{ $loan->created_at->translatedFormat('d M Y') }}</td>
                                    <td data-label="{{ __('application_no') }}">
                                        <a href="{{ route('member.loans.show', $loan) }}">
                                            {{ $loan->application_number }}
                                        </a>
                                    </td>
                                    <td data-label="{{ __('amount') }}" class="text-end">{{ __('ugx') }} {{ number_format($loan->amount_applied, 2) }}</td>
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
                                        <span class="badge bg-{{ $statusColors[$loan->status] ?? 'secondary' }} px-3 py-2">
                                            {{ str_replace('_', ' ', ucfirst($loan->status)) }}
                                        </span>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="4" class="text-center py-3">{{ __('no_data') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Upcoming Repayments -->
    <div class="row">
        <div class="col-12 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('upcoming_repayments') }}</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-hover mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th data-label="{{ __('loan_no') }}">{{ __('loan_no') }}</th>
                                    <th data-label="{{ __('installment') }}">{{ __('installment') }}</th>
                                    <th data-label="{{ __('due_date') }}">{{ __('due_date') }}</th>
                                    <th data-label="{{ __('amount_due') }}">{{ __('amount_due') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    <th data-label="{{ __('action') }}">{{ __('action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($upcomingRepayments as $item)
                                <tr class="{{ $item['repayment']->due_date < today() ? 'table-danger' : '' }}">
                                    <td data-label="{{ __('loan_no') }}">
                                        <a href="{{ route('member.loans.show', $item['loan']) }}">
                                            {{ $item['loan']->application_number }}
                                        </a>
                                    </td>
                                    <td data-label="{{ __('installment') }}">{{ __('installment') }} #{{ $item['repayment']->installment_number }}</td>
                                    <td data-label="{{ __('due_date') }}">
                                        {{ $item['repayment']->due_date->translatedFormat('d M Y') }}
                                        @if($item['repayment']->due_date < today())
                                            <span class="badge bg-danger px-3 py-2">{{ __('overdue_badge') }}</span>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('amount_due') }}" class="text-end">{{ __('ugx') }} {{ number_format($item['repayment']->amount_due - $item['repayment']->amount_paid, 2) }}</td>
                                    <td data-label="{{ __('status') }}">
                                        @if($item['repayment']->status == 'pending')
                                            <span class="badge bg-secondary px-3 py-2">{{ __('pending') }}</span>
                                        @elseif($item['repayment']->status == 'partial')
                                            <span class="badge bg-warning px-3 py-2">{{ __('partial') }}</span>
                                        @elseif($item['repayment']->status == 'paid')
                                            <span class="badge bg-success px-3 py-2">{{ __('paid') }}</span>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('action') }}">
                                        <a href="{{ route('member.loans.repayment-schedule', $item['loan']) }}"
                                           class="btn btn-sm btn-outline-info" style="min-height: 44px;">
                                            <i class="fas fa-calendar"></i> {{ __('view_schedule') }}
                                        </a>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="6" class="text-center py-3">{{ __('no_upcoming_repayments') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('quick_actions') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-6 col-md-3">
                            <a href="{{ route('member.loans.apply') }}" class="btn btn-outline-primary w-100 p-3" style="min-height: 44px;">
                                <i class="fas fa-file-invoice fa-2x mb-2"></i>
                                <br>{{ __('apply_for_loan') }}
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="{{ route('member.savings.transactions') }}" class="btn btn-outline-success w-100 p-3" style="min-height: 44px;">
                                <i class="fas fa-history fa-2x mb-2"></i>
                                <br>{{ __('transaction_history') }}
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="{{ route('member.loans.my-loans') }}" class="btn btn-outline-info w-100 p-3" style="min-height: 44px;">
                                <i class="fas fa-hand-holding-usd fa-2x mb-2"></i>
                                <br>{{ __('my_loans') }}
                            </a>
                        </div>
                        <div class="col-6 col-md-3">
                            <a href="{{ route('profile.show') }}" class="btn btn-outline-secondary w-100 p-3" style="min-height: 44px;">
                                <i class="fas fa-user fa-2x mb-2"></i>
                                <br>{{ __('my_profile') }}
                            </a>
                        </div>
                    </div>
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