@extends('layouts.app')

@section('title', __('pending_loan_applications'))

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h3 class="card-title mb-0">{{ __('pending_loan_applications') }}</h3>
                    <div class="card-tools d-flex flex-wrap gap-2">
                        <a href="{{ route('admin.loans.create') }}" class="btn btn-success" style="min-height: 44px;">
                            <i class="fas fa-plus"></i> {{ __('new_loan_application') }}
                        </a>
                    </div>
                </div>
                <div class="card-body">
                    <!-- Summary Stats -->
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-6">
                            <div class="small-box bg-warning text-white shadow-sm rounded">
                                <div class="inner p-3">
                                    <h3 class="mb-1">{{ $totalPending }}</h3>
                                    <p class="mb-0">{{ __('total_pending_applications') }}</p>
                                </div>
                                <div class="icon d-flex align-items-center justify-content-center">
                                    <i class="fas fa-clock fa-2x"></i>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="small-box bg-info text-white shadow-sm rounded">
                                <div class="inner p-3">
                                    <h3 class="mb-1">{{ number_format($totalAmount, 2) }}</h3>
                                    <p class="mb-0">{{ __('total_amount_applied') }}</p>
                                </div>
                                <div class="icon d-flex align-items-center justify-content-center">
                                    <i class="fas fa-money-bill-wave fa-2x"></i>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Search Form -->
                    <form method="GET" action="{{ route('admin.loans.pending') }}" class="mb-4">
                        <div class="input-group flex-wrap">
                            <input type="text"
                                   name="search"
                                   class="form-control"
                                   placeholder="{{ __('search_member_placeholder') }}"
                                   value="{{ request('search') }}" style="min-height: 44px;">
                            <button class="btn btn-outline-secondary" type="submit" style="min-height: 44px;">
                                <i class="fas fa-search"></i> {{ __('search') }}
                            </button>
                            @if(request('search'))
                                <a href="{{ route('admin.loans.pending') }}" class="btn btn-outline-danger" style="min-height: 44px;">
                                    <i class="fas fa-times"></i> {{ __('clear') }}
                                </a>
                            @endif
                        </div>
                    </form>

                    <!-- Loans Table -->
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('application_number') }}">{{ __('application_number') }}</th>
                                    <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                                    <th data-label="{{ __('membership_number') }}">{{ __('membership_number') }}</th>
                                    <th data-label="{{ __('amount_applied') }}">{{ __('amount_applied') }}</th>
                                    <th data-label="{{ __('purpose') }}">{{ __('purpose') }}</th>
                                    <th data-label="{{ __('applied_date') }}">{{ __('applied_date') }}</th>
                                    <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($loans as $loan)
                                <tr>
                                    <td data-label="{{ __('application_number') }}">{{ $loan->application_number }}</td>
                                    <td data-label="{{ __('member') }}">{{ $loan->user->name }}</td>
                                    <td data-label="{{ __('membership_number') }}">{{ $loan->user->membership_number }}</td>
                                    <td data-label="{{ __('amount_applied') }}" class="text-end">{{ number_format($loan->amount_applied, 2) }}</td>
                                    <td data-label="{{ __('purpose') }}">{{ Str::limit($loan->purpose, 30) }}</td>
                                    <td data-label="{{ __('applied_date') }}">{{ $loan->created_at->translatedFormat('d M Y') }}</td>
                                    <td data-label="{{ __('actions') }}">
                                        <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                            <a href="{{ route('admin.loans.show', $loan) }}"
                                               class="btn btn-outline-info" style="min-height: 44px; min-width: 44px;">
                                                <i class="fas fa-eye"></i> {{ __('view') }}
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="7" class="text-center py-4">{{ __('no_pending_loan_applications_found') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div class="d-flex justify-content-center mt-4">
                        {{ $loans->withQueryString()->links() }}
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