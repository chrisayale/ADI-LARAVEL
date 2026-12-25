@extends('layouts.app')

@section('title', __('transaction_details') . ' - ' . $saving->transaction_number)

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('transaction_details') }}: {{ $saving->transaction_number }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.savings.index') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_list') }}
            </a>
            @if($saving->status == 'pending')
                <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#approveModal" style="min-height: 44px;">
                    <i class="fas fa-check"></i> {{ __('approve') }}
                </button>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectModal" style="min-height: 44px;">
                    <i class="fas fa-times"></i> {{ __('reject') }}
                </button>
            @endif
            @if($saving->status == 'approved' && $saving->receipt_number)
                <a href="{{ route('admin.savings.print-receipt', $saving) }}" target="_blank" class="btn btn-info" style="min-height: 44px;">
                    <i class="fas fa-print"></i> {{ __('print_receipt') }}
                </a>
            @endif
        </div>
    </div>

    <!-- Status Banner -->
    <div class="row mb-4">
        <div class="col-12">
            @php
                $statusColors = [
                    'approved' => 'success',
                    'pending' => 'warning',
                    'rejected' => 'danger'
                ];
                $color = $statusColors[$saving->status] ?? 'secondary';
            @endphp
            <div class="alert alert-{{ $color }} mb-0">
                <strong>{{ __('status') }}:</strong> {{ translate_status($saving->status) }}
                @if($saving->status == 'approved' && $saving->created_at != $saving->updated_at)
                    - {{ __('approved_on') }} {{ $saving->updated_at->translatedFormat('d M Y H:i') }}
                @endif
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Transaction Details -->
        <div class="col-12 col-lg-6">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('transaction_information') }}</h6>
                </div>
                <div class="card-body">
                    <table class="table table-borderless table-responsive table-responsive-custom">
                        <tbody>
                            <tr>
                                <td data-label="{{ __('transaction_number') }}"><strong>{{ __('transaction_number') }}:</strong></td>
                                <td data-label="{{ __('value') }}"><strong>{{ $saving->transaction_number }}</strong></td>
                            </tr>
                            <tr>
                                <td data-label="{{ __('receipt_number') }}"><strong>{{ __('receipt_number') }}:</strong></td>
                                <td data-label="{{ __('value') }}">
                                    @if($saving->receipt_number)
                                        <strong>{{ $saving->receipt_number }}</strong>
                                    @else
                                        <span class="text-muted">{{ __('not_generated_yet') }}</span>
                                    @endif
                                </td>
                            </tr>
                            <tr>
                                <td data-label="{{ __('transaction_type') }}"><strong>{{ __('transaction_type') }}:</strong></td>
                                <td data-label="{{ __('value') }}">
                                    <span class="badge bg-{{ $saving->type_color }} px-3 py-2">
                                        <i class="fas fa-{{ $saving->type_icon }} me-1"></i>
                                        {{ $saving->transaction_type == 'deposit' ? __('deposit') : __('withdrawal') }}
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td data-label="{{ __('amount') }}"><strong>{{ __('amount') }}:</strong></td>
                                <td data-label="{{ __('value') }}"><h4 class="text-{{ $saving->transaction_type == 'deposit' ? 'success' : 'info' }} mb-0">CDF {{ number_format($saving->amount, 2) }}</h4></td>
                            </tr>
                            <tr>
                                <td data-label="{{ __('transaction_date') }}"><strong>{{ __('transaction_date') }}:</strong></td>
                                <td data-label="{{ __('value') }}">{{ $saving->transaction_date->translatedFormat('l, d F Y') }}</td>
                            </tr>
                            <tr>
                                <td data-label="{{ __('recorded_on') }}"><strong>{{ __('recorded_on') }}:</strong></td>
                                <td data-label="{{ __('value') }}">{{ $saving->created_at->translatedFormat('d M Y H:i') }}</td>
                            </tr>
                            <tr>
                                <td data-label="{{ __('recorded_by') }}"><strong>{{ __('recorded_by') }}:</strong></td>
                                <td data-label="{{ __('value') }}">
                                    <strong>{{ $saving->recorder->name }}</strong>
                                    <br><small class="text-muted">{{ $saving->recorder->email }}</small>
                                </td>
                            </tr>
                            @if($saving->notes)
                            <tr>
                                <td data-label="{{ __('notes') }}"><strong>{{ __('notes') }}:</strong></td>
                                <td data-label="{{ __('value') }}">{{ $saving->notes }}</td>
                            </tr>
                            @endif
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Member & Balance Details -->
        <div class="col-12 col-lg-6">
            <div class="card shadow h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('member_information') }}</h6>
                </div>
                <div class="card-body">
                    <div class="d-flex align-items-center flex-wrap gap-3 mb-4">
                        @if($saving->user->profile_photo)
                            <img src="{{ asset('storage/' . $saving->user->profile_photo) }}"
                                 class="rounded-circle" width="60" height="60" alt="{{ __('profile') }}">
                        @else
                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center"
                                 style="width: 60px; height: 60px; font-size: 1.5rem;">
                                {{ strtoupper(substr($saving->user->name, 0, 2)) }}
                            </div>
                        @endif
                        <div>
                            <h5 class="mb-0">{{ $saving->user->name }}</h5>
                            @if($saving->user->membership_number)
                                <p class="text-muted mb-0">#{{ $saving->user->membership_number }}</p>
                            @endif
                            <p class="mb-0"><small>{{ $saving->user->email }}</small></p>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <div class="card bg-light h-100">
                                <div class="card-body text-center py-4">
                                    <small class="text-muted d-block">{{ __('balance_before') }}</small>
                                    <h5 class="mb-0">CDF {{ number_format($balanceBefore, 2) }}</h5>
                                </div>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="card bg-{{ $saving->transaction_type == 'deposit' ? 'success' : 'info' }} text-white h-100">
                                <div class="card-body text-center py-4">
                                    <small class="d-block">{{ __('balance_after') }}</small>
                                    <h5 class="mb-0">CDF {{ number_format($saving->balance_after, 2) }}</h5>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="text-center mt-3">
                        <a href="{{ route('admin.users.show', $saving->user) }}" class="btn btn-outline-primary" style="min-height: 44px;">
                            <i class="fas fa-user"></i> {{ __('view_member_profile') }}
                        </a>
                    </div>
                </div>
            </div>

            <!-- Recent Transactions for this Member -->
            <div class="card shadow mt-3 h-100">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('recent_transactions_for') }} {{ $saving->user->name }}</h6>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-sm mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th data-label="{{ __('date') }}">{{ __('date') }}</th>
                                    <th data-label="{{ __('transaction_number') }}">{{ __('transaction_number') }}</th>
                                    <th data-label="{{ __('type') }}">{{ __('type') }}</th>
                                    <th data-label="{{ __('amount') }}">{{ __('amount') }}</th>
                                    <th data-label="{{ __('balance') }}">{{ __('balance') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @php
                                    $recentTransactions = $saving->user->savingsTransactions()
                                        ->where('status', 'approved')
                                        ->where('id', '!=', $saving->id)
                                        ->latest()
                                        ->limit(5)
                                        ->get();
                                @endphp
                                @forelse($recentTransactions as $transaction)
                                <tr>
                                    <td data-label="{{ __('date') }}">{{ $transaction->transaction_date->translatedFormat('d M Y') }}</td>
                                    <td data-label="{{ __('transaction_number') }}">
                                        <a href="{{ route('admin.savings.show', $transaction) }}">
                                            {{ $transaction->transaction_number }}
                                        </a>
                                    </td>
                                    <td data-label="{{ __('type') }}">
                                        <span class="badge bg-{{ $transaction->type_color }}">
                                            {{ $transaction->transaction_type == 'deposit' ? __('deposit') : __('withdrawal') }}
                                        </span>
                                    </td>
                                    <td data-label="{{ __('amount') }}" class="text-end">CDF {{ number_format($transaction->amount, 2) }}</td>
                                    <td data-label="{{ __('balance') }}" class="text-end">CDF {{ number_format($transaction->balance_after, 2) }}</td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="5" class="text-center py-3 text-muted">
                                        {{ __('no_other_transactions_found') }}
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Approve Modal -->
@if($saving->status == 'pending')
<div class="modal fade" id="approveModal" tabindex="-1" role="dialog" aria-labelledby="approveModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.savings.approve', $saving) }}" method="POST">
                @csrf
                <div class="modal-header bg-success text-white">
                    <h5 class="modal-title" id="approveModalLabel">{{ __('approve_transaction') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <p>{{ __('sure_approve_transaction') }}</p>
                    <div class="alert alert-info">
                        <p class="mb-1"><strong>{{ __('member') }}:</strong> {{ $saving->user->name }}</p>
                        <p class="mb-1"><strong>{{ __('transaction_type') }}:</strong> {{ $saving->transaction_type == 'deposit' ? __('deposit') : __('withdrawal') }}</p>
                        <p class="mb-1"><strong>{{ __('amount') }}:</strong> CDF {{ number_format($saving->amount, 2) }}</p>
                        <p class="mb-0"><strong>{{ __('balance_after') }}:</strong> CDF {{ number_format($saving->balance_after, 2) }}</p>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-success" style="min-height: 44px;">{{ __('approve_transaction') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.savings.reject', $saving) }}" method="POST">
                @csrf
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="rejectModalLabel">{{ __('reject_transaction') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="form-group mb-3">
                        <label for="rejection_reason" class="form-label">{{ __('rejection_reason') }}</label>
                        <textarea class="form-control" id="rejection_reason" name="rejection_reason"
                                  rows="3" required placeholder="{{ __('rejection_reason_placeholder') }}" style="min-height: 44px;"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-danger" style="min-height: 44px;">{{ __('reject_transaction') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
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