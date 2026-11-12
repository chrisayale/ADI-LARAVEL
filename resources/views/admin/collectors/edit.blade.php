@extends("layouts.app")

@section("title", __("edit_collector", ["name" => $collector->name]))

@push("styles")
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section("content")
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __("edit_collector", ["name" => $collector->name]) }}</h1>
        <div>
            <a href="{{ route("admin.collectors.show", $collector) }}" class="btn btn-info">
                <i class="fas fa-eye"></i> {{ __("view_details") }}
            </a>
            <a href="{{ route("admin.collectors.index") }}" class="btn btn-secondary">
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

    <!-- Success Message -->
    @if(session("success"))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session("success") }}
            <button type="button" class="close" data-dismiss="alert" aria-label="Close">
                <span aria-hidden="true">&times;</span>
            </button>
        </div>
    @endif

    <!-- Edit Form -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("edit_collector_information") }}</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route("admin.collectors.update", $collector) }}" enctype="multipart/form-data">
                @csrf
                @method("PUT")

                <!-- User Type Display (Read-only) -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <label class="font-weight-bold">{{ __("user_type") }}</label>
                        <div class="form-control bg-light">
                            <span class="badge bg-info p-2">{{ __("collector") }}</span>
                        </div>
                        <small class="text-muted">{{ __("user_type_cannot_change") }}</small>
                    </div>
                </div>

                <!-- Personal Information -->
                <h5 class="border-bottom pb-2 mb-4">{{ __("personal_information") }}</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">{{ __("full_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("name") is-invalid @enderror"
                               id="name" name="name" value="{{ old("name", $collector->name) }}" required>
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="email">{{ __("email_address") }}</label>
                        <input type="email" class="form-control @error("email") is-invalid @enderror"
                               id="email" name="email" value="{{ old("email", $collector->email) }}">
                        @error("email")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __("email_auto_generated_hint") }}</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="phone_number">{{ __("phone_number") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("phone_number") is-invalid @enderror"
                               id="phone_number" name="phone_number" value="{{ old("phone_number", $collector->phone_number) }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="Format: + followed by 12 digits">
                        @error("phone_number")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __("phone_format_hint") }}</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="national_id">{{ __("national_id_passport") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("national_id") is-invalid @enderror"
                               id="national_id" name="national_id" value="{{ old("national_id", $collector->national_id) }}" required>
                        @error("national_id")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-12 mb-3">
                        <label for="address">{{ __("physical_address") }} <span class="text-danger">*</span></label>
                        <textarea class="form-control @error("address") is-invalid @enderror"
                                  id="address" name="address" rows="2" required>{{ old("address", $collector->address) }}</textarea>
                        @error("address")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Next of Kin Information -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __("next_of_kin_information") }}</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="next_of_kin_name">{{ __("next_of_kin_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("next_of_kin_name") is-invalid @enderror"
                               id="next_of_kin_name" name="next_of_kin_name"
                               value="{{ old("next_of_kin_name", $collector->next_of_kin_name) }}" required>
                        @error("next_of_kin_name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="next_of_kin_phone">{{ __("next_of_kin_phone") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("next_of_kin_phone") is-invalid @enderror"
                               id="next_of_kin_phone" name="next_of_kin_phone"
                               value="{{ old("next_of_kin_phone", $collector->next_of_kin_phone) }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="Format: + followed by 12 digits">
                        @error("next_of_kin_phone")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __("phone_format_hint") }}</small>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="next_of_kin_relationship">{{ __("relationship") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("next_of_kin_relationship") is-invalid @enderror"
                               id="next_of_kin_relationship" name="next_of_kin_relationship"
                               value="{{ old("next_of_kin_relationship", $collector->next_of_kin_relationship) }}" required>
                        @error("next_of_kin_relationship")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Collector Specific Fields -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __("employment_information") }}</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="employee_id">{{ __("employee_id") }}</label>
                        <input type="text" class="form-control @error("employee_id") is-invalid @enderror"
                               id="employee_id" name="employee_id"
                               value="{{ old("employee_id", $collector->employee_id) }}"
                               placeholder="{{ __("employee_id_placeholder") }}">
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            {{ __("employee_id_help") }}
                        </small>
                        @error("employee_id")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="employment_date">{{ __("employment_date") }}</label>
                        <input type="date" class="form-control @error("employment_date") is-invalid @enderror"
                               id="employment_date" name="employment_date"
                               value="{{ old("employment_date", $collector->employment_date ? $collector->employment_date->format("Y-m-d") : date("Y-m-d")) }}">
                        @error("employment_date")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="position">{{ __("position_title") }}</label>
                        <input type="text" class="form-control @error("position") is-invalid @enderror"
                               id="position" name="position" value="{{ old("position", $collector->position) }}"
                               placeholder="{{ __("position_placeholder") }}">
                        @error("position")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="zones">{{ __("zones") }} <span class="text-danger">*</span></label>
                        <select class="form-control select2 @error("zones") is-invalid @enderror" id="zones" name="zones[]" multiple="multiple" required data-placeholder="{{ __("select_zones") }}">
                            @foreach($zones as $zone)
                                <option value="{{ $zone->id }}" {{ $collector->zones->contains($zone->id) || in_array($zone->id, old('zones', [])) ? 'selected' : '' }}>
                                    {{ $zone->name }} @if($zone->code) <span class="text-muted">({{ $zone->code }})</span> @endif
                                </option>
                            @endforeach
                        </select>
                        <small class="text-muted">{{ __("zones_help") }}</small>
                        @error("zones")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __("account_information") }}</h5>
                <div class="row">
                    <!-- Authentication Method Selector -->
                    <div class="col-md-12 mb-3">
                        <label class="font-weight-bold">{{ __("auth_method") }} <span class="text-danger">*</span></label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_password" value="password" {{ ($collector->pin_code ? false : true) ? 'checked' : '' }}>
                            <label class="form-check-label" for="auth_method_password">{{ __("auth_method_password") }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_pin" value="pin" {{ $collector->pin_code ? 'checked' : '' }}>
                            <label class="form-check-label" for="auth_method_pin">{{ __("auth_method_pin") }}</label>
                        </div>
                        @error('auth_method')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3" id="password-fields">
                        <label for="password">{{ __("new_password") }}</label>
                        <input type="password" class="form-control @error("password") is-invalid @enderror"
                               id="password" name="password">
                        <small class="text-muted">{{ __("password_optional_help") }}</small>
                        @error("password")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3" id="password-confirm-field">
                        <label for="password_confirmation">{{ __("confirm_new_password") }}</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation">
                    </div>

                    <div class="col-md-6 mb-3" id="pin-fields" style="display: none;">
                        <label for="pin">{{ __("pin_code") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("pin") is-invalid @enderror"
                               id="pin" name="pin" maxlength="4" inputmode="numeric" pattern="[0-9]*">
                        <small class="text-muted">{{ __("pin_code_hint") }}</small>
                        @error("pin")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3" id="pin-confirm-field" style="display: none;">
                        <label for="pin_confirmation" id="pin_confirm_label">{{ __("confirm_pin") }}</label>
                        <input type="text" class="form-control" id="pin_confirmation" name="pin_confirmation" maxlength="4" inputmode="numeric" pattern="[0-9]*">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="status">{{ __("account_status") }} <span class="text-danger">*</span></label>
                        <select class="form-control @error("status") is-invalid @enderror" id="status" name="status" required>
                            <option value="active" {{ old("status", $collector->status) == "active" ? "selected" : "" }}>{{ __("active") }}</option>
                            <option value="pending" {{ old("status", $collector->status) == "pending" ? "selected" : "" }}>{{ __("pending") }}</option>
                            <option value="inactive" {{ old("status", $collector->status) == "inactive" ? "selected" : "" }}>{{ __("inactive") }}</option>
                            <option value="suspended" {{ old("status", $collector->status) == "suspended" ? "selected" : "" }}>{{ __("suspended") }}</option>
                        </select>
                        @error("status")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="profile_photo">{{ __("profile_photo") }}</label>
                        <div class="d-flex align-items-center">
                            <div class="me-3">
                                @if($collector->profile_photo)
                                    <img src="{{ asset("storage/" . $collector->profile_photo) }}"
                                         class="rounded-circle"
                                         style="width: 50px; height: 50px; object-fit: cover;"
                                         alt="{{ $collector->name }}">
                                @else
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                         style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        {{ strtoupper(substr($collector->name, 0, 2)) }}
                                    </div>
                                @endif
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" class="form-control-file" id="profile_photo" name="profile_photo" accept="image/*">
                                <small class="text-muted">{{ __("photo_formats") }}</small>
                            </div>
                        </div>
                        @error("profile_photo")
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <hr class="mt-4">

                <div class="text-end">
                    <a href="{{ route("admin.collectors.show", $collector) }}" class="btn btn-secondary">{{ __("cancel") }}</a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save"></i> {{ __("update_collector") }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Danger Zone - Delete Collector -->
    <div class="card shadow mb-4 border-danger">
        <div class="card-header bg-danger text-white">
            <h6 class="m-0 font-weight-bold">{{ __("danger_zone") }}</h6>
        </div>
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="text-danger">{{ __("delete_collector_account") }}</h5>
                    <p class="mb-0">{{ __("delete_collector_warning") }}</p>
                </div>
                <div class="col-md-4 text-end">
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteCollectorModal">
                        <i class="fas fa-trash"></i> {{ __("delete_collector") }}
                    </button>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Delete Collector Modal -->
<div class="modal fade" id="deleteCollectorModal" tabindex="-1" role="dialog">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route("admin.collectors.destroy", $collector) }}" method="POST">
                @csrf
                @method("DELETE")
                <div class="modal-header">
                    <h5 class="modal-title text-danger">{{ __("delete_collector") }}</h5>
                    <button type="button" class="close" data-bs-dismiss="modal">
                        <span>&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ __("warning") }}:</strong> {{ __("action_cannot_undo") }}
                    </div>

                    <p>{{ __("confirm_delete_collector") }}</p>

                    <div class="card bg-light">
                        <div class="card-body">
                            <p><strong>{{ __("full_name") }}:</strong> {{ $collector->name }}</p>
                            <p><strong>{{ __("email_address") }}:</strong> {{ $collector->email }}</p>
                            <p><strong>{{ __("employee_id") }}:</strong> {{ $collector->employee_id }}</p>
                            @if($collector->collection_zone)
                                <p><strong>{{ __("collection_zone") }}:</strong> {{ $collector->collection_zone }}</p>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __("cancel") }}</button>
                    <button type="submit" class="btn btn-danger">{{ __("yes_delete_collector") }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push("scripts")
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Initialize Select2 for zones
    document.addEventListener("DOMContentLoaded", function() {
        if (typeof $ !== "undefined" && $.fn.select2) {
            $("#zones").select2({
                placeholder: "{{ __("select_zones") }}",
                allowClear: true,
                width: "100%"
            });
        }
    });

    // Preview image before upload
    document.getElementById("profile_photo")?.addEventListener("change", function(e) {
        const file = e.target.files[0];
        if (file) {
            // Check file size (2MB limit)
            if (file.size > 2 * 1024 * 1024) {
                alert("{{ __("file_size_limit") }}");
                this.value = "";
                return;
            }

            // Check file type
            const validTypes = ["image/jpeg", "image/png", "image/gif"];
            if (!validTypes.includes(file.type)) {
                alert("{{ __("valid_image_types") }}");
                this.value = "";
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.querySelector(".rounded-circle");
                if (preview && preview.tagName === "IMG") {
                    preview.src = e.target.result;
                } else {
                    // If it is a div with initials, replace it with an image
                    const container = document.querySelector(".d-flex.align-items-center .me-3");
                    if (container) {
                        container.innerHTML = `<img src="${e.target.result}" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;" alt="Preview">`;
                    }
                }
            };
            reader.readAsDataURL(file);
        }
    });

    // Confirm before leaving with unsaved changes
    let formModified = false;
    const form = document.querySelector("form");
    const inputs = form?.querySelectorAll("input, select, textarea") || [];

    inputs.forEach(input => {
        input.addEventListener("change", () => {
            formModified = true;
        });
        input.addEventListener("keyup", () => {
            formModified = true;
        });
    });

    window.addEventListener("beforeunload", function(e) {
        if (formModified) {
            e.preventDefault();
            e.returnValue = "{{ __("unsaved_changes_warning") }}";
        }
    });

    form?.addEventListener("submit", function() {
        formModified = false;
    });

    // Toggle authentication method (Password / PIN)
    function toggleAuthMethod() {
        const isPassword = document.getElementById('auth_method_password').checked;
        const passwordFields = document.getElementById('password-fields');
        const passwordConfirmField = document.getElementById('password-confirm-field');
        const pinFields = document.getElementById('pin-fields');
        const pinConfirmField = document.getElementById('pin-confirm-field');
        const passwordInput = document.getElementById('password');
        const pinInput = document.getElementById('pin');
        const pinConfirmLabel = document.getElementById('pin_confirm_label');

        if (isPassword) {
            passwordFields.style.display = 'block';
            passwordConfirmField.style.display = 'block';
            pinFields.style.display = 'none';
            pinConfirmField.style.display = 'none';

            passwordInput.required = false;
            passwordInput.removeAttribute('minlength');
            document.getElementById('password_confirmation').required = false;

            pinInput.required = false;
            pinInput.removeAttribute('minlength');
            document.getElementById('pin_confirmation').required = false;

            // Update PIN confirm label
            if (pinConfirmLabel) {
                pinConfirmLabel.textContent = '{{ __("confirm_pin") }}';
            }
        } else {
            passwordFields.style.display = 'none';
            passwordConfirmField.style.display = 'none';
            pinFields.style.display = 'block';
            pinConfirmField.style.display = 'block';

            passwordInput.required = false;
            passwordInput.removeAttribute('minlength');
            document.getElementById('password_confirmation').required = false;

            pinInput.required = false;
            pinInput.removeAttribute('minlength');
            document.getElementById('pin_confirmation').required = false;

            // Update PIN confirm label
            if (pinConfirmLabel) {
                pinConfirmLabel.textContent = '{{ __("confirm_pin") }}';
            }
        }
    }

    document.getElementById('auth_method_password')?.addEventListener('change', toggleAuthMethod);
    document.getElementById('auth_method_pin')?.addEventListener('change', toggleAuthMethod);

    // Initialize auth method on load
    document.addEventListener('DOMContentLoaded', function() {
        toggleAuthMethod();
    });
</script>
@endpush