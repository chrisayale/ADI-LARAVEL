@extends("layouts.app")

@section("title", __("add_new_collector"))

@php
    $year = date("Y");
@endphp

@push("styles")
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section("content")
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __("add_new_collector") }}</h1>
        <a href="{{ route("admin.collectors.index") }}" class="btn btn-secondary" style="min-height: 44px;">
            <i class="fas fa-arrow-left"></i> {{ __("back_to_list") }}
        </a>
    </div>

    <!-- Error Message -->
    @if($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Create Form -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __("collector_information") }}</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route("admin.collectors.store") }}" enctype="multipart/form-data">
                @csrf

                <!-- Personal Information -->
                <h5 class="border-bottom pb-2 mb-4">{{ __("personal_information") }}</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label">{{ __("full_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("name") is-invalid @enderror"
                               id="name" name="name" value="{{ old("name") }}" required style="min-height: 44px;">
                        @error("name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label">{{ __("email_address") }}</label>
                        <input type="email" class="form-control @error("email") is-invalid @enderror"
                               id="email" name="email" value="{{ old("email") }}" style="min-height: 44px;">
                        @error("email")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __("email_auto_generated_hint") }}</small>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="phone_number" class="form-label">{{ __("phone_number") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("phone_number") is-invalid @enderror"
                               id="phone_number" name="phone_number" value="{{ old("phone_number") }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="{{ __('msg_format_followed_by_12_digits') }}" style="min-height: 44px;">
                        @error("phone_number")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __("phone_format_hint") }}</small>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="national_id" class="form-label">{{ __("national_id_passport") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("national_id") is-invalid @enderror"
                               id="national_id" name="national_id" value="{{ old("national_id") }}" required style="min-height: 44px;">
                        @error("national_id")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">{{ __("physical_address") }} <span class="text-danger">*</span></label>
                        <textarea class="form-control @error("address") is-invalid @enderror"
                                  id="address" name="address" rows="2" required style="min-height: 44px;">{{ old("address") }}</textarea>
                        @error("address")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Next of Kin Information -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __("next_of_kin_information") }}</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="next_of_kin_name" class="form-label">{{ __("next_of_kin_name") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("next_of_kin_name") is-invalid @enderror"
                               id="next_of_kin_name" name="next_of_kin_name" value="{{ old("next_of_kin_name") }}" required style="min-height: 44px;">
                        @error("next_of_kin_name")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="next_of_kin_phone" class="form-label">{{ __("next_of_kin_phone") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("next_of_kin_phone") is-invalid @enderror"
                               id="next_of_kin_phone" name="next_of_kin_phone" value="{{ old("next_of_kin_phone") }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="{{ __('msg_format_followed_by_12_digits') }}" style="min-height: 44px;">
                        @error("next_of_kin_phone")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __("phone_format_hint") }}</small>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="next_of_kin_relationship" class="form-label">{{ __("relationship") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("next_of_kin_relationship") is-invalid @enderror"
                               id="next_of_kin_relationship" name="next_of_kin_relationship" value="{{ old("next_of_kin_relationship") }}" required style="min-height: 44px;">
                        @error("next_of_kin_relationship")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Collector Specific Fields -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __("employment_information") }}</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="employee_id" class="form-label">{{ __("employee_id") }}</label>
                        <input type="text" class="form-control @error("employee_id") is-invalid @enderror"
                               id="employee_id" name="employee_id" value="{{ old("employee_id") }}"
                               placeholder="{{ __("employee_id_placeholder") }}" style="min-height: 44px;">
                        <small class="text-muted">
                            <i class="fas fa-info-circle"></i>
                            {{ __("employee_id_help") }}
                        </small>
                        @error("employee_id")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="employment_date" class="form-label">{{ __("employment_date") }}</label>
                        <input type="date" class="form-control @error("employment_date") is-invalid @enderror"
                               id="employment_date" name="employment_date" value="{{ old("employment_date", date("Y-m-d")) }}" style="min-height: 44px;">
                        @error("employment_date")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="position" class="form-label">{{ __("position_title") }}</label>
                        <input type="text" class="form-control @error("position") is-invalid @enderror"
                               id="position" name="position" value="{{ old("position", "Collecteur") }}"
                               placeholder="{{ __("position_placeholder") }}" style="min-height: 44px;">
                        @error("position")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="zones" class="form-label">{{ __("zones") }} <span class="text-danger">*</span></label>
                        <select class="form-select select2 @error("zones") is-invalid @enderror" id="zones" name="zones[]" multiple="multiple" required data-placeholder="{{ __("select_zones") }}" style="min-height: 44px;">
                            @foreach($zones as $zone)
                                <option value="{{ $zone->id }}" {{ in_array($zone->id, old('zones', [])) ? 'selected' : '' }}>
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
                <div class="row g-3">
                    <!-- Authentication Method Selector -->
                    <div class="col-12">
                        <label class="form-label font-weight-bold">{{ __("auth_method") }} <span class="text-danger">*</span></label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_password" value="password" checked>
                            <label class="form-check-label" for="auth_method_password">{{ __("auth_method_password") }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_pin" value="pin">
                            <label class="form-check-label" for="auth_method_pin">{{ __("auth_method_pin") }}</label>
                        </div>
                        @error('auth_method')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6" id="password-fields">
                        <label for="password" class="form-label">{{ __("password") }} <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error("password") is-invalid @enderror"
                               id="password" name="password" required minlength="8" style="min-height: 44px;">
                        <small class="text-muted">{{ __("password_min_chars") }}</small>
                        @error("password")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6" id="password-confirm-field">
                        <label for="password_confirmation" class="form-label">{{ __("confirm_password") }} <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required style="min-height: 44px;">
                    </div>

                    <div class="col-12 col-md-6" id="pin-fields" style="display: none;">
                        <label for="pin" class="form-label">{{ __("pin_code") }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error("pin") is-invalid @enderror"
                               id="pin" name="pin" maxlength="4" inputmode="numeric" pattern="[0-9]*" required style="min-height: 44px;">
                        <small class="text-muted">{{ __("pin_code_hint") }}</small>
                        @error("pin")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6" id="pin-confirm-field" style="display: none;">
                        <label for="pin_confirmation" id="pin_confirm_label" class="form-label">{{ __("confirm_pin") }}</label>
                        <input type="text" class="form-control" id="pin_confirmation" name="pin_confirmation" maxlength="4" inputmode="numeric" pattern="[0-9]*" style="min-height: 44px;">
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="status" class="form-label">{{ __("account_status") }} <span class="text-danger">*</span></label>
                        <select class="form-select @error("status") is-invalid @enderror" id="status" name="status" required style="min-height: 44px;">
                            <option value="active" {{ old("status", "active") == "active" ? "selected" : "" }}>{{ __("active") }}</option>
                            <option value="pending" {{ old("status") == "pending" ? "selected" : "" }}>{{ __("pending") }}</option>
                            <option value="inactive" {{ old("status") == "inactive" ? "selected" : "" }}>{{ __("inactive") }}</option>
                            <option value="suspended" {{ old("status") == "suspended" ? "selected" : "" }}>{{ __("suspended") }}</option>
                        </select>
                        @error("status")
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="profile_photo" class="form-label">{{ __("profile_photo") }}</label>
                        <input type="file" class="form-control @error("profile_photo") is-invalid @enderror" id="profile_photo" name="profile_photo" accept="image/*" style="min-height: 44px;">
                        <small class="text-muted">{{ __("photo_formats") }}</small>
                        @error("profile_photo")
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <hr class="mt-4">

                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
                    <button type="reset" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">{{ __("reset") }}</button>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px; min-width: 44px;">{{ __("create_collector") }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push("scripts")
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Update placeholders with current year
    document.addEventListener("DOMContentLoaded", function() {
        const year = new Date().getFullYear();

        const empInput = document.getElementById("employee_id");
        if (empInput) {
            empInput.placeholder = "{{ __("employee_id_placeholder_js", ["year" => $year]) }}";
        }

        // Initialize Select2 for zones
        if (typeof $ !== "undefined" && $.fn.select2) {
            $("#zones").select2({
                placeholder: "{{ __("select_zones") }}",
                allowClear: true,
                width: "100%"
            });
        }

        // Auto-clear validation errors when typing
        document.querySelectorAll("input, select, textarea").forEach(input => {
            input.addEventListener("input", function() {
                this.classList.remove("is-invalid");
            });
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

                passwordInput.required = true;
                passwordInput.setAttribute('minlength', '8');
                document.getElementById('password_confirmation').required = true;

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

                pinInput.required = true;
                pinInput.setAttribute('minlength', '4');
                document.getElementById('pin_confirmation').required = true;

                // Update PIN confirm label
                if (pinConfirmLabel) {
                    pinConfirmLabel.textContent = '{{ __("confirm_pin") }}';
                }
            }
        }

        document.getElementById('auth_method_password').addEventListener('change', toggleAuthMethod);
        document.getElementById('auth_method_pin').addEventListener('change', toggleAuthMethod);

        // Initialize auth method on load
        document.addEventListener('DOMContentLoaded', function() {
            toggleAuthMethod();
        });
    });
</script>
@endpush

@push('styles')
<style>
    .select2-container--default .select2-selection--single {
        height: 44px;
        border: 1px solid #d1d3e2;
        border-radius: 0.35rem;
    }
    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 42px;
    }
    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 42px;
    }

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