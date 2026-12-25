@extends("layouts.app")

@section("title", __("edit_zone", ["name" => $zone->name]))

@section("content")
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __("edit_zone", ["name" => $zone->name]) }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route("admin.zones.show", $zone) }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-eye"></i> {{ __("view_details") }}
            </a>
            <a href="{{ route("admin.zones.index") }}" class="btn btn-secondary" style="min-height: 44px;">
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

                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label">{{ __("zone_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("name") is-invalid @enderror"
                               id="name" name="name" value="{{ old("name", $zone->name) }}" required
                               placeholder="{{ __("zone_name_placeholder") }}" style="min-height: 44px;">
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="code" class="form-label">{{ __("zone_code") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control text-uppercase @error("code") is-invalid @enderror"
                               id="code" name="code" value="{{ old("code", $zone->code) }}" required
                               placeholder="{{ __("zone_code_placeholder") }}" maxlength="50" style="min-height: 44px;">
                        <small class="text-muted">{{ __("zone_code_help") }}</small>
                        @error("code")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="description" class="form-label">{{ __("zone_description") }}</label>
                        <textarea class="form-control @error("description") is-invalid @enderror"
                                  id="description" name="description" rows="3"
                                  placeholder="{{ __("zone_description_placeholder") }}" style="min-height: 44px;">{{ old("description", $zone->description) }}</textarea>
                        @error("description")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <div class="form-check form-switch mt-2">
                            <input type="checkbox" class="form-check-input" id="is_active" name="is_active"
                                   {{ old("is_active", $zone->is_active) ? "checked" : "" }}>
                            <label class="form-check-label" for="is_active">{{ __("zone_is_active") }}</label>
                        </div>
                    </div>
                </div>

                <hr class="mt-4">

                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
                    <a href="{{ route("admin.zones.show", $zone) }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">{{ __("cancel") }}</a>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px; min-width: 44px;">{{ __("update_zone") }}</button>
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
                <div class="col-12 col-md-8">
                    <h5 class="text-danger">{{ __("delete_zone") }}</h5>
                    <p class="mb-0">{{ __("delete_zone_warning") }}</p>
                </div>
                <div class="col-12 col-md-4 text-md-end mt-2 mt-md-0">
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteZoneModal" style="min-height: 44px;">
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
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ __("warning") }}:</strong> {{ __("action_cannot_undo") }}
                    </div>

                    <p>{{ __("confirm_delete_zone") }}</p>

                    <div class="card bg-light">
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
                                            <td data-label="{{ __('value') }}">{{ $zone->code }}</td>
                                        </tr>
                                        <tr>
                                            <td data-label="{{ __("collectors_count") }}"><strong>{{ __("collectors_count") }}:</strong></td>
                                            <td data-label="{{ __('value') }}">{{ $zone->collectors_count ?? 0 }}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __("cancel") }}</button>
                    <button type="submit" class="btn btn-danger" style="min-height: 44px;">{{ __("yes_delete_zone") }}</button>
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