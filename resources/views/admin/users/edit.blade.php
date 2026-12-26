@extends('layouts.app')

@section('title', __('edit_user', ['name' => $user->name]))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
@endpush

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('edit_user', ['name' => $user->name]) }}</h1>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('admin.users.show', $user) }}" class="btn btn-info" style="min-height: 44px;">
                <i class="fas fa-eye"></i> {{ __('view_details') }}
            </a>
            <a href="{{ route('admin.users.index') }}" class="btn btn-secondary" style="min-height: 44px;">
                <i class="fas fa-arrow-left"></i> {{ __('back_to_list') }}
            </a>
        </div>
    </div>

    <!-- Error Message -->
    @if($errors->any())
        <div class="alert alert-danger">
            <h5 class="alert-heading">{{ __('validation_errors') }}:</h5>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- Success Message -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('close') }}"></button>
        </div>
    @endif

    @if($user->isMembershipRequest())
        <div class="alert alert-info" role="status">
            <strong>{{ __('jr_title') }}</strong><br>
            {{ __('jr_text') }}
            @if($user->requested_from !== $user->phone_number)
                <br>{{ __('wa_join_other_phone', ['phone' => $user->requested_from]) }}
            @endif
        </div>
    @endif

    <!-- Edit Form -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">{{ __('edit_user_information') }}</h6>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('admin.users.update', $user) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')

                <!-- User Type Display (Read-only) -->
                <div class="row mb-4">
                    <div class="col-12">
                        <label class="form-label font-weight-bold">{{ __('user_type') }}</label>
                        <div class="form-control bg-light">
                            @foreach($user->roles as $role)
                                <span class="badge bg-info px-3 py-2">{{ translate_status($role->name) }}</span>
                            @endforeach
                        </div>
                        <small class="text-muted">{{ __('user_type_cannot_change') }}</small>
                    </div>
                </div>

                <!-- Personal Information (Common for both) -->
                <h5 class="border-bottom pb-2 mb-4">{{ __('personal_information') }}</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="name" class="form-label">{{ __('full_name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('name') is-invalid @enderror"
                               id="name" name="name" value="{{ old('name', $user->name) }}" required style="min-height: 44px;">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="email" class="form-label">{{ __('email_address') }}</label>
                        <input type="email" class="form-control @error('email') is-invalid @enderror"
                               id="email" name="email" value="{{ old('email', $user->email) }}" style="min-height: 44px;">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __('email_auto_generated_hint') }}</small>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="phone_number" class="form-label">{{ __('phone_number') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('phone_number') is-invalid @enderror"
                               id="phone_number" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="{{ __('msg_format_followed_by_12_digits') }}" style="min-height: 44px;">
                        @error('phone_number')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __('phone_format_hint') }}</small>
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="national_id" class="form-label">{{ __('national_id_passport') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('national_id') is-invalid @enderror"
                               id="national_id" name="national_id" value="{{ old('national_id', $user->national_id) }}" required style="min-height: 44px;">
                        @error('national_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12">
                        <label for="address" class="form-label">{{ __('physical_address') }} <span class="text-danger">*</span></label>
                        <textarea class="form-control @error('address') is-invalid @enderror"
                                  id="address" name="address" rows="2" required style="min-height: 44px;">{{ old('address', $user->address) }}</textarea>
                        @error('address')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Next of Kin Information (Required for ALL users) -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('next_of_kin_information') }}</h5>
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label for="next_of_kin_name" class="form-label">{{ __('next_of_kin_name') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('next_of_kin_name') is-invalid @enderror"
                               id="next_of_kin_name" name="next_of_kin_name"
                               value="{{ old('next_of_kin_name', $user->next_of_kin_name) }}" required style="min-height: 44px;">
                        @error('next_of_kin_name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="next_of_kin_phone" class="form-label">{{ __('next_of_kin_phone') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('next_of_kin_phone') is-invalid @enderror"
                               id="next_of_kin_phone" name="next_of_kin_phone"
                               value="{{ old('next_of_kin_phone', $user->next_of_kin_phone) }}" required
                               placeholder="+243XXXXXXXXX" pattern="^\+[0-9]{12}$" title="{{ __('msg_format_followed_by_12_digits') }}" style="min-height: 44px;">
                        @error('next_of_kin_phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                        <small class="form-text text-muted">{{ __('phone_format_hint') }}</small>
                    </div>

                    <div class="col-12 col-md-4">
                        <label for="next_of_kin_relationship" class="form-label">{{ __('relationship') }} <span class="text-danger">*</span></label>
                        <input type="text" class="form-control @error('next_of_kin_relationship') is-invalid @enderror"
                               id="next_of_kin_relationship" name="next_of_kin_relationship"
                               value="{{ old('next_of_kin_relationship', $user->next_of_kin_relationship) }}" required style="min-height: 44px;">
                        @error('next_of_kin_relationship')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <!-- Member Specific Fields -->
                @if($user->hasRole('member') || $user->isMembershipRequest())
                <div id="member-fields">
                    <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('membership_information') }}</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="gender" class="form-label">{{ __('gender') }}</label>
                            <select class="form-select" id="gender" name="gender" style="min-height: 44px;">
                                <option value="">{{ __('select_gender') }}</option>
                                @foreach(['male', 'female', 'other'] as $gender)
                                    <option value="{{ $gender }}" @selected(old('gender', $user->gender) === $gender)>{{ __($gender) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="membership_number" class="form-label">{{ __('membership_number') }}</label>
                            <input type="text" class="form-control @error('membership_number') is-invalid @enderror"
                                   id="membership_number" name="membership_number"
                                   value="{{ old('membership_number', $user->membership_number) }}"
                                   placeholder="{{ __('membership_number_placeholder') }}" style="min-height: 44px;">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                {{ __('membership_number_help') }}
                            </small>
                            @error('membership_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="membership_date" class="form-label">{{ __('membership_date') }}</label>
                            <input type="date" class="form-control @error('membership_date') is-invalid @enderror"
                                   id="membership_date" name="membership_date"
                                   value="{{ old('membership_date', $user->membership_date ? $user->membership_date->format('Y-m-d') : date('Y-m-d')) }}" style="min-height: 44px;">
                            @error('membership_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="zone_id" class="form-label">{{ __('zone') }}</label>
                            <select class="form-select select2 @error('zone_id') is-invalid @enderror" id="zone_id" name="zone_id" data-placeholder="{{ __('select_zone') }}" style="min-height: 44px;">
                                <option value="">{{ __('select_zone') }}</option>
                                @foreach($zones as $zone)
                                    <option value="{{ $zone->id }}" {{ old('zone_id', $user->zone_id) == $zone->id ? 'selected' : '' }}>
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
                @endif

                <!-- Treasurer Specific Fields -->
                @if($user->hasRole('treasurer'))
                <div id="treasurer-fields">
                    <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('employment_information') }}</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="employee_id" class="form-label">{{ __('employee_id') }}</label>
                            <input type="text" class="form-control @error('employee_id') is-invalid @enderror"
                                   id="employee_id" name="employee_id"
                                   value="{{ old('employee_id', $user->employee_id) }}"
                                   placeholder="{{ __('employee_id_placeholder') }}" style="min-height: 44px;">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                {{ __('employee_id_help') }}
                            </small>
                            @error('employee_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="employment_date" class="form-label">{{ __('employment_date') }}</label>
                            <input type="date" class="form-control @error('employment_date') is-invalid @enderror"
                                   id="employment_date" name="employment_date"
                                   value="{{ old('employment_date', $user->employment_date ? $user->employment_date->format('Y-m-d') : date('Y-m-d')) }}" style="min-height: 44px;">
                            @error('employment_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="position" class="form-label">{{ __('position_title') }}</label>
                            <input type="text" class="form-control @error('position') is-invalid @enderror"
                                   id="position" name="position" value="{{ old('position', $user->position) }}"
                                   placeholder="{{ __('position_placeholder') }}" style="min-height: 44px;">
                            @error('position')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                @endif

                <!-- Collector Specific Fields -->
                @if($user->hasRole('collector'))
                <div id="collector-fields">
                    <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('employment_information') }}</h5>
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="employee_id" class="form-label">{{ __('employee_id') }}</label>
                            <input type="text" class="form-control @error('employee_id') is-invalid @enderror"
                                   id="employee_id" name="employee_id"
                                   value="{{ old('employee_id', $user->employee_id) }}"
                                   placeholder="{{ __('employee_id_placeholder') }}" style="min-height: 44px;">
                            <small class="text-muted">
                                <i class="fas fa-info-circle"></i>
                                {{ __('employee_id_help') }}
                            </small>
                            @error('employee_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="employment_date" class="form-label">{{ __('employment_date') }}</label>
                            <input type="date" class="form-control @error('employment_date') is-invalid @enderror"
                                   id="employment_date" name="employment_date"
                                   value="{{ old('employment_date', $user->employment_date ? $user->employment_date->format('Y-m-d') : date('Y-m-d')) }}" style="min-height: 44px;">
                            @error('employment_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="position" class="form-label">{{ __('position_title') }}</label>
                            <input type="text" class="form-control @error('position') is-invalid @enderror"
                                   id="position" name="position" value="{{ old('position', $user->position) }}"
                                   placeholder="{{ __('position_placeholder') }}" style="min-height: 44px;">
                            @error('position')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="collection_zone" class="form-label">{{ __('collection_zone') }}</label>
                            <input type="text" class="form-control @error('collection_zone') is-invalid @enderror"
                                   id="collection_zone" name="collection_zone"
                                   value="{{ old('collection_zone', $user->collection_zone) }}"
                                   placeholder="{{ __('collection_zone_placeholder') }}" style="min-height: 44px;">
                            @error('collection_zone')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
                @endif

                <!-- Account Information -->
                <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('account_information') }}</h5>
                <div class="row g-3">
                    <div class="col-12">
                        <label class="form-label font-weight-bold">{{ __('auth_method') }}</label>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_password" value="password" {{ $user->pin_code ? '' : 'checked' }}>
                            <label class="form-check-label" for="auth_method_password">{{ __('auth_method_password') }}</label>
                        </div>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="radio" name="auth_method" id="auth_method_pin" value="pin" {{ $user->pin_code ? 'checked' : '' }}>
                            <label class="form-check-label" for="auth_method_pin">{{ __('auth_method_pin') }}</label>
                        </div>
                        @error('auth_method')
                            <div class="text-danger small">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6" id="password-fields">
                        <label for="password" class="form-label">{{ __('new_password') }}</label>
                        <input type="password" class="form-control @error('password') is-invalid @enderror"
                               id="password" name="password" minlength="8" style="min-height: 44px;">
                        <small class="text-muted">{{ __('password_optional_help') }}</small>
                        @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6" id="password-confirm-field">
                        <label for="password_confirmation" id="password_confirm_label" class="form-label">{{ __('confirm_password') }}</label>
                        <input type="password" class="form-control" id="password_confirmation" name="password_confirmation" style="min-height: 44px;">
                    </div>

                    <div class="col-12 col-md-6" id="pin-fields" style="display: none;">
                        <label for="pin" class="form-label">{{ __('pin_code') }}</label>
                        <input type="text" class="form-control @error('pin') is-invalid @enderror"
                               id="pin" name="pin" maxlength="4" inputmode="numeric" pattern="[0-9]*" style="min-height: 44px;">
                        <small class="text-muted">{{ __('pin_code_hint') }}</small>
                        @error('pin')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6" id="pin-confirm-field" style="display: none;">
                        <label for="pin_confirmation" id="pin_confirm_label" class="form-label">{{ __('confirm_pin') }}</label>
                        <input type="text" class="form-control" id="pin_confirmation" name="pin_confirmation" maxlength="4" inputmode="numeric" pattern="[0-9]*" style="min-height: 44px;">
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="status" class="form-label">{{ __('account_status') }} <span class="text-danger">*</span></label>
                        <select class="form-select @error('status') is-invalid @enderror" id="status" name="status" required style="min-height: 44px;">
                            <option value="active" {{ old('status', $user->isMembershipRequest() ? 'active' : $user->status) == 'active' ? 'selected' : '' }}>{{ __('active') }}</option>
                            <option value="pending" {{ old('status', $user->isMembershipRequest() ? 'active' : $user->status) == 'pending' ? 'selected' : '' }}>{{ __('pending') }}</option>
                            <option value="inactive" {{ old('status', $user->status) == 'inactive' ? 'selected' : '' }}>{{ __('inactive') }}</option>
                            <option value="suspended" {{ old('status', $user->status) == 'suspended' ? 'selected' : '' }}>{{ __('suspended') }}</option>
                        </select>
                        @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="col-12 col-md-6">
                        <label for="profile_photo" class="form-label">{{ __('profile_photo') }}</label>
                        <div class="d-flex align-items-center flex-wrap gap-3">
                            <div>
                                @if($user->profile_photo)
                                    <img src="{{ asset('storage/' . $user->profile_photo) }}"
                                         class="rounded-circle"
                                         style="width: 50px; height: 50px; object-fit: cover;"
                                         alt="{{ $user->name }}">
                                @else
                                    <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                         style="width: 50px; height: 50px; font-size: 1.2rem;">
                                        {{ strtoupper(substr($user->name, 0, 2)) }}
                                    </div>
                                @endif
                            </div>
                            <div class="flex-grow-1">
                                <input type="file" class="form-control @error('profile_photo') is-invalid @enderror" id="profile_photo" name="profile_photo" accept="image/*" style="min-height: 44px;">
                                <small class="text-muted">{{ __('photo_formats') }}</small>
                            </div>
                        </div>
                        @error('profile_photo')
                            <div class="text-danger small mt-1">{{ $message }}</div>
                        @enderror
                    </div>
                </div>

                <hr class="mt-4">

                <div class="d-flex flex-column flex-sm-row justify-content-end gap-2">
                    <a href="{{ route('admin.users.show', $user) }}" class="btn btn-secondary" style="min-height: 44px; min-width: 44px;">{{ __('cancel') }}</a>
                    <button type="submit" class="btn btn-primary" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-save"></i> {{ __('update_user') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Danger Zone - Delete User (with active loan check) -->
    @if(isset($activeLoans) && $activeLoans == 0)
    <div class="card shadow mb-4 border-danger">
        <div class="card-header bg-danger text-white">
            <h6 class="m-0 font-weight-bold">{{ __('danger_zone') }}</h6>
        </div>
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-12 col-md-8">
                    <h5 class="text-danger">{{ __('delete_user_account') }}</h5>
                    <p class="mb-0">{{ __('delete_user_warning') }}</p>
                </div>
                <div class="col-12 col-md-4 text-md-end mt-3 mt-md-0">
                    <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#deleteUserModal" style="min-height: 44px; min-width: 44px;">
                        <i class="fas fa-trash"></i> {{ __('delete_user') }}
                    </button>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>

<!-- Delete User Modal -->
<div class="modal fade" id="deleteUserModal" tabindex="-1" role="dialog" aria-labelledby="deleteUserModalLabel" aria-hidden="true">
    <div class="modal-dialog" role="document">
        <div class="modal-content">
            <form action="{{ route('admin.users.destroy', $user) }}" method="POST">
                @csrf
                @method('DELETE')
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title" id="deleteUserModalLabel">{{ __('delete_user') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="alert alert-warning">
                        <i class="fas fa-exclamation-triangle"></i>
                        <strong>{{ __('warning') }}:</strong> {{ __('action_cannot_undo') }}
                    </div>

                    <p>{{ __('confirm_delete_user') }}</p>

                    <div class="card bg-light">
                        <div class="card-body">
                            <p><strong>{{ __('full_name') }}:</strong> {{ $user->name }}</p>
                            <p><strong>{{ __('email_address') }}:</strong> {{ $user->email }}</p>
                            @if($user->membership_number)
                                <p><strong>{{ __('membership_number') }}:</strong> {{ $user->membership_number }}</p>
                            @endif
                            @if($user->employee_id)
                                <p><strong>{{ __('employee_id') }}:</strong> {{ $user->employee_id }}</p>
                            @endif
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" style="min-height: 44px;">{{ __('cancel') }}</button>
                    <button type="submit" class="btn btn-danger" style="min-height: 44px;">{{ __('yes_delete_user') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    // Preview image before upload
    document.getElementById('profile_photo')?.addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Check file size (2MB limit)
            if (file.size > 2 * 1024 * 1024) {
                alert('{{ __('file_size_limit') }}');
                this.value = '';
                return;
            }

            // Check file type
            const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
            if (!validTypes.includes(file.type)) {
                alert('{{ __('valid_image_types') }}');
                this.value = '';
                return;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.querySelector('.rounded-circle');
                if (preview && preview.tagName === 'IMG') {
                    preview.src = e.target.result;
                } else {
                    // If it's a div with initials, replace it with an image
                    const container = document.querySelector('.d-flex.align-items-center .mr-3');
                    if (container) {
                        container.innerHTML = `<img src="${e.target.result}" class="rounded-circle" style="width: 50px; height: 50px; object-fit: cover;" alt="Preview">`;
                    }
                }
            };
            reader.readAsDataURL(file);
        }
    });

    // Initialize Select2 for zone
    document.addEventListener('DOMContentLoaded', function() {
        if (typeof $ !== "undefined" && $.fn.select2) {
            $("#zone_id").select2({
                placeholder: "{{ __('select_zone') }}",
                allowClear: true,
                width: "100%"
            });
        }
    });

    // Toggle authentication method (Password / PIN) - Edit form
    function toggleAuthMethodEdit() {
        const isPassword = document.getElementById('auth_method_password').checked;
        const passwordFields = document.getElementById('password-fields');
        const passwordConfirmField = document.getElementById('password-confirm-field');
        const pinFields = document.getElementById('pin-fields');
        const pinConfirmField = document.getElementById('pin-confirm-field');
        const passwordInput = document.getElementById('password');
        const pinInput = document.getElementById('pin');
        const passwordConfirmLabel = document.getElementById('password_confirm_label');
        const pinConfirmLabel = document.getElementById('pin_confirm_label');

        if (isPassword) {
            passwordFields.style.display = 'block';
            passwordConfirmField.style.display = 'block';
            pinFields.style.display = 'none';
            pinConfirmField.style.display = 'none';

            passwordInput.required = false; // Optional on edit
            document.getElementById('password_confirmation').required = false;

            pinInput.required = false;
            document.getElementById('pin_confirmation').required = false;

            // Update confirm labels
            if (passwordConfirmLabel) {
                passwordConfirmLabel.textContent = '{{ __('confirm_password') }}';
            }
            if (pinConfirmLabel) {
                pinConfirmLabel.textContent = '{{ __('confirm_pin') }}';
            }
        } else {
            passwordFields.style.display = 'none';
            passwordConfirmField.style.display = 'none';
            pinFields.style.display = 'block';
            pinConfirmField.style.display = 'block';

            passwordInput.required = false;
            document.getElementById('password_confirmation').required = false;

            pinInput.required = false;
            document.getElementById('pin_confirmation').required = false;

            // Update confirm labels
            if (passwordConfirmLabel) {
                passwordConfirmLabel.textContent = '{{ __('confirm_password') }}';
            }
            if (pinConfirmLabel) {
                pinConfirmLabel.textContent = '{{ __('confirm_pin') }}';
            }
        }
    }

    document.getElementById('auth_method_password').addEventListener('change', toggleAuthMethodEdit);
    document.getElementById('auth_method_pin').addEventListener('change', toggleAuthMethodEdit);

    // Initialize auth method on load
    document.addEventListener('DOMContentLoaded', function() {
        toggleAuthMethodEdit();
    });

    // Confirm before leaving with unsaved changes
    let formModified = false;
    const form = document.querySelector('form');
    const inputs = form?.querySelectorAll('input, select, textarea') || [];

    inputs.forEach(input => {
        input.addEventListener('change', () => {
            formModified = true;
        });
        input.addEventListener('keyup', () => {
            formModified = true;
        });
    });

    window.addEventListener('beforeunload', function(e) {
        if (formModified) {
            e.preventDefault();
            e.returnValue = '{{ __('unsaved_changes_warning') }}';
        }
    });

    form?.addEventListener('submit', function() {
        formModified = false;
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