@extends('layouts.app')

@section('title', __('user_details', ['name' => $user->name]))

@section('content')
@include('partials.whatsapp-invite', ['user' => $user])
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('user_details', ['name' => $user->name]) }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_list') }}
            </a>
            <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-primary" style="min-height: 44px;">
                <i class="fas fa-edit"></i> {{ __('edit_user') }}
            </a>
            <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteUserModal"
                    {{ ($activeLoans > 0) ? 'disabled' : '' }} style="min-height: 44px;">
                <i class="fas fa-trash"></i> {{ __('delete_user') }}
            </button>
        </div>
    </div>

    <!-- Status Banner -->
    <div class="row mb-4">
        <div class="col-12">
            @php
                $statusColors = [
                    'active' => 'success',
                    'inactive' => 'warning',
                    'suspended' => 'danger',
                    'pending' => 'info'
                ];
                $color = $statusColors[$user->status] ?? 'secondary';
            @endphp
            <div class="alert alert-{{ $color }} mb-0 d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center gap-3">
                <div>
                    <strong>{{ __('account_status') }}:</strong> {{ translate_status($user->status) }}
                    @if($user->email_verified_at)
                        <span class="ms-2 badge bg-success">{{ __('email_verified') }}</span>
                    @else
                        <span class="ms-2 badge bg-warning">{{ __('email_not_verified') }}</span>
                    @endif
                </div>
                <div>
                    <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-{{ $user->status === 'active' ? 'warning' : 'success' }}" style="min-height: 44px;">
                            <i class="fas fa-{{ $user->status === 'active' ? 'pause' : 'play' }}"></i>
                            {{ $user->status === 'active' ? __('deactivate') : __('activate') }}
                        </button>
                    </form>
                </div>
            </div>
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

        <div class="col-6 col-xl-3">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('active_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeLoans }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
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
                                {{ __('total_loans') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalLoans }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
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
                                {{ __('member_since') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ $user->membership_date ? $user->membership_date->translatedFormat('d M Y') : $user->created_at->translatedFormat('d M Y') }}
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-calendar fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Main Details Column -->
        <div class="col-12 col-lg-8">
            <!-- Personal Information Card -->
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('personal_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('full_name') }}"><strong>{{ __('full_name') }}:</strong></td>
                                        <td data-label="{{ __('value') }}"><strong>{{ $user->name }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('email_address') }}"><strong>{{ __('email_address') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->email }}</td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('phone_number') }}"><strong>{{ __('phone_number') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->phone_number ?? __('n_a') }}</td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('national_id_passport') }}"><strong>{{ __('national_id_passport') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->national_id ?? __('n_a') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('address') }}"><strong>{{ __('address') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->address ?? __('n_a') }}</td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('user_type') }}"><strong>{{ __('user_type') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">
                                            @foreach($user->roles as $role)
                                                <span class="badge bg-info px-3 py-2">{{ translate_status($role->name) }}</span>
                                            @endforeach
                                        </td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('last_login') }}"><strong>{{ __('last_login') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->last_login_at ? $user->last_login_at->translatedFormat('d M Y H:i') : __('never') }}</td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('registered_on') }}"><strong>{{ __('registered_on') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->created_at->translatedFormat('d M Y H:i') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Member Specific Information (if user is member) -->
            @if($user->hasRole('member'))
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('membership_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('membership_number') }}"><strong>{{ __('membership_number') }}:</strong></td>
                                        <td data-label="{{ __('value') }}"><strong>{{ $user->membership_number ?? __('n_a') }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('membership_date') }}"><strong>{{ __('membership_date') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->membership_date ? $user->membership_date->translatedFormat('d M Y') : __('n_a') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('total_savings') }}"><strong>{{ __('total_savings') }}:</strong></td>
                                        <td data-label="{{ __('value') }}"><strong>CDF {{ number_format($totalSavings, 2) }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('active_loans') }}"><strong>{{ __('active_loans') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $activeLoans }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Treasurer Specific Information (if user is treasurer) -->
            @if($user->hasRole('treasurer'))
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('employment_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('employee_id') }}"><strong>{{ __('employee_id') }}:</strong></td>
                                        <td data-label="{{ __('value') }}"><strong>{{ $user->employee_id ?? __('n_a') }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('position') }}"><strong>{{ __('position') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->position ?? __('n_a') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('employment_date') }}"><strong>{{ __('employment_date') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->employment_date ? $user->employment_date->translatedFormat('d M Y') : __('n_a') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Collector Specific Information (if user is collector) -->
            @if($user->hasRole('collector'))
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('employment_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('employee_id') }}"><strong>{{ __('employee_id') }}:</strong></td>
                                        <td data-label="{{ __('value') }}"><strong>{{ $user->employee_id ?? __('n_a') }}</strong></td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('position') }}"><strong>{{ __('position') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->position ?? __('n_a') }}</td>
                                    </tr>
                                    <tr>
                                        <td data-label="{{ __('collection_zone') }}"><strong>{{ __('collection_zone') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->collection_zone ?? __('n_a') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                        <div class="col-12 col-md-6">
                            <table class="table table-borderless table-responsive table-responsive-custom">
                                <tbody>
                                    <tr>
                                        <td data-label="{{ __('employment_date') }}"><strong>{{ __('employment_date') }}:</strong></td>
                                        <td data-label="{{ __('value') }}">{{ $user->employment_date ? $user->employment_date->translatedFormat('d M Y') : __('n_a') }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Next of Kin Information (for all users) -->
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('next_of_kin_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <strong>{{ __('next_of_kin_name') }}:</strong><br>
                            {{ $user->next_of_kin_name ?? __('n_a') }}
                        </div>
                        <div class="col-12 col-md-4">
                            <strong>{{ __('next_of_kin_phone') }}:</strong><br>
                            {{ $user->next_of_kin_phone ?? __('n_a') }}
                        </div>
                        <div class="col-12 col-md-4">
                            <strong>{{ __('relationship') }}:</strong><br>
                            {{ $user->next_of_kin_relationship ?? __('n_a') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Loan Applications -->
            @if($user->loanApplications && $user->loanApplications->count() > 0)
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_loan_applications') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('application_number') }}">{{ __('application_number') }}</th>
                                    <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                    <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    <th data-label="{{ __('applied_date') }}">{{ __('applied_date') }}</th>
                                    <th data-label="{{ __('action') }}">{{ __('action') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($user->loanApplications->take(5) as $loan)
                                <tr>
                                    <td data-label="{{ __('application_number') }}">{{ $loan->application_number }}</td>
                                    <td data-label="{{ __('amount') }}>CDF {{ number_format($loan->amount_applied, 2) }}</td>
                                    <td data-label="{{ __('status') }}">
                                        @php
                                            $statusColors = [
                                                'pending' => 'warning',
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
                                        <span class="badge bg-{{ $color }} px-3 py-2">{{ translate_status($loan->status) }}</span>
                                    </td>
                                    <td data-label="{{ __('applied_date') }}">{{ $loan->created_at->translatedFormat('d M Y') }}</td>
                                    <td data-label="{{ __('action') }}">
                                        <a href="{{ route('admin.loans.show', $loan) }}" class="btn btn-sm btn-info" style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    @if($user->loanApplications->count() > 5)
                    <div class="text-center mt-3">
                        <a href="#" class="btn btn-link">{{ __('view_all_loans') }}</a>
                    </div>
                    @endif
                </div>
            </div>
            @endif

            <!-- Recent Savings Transactions -->
            @if($user->savingsTransactions && $user->savingsTransactions->count() > 0)
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_savings_transactions') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-bordered table-hover mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                                    <th data-label="{{ __('type') }}">{{ __('type') }}</th>
                                    <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                    <th data-label="{{ __('reference') }}">{{ __('reference') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($user->savingsTransactions->take(5) as $transaction)
                                <tr>
                                    <td data-label="{{ __('date') }}">{{ $transaction->created_at->translatedFormat('d M Y') }}</td>
                                    <td data-label="{{ __('type') }}">
                                        <span class="badge bg-{{ $transaction->transaction_type == 'deposit' ? 'success' : 'info' }} px-3 py-2">
                                            {{ translate_status($transaction->transaction_type) }}
                                        </span>
                                    </td>
                                    <td data-label="{{ __('amount') }}">CDF {{ number_format($transaction->amount, 2) }}</td>
                                    <td data-label="{{ __('reference') }}">{{ $transaction->transaction_number ?? __('n_a') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            @endif
        </div>

        <!-- Sidebar Column -->
        <div class="col-12 col-lg-4">
            <!-- Profile Photo Card -->
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('profile_photo') }}</h6>
                </div>
                <div class="card-body text-center">
                    @if($user->profile_photo)
                        <img src="{{ asset('storage/' . $user->profile_photo) }}"
                             class="img-fluid rounded-circle mb-3"
                             style="width: 150px; height: 150px; object-fit: cover;"
                             alt="{{ $user->name }}">
                    @else
                        <div class="mx-auto mb-3 d-flex align-items-center justify-content-center bg-primary text-white rounded-circle"
                             style="width: 150px; height: 150px; font-size: 3rem;">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                    @endif

                    @if($user->membership_number)
                        <p class="mb-0"><strong>{{ __('id') }}:</strong> {{ $user->membership_number }}</p>
                    @elseif($user->employee_id)
                        <p class="mb-0"><strong>{{ __('id') }}:</strong> {{ $user->employee_id }}</p>
                    @endif
                </div>
            </div>

            <!-- Account Statistics Card -->
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('account_statistics') }}</h6>
                </div>
                <div class="card-body">
                    <div class="mb-3">
                        <div class="small text-gray-500">{{ __('total_savings') }}</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalSavings, 2) }}</div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <div class="small text-gray-500">{{ __('loan_applications') }}</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalLoans }}</div>
                    </div>
                    <hr>
                    <div class="mb-3">
                        <div class="small text-gray-500">{{ __('active_loans') }}</div>
                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeLoans }}</div>
                    </div>
                    <hr>
                    <div>
                        <div class="small text-gray-500">{{ __('member_since') }}</div>
                        <div class="h6 mb-0 text-gray-800">
                            {{ $user->membership_date ? $user->membership_date->translatedFormat('d F Y') : $user->created_at->translatedFormat('F d, Y') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions Card -->
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('quick_actions') }}</h6>
                </div>
                <div class="card-body">
                    <div class="list-group">
                        <a href="#" class="list-group-item list-group-item-action">
                            <i class="fas fa-piggy-bank me-2"></i> {{ __('view_savings_history') }}
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <i class="fas fa-file-invoice me-2"></i> {{ __('view_loan_history') }}
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <i class="fas fa-chart-line me-2"></i> {{ __('generate_statement') }}
                        </a>
                        <a href="#" class="list-group-item list-group-item-action">
                            <i class="fas fa-envelope me-2"></i> {{ __('send_message') }}
                        </a>
                        @if($user->hasRole('member') && $user->membership_number)
                        <a href="{{ route('admin.users.pvc-card', $user) }}" class="list-group-item list-group-item-action" target="_blank">
                            <i class="fas fa-id-card me-2"></i> {{ __('view_pvc_card') }}
                        </a>
                        <a href="{{ route('admin.users.pvc-card.download', $user) }}" class="list-group-item list-group-item-action">
                            <i class="fas fa-download me-2"></i> {{ __('download_pvc_card') }}
                        </a>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.users.destroy', $user) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteUserModalLabel">{{ __('delete_user') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    @if($activeLoans > 0)
                        <div class="alert alert-danger">
                            <i class="fas fa-exclamation-triangle"></i>
                            {{ __('user_has_active_loans_cannot_delete', ['count' => $activeLoans]) }}
                        </div>
                    @else
                        <div class="alert alert-warning">
                            <i class="fas fa-exclamation-triangle"></i>
                            {{ __('confirm_delete_user_warning') }}
                        </div>
                        <p><strong>{{ __('full_name') }}:</strong> {{ $user->name }}</p>
                        <p><strong>{{ __('email_address') }}:</strong> {{ $user->email }}</p>
                        @if($user->membership_number)
                            <p><strong>{{ __('membership_number') }}:</strong> {{ $user->membership_number }}</p>
                        @endif
                    @endif
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    @if($activeLoans == 0)
                        <button type="submit" class="btn btn-danger" style="min-height: 44px;">{{ __('delete_user') }}</button>
                    @endif
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('styles')
<style>
    .border-left-primary {
        border-left: 0.25rem solid #4e73df !important;
    }
    .border-left-success {
        border-left: 0.25rem solid #1cc88a !important;
    }
    .border-left-info {
        border-left: 0.25rem solid #36b9cc !important;
    }
    .border-left-warning {
        border-left: 0.25rem solid #f6c23e !important;
    }
    .table-borderless th, .table-borderless td {
        border: none !important;
        padding: 0.5rem !important;
    }
    .list-group-item {
        border: none;
        border-bottom: 1px solid rgba(0,0,0,.125);
    }
    .list-group-item:last-child {
        border-bottom: none;
    }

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