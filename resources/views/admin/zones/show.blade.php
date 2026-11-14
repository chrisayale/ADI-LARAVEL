@extends("layouts.app")

@section("title", __("zone_details", ["name" => $zone->name]))

@section("content")
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-map-marked-alt me-2"></i> {{ __("zone_details") }}
        </h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route("admin.zones.edit", $zone) }}" class="btn btn-primary" style="min-height: 44px;">
                <i class="fas fa-edit"></i> {{ __("edit") }}
            </a>
            <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __("back_to_list") }}
            </a>
        </div>
    </div>

    <!-- Zone Info Card -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-xl-6 col-md-6">
            <div class="card shadow h-100">
                <div class="card-header bg-primary text-white">
                    <h6 class="m-0 font-weight-bold">{{ __("zone_information") }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __("zone_name") }}"><strong>{{ __("zone_name") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $zone->name }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("zone_code") }}"><strong>{{ __("zone_code") }}:</strong></td>
                                    <td data-label="{{ __('value') }}"><code>{{ $zone->code }}</code></td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("zone_description") }}"><strong>{{ __("zone_description") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $zone->description ?? __("n_a") }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("status") }}"><strong>{{ __("status") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">
                                        <span class="badge bg-{{ $zone->is_active ? "success" : "secondary" }} px-3 py-2">
                                            {{ $zone->is_active ? __("active") : __("inactive") }}
                                        </span>
                                    </td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("sacco") }}"><strong>{{ __("sacco") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">
                                        @if($zone->sacco)
                                            {{ $zone->sacco->name }} @if($zone->sacco->code) ({{ $zone->sacco->code }}) @endif
                                        @else
                                            <span class="text-muted">{{ __("not_assigned") }}</span>
                                        @endif
                                    </td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("created_at") }}"><strong>{{ __("created_at") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $zone->created_at->format("d M Y H:i") }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("updated_at") }}"><strong>{{ __("updated_at") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $zone->updated_at->format("d M Y H:i") }}</td>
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
                    <h6 class="m-0 font-weight-bold">{{ __("statistics") }}</h6>
                </div>
                <div class="card-body">
                    <div class="table-responsive table-responsive-custom">
                        <table class="table table-borderless mb-0">
                            <tbody>
                                <tr>
                                    <td data-label="{{ __("collectors_count") }}"><strong>{{ __("collectors_count") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $zone->collectors_count ?? 0 }}</td>
                                </tr>
                                <tr>
                                    <td data-label="{{ __("members_count") }}"><strong>{{ __("members_count") }}:</strong></td>
                                    <td data-label="{{ __('value') }}">{{ $zone->members_count ?? 0 }}</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Collectors in this Zone -->
    <div class="card shadow">
        <div class="card-header py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("collectors_in_zone") }}</h6>
        </div>
        <div class="card-body">
            @if($zone->collectors->isEmpty())
                <div class="text-center py-4">
                    <i class="fas fa-users fa-2x text-muted mb-2"></i>
                    <p class="text-muted">{{ __("no_collectors_assigned") }}</p>
                </div>
            @else
                <div class="table-responsive table-responsive-custom">
                    <table class="table table-bordered table-hover mb-0">
                        <thead class="table-light">
                            <tr>
                                <th data-label="{{ __("number") }}">#</th>
                                <th data-label="{{ __("collector") }}">{{ __("collector") }}</th>
                                <th data-label="{{ __("employee_id") }}">{{ __("employee_id") }}</th>
                                <th data-label="{{ __("phone_number") }}">{{ __("phone_number") }}</th>
                                <th data-label="{{ __("status") }}">{{ __("status") }}</th>
                                <th data-label="{{ __("actions") }}">{{ __("actions") }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($zone->collectors as $index => $collector)
                            <tr>
                                <td data-label="{{ __("number") }}">{{ $index + 1 }}</td>
                                <td data-label="{{ __("collector") }}">
                                    <div class="d-flex align-items-center">
                                        @if($collector->profile_photo)
                                            <img src="{{ asset("storage/" . $collector->profile_photo) }}"
                                                 class="rounded-circle me-2" width="40" height="40">
                                        @else
                                            <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center me-2"
                                                 style="width: 40px; height: 40px;">
                                                {{ strtoupper(substr($collector->name, 0, 2)) }}
                                            </div>
                                        @endif
                                        <div>
                                            <strong>{{ $collector->name }}</strong><br>
                                            <small class="text-muted">{{ $collector->email }}</small>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="{{ __("employee_id") }}"><code>{{ $collector->employee_id }}</code></td>
                                <td data-label="{{ __("phone_number") }}">{{ $collector->phone_number }}</td>
                                <td data-label="{{ __("status") }}">
                                    <span class="badge bg-{{ $collector->status === "active" ? "success" : ($collector->status === "inactive" ? "warning" : ($collector->status === "suspended" ? "danger" : "secondary")) }} px-3 py-2">
                                        {{ translate_status($collector->status) }}
                                    </span>
                                </td>
                                <td data-label="{{ __("actions") }}">
                                    <a href="{{ route("admin.collectors.show", $collector) }}" class="btn btn-sm btn-info" style="min-height: 44px; min-width: 44px;" title="{{ __("view") }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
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