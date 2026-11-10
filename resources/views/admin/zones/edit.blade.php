@extends("layouts.app")

@section("title", __("edit_zone", ["name" => $zone->name]))

@section("content")
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __("edit_zone", ["name" => $zone->name]) }}</h1>
        <div>
            <a href="{{ route("admin.zones.show", $zone) }}" class="btn btn-info">
                <i class="fas fa-eye"></i> {{ __("view_details") }}
            </a>
            <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> {{ __("back_to_list") }}
            </a>
        </div>
    </div>

    <!-- Error Message -->
    @if($errors->any())
        <div class="alert alert-danger">
            <h5 class="alert-heading">{{ __("validation_errors") }}:</h5>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Edit Form -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("zone_information") }}</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route("admin.zones.update", $zone) }}">
                @csrf
                @method("PUT")

                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name" class="form-label">{{ __("zone_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("name") is-invalid @enderror"
                               id="name" name="name" value="{{ old("name", $zone->name) }}" required
                               placeholder="{{ __("zone_name_placeholder") }}">
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="code" class="form-label">{{ __("zone_code") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase @error("code") is-invalid @enderror"
                               id="code" name="code" value="{{ old("code", $zone->code) }}" required
                               placeholder="{{ __("zone_code_placeholder") }}" maxlength="50">
                        <small class="text-muted">{{ __("zone_code_help") }}</small>
                        @error("code")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-12 mb-3">
                        <label for="description" class="form-label">{{ __("zone_description") }}</label>
                        <textarea class="form-control @error("description") is-invalid @enderror"
                                  id="description" name="description" rows="3"
                                  placeholder="{{ __("zone_description_placeholder") }}">{{ old("description", $zone->description) }}</textarea>
                        @error("description")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <div class="form-check form-switch mt-4">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active"
                                   {{ old("is_active", $zone->is_active) ? "checked" : "" }}>
                            <label class="form-check-label" for="is_active">{{ __("zone_is_active") }}</label>
                        </div>
                    </div>
                </div>

                <hr class="mt-4">

                <div class="text-end">
                    <a href="{{ route("admin.zones.show", $zone) }}" class="btn btn-secondary">{{ __("cancel") }}</a>
                    <button type="submit" class="btn btn-primary">{{ __("update_zone") }}</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Danger Zone - Delete Zone -->
    <div class="card shadow mb-4 border-danger">
        <div class="card-header bg-danger text-white">
            <h6 class="m-0 font-weight-bold">{{ __("danger_zone") }}</h6>
        </div>
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="text-danger">{{ __("delete_zone") }}</h5>
                    <p class="mb-0">{{ __("delete_zone_warning") }}</p>
                </div>
                <div class="col-md-4 text-end">
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteZoneModal">
                        <i class="fas fa-trash"></i> {{ __("delete_zone") }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Zone Modal -->
<div class="modal fade" id="deleteZoneModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route("admin.zones.destroy", $zone) }}" method="POST">
                @csrf
                @method("DELETE")
                <div class="modal-header">
                    <h5 class="modal-title text-danger">{{ __("delete_zone") }}</h5>
                    <button type="button" class="close" data-bs-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ __("warning") }}:</strong> {{ __("action_cannot_undo") }}
                    </div>

                    <p>{{ __("confirm_delete_zone") }}</p>

                    <div class="card bg-light">
                        <div class="card-body">
                            <p><strong>{{ __("zone_name") }}:</strong> {{ $zone->name }}</p>
                            <p><strong>{{ __("zone_code") }}:</strong> {{ $zone->code }}</p>
                            <p><strong>{{ __("collectors_count") }}:</strong> {{ $zone->collectors_count ?? 0 }}</p>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __("cancel") }}</button>
                    <button type="submit" class="btn btn-danger">{{ __("yes_delete_zone") }}</button>
                </div>
            </form>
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