@extends("layouts.app")

@section("title", __("collectors_management"))

@push("styles")
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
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

    /* Ensure Select2 dropdown appears above modal */
    .select2-container--bootstrap-5 .select2-dropdown,
    .select2-container--default .select2-dropdown {
        z-index: 1060 !important;
    }

    /* Modal improvements */
    .modal-lg .modal-content {
        border-radius: 0.75rem;
        box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, 0.15);
    }

    .modal-header.bg-light {
        border-bottom: 1px solid #e9ecef;
        border-radius: 0.75rem 0.75rem 0 0;
    }

    .modal-footer.bg-light {
        border-top: 1px solid #e9ecef;
        border-radius: 0 0 0.75rem 0.75rem;
    }

    /* Select2 styling within modal */
    .modal .select2-container--default .select2-selection--multiple {
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
        min-height: calc(1.5em + 0.75rem + 2px);
        padding: 0.375rem 0.75rem;
    }

    .modal .select2-container--default .select2-selection--multiple .select2-selection__choice {
        background-color: #e9ecef;
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
        margin: 0.125rem 0.25rem 0.125rem 0;
        padding: 0 0.5rem;
    }

    .modal .select2-container--default .select2-selection--multiple .select2-selection__choice__remove {
        color: #6c757d;
        margin-right: 0.25rem;
    }

    .modal .select2-container--default .select2-selection--multiple .select2-selection__choice__remove:hover {
        color: #dc3545;
    }

    .modal .select2-container--default.select2-container--focus .select2-selection--multiple {
        border-color: #86b7fe;
        box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
    }
</style>
@endpush

@section("content")
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-users me-2"></i> {{ __("collectors_management") }}
        </h1>
        <a href="{{ route("admin.collectors.create") }}" class="btn btn-primary" style="min-height: 44px;">
            <i class="fas fa-plus"></i> {{ __("add_new_collector") }}
        </a>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __("total_collectors") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalCollectors }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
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
                                {{ __("active_collectors") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeCollectors }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-check fa-2x text-gray-300"></i>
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
                                {{ __("inactive_collectors") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $inactiveCollectors }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-6 col-xl-3">
            <div class="card border-left-danger shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-danger text-uppercase mb-1">
                                {{ __("suspended_collectors") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $suspendedCollectors }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-slash fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("filter_collectors") }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route("admin.collectors.index") }}" class="row g-3">
                <div class="col-12 col-md-3">
                    <label for="search" class="form-label visually-hidden">{{ __("search") }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request("search") }}" placeholder="{{ __("search_placeholder") }}"
                           style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-3">
                    <label for="status" class="form-label visually-hidden">{{ __("status") }}</label>
                    <select class="form-select" id="status" name="status" style="min-height: 44px;">
                        <option value="all">{{ __("all_status") }}</option>
                        <option value="active" {{ request("status") == "active" ? "selected" : "" }}>{{ __("active") }}</option>
                        <option value="inactive" {{ request("status") == "inactive" ? "selected" : "" }}>{{ __("inactive") }}</option>
                        <option value="suspended" {{ request("status") == "suspended" ? "selected" : "" }}>{{ __("suspended") }}</option>
                        <option value="pending" {{ request("status") == "pending" ? "selected" : "" }}>{{ __("pending") }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label for="zone" class="form-label visually-hidden">{{ __("collection_zone") }}</label>
                    <select class="form-select" id="zone" name="zone" style="min-height: 44px;">
                        <option value="all">{{ __("all_zones") }}</option>
                        @foreach($zones as $zone)
                            <option value="{{ $zone->id }}" {{ request("zone") == $zone->id ? "selected" : "" }}>{{ $zone->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __("filter") }}
                    </button>
                    <a href="{{ route("admin.collectors.index") }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Collectors Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("collectors_list") }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __("collector") }}">{{ __("collector") }}</th>
                            <th data-label="{{ __("employee_id") }}">{{ __("employee_id") }}</th>
                            <th data-label="{{ __("collection_zone") }}">{{ __("collection_zone") }}</th>
                            <th data-label="{{ __("contact") }}">{{ __("contact") }}</th>
                            <th data-label="{{ __("employment_date") }}">{{ __("employment_date") }}</th>
                            <th data-label="{{ __("status") }}">{{ __("status") }}</th>
                            <th data-label="{{ __("actions") }}">{{ __("actions") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($collectors as $index => $collector)
                        <tr>
                            <td data-label="#">{{ $collectors->firstItem() + $index }}</td>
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
                            <td data-label="{{ __("collection_zone") }}">
                                @if($collector->zones->isNotEmpty())
                                    @foreach($collector->zones as $zone)
                                        <span class="badge bg-info me-1 px-3 py-2">{{ $zone->name }}</span>
                                    @endforeach
                                @elseif($collector->collection_zone)
                                    <span class="badge bg-info px-3 py-2">{{ $collector->collection_zone }}</span>
                                @else
                                    <span class="text-muted">{{ __("not_assigned") }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __("contact") }}">
                                {{ $collector->phone_number ?? __("n_a") }}<br>
                                <small class="text-muted">{{ $collector->address ?? __("n_a") }}</small>
                            </td>
                            <td data-label="{{ __("employment_date") }}">{{ $collector->employment_date ? $collector->employment_date->format("d M Y") : ($collector->created_at instanceof \Carbon\Carbon ? $collector->created_at->format("d M Y") : \Carbon\Carbon::parse($collector->created_at)->format("d M Y")) }}</td>
                            <td data-label="{{ __("status") }}">
                                <span class="badge bg-{{ $collector->status === "active" ? "success" : ($collector->status === "inactive" ? "warning" : ($collector->status === "suspended" ? "danger" : "secondary")) }} px-3 py-2">
                                    {{ translate_status($collector->status) }}
                                </span>
                            </td>
                            <td data-label="{{ __("actions") }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route("admin.collectors.show", $collector) }}" class="btn btn-outline-info"
                                       title="{{ __("view") }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route("admin.collectors.edit", $collector) }}" class="btn btn-outline-primary"
                                       title="{{ __("edit") }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <button type="button" class="btn btn-outline-success" title="{{ __("assign_zones") }}" data-bs-toggle="modal" data-bs-target="#assignZonesModal{{ $collector->id }}"
                                            style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-map-marker-alt"></i>
                                    </button>
                                    <form action="{{ route("admin.collectors.toggle-status", $collector) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-{{ $collector->status === "active" ? "warning" : "success" }} btn-sm"
                                                title="{{ $collector->status === "active" ? __("deactivate") : __("activate") }}"
                                                style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-{{ $collector->status === "active" ? "ban" : "check" }}"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route("admin.collectors.destroy", $collector) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        @method("DELETE")
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="{{ __("delete") }}"
                                                onclick="return confirm('{{ __("confirm_delete_collector") }}')"
                                                style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">{{ __("no_collectors_found") }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $collectors->withQueryString()->links() }}
            </div>
        </div>
    </div>
</div>

<!-- Assign Zones Modals -->
@foreach($collectors as $collector)
<div class="modal fade" id="assignZonesModal{{ $collector->id }}" tabindex="-1" role="dialog" aria-labelledby="assignZonesModalLabel{{ $collector->id }}" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
        <div class="modal-content">
            <form action="{{ route("admin.collectors.assign-zones", $collector) }}" method="POST">
                @csrf
                <div class="modal-header bg-light py-3 px-4">
                    <h5 class="modal-title fw-semibold" id="assignZonesModalLabel{{ $collector->id }}">
                        <i class="fas fa-map-marker-alt text-success me-2"></i> {{ __("assign_zones_to_collector", ["name" => $collector->name]) }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body px-4">
                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                    <div class="mb-4">
                        <label for="zones{{ $collector->id }}" class="form-label fw-medium">{{ __("zones") }} <span class="text-danger">*</span></label>
                        <select class="form-control select2 @error("zones") is-invalid @enderror" id="zones{{ $collector->id }}" name="zones[]" multiple required data-placeholder="{{ __("select_zones") }}" style="min-height: 44px;">
                            <option value="">{{ __("select_zones") }}</option>
                            @php
                                $assignedZoneIds = $collector->zones->pluck('id')->toArray();
                            @endphp
                            @foreach($zones as $zone)
                                <option value="{{ $zone->id }}" {{ in_array($zone->id, $assignedZoneIds) ? "selected" : "" }}>
                                    {{ $zone->name }} @if($zone->code) <span class="text-muted">({{ $zone->code }})</span> @endif
                                </option>
                            @endforeach
                        </select>
                        <div class="form-text mt-2">{{ __("zones_help") }}</div>
                        @error("zones")
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <div class="modal-footer bg-light py-3 px-4">
                    <div class="d-flex justify-content-end gap-2 w-100">
                        <button type="button" class="btn btn-light" data-bs-dismiss="modal" style="min-height: 44px;">
                            <i class="fas fa-times me-1"></i> {{ __("cancel") }}
                        </button>
                        <button type="submit" class="btn btn-success" style="min-height: 44px;">
                            <i class="fas fa-check me-1"></i> {{ __("assign_zones") }}
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@endsection

@push("scripts")
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        if (typeof $ !== "undefined" && $.fn.select2) {
            // Initialize Select2 for all zone selects in modals with dropdownParent fix
            $("[id^='zones']").each(function() {
                var $select = $(this);
                var modalId = $select.closest('.modal').attr('id');
                $select.select2({
                    placeholder: "{{ __("select_zones") }}",
                    allowClear: true,
                    width: "100%",
                    dropdownParent: $('#' + modalId)
                });
            });
        }
    });
</script>
@endpush