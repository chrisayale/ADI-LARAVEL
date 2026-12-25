{{-- resources/views/treasurer/repayments/index.blade.php --}}
@extends('layouts.app')

@section('title', __('msg_loan_repayments'))

@section('content')
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('msg_loan_repayments') }}</h1>
        <div>
            <a href="{{ route('treasurer.repayments.collect') }}" class="btn btn-success">
                <i class="fas fa-hand-holding-usd"></i> {{ __('msg_collect_payment') }}
            </a>
            <a href="{{ route('treasurer.repayments.assigned') }}" class="btn btn-info">
                <i class="fas fa-list"></i> {{ __('msg_assigned_loans') }}
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-xl-6 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __('msg_today_s_collections') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">CDF {{ number_format($totalCollected, 2) }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-coins fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-6 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __('msg_today_s_transactions') }}</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $todayCount }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-exchange-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('msg_filter_transactions') }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route('treasurer.repayments.index') }}" class="row">
                <div class="col-md-3 mb-3">
                    <label for="user_id">{{ __('msg_member') }}</label>
                    <select class="form-control" id="user_id" name="user_id">
                        <option value="">{{ __('msg_all_members') }}</option>
                        @foreach($members as $member)
                            <option value="{{ $member->id }}" {{ request('user_id') == $member->id ? 'selected' : '' }}>
                                {{ $member->name }} ({{ $member->membership_number }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label for="payment_method">{{ __('msg_payment_method_2') }}</label>
                    <select class="form-control" id="payment_method" name="payment_method">
                        <option value="">{{ __('msg_all_methods') }}</option>
                        <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>{{ __('msg_cash') }}</option>
                        <option value="bank_transfer" {{ request('payment_method') == 'bank_transfer' ? 'selected' : '' }}>{{ __('msg_bank_transfer') }}</option>
                        <option value="mobile_money" {{ request('payment_method') == 'mobile_money' ? 'selected' : '' }}>{{ __('msg_mobile_money') }}</option>
                    </select>
                </div>
                <div class="col-md-2 mb-3">
                    <label for="date_from">{{ __('msg_date_from') }}</label>
                    <input type="date" class="form-control" id="date_from" name="date_from" value="{{ request('date_from') }}">
                </div>
                <div class="col-md-2 mb-3">
                    <label for="date_to">{{ __('msg_date_to') }}</label>
                    <input type="date" class="form-control" id="date_to" name="date_to" value="{{ request('date_to') }}">
                </div>
                <div class="col-md-2 mb-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary btn-block">
                        <i class="fas fa-filter"></i> {{ __('msg_filter') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Transactions Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('msg_payment_history') }}</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>{{ __('msg_receipt') }}</th>
                            <th>{{ __('msg_member') }}</th>
                            <th>{{ __('msg_loan_2') }}</th>
                            <th>{{ __('msg_amount') }}</th>
                            <th>{{ __('msg_method') }}</th>
                            <th>{{ __('msg_date') }}</th>
                            <th>{{ __('msg_actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $index => $transaction)
                        <tr>
                            <td>{{ $transactions->firstItem() + $index }}</td>
                            <td>
                                <strong>{{ $transaction->receipt_number }}</strong>
                            </td>
                            <td>
                                <div class="d-flex align-items-center">
                                    @if($transaction->user->profile_photo)
                                        <img src="{{ asset('storage/' . $transaction->user->profile_photo) }}"
                                             class="rounded-circle mr-2" width="30" height="30" alt="{{ __('profile') }}">
                                    @else
                                        <div class="rounded-circle bg-success text-white d-flex align-items-center justify-content-center mr-2"
                                             style="width: 30px; height: 30px; font-size: 12px;">
                                            {{ strtoupper(substr($transaction->user->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $transaction->user->name }}</strong>
                                        <br><small class="text-muted">{{ $transaction->user->membership_number ?? 'N/A' }}</small>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($transaction->loanRepayment && $transaction->loanRepayment->loanApplication)
                                    {{ $transaction->loanRepayment->loanApplication->application_number }}
                                @else
                                    N/A
                                @endif
                            </td>
                            <td class="text-right">
                                <strong>CDF {{ number_format($transaction->amount, 2) }}</strong>
                            </td>
                            <td>
                                <span class="badge badge-{{
                                    $transaction->payment_method == 'cash' ? 'success' :
                                    ($transaction->payment_method == 'bank_transfer' ? 'info' : 'warning')
                                }} p-2">
                                    {{ translate_status($transaction->payment_method) }}
                                </span>
                            </td>
                            <td>{{ $transaction->payment_date->translatedFormat('d M Y H:i') }}</td>
                            <td>
                                <a href="{{ route('treasurer.repayments.receipt', $transaction) }}"
                                   target="_blank"
                                   class="btn btn-sm btn-info" title="{{ __('msg_print_receipt') }}">
                                    <i class="fas fa-print"></i>
                                </a>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">
                                <i class="fas fa-receipt fa-3x text-muted mb-3"></i>
                                <p class="text-muted">{{ __('msg_no_payment_transactions_found') }}</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $transactions->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
