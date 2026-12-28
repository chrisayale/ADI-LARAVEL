{{-- resources/views/admin/reports/financial_summary.blade.php --}}
@extends('layouts.app')

@section('title', __('financial_summary'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('financial_summary') }} - {{ $year }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.reports.savings') }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-piggy-bank"></i> {{ __('savings_report') }}
            </a>
            <a href="{{ route('admin.reports.loans') }}" class="btn btn-primary" style="min-height: 44px;">
                <i class="fas fa-hand-holding-usd"></i> {{ __('loans_report') }}
            </a>
        </div>
    </div>

    <!-- Year Selection -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-body">
            <form method="GET" action="{{ route('admin.reports.financial-summary') }}" class="row g-3 align-items-center">
                <div class="col-12 col-md-3">
                    <label for="year" class="form-label visually-hidden">{{ __('select_year') }}</label>
                    <select class="form-select" id="year" name="year" onchange="this.form.submit()" style="min-height: 44px;">
                        @for($y = now()->year; $y >= 2020; $y--)
                            <option value="{{ $y }}" {{ $year == $y ? 'selected' : '' }}>{{ $y }}</option>
                        @endfor
                    </select>
                </div>
                <div class="col-12 col-md-9 d-flex justify-content-md-end gap-2">
                    <a href="{{ route('admin.reports.export') }}?type=financial&year={{ $year }}" class="btn btn-success" style="min-height: 44px;">
                        <i class="fas fa-download"></i> {{ __('export_report') }}
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Key Metrics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('total_members') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totals['total_members'] }}</div>
                            <small class="text-success">{{ $totals['active_members'] }} {{ __('active') }}</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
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
                                {{ __('total_deposits') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totals['total_deposits'], 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-arrow-down fa-2x text-gray-300"></i>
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
                                {{ __('total_withdrawals') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totals['total_withdrawals'], 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-arrow-up fa-2x text-gray-300"></i>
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
                                {{ __('net_savings') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totals['net_savings'], 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-chart-line fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Loan Metrics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __('loans_approved') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totals['total_loans_approved'], 2) }}
                            </div>
                            <small>{{ $totals['total_loans_count'] }} {{ __('loans') }}</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('active_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totals['active_loans_count'] }}</div>
                            <small>{{ __('currently_disbursed_approved') }}</small>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6 col-xl-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('average_loan') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                CDF {{ number_format($totals['total_loans_count'] > 0 ? $totals['total_loans_approved'] / $totals['total_loans_count'] : 0, 2) }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calculator fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Charts Row -->
    <div class="row">
        <div class="col-12 col-xl-6 col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('monthly_savings_overview') }}</h6>
                </div>
                <div class="card-body">
                    <canvas id="savingsChart" height="300"></canvas>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6 col-lg-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('monthly_loans_approved') }}</h6>
                </div>
                <div class="card-body">
                    <canvas id="loansChart" height="300"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Summary Table -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('monthly_summary') }} - {{ $year }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="{{ __('month') }}">{{ __('month') }}</th>
                            <th data-label="{{ __('deposits_ugx') }}" class="text-end">{{ __('deposits_ugx') }}</th>
                            <th data-label="{{ __('withdrawals_ugx') }}" class="text-end">{{ __('withdrawals_ugx') }}</th>
                            <th data-label="{{ __('net_savings_ugx') }}" class="text-end">{{ __('net_savings_ugx') }}</th>
                            <th data-label="{{ __('loans_approved_ugx') }}" class="text-end">{{ __('loans_approved_ugx') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($months as $index => $month)
                        <tr>
                            <td data-label="{{ __('month') }}"><strong>{{ $month }}</strong></td>
                            <td data-label="{{ __('deposits_ugx') }}" class="text-end text-success">
                                {{ number_format($savingsData['deposits'][$index], 2) }}
                            </td>
                            <td data-label="{{ __('withdrawals_ugx') }}" class="text-end text-info">
                                {{ number_format($savingsData['withdrawals'][$index], 2) }}
                            </td>
                            <td data-label="{{ __('net_savings_ugx') }}" class="text-end {{ $savingsData['deposits'][$index] - $savingsData['withdrawals'][$index] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ number_format($savingsData['deposits'][$index] - $savingsData['withdrawals'][$index], 2) }}
                            </td>
                            <td data-label="{{ __('loans_approved_ugx') }}" class="text-end text-primary">
                                {{ number_format($loansData['approved'][$index], 2) }}
                            </td>
                        </tr>
                        @endforeach
                    </tbody>
                    <tfoot class="bg-light">
                        <tr>
                            <th data-label="{{ __('total') }}"><strong>{{ __('total') }}</strong></th>
                            <th data-label="{{ __('deposits_ugx') }}" class="text-end text-success">
                                <strong>{{ number_format(array_sum($savingsData['deposits']), 2) }}</strong>
                            </th>
                            <th data-label="{{ __('withdrawals_ugx') }}" class="text-end text-info">
                                <strong>{{ number_format(array_sum($savingsData['withdrawals']), 2) }}</strong>
                            </th>
                            <th data-label="{{ __('net_savings_ugx') }}" class="text-end {{ array_sum($savingsData['deposits']) - array_sum($savingsData['withdrawals']) >= 0 ? 'text-success' : 'text-danger' }}">
                                <strong>{{ number_format(array_sum($savingsData['deposits']) - array_sum($savingsData['withdrawals']), 2) }}</strong>
                            </th>
                            <th data-label="{{ __('loans_approved_ugx') }}" class="text-end text-primary">
                                <strong>{{ number_format(array_sum($loansData['approved']), 2) }}</strong>
                            </th>
                        </tr>
                    </tfoot>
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
        // Get translations for chart labels
        const depositsLabel = '{{ __('deposits') }}';
        const withdrawalsLabel = '{{ __('withdrawals') }}';
        const loansApprovedLabel = '{{ __('loans_approved') }}';
        const ugxLabel = '{{ __('ugx') }}';

        // Savings Chart
        const savingsCtx = document.getElementById('savingsChart').getContext('2d');
        const months = @json($months);
        const savingsData = @json($savingsData);

        new Chart(savingsCtx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [{
                    label: depositsLabel,
                    data: savingsData.deposits,
                    backgroundColor: '#1cc88a',
                    borderRadius: 4
                }, {
                    label: withdrawalsLabel,
                    data: savingsData.withdrawals,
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
                                return ugxLabel + ' ' + (value / 1000000).toFixed(1) + 'M';
                            }
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                let label = context.dataset.label || '';
                                if (label) label += ': ';
                                if (context.parsed.y !== null) {
                                    label += ugxLabel + ' ' + context.parsed.y.toLocaleString();
                                }
                                return label;
                            }
                        }
                    }
                }
            }
        });

        // Loans Chart
        const loansCtx = document.getElementById('loansChart').getContext('2d');

        new Chart(loansCtx, {
            type: 'line',
            data: {
                labels: months,
                datasets: [{
                    label: loansApprovedLabel,
                    data: @json($loansData['approved']),
                    borderColor: '#4e73df',
                    backgroundColor: 'rgba(78, 115, 223, 0.1)',
                    tension: 0.3,
                    fill: true,
                    pointBackgroundColor: '#4e73df',
                    pointBorderColor: '#fff',
                    pointBorderWidth: 2,
                    pointRadius: 4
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
                                return ugxLabel + ' ' + (value / 1000000).toFixed(1) + 'M';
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