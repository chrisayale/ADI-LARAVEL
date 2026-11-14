@extends("layouts.app")

@section("title", __("zone_management"))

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
</style>
@endpush

@section("content")
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-map-marked-alt me-2"></i> {{ __("zone_management") }}
        </h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createZoneModal" style="min-height: 44px;">
            <i class="fas fa-plus"></i> {{ __("add_zone") }}
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __("total_zones") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $totalZones }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-map-marked-alt fa-2x text-gray-300"></i>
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
                                {{ __("active_zones") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $activeZones }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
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
                                {{ __("inactive_zones") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $inactiveZones }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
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
                                {{ __("zones_with_collectors") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $zonesWithCollectors }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter and Search -->
    <div class="card shadow-sm border-0 mb-4">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("filter_zones") }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route("admin.zones.index") }}" class="row g-3">
                <div class="col-12 col-md-4">
                    <label for="search" class="form-label visually-hidden">{{ __("search") }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request("search") }}" placeholder="{{ __("search_placeholder") }}"
                           style="min-height: 44px;">
                </div>
                <div class="col-12 col-md-4">
                    <label for="status" class="form-label visually-hidden">{{ __("status") }}</label>
                    <select class="form-select" id="status" name="status" style="min-height: 44px;">
                        <option value="all">{{ __("all_status") }}</option>
                        <option value="active" {{ request("status") == "active" ? "selected" : "" }}>{{ __("active") }}</option>
                        <option value="inactive" {{ request("status") == "inactive" ? "selected" : "" }}>{{ __("inactive") }}</option>
                    </select>
                </div>
                <div class="col-12 col-md-4 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1" style="min-height: 44px;">
                        <i class="fas fa-filter"></i> {{ __("filter") }}
                    </button>
                    <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Zones Table -->
    <div class="card shadow-sm border-0">
        <div class="card-header bg-white border-0 py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("zones_list") }}</h6>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive table-responsive-custom">
                <table class="table table-bordered table-hover mb-0">
                    <thead class="table-light">
                        <tr>
                            <th data-label="#">#</th>
                            <th data-label="{{ __("zone_name") }}">{{ __("zone_name") }}</th>
                            <th data-label="{{ __("zone_code") }}">{{ __("zone_code") }}</th>
                            <th data-label="{{ __("zone_description") }}">{{ __("zone_description") }}</th>
                            <th data-label="{{ __("status") }}">{{ __("status") }}</th>
                            <th data-label="{{ __("collectors_count") }}">{{ __("collectors_count") }}</th>
                            <th data-label="{{ __("created_at") }}">{{ __("created_at") }}</th>
                            <th data-label="{{ __("actions") }}">{{ __("actions") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($zones as $index => $zone)
                        <tr>
                            <td data-label="#">{{ $zones->firstItem() + $index }}</td>
                            <td data-label="{{ __("zone_name") }}">
                                <strong>{{ $zone->name }}</strong>
                            </td>
                            <td data-label="{{ __("zone_code") }}"><code>{{ $zone->code }}</code></td>
                            <td data-label="{{ __("zone_description") }}">
                                @if($zone->description)
                                    {{ $zone->description }}
                                @else
                                    <span class="text-muted">{{ __("n_a") }}</span>
                                @endif
                            </td>
                            <td data-label="{{ __("status") }}">
                                <span class="badge bg-{{ $zone->is_active ? "success" : "secondary" }} px-3 py-2">
                                    {{ $zone->is_active ? __("active") : __("inactive") }}
                                </span>
                            </td>
                            <td data-label="{{ __("collectors_count") }}">{{ $zone->collectors_count ?? 0 }}</td>
                            <td data-label="{{ __("created_at") }}">{{ $zone->created_at->format("d M Y") }}</td>
                            <td data-label="{{ __("actions") }}">
                                <div class="btn-group btn-group-sm d-flex flex-wrap gap-2" role="group">
                                    <a href="{{ route("admin.zones.show", $zone) }}" class="btn btn-outline-info"
                                       title="{{ __("view") }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route("admin.zones.edit", $zone) }}" class="btn btn-outline-primary"
                                       title="{{ __("edit") }}" style="min-height: 44px; min-width: 44px;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route("admin.zones.toggle-status", $zone) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-{{ $zone->is_active ? "warning" : "success" }} btn-sm"
                                                title="{{ $zone->is_active ? __("deactivate") : __("activate") }}"
                                                style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-{{ $zone->is_active ? "ban" : "check" }}"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route("admin.zones.destroy", $zone) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        @method("DELETE")
                                        <button type="submit" class="btn btn-outline-danger btn-sm" title="{{ __("delete") }}"
                                                onclick="return confirm('{{ __("confirm_delete_zone") }}')"
                                                style="min-height: 44px; min-width: 44px;">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">{{ __("no_zones_found") }}</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <div class="d-flex justify-content-center mt-4">
                {{ $zones->withQueryString()->links() }}
            </div>
        </div>
    </div>

    <!-- Create Zone Modal -->
    <div class="modal fade" id="createZoneModal" tabindex="-1" role="dialog">
        <div class="modal-dialog" role="document">
            <div class="modal-content">
                <form action="{{ route("admin.zones.store") }}" method="POST">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title"><i class="fas fa-plus me-2"></i> {{ __("add_zone") }}</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @if($errors->any())
                            <div class="alert alert-danger">
                                <ul class="mb-0">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                        <div class="mb-3">
                            <label for="name" class="form-label">{{ __("zone_name") }} <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error("name") is-invalid @enderror" id="name" name="name" required
                                   placeholder="{{ __("zone_name_placeholder") }}" value="{{ old("name") }}" style="min-height: 44px;">
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        </div>
                        <div class="mb-3">
                            <label for="code" class="form-label">{{ __("zone_code") }}</label>
                            <input type="text" class="form-control text-uppercase @error("code") is-invalid @enderror" id="code" name="code"
                                   placeholder="{{ __("zone_code_placeholder") }}" maxlength="50" value="{{ old("code") }}" style="min-height: 44px;">
                        @error("code")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                            <small class="text-muted">{{ __("zone_code_auto_help") }}</small>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">{{ __("zone_description") }}</label>
                            <textarea class="form-control @error("description") is-invalid @enderror" id="description" name="description" rows="3"
                                      placeholder="{{ __("zone_description_placeholder") }}" style="min-height: 44px;">{{ old("description") }}</textarea>
                        @error("description")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        </div>
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active" checked>
                            <label class="form-check-label" for="is_active">{{ __("zone_is_active") }}</label>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __("cancel") }}</button>
                        <button type="submit" class="btn btn-primary" style="min-height: 44px;">{{ __("create_zone") }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push("scripts")
<script>
    // Auto-uppercase code input
    document.getElementById("code")?.addEventListener("input", function() {
        this.value = this.value.toUpperCase();
    });

    // Auto-clear validation errors when typing
    document.querySelectorAll("input, select, textarea").forEach(input => {
        input.addEventListener("input", function() {
            this.classList.remove("is-invalid");
        });
    });
</script>
@endpush