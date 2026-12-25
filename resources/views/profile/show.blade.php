{{-- resources/views/profile/show.blade.php --}}
@extends('layouts.app')

@section('title', __('my_profile'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('my_profile') }}</h1>
        <a href="{{ route('profile.edit') }}" class="btn btn-primary" style="min-height: 44px;">
            <i class="fas fa-edit"></i> {{ __('edit_profile') }}
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('close') }}"></button>
        </div>
    @endif

    <div class="row">
        <!-- Profile Information Column -->
        <div class="col-12 col-lg-4">
            <!-- Profile Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('profile_information') }}</h6>
                </div>
                <div class="card-body text-center">
                    <!-- Profile Photo -->
                    <div class="mb-4 position-relative d-inline-block">
                        @if($user->profile_photo)
                            <img src="{{ asset('storage/' . $user->profile_photo) }}"
                                 class="rounded-circle img-thumbnail"
                                 style="width: 150px; height: 150px; object-fit: cover;"
                                 alt="{{ $user->name }}">
                        @else
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto"
                                 style="width: 150px; height: 150px; font-size: 3rem;">
                                {{ strtoupper(substr($user->name, 0, 2)) }}
                            </div>
                        @endif

                        @if($user->hasRole('admin'))
                            <span class="position-absolute bottom-0 end-0 badge bg-danger rounded-circle p-2"
                                  style="width: 30px; height: 30px; font-size: 0.8rem;">
                                <i class="fas fa-crown"></i>
                            </span>
                        @elseif($user->hasRole('treasurer'))
                            <span class="position-absolute bottom-0 end-0 badge bg-info rounded-circle p-2"
                                  style="width: 30px; height: 30px; font-size: 0.8rem;">
                                <i class="fas fa-user-tie"></i>
                            </span>
                        @elseif($user->hasRole('collector'))
                            <span class="position-absolute bottom-0 end-0 badge bg-success rounded-circle p-2"
                                  style="width: 30px; height: 30px; font-size: 0.8rem;">
                                <i class="fas fa-money-bill-wave"></i>
                            </span>
                        @endif
                    </div>

                    <h4 class="mb-1">{{ $user->name }}</h4>
                    <p class="text-muted mb-2">
                        @foreach($user->roles as $role)
                            <span class="badge bg-{{ $role->name == 'admin' ? 'danger' : ($role->name == 'treasurer' ? 'info' : 'success') }} px-3 py-2">
                                {{ ucfirst($role->name) }}
                            </span>
                        @endforeach
                    </p>
                    <p class="mb-1">
                        <i class="fas fa-envelope me-2"></i> {{ $user->email }}
                    </p>
                    <p class="mb-0">
                        <i class="fas fa-phone me-2"></i> {{ $user->phone_number ?? 'N/A' }}
                    </p>

                    <hr>

                    <div class="row text-center">
                        <div class="col-6">
                            <div class="font-weight-bold text-primary">{{ $stats['member_since'] }}</div>
                            <small class="text-muted">{{ __('member_since') }}</small>
                        </div>
                        <div class="col-6">
                            <div class="font-weight-bold text-success">CDF {{ number_format($stats['total_savings'], 0) }}</div>
                            <small class="text-muted">{{ __('total_savings') }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Role Specific Information -->
            @if($user->hasRole('member'))
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">{{ __('membership_details') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-borderless mb-0">
                                <tbody>
                                    <tr>
                                        <th data-label="{{ __('membership_number') }}">{{ __('membership_number') }}:</th>
                                        <td data-label="{{ __('membership_number') }}"><strong>{{ $user->membership_number ?? 'N/A' }}</strong></td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('membership_date') }}">{{ __('membership_date') }}:</th>
                                        <td data-label="{{ __('membership_date') }}">{{ $user->membership_date ? $user->membership_date->translatedFormat('d M Y') : 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('national_id') }}">{{ __('national_id') }}:</th>
                                        <td data-label="{{ __('national_id') }}">{{ $user->national_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('address') }}">{{ __('address') }}:</th>
                                        <td data-label="{{ __('address') }}">{{ $user->address ?? 'N/A' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @elseif($user->hasRole('treasurer'))
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">{{ __('employment_details') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-borderless mb-0">
                                <tbody>
                                    <tr>
                                        <th data-label="{{ __('employee_id') }}">{{ __('employee_id') }}:</th>
                                        <td data-label="{{ __('employee_id') }}"><strong>{{ $user->employee_id ?? 'N/A' }}</strong></td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('position') }}">{{ __('position') }}:</th>
                                        <td data-label="{{ __('position') }}">{{ $user->position ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('employment_date') }}">{{ __('employment_date') }}:</th>
                                        <td data-label="{{ __('employment_date') }}">{{ $user->employment_date ? $user->employment_date->translatedFormat('d M Y') : 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('national_id') }}">{{ __('national_id') }}:</th>
                                        <td data-label="{{ __('national_id') }}">{{ $user->national_id ?? 'N/A' }}</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @elseif($user->hasRole('admin'))
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">{{ __('administrator_details') }}</h6>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-borderless mb-0">
                                <tbody>
                                    <tr>
                                        <th data-label="{{ __('national_id') }}">{{ __('national_id') }}:</th>
                                        <td data-label="{{ __('national_id') }}">{{ $user->national_id ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('address') }}">{{ __('address') }}:</th>
                                        <td data-label="{{ __('address') }}">{{ $user->address ?? 'N/A' }}</td>
                                    </tr>
                                    <tr>
                                        <th data-label="{{ __('email_verified') }}">{{ __('email_verified') }}:</th>
                                        <td data-label="{{ __('email_verified') }}">
                                            @if($user->email_verified_at)
                                                <span class="badge bg-success px-3 py-2">{{ __('verified') }}</span>
                                                <br><small>{{ $user->email_verified_at->translatedFormat('d M Y') }}</small>
                                            @else
                                                <span class="badge bg-warning px-3 py-2">{{ __('not_verified') }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Collector Zones Information -->
            @if($user->hasRole('collector'))
                <div class="card shadow mb-4">
                    <div class="card-header py-3">
                        <h6 class="m-0 font-weight-bold text-primary">
                            <i class="fas fa-map-marked-alt me-2"></i> {{ __('assigned_collection_zones') }}
                        </h6>
                    </div>
                    <div class="card-body">
                        @forelse($user->zones as $zone)
                            <span class="badge bg-success me-1 mb-1">{{ $zone->name }} ({{ $zone->code }})</span>
                        @empty
                            <span class="text-muted">{{ __('no_zone_assigned') }}</span>
                        @endforelse
                    </div>
                </div>
            @endif

            <!-- Next of Kin Information (Common for all) -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('next_of_kin') }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <th data-label="{{ __('name') }}">{{ __('name') }}:</th>
                                    <td data-label="{{ __('name') }}"><strong>{{ $user->next_of_kin_name ?? 'N/A' }}</strong></td>
                                </tr>
                                <tr>
                                    <th data-label="{{ __('phone') }}">{{ __('phone') }}:</th>
                                    <td data-label="{{ __('phone') }}">{{ $user->next_of_kin_phone ?? 'N/A' }}</td>
                                </tr>
                                <tr>
                                    <th data-label="{{ __('relationship') }}">{{ __('relationship') }}:</th>
                                    <td data-label="{{ __('relationship') }}">{{ $user->next_of_kin_relationship ?? 'N/A' }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Statistics and Activity Column -->
        <div class="col-12 col-lg-8">
            <!-- Statistics Cards -->
            <div class="row g-3 mb-4">
                @if($user->hasRole('member'))
                    <div class="col-6 col-xl-3">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            {{ __('active_loans') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['active_loans'] }}</div>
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
                                            {{ __('total_loans') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_loans'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            {{ __('pending_applications') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['loan_applications'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            {{ __('total_savings') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($stats['total_savings'] ?? 0, 2) }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-piggy-bank fa-2x text-gray-300"></i>
                                    </div>
                                </div}
                            </div>
                        </div>
                    </div>
                @elseif($user->hasRole('treasurer'))
                    <div class="col-6 col-xl-3">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            {{ __('assigned_loans') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['assigned_loans'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-tasks fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            {{ __('verified_loans') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['verified_loans'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            {{ __('total_loans') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_loans'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-file-invoice fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            {{ __('pending_verification') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['pending_verification'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                                    </div>
                                </div}
                            </div>
                        </div>
                    </div>
                @elseif($user->hasRole('admin'))
                    <div class="col-6 col-xl-3">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            {{ __('total_members') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_members'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            {{ __('treasurers') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_treasurers'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-user-tie fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            {{ __('pending_loans') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['pending_loans'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-clock fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            {{ __('active_loans') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['active_loans'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-hand-holding-usd fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>
                @elseif($user->hasRole('collector'))
                    <div class="col-6 col-xl-3">
                        <div class="card border-left-success shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                            {{ __('assigned_zones') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['zones_count'] ?? $user->zones->count() }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-map-marked-alt fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-info shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                            {{ __('members_in_zones') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['members_count'] ?? 0 }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-warning shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                            {{ __('collections_this_month') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['monthly_collections'] ?? 0 }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-calendar-check fa-2x text-gray-300"></i>
                                    </div>
                                </div}
                            </div>
                        </div>
                    </div>

                    <div class="col-6 col-xl-3">
                        <div class="card border-left-primary shadow h-100 py-2">
                            <div class="card-body">
                                <div class="row no-gutters align-items-center">
                                    <div class="col mr-2">
                                        <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                            {{ __('total_members') }}</div>
                                        <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $stats['total_members'] }}</div>
                                    </div>
                                    <div class="col-auto">
                                        <i class="fas fa-users fa-2x text-gray-300"></i>
                                    </div>
                                </div>
                            </div}
                        </div>
                    </div>
                @endif
            </div>

            <!-- Recent Activity -->
            <div class="card shadow-sm border-0 mb-4">
                <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_activity') }}</h6>
                    <button type="button" class="btn btn-sm btn-primary" onclick="loadActivity()" style="min-height: 44px;">
                        <i class="fas fa-sync-alt"></i> {{ __('refresh') }}
                    </button>
                </div>
                <div class="card-body">
                    <div class="timeline" id="recent-activity">
                        <!-- Activity will be loaded here via AJAX -->
                        <div class="text-center py-4">
                            <div class="spinner-border text-primary" role="status">
                                <span class="visually-hidden">{{ __('loading') }}</span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Recent Savings Transactions (for members) -->
            @if($user->hasRole('member') && $user->savingsTransactions->count() > 0)
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_savings_transactions') }}</h6>
                        <a href="{{ route('member.savings.transactions') }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_all') }}</a>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                                        <th data-label="{{ __('transaction_number') }}">{{ __('transaction_number') }}</th>
                                        <th data-label="{{ __('type') }}">{{ __('type') }}</th>
                                        <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                        <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($user->savingsTransactions->take(5) as $transaction)
                                    <tr>
                                        <td data-label="{{ __('date') }}">{{ $transaction->transaction_date->translatedFormat('d M Y') }}</td>
                                        <td data-label="{{ __('transaction_number') }}">{{ $transaction->transaction_number }}</td>
                                        <td data-label="{{ __('type') }}">
                                            <span class="badge bg-{{ $transaction->type_color }} px-3 py-2">
                                                {{ ucfirst($transaction->transaction_type) }}
                                            </span>
                                        </td>
                                        <td data-label="{{ __('amount') }}" class="text-end">CDF {{ number_format($transaction->amount, 2) }}</td>
                                        <td data-label="{{ __('balance') }}" class="text-end">CDF {{ number_format($transaction->balance_after, 2) }}</td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Recent Loan Applications (for members) -->
            @if($user->hasRole('member') && $user->loanApplications->count() > 0)
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_loan_applications') }}</h6>
                        <a href="{{ route('member.loans.my-loans') }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_all') }}</a>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                                        <th data-label="{{ __('application_no') }}">{{ __('application_no') }}</th>
                                        <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                        <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($user->loanApplications->take(5) as $loan)
                                    <tr>
                                        <td data-label="{{ __('date') }}">{{ $loan->created_at->translatedFormat('d M Y') }}</td>
                                        <td data-label="{{ __('application_no') }}">{{ $loan->application_number }}</td>
                                        <td data-label="{{ __('amount') }}" class="text-end">CDF {{ number_format($loan->amount_applied, 2) }}</td>
                                        <td data-label="{{ __('status') }}">
                                            @php
                                                $statusColors = [
                                                    'pending' => 'secondary',
                                                    'under_verification' => 'info',
                                                    'verified' => 'primary',
                                                    'approved' => 'success',
                                                    'rejected' => 'danger',
                                                    'disbursed' => 'primary',
                                                    'completed' => 'success',
                                                ];
                                            @endphp
                                            <span class="badge bg-{{ $statusColors[$loan->status] ?? 'secondary' }} px-3 py-2">
                                                {{ translate_status($loan->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Assigned Loans (for treasurers) -->
            @if($user->hasRole('treasurer') && $user->assignedLoans->count() > 0)
                <div class="card shadow-sm border-0 mb-4">
                    <div class="card-header bg-white border-0 py-3 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <h6 class="m-0 font-weight-bold text-primary">{{ __('assigned_loans') }}</h6>
                        <a href="{{ route('treasurer.loans.assigned') }}" class="btn btn-sm btn-primary" style="min-height: 44px;">{{ __('view_all') }}</a>
                    </div>
                    <div class="card-body p-4">
                        <div class="table-responsive table-responsive-custom">
                            <table class="table table-hover mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                                        <th data-label="{{ __('application_no') }}">{{ __('application_no') }}</th>
                                        <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                        <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($user->assignedLoans->take(5) as $loan)
                                    <tr>
                                        <td data-label="{{ __('member') }}">{{ $loan->user->name }}</td>
                                        <td data-label="{{ __('application_no') }}">{{ $loan->application_number }}</td>
                                        <td data-label="{{ __('amount') }}" class="text-end">CDF {{ number_format($loan->amount_applied, 2) }}</td>
                                        <td data-label="{{ __('status') }}">
                                            <span class="badge bg-{{ $statusColors[$loan->status] ?? 'secondary' }} px-3 py-2">
                                                {{ translate_status($loan->status) }}
                                            </span>
                                        </td>
                                    </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            @endif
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

    .timeline {
        position: relative;
        max-height: 400px;
        overflow-y: auto;
        padding-right: 10px;
    }

    .timeline::-webkit-scrollbar {
        width: 6px;
    }

    .timeline::-webkit-scrollbar-track {
        background: #f8f9fc;
        border-radius: 3px;
    }

    .timeline::-webkit-scrollbar-thumb {
        background: #dee2e6;
        border-radius: 3px;
    }

    .timeline::-webkit-scrollbar-thumb:hover {
        background: #c0c5cc;
    }

    .timeline-item {
        padding: 15px;
        border-left: 3px solid transparent;
        margin-bottom: 10px;
        background: #f8f9fc;
        border-radius: 5px;
        transition: all 0.2s;
    }

    .timeline-item:hover {
        background: #eaecf4;
        transform: translateX(5px);
    }

    .timeline-item.success { border-left-color: #1cc88a; }
    .timeline-item.info { border-left-color: #36b9cc; }
    .timeline-item.warning { border-left-color: #f6c23e; }
    .timeline-item.danger { border-left-color: #e74a3b; }
    .timeline-item.primary { border-left-color: #4e73df; }
    .timeline-item.secondary { border-left-color: #858796; }
</style>
@endpush

@push('scripts')
<script>
    // Load recent activity via AJAX
    document.addEventListener('DOMContentLoaded', function() {
        loadActivity();
    });

    function loadActivity() {
        fetch('/profile/recent-activity', {
            method: 'GET',
            headers: {
                'X-Requested-With': 'XMLHttpRequest',
                'Accept': 'application/json'
            }
        })
        .then(response => response.json())
        .then(activities => {
            updateActivityTimeline(activities);
        })
        .catch(error => {
            console.error('Error loading activities:', error);
            document.getElementById('recent-activity').innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-exclamation-circle fa-2x mb-2"></i>
                    <p>{{ __('unable_to_load_activity') }}</p>
                </div>
            `;
        });
    }

    function updateActivityTimeline(activities) {
        const container = document.getElementById('recent-activity');

        if (!activities || activities.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted">
                    <i class="fas fa-history fa-2x mb-2"></i>
                    <p>{{ __('no_recent_activity') }}</p>
                </div>
            `;
            return;
        }

        let html = '';
        activities.forEach(activity => {
            const date = new Date(activity.date);
            const formattedDate = date.toLocaleDateString('en-US', {
                day: 'numeric',
                month: 'short',
                year: 'numeric',
                hour: '2-digit',
                minute: '2-digit'
            });

            html += `
                <div class="timeline-item ${activity.color}">
                    <div class="d-flex justify-content-between align-items-start">
                        <div>
                            <span class="badge bg-${activity.color} mb-2">
                                <i class="fas fa-${activity.icon} me-1"></i>
                                ${activity.type === 'savings' ? activity.description : 'Loan Application'}
                            </span>
                            <h6 class="mb-1">${activity.type === 'savings' ? 'CDF ' + activity.amount.toLocaleString() : activity.description}</h6>
                            <p class="text-muted small mb-0">
                                Ref: ${activity.reference}
                                ${activity.status ? ' • Status: ' + activity.status.replace('_', ' ') : ''}
                            </p>
                        </div>
                        <small class="text-muted">${formattedDate}</small>
                    </div>
                </div>
            `;
        });

        container.innerHTML = html;
    }
</script>
@endpush