@extends('layouts.app')

@section('title', __('manage_members'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('manage_members') }}</h1>
        <div class="d-flex flex-wrap gap-2">
            @if ($missing = \App\Http\Controllers\Admin\MissingPhoneController::members()->count())
                <a href="{{ route('admin.users.phones') }}" class="btn btn-warning" style="min-height: 44px;">
                    <i class="fas fa-phone"></i> {{ __('mp_title') }} ({{ $missing }})
                </a>
            @endif
            <a href="{{ route('admin.users.create') }}" class="btn btn-primary" style="min-height: 44px;">
                <i class="fas fa-plus"></i> {{ __('add_new_user') }}
            </a>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('filter_members') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('admin.users.index') }}" class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label visually-hidden">{{ __('search') }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request('search') }}" placeholder="{{ __('search_placeholder') }}"
                           style="min-height: 44px;">
                </div>
                <div class="col-6 col-md-3">
                    <label for="status" class="form-label visually-hidden">{{ __('status') }}</label>
                    <select class="form-select" id="status" name="status" style="min-height: 44px;">
                        <option value="all">{{ __('all_status') }}</option>
                        <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>{{ __('active') }}</option>
                        <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>{{ __('inactive') }}</option>
                        <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('pending') }}</option>
                        <option value="suspended" {{ request('status') == 'suspended' ? 'selected' : '' }}>{{ __('suspended') }}</option>
                    </select>
                </div>
                <div class="col-6 col-md-3">
                    <label for="role" class="form-label visually-hidden">{{ __('role') }}</label>
                    <select class="form-select" id="role" name="role" style="min-height: 44px;">
                        <option value="all">{{ __('all_roles') }}</option>
                        <option value="member" {{ request('role') == 'member' ? 'selected' : '' }}>{{ __('member') }}</option>
                        <option value="treasurer" {{ request('role') == 'treasurer' ? 'selected' : '' }}>{{ __('treasurer') }}</option>
                        <option value="collector" {{ request('role') == 'collector' ? 'selected' : '' }}>{{ __('collector') }}</option>
                        <option value="boss" {{ request('role') == 'boss' ? 'selected' : '' }}>{{ __('boss') }}</option>
                        <option value="admin" {{ request('role') == 'admin' ? 'selected' : '' }}>{{ __('admin') }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __('filter') }}
                    </button>
                    <a href="{{ route('admin.users.index') }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Users Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('members_list') }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __('member') }}">{{ __('member') }}</th>
                            <th data-label="{{ __('membership_no') }}">{{ __('membership_no') }}</th>
                            <th data-label="{{ __('contact') }}">{{ __('contact') }}</th>
                            <th data-label="{{ __('joined_date') }}">{{ __('joined_date') }}</th>
                            <th data-label="{{ __('status') }}">{{ __('status') }}</th>
                            <th data-label="{{ __('role') }}">{{ __('role') }}</th>
                            <th data-label="{{ __('actions') }}">{{ __('actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $index => $user)
                        <tr>
                            <td data-label="#">{{ $users->firstItem() + $index }}</td>
                            <td data-label="{{ __('member') }}">
                                <div class="d-flex align-items-center">
                                    @if($user->profile_photo)
                                        <img src="{{ asset('storage/' . $user->profile_photo) }}"
                                             class="rounded-circle me-2" width="40" height="40">
                                    @else
                                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2"
                                             style="width: 40px; height: 40px;">
                                            {{ strtoupper(substr($user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $user->name }}</strong><br>
                                        <small class="text-muted">{{ $user->email }}</small>
                                    </div>
                                </div>
                            </td>
                            <td data-label="{{ __('membership_no') }}">{{ $user->membership_number ?? __('n_a') }}</td>
                            <td data-label="{{ __('contact') }}">
                                {{ $user->phone_number ?? __('n_a') }}<br>
                                <small class="text-muted">{{ $user->address ?? __('n_a') }}</small>
                            </td>
                            <td data-label="{{ __('joined_date') }}">{{ $user->membership_date ? $user->membership_date->translatedFormat('d M Y') : $user->created_at->translatedFormat('d M Y') }}</td>
                            <td data-label="{{ __('status') }}">
    <span class="badge bg-{{ $user->status === 'active' ? 'success' : ($user->status === 'inactive' ? 'warning' : 'danger') }} px-3 py-2">
        {{ $user->isMembershipRequest() ? __('lr_incomplete') : translate_status($user->status) }}
    </span>
</td>
                            <td data-label="{{ __('role') }}">
    @foreach($user->roles as $role)
        <span class="badge bg-info">{{ translate_status($role->name) }}</span>
    @endforeach
</td>

                            <td data-label="{{ __('actions') }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-outline-primary"
                                       title="{{ __('view') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-outline-primary"
                                       title="{{ __('edit') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    @if($user->hasRole('member') && $user->membership_number)
                                    <a href="{{ route('admin.users.pvc-card', $user) }}" class="btn btn-outline-success"
                                       title="{{ __('view_pvc_card') }}" target="_blank" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-id-card"></i>
                                    </a>
                                    <a href="{{ route('admin.users.pvc-card.download', $user) }}" class="btn btn-outline-success"
                                       title="{{ __('download_pvc_card') }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-download"></i>
                                    </a>
                                    @endif
                                    <form action="{{ route('admin.users.toggle-status', $user) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-{{ $user->status === 'active' ? 'warning' : 'success' }} btn-sm"
                                                title="{{ $user->status === 'active' ? __('deactivate') : __('activate') }}"
                                                style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-{{ $user->status === 'active' ? 'ban' : 'check' }}"></i>
                                        </button>
                                    </form>
                                    @if(!$user->hasRole('admin'))
                                    <form action="{{ route('admin.users.destroy', $user) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="{{ __('delete') }}"
                                                onclick="return confirm('{{ __('confirm_delete') }}')"
                                                style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">{{ __('no_members_found') }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $users->withQueryString()->links() }}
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