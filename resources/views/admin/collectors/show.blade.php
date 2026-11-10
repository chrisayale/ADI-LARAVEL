@extends("layouts.app")

@section("title", __("collector_details", ["name" => $collector->name]))

@section("content")
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-user me-2"></i> {{ __("collector_details") }}
        </h1>
        <div>
            <a href="{{ route("admin.collectors.edit", $collector) }}" class="btn btn-primary">
                <i class="fas fa-edit"></i> {{ __("edit") }}
            </a>
            <a href="{{ route("admin.collectors.index") }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> {{ __("back_to_list") }}
            </a>
        </div>
    </div>

    <!-- Collector Info Card -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6 mb-4">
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

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header bg-info text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("employment_info") }}</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __("employee_id") }}</dt>
                        <dd class="col-sm-8"><code>{{ $collector->employee_id }}</code></dd>

                        <dt class="col-sm-4">{{ __("position_title") }}</dt>
                        <dd class="col-sm-8">{{ $collector->position }}</dd>

                        <dt class="col-sm-4">{{ __("collection_zone") }}</dt>
                        <dd class="col-sm-8">
                            @if($collector->zones->isNotEmpty())
                                @foreach($collector->zones as $zone)
                                    <span class="badge bg-info me-1">{{ $zone->name }}</span>
                                @endforeach
                            @elseif($collector->collection_zone)
                                <span class="badge bg-info">{{ $collector->collection_zone }}</span>
                            @else
                                <span class="text-muted">{{ __("not_assigned") }}</span>
                            @endif
                        </dd>

                        <dt class="col-sm-4">{{ __("employment_date") }}</dt>
                        <dd class="col-sm-8">{{ $collector->employment_date ? $collector->employment_date->format("d M Y") : $collector->created_at->format("d M Y") }}</dd>

                        <dt class="col-sm-4">{{ __("sacco") }}</dt>
                        <dd class="col-sm-8">
                            @if($collector->sacco)
                                {{ $collector->sacco->name }} @if($collector->sacco->code) ({{ $collector->sacco->code }}) @endif
                            @else
                                <span class="text-muted">{{ __("not_assigned") }}</span>
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-xl-4 col-md-6 mb-4">
            <div class="card shadow h-100">
                <div class="card-header bg-success text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("status_info") }}</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4">{{ __("account_status") }}</dt>
                        <dd class="col-sm-8">
                            <span class="badge bg-{{ $collector->status === "active" ? "success" : ($collector->status === "inactive" ? "warning" : ($collector->status === "suspended" ? "danger" : "secondary")) }} px-3 py-2">
                                {{ translate_status($collector->status) }}
                            </span>
                        </dd>

                        <dt class="col-sm-4">{{ __("phone_number") }}</dt>
                        <dd class="col-sm-8">{{ $collector->phone_number }}</dd>

                        <dt class="col-sm-4">{{ __("address") }}</dt>
                        <dd class="col-sm-8">{{ $collector->address }}</dd>

                        <dt class="col-sm-4">{{ __("national_id_passport") }}</dt>
                        <dd class="col-sm-8">{{ $collector->national_id }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- Next of Kin Info -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card shadow">
                <div class="card-header bg-secondary text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("next_of_kin_information") }}</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-3">{{ __("next_of_kin_name") }}</dt>
                        <dd class="col-sm-9">{{ $collector->next_of_kin_name }}</dd>

                        <dt class="col-sm-3">{{ __("next_of_kin_phone") }}</dt>
                        <dd class="col-sm-9">{{ $collector->next_of_kin_phone }}</dd>

                        <dt class="col-sm-3">{{ __("relationship") }}</dt>
                        <dd class="col-sm-9">{{ $collector->next_of_kin_relationship }}</dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-4 col-md-6 mb-4">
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

        <div class="col-xl-4 col-md-6 mb-4">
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

        <div class="col-xl-4 col-md-6 mb-4">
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
        <div class="card-header py-3 d-flex justify-content-between align-items-center">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("recent_transactions") }}</h6>
            <a href="{{ route("collector.transactions.index") }}" class="btn btn-sm btn-outline-primary" target="_blank">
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
                <div class="table-responsive">
                    <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                        <thead class="thead-light">
                            <tr>
                                <th>{{ __("date") }}</th>
                                <th>{{ __("member") }}</th>
                                <th>{{ __("type") }}</th>
                                <th>{{ __("amount") }}</th>
                                <th>{{ __("balance_after") }}</th>
                                <th>{{ __("payment_method") }}</th>
                                <th>{{ __("reference") }}</th>
                                <th>{{ __("status") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($recentTransactions as $transaction)
                            <tr>
                                <td>{{ $transaction->transaction_date->format("d/m/Y H:i") }}</td>
                                <td>
                                    <strong>{{ $transaction->member->name }}</strong><br>
                                    <small class="text-muted">{{ $transaction->member->membership_number }}</small>
                                </td>
                                <td>
                                    <span class="badge badge-{{ $transaction->transaction_type === "deposit" ? "success" : "warning" }}">
                                        <i class="fas fa-{{ $transaction->transaction_type === "deposit" ? "arrow-down" : "arrow-up" }}"></i>
                                        {{ ucfirst($transaction->transaction_type) }}
                                    </span>
                                </td>
                                <td class="font-weight-bold {{ $transaction->transaction_type === "deposit" ? "text-success" : "text-warning" }}">
                                    {{ number_format($transaction->amount, 2) }} CDF
                                </td>
                                <td>{{ number_format($transaction->balance_after, 2) }} CDF</td>
                                <td>
                                    <span class="badge badge-{{ $transaction->payment_method === "cash" ? "success" : ($transaction->payment_method === "mpesa" ? "info" : "secondary") }}">
                                        {{ ucfirst(str_replace("_", " ", $transaction->payment_method)) }}
                                    </span>
                                </td>
                                <td>{{ $transaction->transaction_reference ?? "-" }}</td>
                                <td>
                                    <span class="badge badge-{{ $transaction->status === "completed" ? "success" : "warning" }}">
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
