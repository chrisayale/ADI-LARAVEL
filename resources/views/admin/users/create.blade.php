@extends('layouts.app')

@section('title', __('add_new_user'))

@php
    $year = date('Y');
@endphp

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="container-fluid">
    <!-- Page Heading -->
    <div class="d-sm-flex align-items-center justify-content-between mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('add_new_user') }}</h1>
        <a href="{{ route('admin.users.index') }}" class="btn btn-secondary">
            <i class="fas fa-arrow-left"></i> {{ __('back_to_list') }}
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
            <h6 class="m-0 font-weight-bold text-primary">{{ __('user_information') }}</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.store') }}" enctype="multipart/form-data">
                @csrf

                <!-- User Type Selection -->
                <div class="row mb-4">
                    <div class="col-md-12">
                        <label class="font-weight-bold">{{ __('user_type') }} <span class="text-danger">*</span></label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="role" id="role_member" value="member"
                                   {{ old('role', 'member') == 'member' ? 'checked' : '' }} onchange="toggleUserType()">
                            <label class="form-check-label" for="role_member">{{ __('member') }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="role" id="role_treasurer" value="treasurer"
                                   {{ old('role') == 'treasurer' ? 'checked' : '' }} onchange="toggleUserType()">
                            <label class="form-check-label" for="role_treasurer">{{ __('treasurer') }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="role" id="role_collector" value="collector"
                                   {{ old('role') == 'collector' ? 'checked' : '' }} onchange="toggleUserType()">
                            <label class="form-check-label" for="role_collector">{{ __('collector') }}</label>
                        </div>
                        @error('role')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Personal Information (Common for both) -->
                <h5 class="border-bottom pb-2 mb-4">{{ __('personal_information') }}</h5>
                <div class="row">
                    <div class="col-md-6 mb-3">
                        <label for="name">{{ __('full_name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                               id="name" name="name" value="{{ old('name') }}" required>
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="email">{{ __('email_address') }}</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="email" name="email" value="{{ old('email') }}">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __('email_auto_generated_hint') }}</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="phone_number">{{ __('phone_number') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('phone_number') is-invalid @enderror"
                               id="phone_number" name="phone_number" value="{{ old('phone_number') }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="Format: + followed by 12 digits">
                        @error('phone_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __('phone_format_hint') }}</small>
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="national_id">{{ __('national_id_passport') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('national_id') is-invalid @enderror"
                               id="national_id" name="national_id" value="{{ old('national_id') }}" required>
                        @error('national_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-12 mb-3">
                        <label for="address">{{ __('physical_address') }} <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('address') is-invalid @enderror"
                                  id="address" name="address" rows="2" required>{{ old('address') }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Next of Kin Information (Required for ALL users) -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('next_of_kin_information') }}</h5>
                <div class="row">
                    <div class="col-md-4 mb-3">
                        <label for="next_of_kin_name">{{ __('next_of_kin_name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('next_of_kin_name') is-invalid @enderror"
                               id="next_of_kin_name" name="next_of_kin_name" value="{{ old('next_of_kin_name') }}" required>
                        @error('next_of_kin_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="next_of_kin_phone">{{ __('next_of_kin_phone') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('next_of_kin_phone') is-invalid @enderror"
                               id="next_of_kin_phone" name="next_of_kin_phone" value="{{ old('next_of_kin_phone') }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="Format: + followed by 12 digits">
                        @error('next_of_kin_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __('phone_format_hint') }}</small>
                    </div>

                    <div class="col-md-4 mb-3">
                        <label for="next_of_kin_relationship">{{ __('relationship') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('next_of_kin_relationship') is-invalid @enderror"
                               id="next_of_kin_relationship" name="next_of_kin_relationship" value="{{ old('next_of_kin_relationship') }}" required>
                        @error('next_of_kin_relationship')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Member Specific Fields -->
                <div id="member-fields" style="{{ old('role', 'member') == 'member' ? 'display: block;' : 'display: none;' }}">
                    <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('membership_information') }}</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="membership_number">{{ __('membership_number') }}</label>
                            <input type="text" class="form-control @error('membership_number') is-invalid @enderror"
                                   id="membership_number" name="membership_number" value="{{ old('membership_number') }}"
                                   placeholder="{{ __('membership_number_placeholder') }}">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                {{ __('membership_number_help') }}
                            </small>
                            @error('membership_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="membership_date">{{ __('membership_date') }}</label>
                            <input type="date" class="form-control @error('membership_date') is-invalid @enderror"
                                   id="membership_date" name="membership_date" value="{{ old('membership_date', date('Y-m-d')) }}">
                            @error('membership_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="zone_id">{{ __('zone') }}</label>
                            <select class="form-control select2 @error('zone_id') is-invalid @enderror" id="zone_id" name="zone_id" data-placeholder="{{ __('select_zone') }}">
                                <option value="">{{ __('select_zone') }}</option>
                                @foreach($zones as $zone)
                                    <option value="{{ $zone->id }}" {{ old('zone_id') == $zone->id ? 'selected' : '' }}>
                                        {{ $zone->name }} @if($zone->code) <span class="text-muted">({{ $zone->code }})</span> @endif
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted">{{ __('zone_help') }}</small>
                            @error('zone_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Treasurer Specific Fields -->
                <div id="treasurer-fields" style="{{ old('role') == 'treasurer' ? 'display: block;' : 'display: none;' }}">
                    <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('employment_information') }}</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id">{{ __('employee_id') }}</label>
                            <input type="text" class="form-control @error('employee_id') is-invalid @enderror"
                                   id="employee_id" name="employee_id" value="{{ old('employee_id') }}"
                                   placeholder="{{ __('employee_id_placeholder') }}">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                {{ __('employee_id_help') }}
                            </small>
                            @error('employee_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="employment_date">{{ __('employment_date') }}</label>
                            <input type="date" class="form-control @error('employment_date') is-invalid @enderror"
                                   id="employment_date" name="employment_date" value="{{ old('employment_date', date('Y-m-d')) }}">
                            @error('employment_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="position">{{ __('position_title') }}</label>
                            <input type="text" class="form-control @error('position') is-invalid @enderror"
                                   id="position" name="position" value="{{ old('position') }}"
                                   placeholder="{{ __('position_placeholder') }}">
                            @error('position')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Collector Specific Fields -->
                <div id="collector-fields" style="{{ old('role') == 'collector' ? 'display: block;' : 'display: none;' }}">
                    <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('employment_information') }}</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="employee_id">{{ __('employee_id') }}</label>
                            <input type="text" class="form-control @error('employee_id') is-invalid @enderror"
                                   id="employee_id" name="employee_id" value="{{ old('employee_id') }}"
                                   placeholder="{{ __('employee_id_placeholder') }}">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                {{ __('employee_id_help') }}
                            </small>
                            @error('employee_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="employment_date">{{ __('employment_date') }}</label>
                            <input type="date" class="form-control @error('employment_date') is-invalid @enderror"
                                   id="employment_date" name="employment_date" value="{{ old('employment_date', date('Y-m-d')) }}">
                            @error('employment_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="position">{{ __('position_title') }}</label>
                            <input type="text" class="form-control @error('position') is-invalid @enderror"
                                   id="position" name="position" value="{{ old('position') }}"
                                   placeholder="{{ __('position_placeholder') }}">
                            @error('position')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="collection_zone">{{ __('collection_zone') }}</label>
                            <input type="text" class="form-control @error('collection_zone') is-invalid @enderror"
                                   id="collection_zone" name="collection_zone" value="{{ old('collection_zone') }}"
                                   placeholder="{{ __('collection_zone_placeholder') }}">
                            @error('collection_zone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>

                <!-- Account Information (Common for both) -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('account_information') }}</h5>
                <div class="row">
                    <div class="col-md-12 mb-3">
                        <label class="font-weight-bold">{{ __('auth_method') }} <span class="text-danger">*</span></label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_password" value="password" checked>
                            <label class="form-check-label" for="auth_method_password">{{ __('auth_method_password') }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_pin" value="pin">
                            <label class="form-check-label" for="auth_method_pin">{{ __('auth_method_pin') }}</label>
                        </div>
                        @error('auth_method')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3" id="password-fields">
                        <label for="password">{{ __('password') }} <span class="text-danger">*</span></label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="password" name="password" required minlength="8">
                        <small class="text-muted">{{ __('password_min_chars') }}</small>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3" id="password-confirm-field">
                        <label for="password_confirmation">{{ __('confirm_password') }} <span class="text-danger">*</span></label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" required>
                    </div>

                    <div class="col-md-6 mb-3" id="pin-fields" style="display: none;">
                        <label for="pin">{{ __('pin_code') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('pin') is-invalid @enderror"
                               id="pin" name="pin" maxlength="4" inputmode="numeric" pattern="[0-9]*" required>
                        <small class="text-muted">{{ __('pin_code_hint') }}</small>
                        @error('pin')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3" id="pin-confirm-field" style="display: none;">
                        <label for="pin_confirmation" id="pin_confirm_label">{{ __('confirm_pin') }}</label>
                        <input type="text" class="form-control" id="pin_confirmation" name="pin_confirmation" maxlength="4" inputmode="numeric" pattern="[0-9]*">
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="status">{{ __('account_status') }} <span class="text-danger">*</span></label>
                        <select class="form-control @error('status') is-invalid @enderror" id="status" name="status" required>
                            <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>{{ __('active') }}</option>
                            <option value="pending" {{ old('status') == 'pending' ? 'selected' : '' }}>{{ __('pending') }}</option>
                            <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>{{ __('inactive') }}</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-md-6 mb-3">
                        <label for="profile_photo">{{ __('profile_photo') }}</label>
                        <input type="file" class="form-control-file" id="profile_photo" name="profile_photo" accept="image/*">
                        <small class="text-muted">{{ __('photo_formats') }}</small>
                        @error('profile_photo')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <hr class="mt-4">

                <div class="text-right">
                    <button type="reset" class="btn btn-secondary">{{ __('reset') }}</button>
                    <button type="submit" class="btn btn-primary">{{ __('create_user') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    function toggleUserType() {
        const isMember = document.getElementById('role_member').checked;
        const isTreasurer = document.getElementById('role_treasurer').checked;
        const isCollector = document.getElementById('role_collector').checked;
        const memberFields = document.getElementById('member-fields');
        const treasurerFields = document.getElementById('treasurer-fields');
        const collectorFields = document.getElementById('collector-fields');

        if (isMember) {
            memberFields.style.display = 'block';
            treasurerFields.style.display = 'none';
            collectorFields.style.display = 'none';

            // Clear treasurer/collector fields
            document.getElementById('employee_id').value = '';
            document.getElementById('position').value = '';
            document.getElementById('employment_date').value = '{{ date('Y-m-d') }}';
            document.getElementById('collection_zone').value = '';
        } else if (isTreasurer) {
            memberFields.style.display = 'none';
            treasurerFields.style.display = 'block';
            collectorFields.style.display = 'none';

            // Clear member fields
            document.getElementById('membership_number').value = '';
            document.getElementById('membership_date').value = '{{ date('Y-m-d') }}';
            document.getElementById('zone_id').value = '';
            document.getElementById('collection_zone').value = '';
        } else if (isCollector) {
            memberFields.style.display = 'none';
            treasurerFields.style.display = 'none';
            collectorFields.style.display = 'block';

            // Clear member fields
            document.getElementById('membership_number').value = '';
            document.getElementById('membership_date').value = '{{ date('Y-m-d') }}';
            document.getElementById('zone_id').value = '';
        }
    }

    // Show preview of auto-generated IDs
    document.addEventListener('DOMContentLoaded', function() {
        toggleUserType();

        const year = new Date().getFullYear();

        // Update placeholders with current year
        const memberInput = document.getElementById('membership_number');
        if (memberInput) {
            memberInput.placeholder = '{{ __('membership_number_placeholder_js', ['year' => $year]) }}';
        }

        const empInput = document.getElementById('employee_id');
        if (empInput) {
            empInput.placeholder = '{{ __('employee_id_placeholder_js', ['year' => $year]) }}';
        }

        // Initialize Select2 for zone
        if (typeof $ !== "undefined" && $.fn.select2) {
            $("#zone_id").select2({
                placeholder: "{{ __('select_zone') }}",
                allowClear: true,
                width: "100%"
            });
        }

        // Auto-clear validation errors when switching tabs
        document.getElementById('role_member').addEventListener('change', function() {
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
            });
        });

        document.getElementById('role_treasurer').addEventListener('change', function() {
            document.querySelectorAll('.is-invalid').forEach(el => {
                el.classList.remove('is-invalid');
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
                    pinConfirmLabel.textContent = '{{ __('confirm_pin') }}';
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
                    pinConfirmLabel.textContent = '{{ __('confirm_pin') }}';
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