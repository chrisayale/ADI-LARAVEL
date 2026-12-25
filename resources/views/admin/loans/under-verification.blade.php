@extends('layouts.app')

@section('title', __('loan_applications_under_verification'))

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="row">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white border-0 py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <h3 class="card-title mb-0">{{ __('loan_applications_under_verification') }}</h3>
                    <div class="card-tools d-flex flex-wrap gap-2">
                        <!-- Filter by Treasurer -->
                        <form method="GET" action="{{ route('admin.loans.under-verification') }}" class="d-inline-block">
                            <label for="treasurer_id" class="form-label visually-hidden">{{ __('filter_by_treasurer') }}</label>
                            <select name="treasurer_id" id="treasurer_id" class="form-select form-select-sm d-inline-block" style="width: auto; min-height: 44px;" onchange="this.form.submit()">
                                <option value="">{{ __('all_treasurers') }}</option>
                                @foreach($treasurers as $treasurer)
                                    <option value="{{ $treasurer->id }}" {{ request('treasurer_id') == $treasurer->id ? 'selected' : '' }}>
                                        {{ $treasurer->name }}
                                    </option>
                                @endforeach
                            </select>
                        </form>
                    </div>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered table-striped table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('application_number') }}">{{ __('application_number') }}</th>
                                    <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                                    <th data-label="{{ __('amount_applied') }}">{{ __('amount_applied') }}</th>
                                    <th data-label="{{ __('treasurer') }}">{{ __('treasurer') }}</th>
                                    <th data-label="{{ __('assigned_date') }}">{{ __('assigned_date') }}</th>
                                    <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($loans as $loan)
                                <tr>
                                    <td data-label="{{ __('application_number') }}">{{ $loan->application_number }}</td>
                                    <td data-label="{{ __('member') }}">{{ $loan->user->name }}</td>
                                    <td data-label="{{ __('amount_applied') }}" class="text-end">{{ number_format($loan->amount_applied, 2) }}</td>
                                    <td data-label="{{ __('treasurer') }}">
                                        @if($loan->treasurer)
                                            <span class="badge bg-info px-3 py-2">{{ $loan->treasurer->name }}</span>
                                        @else
                                            <span class="badge bg-warning px-3 py-2">{{ __('not_assigned') }}</span>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('assigned_date') }}">{{ $loan->assigned_at ? $loan->assigned_at->translatedFormat('d M Y') : '-' }}</td>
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
                                    <td colspan="6" class="text-center py-4">{{ __('no_loans_under_verification_found') }}</td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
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