@extends("layouts.app")

@section("title", __("zone_management"))

@push("styles")
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section("content")
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">
            <i class="fas fa-map-marked-alt me-2"></i> {{ __("zone_management") }}
        </h1>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createZoneModal">
            <i class="fas fa-plus"></i> {{ __("add_zone") }}
        </button>
    </div>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                {{ __("total_zones") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $zones->total() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-map-marked-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                {{ __("active_zones") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $zones->filter(fn($z) => $z->is_active)->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                {{ __("inactive_zones") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $zones->filter(fn($z) => !$z->is_active)->count() }}</div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-times-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                {{ __("zones_with_collectors") }}
                            </div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">{{ $zones->filter(fn($z) => $z->collectors_count > 0)->count() }}</div>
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
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("filter_zones") }}</h6>
        </div>
        <div class="card-body">
            <form method="GET" action="{{ route("admin.zones.index") }}" class="row g-3">
                <div class="col-md-4">
                    <label for="search" class="form-label">{{ __("search") }}</label>
                    <input type="text" class="form-control" id="search" name="search"
                           value="{{ request("search") }}" placeholder="{{ __("search_placeholder") }}">
                </div>
                <div class="col-md-4">
                    <label for="status" class="form-label">{{ __("status") }}</label>
                    <select class="form-control" id="status" name="status">
                        <option value="all">{{ __("all_status") }}</option>
                        <option value="active" {{ request("status") == "active" ? "selected" : "" }}>{{ __("active") }}</option>
                        <option value="inactive" {{ request("status") == "inactive" ? "selected" : "" }}>{{ __("inactive") }}</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary w-100 me-2">
                        <i class="fas fa-filter"></i> {{ __("filter") }}
                    </button>
                    <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary w-100">
                        <i class="fas fa-redo"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Zones Table -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("zones_list") }}</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover" width="100%" cellspacing="0">
                    <thead class="thead-light">
                        <tr>
                            <th>#</th>
                            <th>{{ __("zone_name") }}</th>
                            <th>{{ __("zone_code") }}</th>
                            <th>{{ __("zone_description") }}</th>
                            <th>{{ __("status") }}</th>
                            <th>{{ __("collectors_count") }}</th>
                            <th>{{ __("created_at") }}</th>
                            <th>{{ __("actions") }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($zones as $index => $zone)
                        <tr>
                            <td>{{ $zones->firstItem() + $index }}</td>
                            <td>
                                <strong>{{ $zone->name }}</strong>
                            </td>
                            <td><code>{{ $zone->code }}</code></td>
                            <td>
                                @if($zone->description)
                                    {{ $zone->description }}
                                @else
                                    <span class="text-muted">{{ __("n_a") }}</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-{{ $zone->is_active ? "success" : "secondary" }} px-3 py-2">
                                    {{ $zone->is_active ? __("active") : __("inactive") }}
                                </span>
                            </td>
                            <td>{{ $zone->collectors_count ?? 0 }}</td>
                            <td>{{ $zone->created_at->format("d M Y") }}</td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <a href="{{ route("admin.zones.show", $zone) }}" class="btn btn-info" title="{{ __("view") }}">
                                        <i class="fas fa-eye"></i>
                                    </a>
                                    <a href="{{ route("admin.zones.edit", $zone) }}" class="btn btn-primary" title="{{ __("edit") }}">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route("admin.zones.toggle-status", $zone) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-{{ $zone->is_active ? "warning" : "success" }}"
                                                title="{{ $zone->is_active ? __("deactivate") : __("activate") }}">
                                            <i class="fas fa-{{ $zone->is_active ? "ban" : "check" }}"></i>
                                        </button>
                                    </form>
                                    <form action="{{ route("admin.zones.destroy", $zone) }}" method="POST" class="d-inline delete-form">
                                        @csrf
                                        @method("DELETE")
                                        <button type="submit" class="btn btn-danger" title="{{ __("delete") }}"
                                                onclick="return confirm('{{ __("confirm_delete_zone") }}')">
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
                        <button type="button" class="close" data-bs-dismiss="modal">
                            <span>&times;</span>
                        </button>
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
                                   placeholder="{{ __("zone_name_placeholder") }}" value="{{ old("name") }}">
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        </div>
                        <div class="mb-3">
                            <label for="code" class="form-label">{{ __("zone_code") }}</label>
                            <input type="text" class="form-control text-uppercase @error("code") is-invalid @enderror" id="code" name="code"
                                   placeholder="{{ __("zone_code_placeholder") }}" maxlength="50" value="{{ old("code") }}">
                        @error("code")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                            <small class="text-muted">{{ __("zone_code_auto_help") }}</small>
                        </div>
                        <div class="mb-3">
                            <label for="description" class="form-label">{{ __("zone_description") }}</label>
                            <textarea class="form-control @error("description") is-invalid @enderror" id="description" name="description" rows="3"
                                      placeholder="{{ __("zone_description_placeholder") }}">{{ old("description") }}</textarea>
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
                        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __("cancel") }}</button>
                        <button type="submit" class="btn btn-primary">{{ __("create_zone") }}</button>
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