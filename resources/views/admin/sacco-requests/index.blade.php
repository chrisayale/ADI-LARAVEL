@extends('layouts.app')

@section('title', __('sacco_requests'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('sacco_requests') }}</h1>
    </div>

    <!-- Status Filters -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_by_status') }}</h6>
                </div>
                <div class="card-body">
                    <div class="btn-group flex-wrap" role="group" aria-label="Status filter">
                        <a href="{{ route('admin.request-sacco.index', ['status' => 'all']) }}"
                           class="btn btn-outline-secondary {{ request()->input('status') == 'all' ? 'active' : '' }}" style="min-height: 44px;">
                            {{ __('all') }}
                        </a>
                        <a href="{{ route('admin.request-sacco.index', ['status' => 'pending']) }}"
                           class="btn btn-outline-warning {{ request()->input('status') == 'pending' ? 'active' : '' }}" style="min-height: 44px;">
                            {{ __('pending') }}
                        </a>
                        <a href="{{ route('admin.request-sacco.index', ['status' => 'approved']) }}"
                           class="btn btn-outline-success {{ request()->input('status') == 'approved' ? 'active' : '' }}" style="min-height: 44px;">
                            {{ __('approved') }}
                        </a>
                        <a href="{{ route('admin.request-sacco.index', ['status' => 'rejected']) }}"
                           class="btn btn-outline-danger {{ request()->input('status') == 'rejected' ? 'active' : '' }}" style="min-height: 44px;">
                            {{ __('rejected') }}
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Requests Table -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('sacco_requests_list') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered" id="dataTable" width="100%" cellspacing="0">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('sacco_name') }}">{{ __('sacco_name') }}</th>
                                    <th data-label="{{ __('applicant') }}">{{ __('applicant') }}</th>
                                    <th data-label="{{ __('location') }}">{{ __('location') }}</th>
                                    <th data-label="{{ __('mobile_money_phone') }}">{{ __('mobile_money_phone') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    <th data-label="{{ __('submission_date') }}">{{ __('submission_date') }}</th>
                                    <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if($requests->isEmpty())
                                    <tr>
                                        <td colspan="7" class="text-center">{{ __('no_sacco_requests_found') }}</td>
                                    </tr>
                                @else
                                    @foreach($requests as $request)
                                        <tr>
                                            <td data-label="{{ __('sacco_name') }}">{{ $request->name }}</td>
                                            <td data-label="{{ __('applicant') }}">
                                                <div class="font-weight-bold">{{ $request->applicant_name }}</div>
                                                <div class="text-muted small">{{ $request->applicant_phone }}</div>
                                            </td>
                                            <td data-label="{{ __('location') }}">
                                                <div class="text-sm">{{ $request->province }}, {{ $request->territory }}, {{ $request->city_village }}</div>
                                                @if($request->address)
                                                    <div class="text-muted small">{{ $request->address }}</div>
                                                @endif
                                            </td>
                                            <td data-label="{{ __('mobile_money_phone') }}">{{ $request->phone_number }}</td>
                                            <td data-label="{{ __('status') }}">
                                                @switch($request->status)
                                                    @case('pending')
                                                        <span class="badge bg-warning text-dark px-3 py-2">{{ translate_status('pending') }}</span>
                                                    @break
                                                    @case('approved')
                                                        <span class="badge bg-success px-3 py-2">{{ translate_status('approved') }}</span>
                                                    @break
                                                    @case('rejected')
                                                        <span class="badge bg-danger px-3 py-2">{{ translate_status('rejected') }}</span>
                                                    @break
                                                    @default
                                                        <span class="badge bg-info px-3 py-2">{{ ucfirst($request->status) }}</span>
                                                @endswitch
                                            </td>
                                            <td data-label="{{ __('submission_date') }}">{{ $request->created_at->format('d/m/Y H:i') }}</td>
                                            <td data-label="{{ __('actions') }}">
                                                <div class="d-flex flex-wrap justify-content-center gap-1">
                                                    <a href="{{ route('admin.request-sacco.show', $request->id) }}"
                                                       class="btn btn-sm btn-info" style="min-height: 44px; min-width: 44px;">
                                                        <i class="fas fa-eye"></i> <span class="d-none d-sm-inline">{{ __('view') }}</span>
                                                    </a>
                                                    @if($request->status == 'pending')
                                                        <a href="{{ route('admin.request-sacco.approve', $request->id) }}"
                                                           class="btn btn-sm btn-success" style="min-height: 44px; min-width: 44px;">
                                                            <i class="fas fa-check"></i> <span class="d-none d-sm-inline">{{ __('approve') }}</span>
                                                        </a>
                                                        <a href="{{ route('admin.request-sacco.reject', $request->id) }}"
                                                           class="btn btn-sm btn-danger" style="min-height: 44px; min-width: 44px;">
                                                            <i class="fas fa-times"></i> <span class="d-none d-sm-inline">{{ __('reject') }}</span>
                                                        </a>
                                                    @elseif($request->status == 'approved')
                                                        @php
                                                            $sacco = $request->sacco;
                                                        @endphp
                                                        @if($sacco)
                                                            @php
                                                                $isActive = $sacco->status === 'active';
                                                                $statusText = $isActive ? __('deactivate') : __('activate');
                                                                $statusConfirmText = $isActive ? __('deactivate') : __('activate');
                                                            @endphp
                                                            <form action="{{ route('super-admin.sacos.toggle-status', $sacco->id) }}" method="POST" class="d-inline">
                                                                @csrf
                                                                <button type="submit" class="btn btn-sm me-1 {{ $isActive ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                                                        onclick="return confirm('{{ __('confirm_toggle_status', ['action' => strtolower($statusText)] ) }}');" style="min-height: 44px; min-width: 44px;">
                                                                    <i class="fas {{ $isActive ? 'fa-times' : 'fa-check' }}"></i> <span class="d-none d-sm-inline">{{ $statusConfirmText }}</span>
                                                                </button>
                                                            </form>
                                                        @endif
                                                    @endif
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Pagination -->
    <div class="row">
        <div class="col-12">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <p class="text-muted small mb-0">
                        {{ __('showing_entries', ['first' => $requests->firstItem(), 'last' => $requests->lastItem(), 'total' => $requests->total()]) }}
                    </p>
                </div>
                <div>
                    {{ $requests->links() }}
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    $(document).ready(function() {
        // Initialize DataTables if needed
        // $('#dataTable').DataTable();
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
        .form-check-input {
            min-height: 20px;
            min-width: 20px;
        }
    }

    /* Select2 custom styles */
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
@endpush