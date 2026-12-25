@extends('layouts.app')

@section('title', __('transaction_history'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('transaction_history') }}</h1>
        <a href="{{ route('member.savings.my-savings') }}" class="btn btn-secondary" style="min-height: 44px;">
            <i class="fas fa-arrow-left"></i> {{ __('back_to_savings') }}
        </a>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-6">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('total_deposits') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalDeposits, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-arrow-down fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-6">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('total_withdrawals') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalWithdrawals, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-arrow-up fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_transactions') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('member.savings.transactions') }}" class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="type" class="form-label visually-hidden">{{ __('transaction_type') }}</label>
                    <select class="form-select" id="type" name="type" style="min-height: 44px;">
                        <option value="all">{{ __('all_types') }}</option>
                        <option value="deposit" {{ request('type') == 'deposit' ? 'selected' : '' }}>{{ __('deposits') }}</option>
                        <option value="withdrawal" {{ request('type') == 'withdrawal' ? 'selected' : '' }}>{{ __('withdrawals') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="date_from" class="form-label visually-hidden">{{ __('date_from') }}</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="{{ request('date_from') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-3">
                    <label for="date_to" class="form-label visually-hidden">{{ __('date_to') }}</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="{{ request('date_to') }}" style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __('filter') }}
                    </button>
                    <a href="{{ route('member.savings.transactions') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('all_transactions') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                            <th data-label="{{ __('reference') }}">{{ __('reference') }}</th>
                            <th data-label="{{ __('type') }}">{{ __('type') }}</th>
                            <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                            <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $index => $transaction)
                        <tr>
                            <td data-label="#">{{ $transactions->firstItem() + $index }}</td>
                            <td data-label="{{ __('date') }}">{{ $transaction->created_at->translatedFormat('d M Y H:i') }}</td>
                            <td data-label="{{ __('reference') }}">{{ $transaction->receipt_number ?? $transaction->transaction_number }}</td>
                            <td data-label="{{ __('type') }}">
                                <span class="badge bg-{{ $transaction->type_color }} px-3 py-2">
                                    {{ ucfirst($transaction->transaction_type) }}
                                </span>
                            </td>
                            <td data-label="{{ __('amount') }}" class="text-end">CDF {{ number_format($transaction->amount, 2) }}</td>
                            <td data-label="{{ __('balance') }}" class="text-end">CDF {{ number_format($transaction->balance_after, 2) }}</td>
                            <td data-label="{{ __('status') }}">
                                <span class="badge bg-{{ $transaction->status_color }} px-3 py-2">
                                    {{ translate_status($transaction->status) }}
                                </span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-4">
                                <i class="fas fa-exchange-alt fa-3x text-muted mb-3"></i>
                                <p class="text-muted">{{ __('no_transactions_found') }}</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $transactions->withQueryString()->links() }}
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