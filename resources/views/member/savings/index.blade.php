@extends('layouts.app')

@section('title', __('my_savings'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('my_savings') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('member.savings.transactions') }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-history"></i> {{ __('transaction_history') }}
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('total_savings') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalSavings, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-piggy-bank fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                {{ __('pending_transactions') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($pendingSavings, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('total_transactions') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $recentTransactions->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Monthly Chart -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('monthly_activity', ['year' => date('Y')]) }}</h6>
        </div>
        <div class="card-body">
            <canvas id="savingsChart" height="100"></canvas>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_transactions') }}</h6>
            <a href="{{ route('member.savings.transactions') }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_all') }}</a>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                            <th data-label="{{ __('reference') }}">{{ __('reference') }}</th>
                            <th data-label="{{ __('type') }}">{{ __('type') }}</th>
                            <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                            <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($recentTransactions as $transaction)
                        <tr>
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
                            <td colspan="6" class="text-center py-3">{{ __('no_transactions_yet') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="{{ asset('vendor/chartjs-4.6.4/chart.umd.min.js') }}"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('savingsChart').getContext('2d');
        const monthlyData = @json($monthlyData);

        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        const deposits = new Array(12).fill(0);
        const withdrawals = new Array(12).fill(0);

        monthlyData.forEach(item => {
            deposits[item.month - 1] = item.deposits;
            withdrawals[item.month - 1] = item.withdrawals;
        });

        new Chart(ctx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: '{{ __('deposits') }}',
                    data: deposits,
                    backgroundColor: '#1cc88a',
                    borderRadius: 4
                }, {
                    label: '{{ __('withdrawals') }}',
                    data: withdrawals,
                    backgroundColor: '#36b9cc',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: {
                            callback: function(value) {
                                return 'CDF ' + value.toLocaleString();
                            }
                        }
                    }
                }
            }
        });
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