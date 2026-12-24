@extends('layouts.app')

@section('title', __('sacco_request_details'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('sacco_request_details') }}</h1>
        <a href="{{ route('admin.request-sacco.index') }}" class="btn btn-secondary" style="min-height: 44px;">
            <i class="fas fa-arrow-left"></i> {{ __('back_to_list') }}
        </a>
    </div>

    <!-- Request Details -->
    @include('partials.official-credentials')

    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-6 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="m-0 font-weight-bold">{{ __('sacco_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __('sacco_name') }}"><strong>{{ __('sacco_name') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->name }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('mobile_money_phone') }}"><strong>{{ __('mobile_money_phone') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->phone_number }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('official_email') }}"><strong>{{ __('official_email') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->email ?? __('not_provided') }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('location') }}"><strong>{{ __('location') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->province }}, {{ $requestSacco->territory }}, {{ $requestSacco->city_village }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('detailed_address') }}"><strong>{{ __('detailed_address') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->address ?? __('not_provided') }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-info text-white">
                    <h6 class="m-0 font-weight-bold">{{ __('applicant_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __('applicant_name') }}"><strong>{{ __('applicant_name') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->applicant_name }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('applicant_role') }}"><strong>{{ __('applicant_role') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->applicant_role }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('applicant_email') }}"><strong>{{ __('applicant_email') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->applicant_email ?? __('not_provided') }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('applicant_phone') }}"><strong>{{ __('applicant_phone') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->applicant_phone }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-6 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-secondary text-white">
                    <h6 class="m-0 font-weight-bold">{{ __('status_timeline') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __('status') }}"><strong>{{ __('status') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">
                                        @switch($requestSacco->status)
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
                                                <span class="badge bg-info px-3 py-2">{{ ucfirst($requestSacco->status) }}</span>
                                        @endswitch
                                    </td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __('submission_date') }}"><strong>{{ __('submission_date') }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $requestSacco->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                                @if($requestSacco->reviewed_at)
                                    <tr>
                                        <td data-label="{{ __('review_date') }}"><strong>{{ __('review_date') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $requestSacco->reviewed_at->format('d/m/Y H:i') }}</td>
                                    </tr>
                                @endif
                                @if($requestSacco->reviewed_by)
                                    <tr>
                                        <td data-label="{{ __('reviewed_by') }}"><strong>{{ __('reviewed_by') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $requestSacco->reviewer->name ?? 'N/A' }}</td>
                                    </tr>
                                @endif
                                @if($requestSacco->status === 'approved' && $requestSacco->sacco)
                                    <tr>
                                        <td data-label="{{ __('unique_sacco_code') }}"><strong>{{ __('unique_sacco_code') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">
                                            <a href="{{ route('super-admin.sacos.official-account', $requestSacco->sacco) }}">{{ $requestSacco->code }}</a>
                                            <div class="small text-muted">{{ $requestSacco->sacco->official_email }}</div>
                                        </td>
                                    </tr>
                                @endif
                                @if($requestSacco->rejection_reason)
                                    <tr>
                                        <td data-label="{{ __('rejection_reason') }}"><strong>{{ __('rejection_reason') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $requestSacco->rejection_reason }}</td>
                                    </tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        @if($requestSacco->description)
        <div class="col-12 col-xl-6 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-dark text-white">
                    <h6 class="m-0 font-weight-bold">{{ __('reason_description') }}</h6>
                </div>
                <div class="card-body">
                    <p class="mb-0">{!! nl2br(e($requestSacco->description)) !!}</p>
                </div>
            </div>
        </div>
        @endif
    </div>

    <!-- Actions -->
    @if($requestSacco->status == 'pending')
    <div class="card shadow">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('actions') }}</h6>
        </div>
        <div class="card-body">
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('admin.request-sacco.approve', $requestSacco->id) }}" class="btn btn-success" style="min-height: 44px;">
                    <i class="fas fa-check"></i> {{ __('approve') }}
                </a>
                <a href="{{ route('admin.request-sacco.reject', $requestSacco->id) }}" class="btn btn-danger" style="min-height: 44px;">
                    <i class="fas fa-times"></i> {{ __('reject') }}
                </a>
            </div>
        </div>
    </div>
    @endif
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
        .form-check-input {
            min-height: 20px;
            min-width: 20px;
        }
    }
</style>
@endpush