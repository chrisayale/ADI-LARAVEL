@extends("layouts.app")

@section("title", __("collector_details", ["name" => $collector->name]))

@section("content")
@include('partials.whatsapp-invite', ['user' => $collector])
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-user me-2"></i> {{ __("collector_details") }}
        </h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route("admin.collectors.edit", $collector) }}" class="btn btn-primary" style="min-height: 44px;">
                <i class="fas fa-edit"></i> {{ __("edit") }}
            </a>
            <a href="{{ route("admin.collectors.index") }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __("back_to_list") }}
            </a>
        </div>
    </div>

    <!-- Collector Info Card -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-4 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("profile") }}</h6>
                </div>
                <div class="card-body text-center">
                    @if($collector->profile_photo)
                        <img src="{{ asset("storage/" . $collector->profile_photo) }}"
                             class="rounded-circle mb-3" width="120" height="120" style="object-fit: cover;">
                    @else
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3"
                             style="width: 120px; height: 120px; font-size: 3rem;">
                            {{ strtoupper(substr($collector->name, 0, 2)) }}
                        </div>
                    @endif
                    <h4>{{ $collector->name }}</h4>
                    <p class="text-muted">{{ $collector->email }}</p>
                    <span class="badge bg-info fs-6">{{ __("collector") }}</span>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-info text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("employment_info") }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __("employee_id") }}"><strong>{{ __("employee_id") }}:</strong></td>
                                    <td data-label="{{ __("value") }}"><code>{{ $collector->employee_id }}</code></td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("position_title") }}"><strong>{{ __("position_title") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->position }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("collection_zone") }}"><strong>{{ __("collection_zone") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">
                                        @if($collector->zones->isNotEmpty())
                                            @foreach($collector->zones as $zone)
                                                <span class="badge bg-info me-1">{{ $zone->name }}</span>
                                            @endforeach
                                        @elseif($collector->collection_zone)
                                            <span class="badge bg-info">{{ $collector->collection_zone }}</span>
                                        @else
                                            <span class="text-muted">{{ __("not_assigned") }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("employment_date") }}"><strong>{{ __("employment_date") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->employment_date ? $collector->employment_date->format("d M Y") : $collector->created_at->format("d M Y") }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("sacco") }}"><strong>{{ __("sacco") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">
                                        @if($collector->sacco)
                                            {{ $collector->sacco->name }} @if($collector->sacco->code) ({{ $collector->sacco->code }}) @endif
                                        @else
                                            <span class="text-muted">{{ __("not_assigned") }}</span>
                                        @endif
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-success text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("status_info") }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __("account_status") }}"><strong>{{ __("account_status") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">
                                        <span class="badge bg-{{ $collector->status === "active" ? "success" : ($collector->status === "inactive" ? "warning" : ($collector->status === "suspended" ? "danger" : "secondary")) }} px-3 py-2">
                                            {{ translate_status($collector->status) }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("phone_number") }}"><strong>{{ __("phone_number") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->phone_number }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("address") }}"><strong>{{ __("address") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->address }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("national_id_passport") }}"><strong>{{ __("national_id_passport") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->national_id }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Next of Kin Info -->
    <div class="row g-3 mb-4">
        <div class="col-12">
            <div class="card shadow h-100">
                <div class="card-header bg-secondary text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("next_of_kin_information") }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __("next_of_kin_name") }}"><strong>{{ __("next_of_kin_name") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->next_of_kin_name }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("next_of_kin_phone") }}"><strong>{{ __("next_of_kin_phone") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->next_of_kin_phone }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("relationship") }}"><strong>{{ __("relationship") }}:</strong></td>
                                    <td data-label="{{ __("value") }}">{{ $collector->next_of_kin_relationship }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-4 col-md-6">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __("total_collections") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($totalCollections, 2) }} CDF
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-money-bill-wave fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4 col-md-6">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                {{ __("total_withdrawals") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">
                                {{ number_format($totalWithdrawals, 2) }} CDF
                            </div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-arrow-up fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-4 col-md-6">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __("collections_count") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $collectionsCount }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-receipt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Recent Transactions -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("recent_transactions") }}</h6>
            <a href="{{ route("admin.payments.history") }}" class="btn btn-sm btn-outline-primary" target="_blank" style="min-height: 44px;">
                <i class="fas fa-external-link-alt"></i> {{ __("view_all") }}
            </a>
        </div>
        <div class="card-body">
            @if($recentTransactions->isEmpty())
                <div class="text-center py-4">
                    <i class="fas fa-receipt fa-2x text-muted mb-2"></i>
                    <p class="text-muted">{{ __("no_transactions_found") }}</p>
                </div>
            @else
                <div class="table-responsive table-responsive-custom">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th data-label="{{ __("date") }}">{{ __("date") }}</th>
                                <th data-label="{{ __("member") }}">{{ __("member") }}</th>
                                <th data-label="{{ __("type") }}">{{ __("type") }}</th>
                                <th data-label="{{ __("amount") }}">{{ __("amount") }}</th>
                                <th data-label="{{ __("balance_after") }}">{{ __("balance_after") }}</th>
                                <th data-label="{{ __("payment_method") }}">{{ __("payment_method") }}</th>
                                <th data-label="{{ __("reference") }}">{{ __("reference") }}</th>
                                <th data-label="{{ __("status") }}">{{ __("status") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentTransactions as $transaction)
                            <tr>
                                <td data-label="{{ __("date") }}">{{ $transaction->transaction_date->format("d/m/Y H:i") }}</td>
                                <td data-label="{{ __("member") }}">
                                    <strong>{{ $transaction->member->name }}</strong><br>
                                    <small class="text-muted">{{ $transaction->member->membership_number }}</small>
                                </td>
                                <td data-label="{{ __("type") }}">
                                    <span class="badge bg-{{ $transaction->transaction_type === "deposit" ? "success" : "warning" }} px-3 py-2">
                                        <i class="fas fa-{{ $transaction->transaction_type === "deposit" ? "arrow-down" : "arrow-up" }}"></i>
                                        {{ ucfirst($transaction->transaction_type) }}
                                    </span>
                                </td>
                                <td data-label="{{ __("amount") }}" class="font-weight-bold {{ $transaction->transaction_type === "deposit" ? "text-success" : "text-warning" }}">
                                    {{ number_format($transaction->amount, 2) }} CDF
                                </td>
                                <td data-label="{{ __("balance_after") }}">{{ number_format($transaction->balance_after, 2) }} CDF</td>
                                <td data-label="{{ __("payment_method") }}">
                                    <span class="badge bg-{{ $transaction->payment_method === "cash" ? "success" : ($transaction->payment_method === "mpesa" ? "info" : "secondary") }} px-3 py-2">
                                        {{ translate_status($transaction->payment_method) }}
                                    </span>
                                </td>
                                <td data-label="{{ __("reference") }}">{{ $transaction->transaction_reference ?? "-" }}</td>
                                <td data-label="{{ __("status") }}">
                                    <span class="badge bg-{{ $transaction->status === "completed" ? "success" : "warning" }} px-3 py-2">
                                        {{ ucfirst($transaction->status) }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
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
        .form-check-input {
            min-height: 20px;
            min-width: 20px;
        }
    }
</style>
@endpush