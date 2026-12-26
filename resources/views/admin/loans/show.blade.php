@extends('layouts.app')

@section('title', __('loan_application_details'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('loan_application_details') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.loans.index') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_list') }}
            </a>

            @if($loan->status == 'pending')
                @if(auth()->user()->hasRole('admin') && $loan->incomplete)
                    <a href="{{ route('admin.loans.complete', $loan) }}" class="btn btn-primary" style="min-height: 44px;">
                        <i class="fas fa-pen"></i> {{ __('lr_complete') }}
                    </a>
                @elseif(auth()->user()->hasRole('admin'))
                    <button type="button" class="btn btn-primary" onclick="openAssignTreasurerModal({{ $loan->id }})"
                            style="min-height: 44px;">
                        <i class="fas fa-user-tie"></i> {{ __('assign_treasurer') }}
                    </button>
                @endif
            @endif

            @if($loan->status == 'under_verification' && auth()->user()->hasRole('treasurer') && auth()->id() == $loan->treasurer_id)
                <button type="button" class="btn btn-info" data-bs-toggle="modal" data-bs-target="#verifyLoanModal"
                        style="min-height: 44px;">
                    <i class="fas fa-check-circle"></i> {{ __('verify_loan') }}
                </button>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectLoanModal"
                        style="min-height: 44px;">
                    <i class="fas fa-times"></i> {{ __('reject_loan') }}
                </button>
            @endif

            @if($loan->status == 'verified' && auth()->user()->hasRole('admin'))
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveLoanModal"
                        style="min-height: 44px;">
                    <i class="fas fa-check"></i> {{ __('approve_loan') }}
                </button>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectLoanModal"
                        style="min-height: 44px;">
                    <i class="fas fa-times"></i> {{ __('reject_loan') }}
                </button>
            @endif

            @if($loan->status == 'approved' && auth()->user()->hasRole('admin'))
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#disburseLoanModal"
                        style="min-height: 44px;">
                    <i class="fas fa-money-bill-wave"></i> {{ __('disburse_loan') }}
                </button>
            @endif

            @if($loan->status == 'disbursed' && auth()->user()->hasRole('admin'))
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#markCompletedModal"
                        style="min-height: 44px;">
                    <i class="fas fa-check-double"></i> {{ __('mark_completed') }}
                </button>
            @endif
        </div>
    </div>

    <!-- Status Banner -->
    <div class="row mb-4">
        <div class="col-12">
            @php
                $statusColors = [
                    'pending' => 'secondary',
                    'under_verification' => 'info',
                    'verified' => 'primary',
                    'approved' => 'success',
                    'rejected' => 'danger',
                    'disbursed' => 'primary',
                    'completed' => 'success',
                    'defaulted' => 'danger'
                ];
                $color = $statusColors[$loan->status] ?? 'secondary';
            @endphp
            <div class="alert alert-{{ $color }} mb-0">
                <strong>{{ __('status') }}:</strong> {{ translate_status($loan->status) }}
                @if($loan->status == 'pending' && $loan->incomplete)
                    - {{ __('lr_incomplete_text') }}
                @elseif($loan->status == 'approved' && $loan->approved_at)
                    - {{ __('approved_on') }} {{ $loan->approved_at->translatedFormat('d M Y H:i') }}
                    @if($loan->approver)
                        {{ __('by') }} {{ $loan->approver->name }}
                    @endif
                @elseif($loan->status == 'rejected' && $loan->rejected_at)
                    - {{ __('rejected_on') }} {{ $loan->rejected_at->translatedFormat('d M Y H:i') }}
                    @if($loan->rejector)
                        {{ __('by') }} {{ $loan->rejector->name }}
                    @endif
                @elseif($loan->status == 'verified' && $loan->verified_at)
                    - {{ __('verified_on') }} {{ $loan->verified_at->translatedFormat('d M Y H:i') }}
                    @if($loan->verifier)
                        {{ __('by') }} {{ $loan->verifier->name }}
                    @endif
                @elseif($loan->status == 'disbursed' && $loan->disbursed_at)
                    - {{ __('disbursed_on') }} {{ $loan->disbursed_at->translatedFormat('d M Y H:i') }}
                    @if($loan->disburser)
                        {{ __('by') }} {{ $loan->disburser->name }}
                    @endif
                @endif
            </div>
        </div>
    </div>

    <div class="row">
        <!-- Main Details - Full Width -->
        <div class="col-12">
            <!-- Member Information -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('member_information') }}</h6>
                </div>
                <div class="card-body">
                    @if($loan->user)
                    <div class="row">
                        <div class="col-12 col-md-6 mb-4 mb-md-0">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">{{ __('name') }}:</th>
                                    <td>
                                        <strong>{{ $loan->user->name }}</strong>
                                        @if($loan->user->membership_number)
                                            <br><small class="text-muted">#{{ $loan->user->membership_number }}</small>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ __('email') }}:</th>
                                    <td>{{ $loan->user->email }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('phone') }}:</th>
                                    <td>{{ $loan->user->phone_number ?? __('n_a') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('address') }}:</th>
                                    <td>{{ $loan->user->address ?? __('n_a') }}</td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">{{ __('member_since') }}:</th>
                                    <td>{{ $loan->user->created_at->translatedFormat('d M Y') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('status') }}:</th>
                                    <td>
                                        <span class="badge bg-{{ $loan->user->status === 'active' ? 'success' : 'warning' }} px-3 py-2">
                                            {{ __($loan->user->status ?? 'active') }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ __('roles') }}:</th>
                                    <td>
                                        @if($loan->user->roles && $loan->user->roles->count() > 0)
                                            @foreach($loan->user->roles as $role)
                                                <span class="badge bg-info px-3 py-2 me-1">{{ __($role->name) }}</span>
                                            @endforeach
                                        @else
                                            <span class="badge bg-secondary px-3 py-2">{{ __('member') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    @else
                    <p class="text-muted">{{ __('member_information_not_available') }}</p>
                    @endif
                </div>
            </div>

            <!-- Loan Details -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('loan_details') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-6 mb-4 mb-md-0">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="45%">{{ __('application_number') }}:</th>
                                    <td>{{ $loan->application_number ?? __('n_a') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('applied_date') }}:</th>
                                    <td>{{ $loan->created_at->translatedFormat('d M Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('purpose') }}:</th>
                                    <td>{{ $loan->purpose ?? __('not_specified') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('amount_applied') }}:</th>
                                    <td><strong>CDF {{ number_format($loan->amount_applied, 2) }}</strong></td>
                                </tr>
                                @if($loan->amount_approved)
                                <tr>
                                    <th>{{ __('amount_approved') }}:</th>
                                    <td><strong class="text-success">CDF {{ number_format($loan->amount_approved, 2) }}</strong></td>
                                </tr>
                                @endif
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless">
                                @if($loan->interest_rate)
                                <tr>
                                    <th width="45%">{{ __('interest_rate') }}:</th>
                                    <td>
                                        @if($loan->interest_rate_label)
                                            {{ $loan->interest_rate_label }}
                                        @else
                                            {{ number_format($loan->interest_rate, 2) }}% {{ __('per_annum') }}
                                        @endif
                                    </td>
                                </tr>
                                @endif
                                @if($loan->amortization_method)
                                <tr>
                                    <th>{{ __('amortization_method') }}:</th>
                                    <td>
                                        <span class="badge bg-info px-3 py-2">
                                            @if($loan->amortization_method == 'pato_ndogo')
                                                {{ __('pato_ndogo_method') }}
                                            @elseif($loan->amortization_method == 'french')
                                                {{ __('french_method') }}
                                            @elseif($loan->amortization_method == 'flat_rate')
                                                {{ __('flat_rate_method') }}
                                            @elseif($loan->amortization_method == 'constant_capital')
                                                {{ __('constant_capital_method') }}
                                            @else
                                                {{ __($loan->amortization_method) }}
                                            @endif
                                        </span>
                                    </td>
                                </tr>
                                @endif
                                @if($loan->repayment_frequency)
                                <tr>
                                    <th>{{ __('repayment_frequency') }}:</th>
                                    <td>
                                        <span class="badge bg-info px-3 py-2">
                                            @if($loan->repayment_frequency == 'daily')
                                                {{ __('daily') }}
                                            @elseif($loan->repayment_frequency == 'weekly')
                                                {{ __('weekly') }}
                                            @else
                                                {{ __('monthly') }}
                                            @endif
                                        </span>
                                    </td>
                                </tr>
                                @endif
                                @if($loan->duration_value)
                                <tr>
                                    <th>{{ __('duration') }}:</th>
                                    <td>
                                        {{ $loan->duration_value }}
                                        @if($loan->repayment_frequency == 'daily')
                                            {{ __('days') }}
                                        @elseif($loan->repayment_frequency == 'weekly')
                                            {{ __('weeks') }}
                                        @else
                                            {{ __('months') }}
                                        @endif
                                    </td>
                                </tr>
                                @elseif($loan->duration_months)
                                <tr>
                                    <th>{{ __('duration') }}:</th>
                                    <td>{{ $loan->duration_months }} {{ __('months') }}</td>
                                </tr>
                                @endif
                                @if($loan->monthly_repayment)
                                <tr>
                                    <th>{{ __('periodic_payment') }}:</th>
                                    <td><strong>CDF {{ number_format($loan->monthly_repayment, 2) }}</strong>
                                        @if($loan->repayment_frequency)
                                            <small class="text-muted ms-2">
                                                ({{ $loan->repayment_frequency == 'daily' ? __('daily') : ($loan->repayment_frequency == 'weekly' ? __('weekly') : __('monthly')) }})
                                            </small>
                                        @endif
                                    </td>
                                </tr>
                                @endif
                                @if($loan->total_repayable)
                                <tr>
                                    <th>{{ __('total_repayable') }}:</th>
                                    <td><strong>CDF {{ number_format($loan->total_repayable, 2) }}</strong></td>
                                </tr>
                                @endif
                                @if($loan->apply_late_penalty !== null)
                                <tr>
                                    <th>{{ __('apply_late_penalty') }}:</th>
                                    <td>
                                        <span class="badge bg-{{ $loan->apply_late_penalty ? 'success' : 'secondary' }} px-3 py-2">
                                            {{ $loan->apply_late_penalty ? __('yes') : __('no') }}
                                        </span>
                                    </td>
                                </tr>
                                @endif
                                @if($loan->late_penalty_amount)
                                <tr>
                                    <th>{{ __('late_penalty_amount') }}:</th>
                                    <td><strong>CDF {{ number_format($loan->late_penalty_amount, 2) }}</strong></td>
                                </tr>
                                @endif
                                @if($loan->first_payment_date)
                                <tr>
                                    <th>{{ __('first_payment') }}:</th>
                                    <td>{{ $loan->first_payment_date->translatedFormat('d M Y') }}</td>
                                </tr>
                                @endif
                                @if($loan->maturity_date)
                                <tr>
                                    <th>{{ __('maturity_date') }}:</th>
                                    <td>{{ $loan->maturity_date->translatedFormat('d M Y') }}</td>
                                </tr>
                                @endif
                            </table>
                        </div>
                    </div>

                    @if($loan->approval_notes)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-info">
                                <strong>{{ __('approval_notes') }}:</strong><br>
                                {{ $loan->approval_notes }}
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($loan->verification_notes)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-warning">
                                <strong>{{ __('verification_notes') }}:</strong><br>
                                {{ $loan->verification_notes }}
                            </div>
                        </div>
                    </div>
                    @endif

                    @if($loan->rejection_reason)
                    <div class="row mt-3">
                        <div class="col-12">
                            <div class="alert alert-danger">
                                <strong>{{ __('rejection_reason') }}:</strong><br>
                                {{ $loan->rejection_reason }}
                            </div>
                        </div>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Guarantors -->
            @if($loan->guarantors && $loan->guarantors->count() > 0)
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('guarantors') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('name') }}">{{ __('name') }}</th>
                                    <th data-label="{{ __('id_number') }}">{{ __('id_number') }}</th>
                                    <th data-label="{{ __('phone') }}">{{ __('phone') }}</th>
                                    <th data-label="{{ __('email') }}">{{ __('email') }}</th>
                                    <th data-label="{{ __('relationship') }}">{{ __('relationship') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    <th data-label="{{ __('documents') }}">{{ __('documents') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->guarantors as $index => $guarantor)
                                <tr>
                                    <td data-label="{{ __('name') }}">{{ $guarantor->name }}</td>
                                    <td data-label="{{ __('id_number') }}">{{ $guarantor->id_number ?? __('n_a') }}</td>
                                    <td data-label="{{ __('phone') }}">{{ $guarantor->phone ?? __('n_a') }}</td>
                                    <td data-label="{{ __('email') }}">{{ $guarantor->email ?? __('n_a') }}</td>
                                    <td data-label="{{ __('relationship') }}">{{ $guarantor->relationship ?? __('n_a') }}</td>
                                    <td data-label="{{ __('status') }}">
                                        @php
                                            $statusColors = [
                                                'pending' => 'warning',
                                                'approved' => 'success',
                                                'rejected' => 'danger'
                                            ];
                                            $statusColor = $statusColors[$guarantor->status] ?? 'secondary';
                                        @endphp
                                        <span class="badge bg-{{ $statusColor }} px-3 py-2">
                                            {{ __($guarantor->status ?? 'pending') }}
                                        </span>
                                        @if($guarantor->verified_at)
                                            <br><small class="text-muted">{{ __('verified') }}: {{ $guarantor->verified_at->translatedFormat('d M Y') }}</small>
                                        @endif
                                    </td>
                                    <td data-label="{{ __('documents') }}">
                                        @php
                                            $guarantorDocs = $loan->documents ? $loan->documents->where('guarantor_id', $guarantor->id) : collect();
                                        @endphp
                                        @if($guarantorDocs->count() > 0)
                                            <span class="badge bg-info px-3 py-2">{{ $guarantorDocs->count() }} {{ \Illuminate\Support\Str::plural(__('file'), $guarantorDocs->count()) }}</span>
                                        @else
                                            <span class="badge bg-secondary px-3 py-2">{{ __('no_docs') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif

            <!-- Collateral Information -->
            @if($loan->has_collateral)
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('collateral_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-4 mb-3 mb-md-0">
                            <strong>{{ __('type') }}:</strong> {{ __($loan->collateral_type) }}
                        </div>
                        <div class="col-12 col-md-4 mb-3 mb-md-0">
                            <strong>{{ __('value') }}:</strong> CDF {{ number_format($loan->collateral_value, 2) }}
                        </div>
                        <div class="col-12 mt-3">
                            <strong>{{ __('description') }}:</strong>
                            <p class="mb-0">{{ $loan->collateral_description }}</p>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Documents Section with Detailed View -->
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('supporting_documents') }}</h6>
                    @if($loan->documents && $loan->documents->count() > 0)
                        <span class="badge bg-info px-3 py-2">{{ $loan->documents->count() }} {{ \Illuminate\Support\Str::plural(__('file'), $loan->documents->count()) }}</span>
                    @endif
                </div>
                <div class="card-body">
                    @if($loan->documents && $loan->documents->count() > 0)
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-sm table-bordered">
                                <thead class="table-light">
                                    <tr>
                                        <th data-label="{{ __('document') }}">{{ __('document') }}</th>
                                        <th data-label="{{ __('category') }}">{{ __('category') }}</th>
                                        <th data-label="{{ __('size') }}">{{ __('size') }}</th>
                                        <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                        <th data-label="{{ __('linked_to') }}">{{ __('linked_to') }}</th>
                                        <th data-label="{{ __('uploaded') }}">{{ __('uploaded') }}</th>
                                        <th data-label="{{ __('action') }}">{{ __('action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($loan->documents as $document)
                                    <tr>
                                        <td data-label="{{ __('document') }}">
                                            <i class="fas {{ $document->file_icon }} me-2"></i>
                                            {{ Str::limit($document->document_name, 30) }}
                                            @if($document->description)
                                                <br><small class="text-muted">{{ $document->description }}</small>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('category') }}">
                                            <span class="badge bg-info px-3 py-2">{{ __('document_category_' . $document->category) }}</span>
                                        </td>
                                        <td data-label="{{ __('size') }}">{{ $document->formatted_size }}</td>
                                        <td data-label="{{ __('status') }}">
                                            @php
                                                $docStatusColors = [
                                                    'pending' => 'warning',
                                                    'verified' => 'success',
                                                    'rejected' => 'danger'
                                                ];
                                                $docStatusColor = $docStatusColors[$document->verification_status] ?? 'secondary';
                                            @endphp
                                            <span class="badge bg-{{ $docStatusColor }} px-3 py-2">
                                                {{ __($document->verification_status) }}
                                            </span>
                                            @if($document->verified_at)
                                                <br><small>{{ $document->verified_at->translatedFormat('d M Y') }}</small>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('linked_to') }}">
                                            @if($document->guarantor)
                                                {{ $document->guarantor->name }}
                                            @else
                                                <span class="text-muted">{{ __('loan_document') }}</span>
                                            @endif
                                        </td>
                                        <td data-label="{{ __('uploaded') }}">
                                            <small>{{ $document->created_at->translatedFormat('d M Y') }}</small><br>
                                            <small class="text-muted">{{ __('by') }} {{ $document->uploader->name ?? __('n_a') }}</small>
                                        </td>
                                        <td data-label="{{ __('action') }}">
                                            <a href="{{ route('loans.download-document', $document) }}"
                                               target="_blank"
                                               class="btn btn-sm btn-primary" style="min-height: 44px;">
                                                <i class="fas fa-download"></i> {{ __('view') }}
                                            </a>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <!-- Document Summary Cards -->
                        <div class="row g-3 mt-3">
                            <div class="col-6 col-md-3">
                                <div class="card bg-success text-white">
                                    <div class="card-body py-2">
                                        <small>{{ __('verified') }}</small>
                                        <h6>{{ $loan->documents->where('verification_status', 'verified')->count() }}</h6>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card bg-warning text-white">
                                    <div class="card-body py-2">
                                        <small>{{ __('pending') }}</small>
                                        <h6>{{ $loan->documents->where('verification_status', 'pending')->count() }}</h6>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card bg-danger text-white">
                                    <div class="card-body py-2">
                                        <small>{{ __('rejected') }}</small>
                                        <h6>{{ $loan->documents->where('verification_status', 'rejected')->count() }}</h6>
                                    </div>
                                </div>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="card bg-info text-white">
                                    <div class="card-body py-2">
                                        <small>{{ __('total_size') }}</small>
                                        <h6>{{ round($loan->documents->sum('file_size') / (1024 * 1024), 2) }} MB</h6>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @else
                        <div class="text-center py-4">
                            <i class="fas fa-file-upload fa-3x text-muted mb-3"></i>
                            <p class="text-muted mb-0">{{ __('no_documents_uploaded') }}</p>
                            <small class="text-muted">{{ __('documents_will_appear') }}</small>
                        </div>
                    @endif
                </div>
            </div>

            <!-- Amortization Schedule -->
            @include('partials.amortization-schedule', ['loan' => $loan])

            @include('partials.loan-surplus', ['loan' => $loan])

            <!-- Processing Information -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('processing_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-12 col-md-6 mb-4 mb-md-0">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="40%">{{ __('created_by') }}:</th>
                                    <td>
                                        @if($loan->creator)
                                            {{ $loan->creator->name }}
                                        @else
                                            <span class="text-muted">{{ __('system') }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <th>{{ __('created_at') }}:</th>
                                    <td>{{ $loan->created_at->translatedFormat('d M Y H:i') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('treasurer') }}:</th>
                                    <td>
                                        @if($loan->treasurer)
                                            {{ $loan->treasurer->name }}
                                        @else
                                            <span class="text-muted">{{ __('not_assigned') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless">
                                @if($loan->verified_by)
                                <tr>
                                    <th width="40%">{{ __('verified_by') }}:</th>
                                    <td>{{ $loan->verifier->name ?? __('n_a') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('verified_at') }}:</th>
                                    <td>{{ $loan->verified_at ? $loan->verified_at->translatedFormat('d M Y H:i') : __('n_a') }}</td>
                                </tr>
                                @endif
                                @if($loan->approved_by)
                                <tr>
                                    <th>{{ __('approved_by') }}:</th>
                                    <td>{{ $loan->approver->name ?? __('n_a') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('approved_at') }}:</th>
                                    <td>{{ $loan->approved_at ? $loan->approved_at->translatedFormat('d M Y H:i') : __('n_a') }}</td>
                                </tr>
                                @endif
                                @if($loan->disbursed_by)
                                <tr>
                                    <th>{{ __('disbursed_by') }}:</th>
                                    <td>{{ $loan->disburser->name ?? __('n_a') }}</td>
                                </tr>
                                <tr>
                                    <th>{{ __('disbursed_at') }}:</th>
                                    <td>{{ $loan->disbursed_at ? $loan->disbursed_at->translatedFormat('d M Y H:i') : __('n_a') }}</td>
                                </tr>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Activity Log -->
            @if(isset($loan->activities) && $loan->activities->count() > 0)
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('activity_log') }}</h6>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush">
                        @foreach($loan->activities as $activity)
                        <div class="list-group-item">
                            <div class="d-flex w-100 justify-content-between flex-wrap gap-2">
                                <small class="text-muted">{{ $activity->created_at->translatedFormat('d M Y H:i') }}</small>
                            </div>
                            <p class="mb-1">{{ $activity->description }}</p>
                            @if($activity->causer)
                                <small>{{ __('by') }} {{ $activity->causer->name }}</small>
                            @endif
                        </div>
                        @endforeach
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>

<!-- Assign Treasurer Modal (SINGLE MODAL) -->
<div class="modal fade" id="assignTreasurerModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form id="assignTreasurerForm" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('assign_treasurer') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="modal_treasurer_id" class="form-label">{{ __('select_treasurer') }}</label>
                        <select class="form-select" id="modal_treasurer_id" name="treasurer_id" required style="min-height: 44px;">
                            <option value="">{{ __('choose_treasurer') }}</option>
                            @foreach($treasurers ?? [] as $treasurer)
                                <option value="{{ $treasurer->id }}">{{ $treasurer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="alert alert-info mt-3">
                        <i class="fas fa-info-circle"></i>
                        {{ __('assign_treasurer_will_move_to_under_verification') }}
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px;">{{ __('assign') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Verify Loan Modal -->
<div class="modal fade" id="verifyLoanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.verify', $loan) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('verify_loan_application') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <i class="fas fa-info-circle"></i>
                        {{ __('please_verify_all_guarantors_collateral_documents') }}
                    </div>

                    <div class="form-group mb-3">
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="guarantors_verified" name="guarantors_verified" value="1" required>
                            <label class="form-check-label" for="guarantors_verified">
                                {{ __('i_confirm_all_guarantors_verified_valid') }}
                            </label>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="collateral_verified" name="collateral_verified" value="1" required>
                            <label class="form-check-label" for="collateral_verified">
                                {{ __('i_confirm_collateral_verified_valued_correctly') }}
                            </label>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <div class="form-check mb-3">
                            <input type="checkbox" class="form-check-input" id="documents_verified" name="documents_verified" value="1" required>
                            <label class="form-check-label" for="documents_verified">
                                {{ __('i_confirm_all_documents_reviewed_valid') }}
                            </label>
                        </div>
                    </div>

                    <div class="form-group mb-3">
                        <label for="verification_notes" class="form-label">{{ __('verification_notes') }}</label>
                        <textarea class="form-control" id="verification_notes" name="verification_notes"
                                  rows="4" required placeholder="{{ __('please_provide_details_of_verification') }}"
                                  style="min-height: 44px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-info" style="min-height: 44px;">{{ __('verify_loan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Approve Loan Modal -->
<div class="modal fade" id="approveLoanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-lg" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.approve', $loan) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('approve_loan_application') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="form-group mb-3">
                                <label for="amount_approved" class="form-label">{{ __('amount_to_approve_ugx') }}</label>
                                <input type="number" step="0.01" class="form-control" id="amount_approved"
                                       name="amount_approved" value="{{ $loan->amount_applied }}" required
                                       max="{{ $loan->amount_applied }}" min="1" style="min-height: 44px;">
                                <small class="text-muted">{{ __('maximum_amount') }}: CDF {{ number_format($loan->amount_applied, 2) }}</small>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-group mb-3">
                                <label for="interest_rate" class="form-label">{{ __('interest_rate_percent') }}</label>
                                <input type="number" step="any" class="form-control" id="interest_rate"
                                       name="interest_rate" value="12" required min="0" max="100" style="min-height: 44px;">
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="duration_value" class="form-label">{{ __('duration') }}</label>
                                <input type="number" class="form-control" id="duration_value"
                                       name="duration_value" value="12" required min="1" max="365" style="min-height: 44px;">
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="repayment_frequency" class="form-label">{{ __('repayment_frequency') }}</label>
                                <select class="form-select" id="repayment_frequency" name="repayment_frequency" required style="min-height: 44px;">
                                    <option value="daily">{{ __('daily') }}</option>
                                    <option value="weekly">{{ __('weekly') }}</option>
                                    <option value="monthly">{{ __('monthly') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="amortization_method" class="form-label">{{ __('amortization_method') }}</label>
                                <select class="form-select" id="amortization_method" name="amortization_method" required style="min-height: 44px;">
                                    <option value="pato_ndogo" selected>{{ __('pato_ndogo_method') }}</option>
                                    <option value="french">{{ __('french_method') }}</option>
                                    <option value="flat_rate">{{ __('flat_rate_method') }}</option>
                                    <option value="constant_capital">{{ __('constant_capital_method') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="form-group mb-3">
                                <label for="approval_notes" class="form-label">{{ __('approval_notes') }}</label>
                                <textarea class="form-control" id="approval_notes" name="approval_notes" rows="3"
                                          style="min-height: 44px;"></textarea>
                            </div>
                        </div>
                    </div>

                    <div class="alert alert-info mt-3">
                        <div class="row text-center">
                            <div class="col-12 col-md-4 mb-3 mb-md-0">
                                <strong><span id="paymentLabel2">{{ __('periodic_payment') }}:</span></strong><br>
                                <span id="estimatedMonthly">CDF 0</span>
                            </div>
                            <div class="col-12 col-md-4 mb-3 mb-md-0">
                                <strong>{{ __('total_interest') }}:</strong><br>
                                <span id="estimatedInterest">CDF 0</span>
                            </div>
                            <div class="col-12 col-md-4">
                                <strong>{{ __('total_repayable') }}:</strong><br>
                                <span id="estimatedTotal">CDF 0</span>
                            </div>
                        </div>
                    </div>

                    <!-- Adjusted Amount Field (Pato Ndogo Daily only) -->
                    <div class="row g-3 mt-3" id="adjustedAmountRow2" style="display: none;">
                        <div class="col-12 col-md-6">
                            <div class="form-group mb-3">
                                <label for="adjusted_daily_amount2" class="form-label">Montant ajusté / Arrondi (CDF) <span class="text-info">*</span></label>
                                <input type="number" step="0.01" class="form-control" id="adjusted_daily_amount2"
                                       name="adjusted_daily_amount" placeholder="Entrez le montant arrondi de l'échéance" min="1" style="min-height: 44px;">
                                <small class="text-muted">Arrondi à la centaine supérieure. Il ne peut pas être inférieur au montant théorique. L'écart est réglé à la fin du crédit.</small>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="form-group mb-3">
                                <label for="surplus_amount2" class="form-label">Écart (Surplus / Manquant)</label>
                                <input type="text" class="form-control" id="surplus_amount2" readonly style="min-height: 44px;">
                                <small class="text-muted" id="surplus_description2"></small>
                            </div>
                        </div>
                        <!-- Hidden fields for form submission -->
                        <input type="hidden" id="theoretical_daily_amount2" name="theoretical_daily_amount" value="">
                        <input type="hidden" id="total_surplus_amount2" name="total_surplus_amount" value="">
                        <input type="hidden" id="surplus_type2" name="surplus_type" value="">
                    </div>

                    <!-- Late Penalty Settings -->
                    <div class="row g-3 mt-3" id="latePenaltyRow2" style="display: none;">
                        <div class="col-12">
                            <div class="card border-warning">
                                <div class="card-header bg-warning text-dark py-2">
                                    <h6 class="m-0 font-weight-bold"><i class="fas fa-exclamation-triangle"></i> Paramètres de Pénalité de Retard</h6>
                                </div>
                                <div class="card-body">
                                    <div class="row g-3">
                                        <div class="col-12 col-md-6">
                                            <div class="form-group mb-3">
                                                <div class="form-check">
                                                    <input type="checkbox" class="form-check-input" id="apply_late_penalty2" name="apply_late_penalty" value="1" {{ old('apply_late_penalty', true) ? 'checked' : '' }}>
                                                    <label class="form-check-label" for="apply_late_penalty2">
                                                        <strong>Appliquer une pénalité de retard</strong>
                                                    </label>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="col-12 col-md-6">
                                            <div class="form-group mb-3">
                                                <label for="late_penalty_amount2" class="form-label">Montant de la pénalité (CDF)</label>
                                                <input type="number" step="1" class="form-control" id="late_penalty_amount2" name="late_penalty_amount" value="{{ old('late_penalty_amount', 2000) }}" min="0" style="min-height: 44px;">
                                                <small class="text-muted">{{ __('late_penalty_hint') }}</small>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-success" style="min-height: 44px;">{{ __('approve_loan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Disburse Loan Modal -->
<div class="modal fade" id="disburseLoanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.disburse', $loan) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('disburse_loan') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-info">
                        <strong>{{ __('loan_details') }}:</strong><br>
                        {{ __('amount') }}: CDF {{ number_format($loan->amount_approved, 2) }}<br>
                        {{ __('member') }}: {{ $loan->user->name }}<br>
                        {{ __('disbursement_date') }}: {{ now()->translatedFormat('d M Y') }}
                    </div>

                    <div class="form-group mb-3">
                        <label for="disbursement_method" class="form-label">{{ __('disbursement_method') }}</label>
                        <select class="form-select" id="disbursement_method" name="disbursement_method" required style="min-height: 44px;">
                            <option value="cash">{{ __('cash') }}</option>
                            <option value="bank_transfer">{{ __('bank_transfer') }}</option>
                            <option value="mobile_money">{{ __('mobile_money') }}</option>
                        </select>
                    </div>

                    <div class="form-group mb-3">
                        <label for="disbursement_notes" class="form-label">{{ __('notes') }}</label>
                        <textarea class="form-control" id="disbursement_notes" name="disbursement_notes" rows="3"
                                  style="min-height: 44px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px;">{{ __('confirm_disburse') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Loan Modal -->
<div class="modal fade" id="rejectLoanModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.reject', $loan) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('reject_loan_application') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="rejection_reason" class="form-label">{{ __('rejection_reason') }}</label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason"
                                  rows="4" required placeholder="{{ __('please_provide_reason_for_rejection') }}"
                                  style="min-height: 44px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-danger" style="min-height: 44px;">{{ __('reject_loan') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Mark Completed Modal -->
<div class="modal fade" id="markCompletedModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.loans.mark-completed', $loan) }}" method="POST">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title">{{ __('mark_loan_as_completed') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i>
                        {{ __('are_you_sure_mark_completed') }}
                    </div>
                    <p>{{ __('this_action_will_close_loan') }}</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-success" style="min-height: 44px;">{{ __('mark_as_completed') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Loan calculator for approve modal
    document.addEventListener('DOMContentLoaded', function() {
        const amountInput = document.getElementById('amount_approved');
        const interestInput = document.getElementById('interest_rate');
        const durationInput = document.getElementById('duration_value');
        const frequencyInput = document.getElementById('repayment_frequency');
        const amortizationInput = document.getElementById('amortization_method');

        let calculatedPeriodicPayment2 = 0; // Store for adjusted amount calculation

        if (amountInput && interestInput && durationInput && frequencyInput && amortizationInput) {
            function calculateLoan() {
                const amount = parseFloat(amountInput.value) || 0;
                const rate = parseFloat(interestInput.value) || 0;
                const duration = parseInt(durationInput.value) || 1;
                const frequency = frequencyInput.value || 'monthly';
                const amortizationMethod = amortizationInput.value || 'french';

                if (amount <= 0 || duration < 1) {
                    return;
                }

                // AUTO-CALCULATE INTEREST RATE for Daily Flat Rate
                // When frequency is daily AND amortization is flat_rate: Taux (%) = (Durée en jours / 30) * 10%
                let calculatedRate = rate;
                let isAutoCalculatedRate = false;
                // Pato Ndogo sets its own rate, above 100% for long loans
                interestInput.readOnly = amortizationMethod === 'pato_ndogo';
                interestInput.max = interestInput.readOnly ? '' : 100;

                if (amortizationMethod === 'pato_ndogo' || (frequency === 'daily' && amortizationMethod === 'flat_rate')) {
                    // 10% per month of 30 days
                    calculatedRate = (duration * { daily: 1, weekly: 7, monthly: 30 }[frequency] / 30) * 10;
                    // Update the UI field
                    interestInput.value = calculatedRate.toFixed(2);
                    isAutoCalculatedRate = true;
                }

                // Validate rate only if not auto-calculated
                if (!isAutoCalculatedRate && calculatedRate <= 0) {
                    return;
                }

                const annualRate = calculatedRate / 100;
                let periodicRate, periods;

                switch (frequency) {
                    case 'daily':
                        periodicRate = annualRate / 365;
                        periods = duration;
                        break;
                    case 'weekly':
                        periodicRate = annualRate / 52;
                        periods = duration;
                        break;
                    case 'monthly':
                    default:
                        periodicRate = annualRate / 12;
                        periods = duration;
                        break;
                }

                let periodicPayment, totalInterest, totalPayment;
                let remainingBalance = amount;

                switch (amortizationMethod) {
                    case 'flat_rate':
                    case 'pato_ndogo':
                        if (frequency === 'daily' || amortizationMethod === 'pato_ndogo') {
                            // DAILY FLAT RATE: Special calculation per requirements
                            // Intérêt Total = Capital × Taux (%)
                            // Montant Total = Capital + Intérêt Total
                            // Paiement Journalier = Montant Total / Nombre de Jours
                            // Part Capital journalier = Capital / Nombre de jours
                            // Part Intérêt journalier = Intérêt Total / Nombre de jours
                            totalInterest = amount * annualRate;
                            totalPayment = amount + totalInterest;
                            periodicPayment = totalPayment / periods;
                        } else {
                            // Regular flat rate (weekly/monthly)
                            const periodicPrincipal = amount / periods;
                            const periodicInterest = amount * periodicRate;
                            periodicPayment = periodicPrincipal + periodicInterest;
                            totalInterest = periodicInterest * periods;
                            totalPayment = amount + totalInterest;
                        }
                        break;

                    case 'constant_capital':
                        // Constant Capital: Fixed principal, declining interest
                        const fixedPrincipal = amount / periods;
                        periodicPayment = fixedPrincipal + (amount * periodicRate); // First payment
                        // Calculate total interest
                        totalInterest = 0;
                        remainingBalance = amount;
                        for (let i = 1; i <= periods; i++) {
                            totalInterest += remainingBalance * periodicRate;
                            remainingBalance -= fixedPrincipal;
                        }
                        totalPayment = amount + totalInterest;
                        break;

                    case 'french':
                    default:
                        // French (Standard amortization): Constant payment
                        if (periodicRate === 0) {
                            periodicPayment = amount / periods;
                        } else {
                            periodicPayment = amount * periodicRate * Math.pow(1 + periodicRate, periods) / (Math.pow(1 + periodicRate, periods) - 1);
                        }
                        totalPayment = periodicPayment * periods;
                        totalInterest = totalPayment - amount;
                        break;
                }

                // Store calculated periodic payment for adjusted amount feature
                calculatedPeriodicPayment2 = periodicPayment;

                // Show/hide adjusted amount row for Pato Ndogo
                const adjustedRow = document.getElementById('adjustedAmountRow2');
                if (amortizationMethod === 'pato_ndogo') {
                    adjustedRow.style.display = 'flex';
                    // The amount chosen with the request, while its terms are the same; otherwise rounded up to the next 100
                    const chosen = @js(['adjusted' => (float) $loan->adjusted_daily_amount, 'amount' => (float) $loan->amount_applied, 'duration' => (int) $loan->duration_value, 'frequency' => $loan->repayment_frequency]);
                    const sameTerms = chosen.adjusted > 0 && chosen.amount === amount && chosen.duration === duration && chosen.frequency === frequency;
                    document.getElementById('adjusted_daily_amount2').value = sameTerms ? chosen.adjusted : Math.ceil(Number(periodicPayment.toFixed(2)) / 100) * 100;
                    // Trigger surplus calculation
                    calculateSurplus2();
                } else {
                    adjustedRow.style.display = 'none';
                }

                // Show/hide late penalty row for daily flat_rate/pato_ndogo
                const latePenaltyRow = document.getElementById('latePenaltyRow2');
                if ((amortizationMethod === 'flat_rate' || amortizationMethod === 'pato_ndogo') && frequency === 'daily') {
                    latePenaltyRow.style.display = 'block';
                } else {
                    latePenaltyRow.style.display = 'none';
                }

                // Update label based on frequency
                const frequencyLabels = {
                    'daily': '{{ __('daily_payment') }}',
                    'weekly': '{{ __('weekly_payment') }}',
                    'monthly': '{{ __('monthly_payment') }}'
                };

                document.getElementById('paymentLabel2').textContent = (frequencyLabels[frequency] || frequencyLabels['monthly']) + ':';

                document.getElementById('estimatedMonthly').textContent = 'CDF ' + Math.round(periodicPayment).toLocaleString();
                document.getElementById('estimatedInterest').textContent = 'CDF ' + Math.round(totalInterest).toLocaleString();
                document.getElementById('estimatedTotal').textContent = 'CDF ' + Math.round(totalPayment).toLocaleString();
            }

            // Surplus/Shortfall calculation for adjusted amount
            function calculateSurplus2() {
                const theoreticalAmount = calculatedPeriodicPayment2;
                const adjustedAmount = parseFloat(document.getElementById('adjusted_daily_amount2').value) || 0;
                const surplusInput = document.getElementById('surplus_amount2');
                const surplusDesc = document.getElementById('surplus_description2');

                if (adjustedAmount > 0) {
                    const duration = parseInt(document.getElementById('duration_value').value) || 1;
                    const difference = (adjustedAmount - theoreticalAmount) * duration;
                    const absDiff = Math.abs(difference);

                    if (difference > 0) {
                        surplusInput.value = 'CDF ' + absDiff.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' (Surplus total)';
                        surplusInput.className = 'form-control text-success';
                        surplusDesc.textContent = 'Surplus total à rembourser au membre ou transférer à l\'épargne à la clôture';
                        surplusDesc.className = 'text-success';
                        document.getElementById('surplus_type2').value = 'surplus';
                    } else if (difference < 0) {
                        surplusInput.value = 'CDF ' + absDiff.toLocaleString(undefined, {minimumFractionDigits: 2, maximumFractionDigits: 2}) + ' (Manquant total)';
                        surplusInput.className = 'form-control text-danger';
                        surplusDesc.textContent = 'Manquant total à collecter du membre à la clôture';
                        surplusDesc.className = 'text-danger';
                        document.getElementById('surplus_type2').value = 'shortfall';
                    } else {
                        surplusInput.value = 'CDF 0 (Équilibré)';
                        surplusInput.className = 'form-control text-info';
                        surplusDesc.textContent = 'Montant ajusté équivaut au montant théorique';
                        surplusDesc.className = 'text-info';
                        document.getElementById('surplus_type2').value = 'none';
                    }

                    // Populate hidden fields for form submission
                    document.getElementById('theoretical_daily_amount2').value = theoreticalAmount.toFixed(2);
                    document.getElementById('total_surplus_amount2').value = absDiff.toFixed(2);
                } else {
                    surplusInput.value = '';
                    surplusDesc.textContent = '';
                    document.getElementById('surplus_type2').value = '';
                    document.getElementById('theoretical_daily_amount2').value = '';
                    document.getElementById('total_surplus_amount2').value = '';
                }
            }

            // Event listener for adjusted amount input
            document.getElementById('adjusted_daily_amount2').addEventListener('input', calculateSurplus2);

            amountInput.addEventListener('input', calculateLoan);
            interestInput.addEventListener('input', calculateLoan);
            durationInput.addEventListener('input', calculateLoan);
            frequencyInput.addEventListener('change', calculateLoan);
            amortizationInput.addEventListener('change', calculateLoan);

            // Initial calculation
            calculateLoan();
        }
    });

    // Function to open assign treasurer modal with dynamic action
    function openAssignTreasurerModal(loanId) {
        const form = document.getElementById('assignTreasurerForm');
        form.action = `/admin/loans/${loanId}/assign-treasurer`;

        // Clear previous selection
        const select = document.getElementById('modal_treasurer_id');
        if (select) {
            select.value = '';
        }

        // Show the modal using jQuery
        $('#assignTreasurerModal').modal('show');
    }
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

    /* Modal responsive */
    @media (max-width: 575.98px) {
        .modal-dialog {
            margin: 0.5rem;
        }
        .modal-header, .modal-body, .modal-footer {
            padding: 1rem;
        }
    }
</style>
@endpush
