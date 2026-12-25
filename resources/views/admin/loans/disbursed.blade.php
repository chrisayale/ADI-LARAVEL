@extends('layouts.app')

@section('title', __('disbursed_loans'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('disbursed_loans') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary" style="min-height: 44px;">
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
                                {{ __('total_disbursed') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeLoans ?? $disbursedLoans->total() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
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
                                {{ __('total_amount') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totalDisbursed ?? 0, 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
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
                                {{ __('total_repaid') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totalRepaid ?? 0, 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                                {{ __('outstanding') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($outstandingBalance ?? 0, 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_disbursed_loans') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.loans.disbursed') }}" class="row g-3 align-items-end">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label visually-hidden">{{ __('search_member') }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request('search') }}" placeholder="{{ __('search_member_placeholder') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-3">
                    <label for="repayment_status" class="form-label visually-hidden">{{ __('repayment_status') }}</label>
                    <select class="form-select" id="repayment_status" name="repayment_status" style="min-height: 44px;">
                        <option value="all">{{ __('all') }}</option>
                        <option value="on_track" {{ request('repayment_status') == 'on_track' ? 'selected' : '' }}>{{ __('on_track') }}</option>
                        <option value="overdue" {{ request('repayment_status') == 'overdue' ? 'selected' : '' }}>{{ __('overdue') }}</option>
                        <option value="completed" {{ request('repayment_status') == 'completed' ? 'selected' : '' }}>{{ __('completed') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="disbursed_date" class="form-label visually-hidden">{{ __('disbursed_date') }}</label>
                    <input type="month" class="form-control" id="disbursed_date" name="disbursed_date"
                           value="{{ request('disbursed_date') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-2 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __('filter') }}
                    </button>
                    <a href="{{ route('admin.loans.disbursed') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Disbursed Loans Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('disbursed_loans_list') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('application_no') }}">{{ __('application_no') }}</th>
                            <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                            <th data-label="{{ __('amount_disbursed') }}">{{ __('amount_disbursed') }}</th>
                            <th data-label="{{ __('interest_rate') }}">{{ __('interest_rate') }}</th>
                            <th data-label="{{ __('duration') }}">{{ __('duration') }}</th>
                            <th data-label="{{ __('monthly_payment') }}">{{ __('monthly_payment') }}</th>
                            <th data-label="{{ __('total_repayable') }}">{{ __('total_repayable') }}</th>
                            <th data-label="{{ __('disbursed_date') }}">{{ __('disbursed_date') }}</th>
                            <th data-label="{{ __('amount_repaid') }}">{{ __('amount_repaid') }}</th>
                            <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                            <th data-label="{{ __('progress') }}">{{ __('progress') }}</th>
                            <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($disbursedLoans as $index => $loan)
                        @php
                            $totalPaid = $loan->repayments->sum('amount_paid');
                            $balance = $loan->total_repayable - $totalPaid;
                            $progressPercentage = $loan->total_repayable > 0 ? round(($totalPaid / $loan->total_repayable) * 100, 1) : 0;

                            // Check if loan is overdue
                            $hasOverdue = $loan->repayments->filter(function($repayment) {
                                return $repayment->status == 'pending' && $repayment->due_date < today();
                            })->isNotEmpty();
                        @endphp
                        <tr class="{{ $hasOverdue ? 'table-warning' : '' }}">
                            <td data-label="#">{{ $disbursedLoans->firstItem() + $index }}</td>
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
                                        <small class="text-muted">{{ $loan->user->membership_number ?? __('n_a') }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="{{ __('amount_disbursed') }}"><strong>CDF {{ number_format($loan->amount_approved, 2) }}</strong></td>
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
                            <td data-label="{{ __('monthly_payment') }}">CDF {{ number_format($loan->monthly_repayment, 2) }}</td>
                            <td data-label="{{ __('total_repayable') }}">CDF {{ number_format($loan->total_repayable, 2) }}</td>
                            <td data-label="{{ __('disbursed_date') }}">{{ $loan->disbursed_at->translatedFormat('d M Y') }}</td>
                            <td data-label="{{ __('amount_repaid') }}">CDF {{ number_format($totalPaid, 2) }}</td>
                            <td data-label="{{ __('balance') }}">
                                <span class="badge bg-{{ $balance > 0 ? 'warning' : 'success' }} px-3 py-2">
                                    CDF {{ number_format($balance, 2) }}
                                </span>
                            </td>
                            <td data-label="{{ __('progress') }}">
                                <div class="progress" style="height: 20px;">
                                    <div class="progress-bar bg-success" role="progressbar"
                                         style="width: {{ $progressPercentage }}%;"
                                         aria-valuenow="{{ $progressPercentage }}" aria-valuemin="0" aria-valuemax="100">
                                        {{ $progressPercentage }}%
                                    </div>
                                </div>
                            </td>
                            <td data-label="{{ __('actions') }}">
                                <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-outline-info btn-sm" title="{{ __('view_details') }}" style="min-height: 44px; min-width: 44px;">
                                    <i class="fas fa-eye"></i>
                                </a>

                                @if($balance == 0)
                                <form action="{{ route('admin.loans.mark-completed', $loan) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-outline-success btn-sm" title="{{ __('mark_as_completed') }}"
                                            onclick="return confirm('{{ __('confirm_mark_completed') }}')" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-check-double"></i>
                                    </button>
                                </form>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="13" class="text-center py-4">{{ __('no_disbursed_loans_found') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $disbursedLoans->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Auto-submit form when filter changes
    document.getElementById('repayment_status')?.addEventListener('change', function() {
        this.form.submit();
    });
    document.getElementById('disbursed_date')?.addEventListener('change', function() {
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