{{-- resources/views/profile/edit.blade.php --}}
@extends('layouts.app')

@section('title', __('edit_profile'))

@section('content')
<div class="container-fluid px-4 py-4">
    <!-- Page Heading -->
    <div class="d-flex align-items-center justify-content-between flex-wrap gap-3 mb-4">
        <h1 class="h3 mb-0 text-gray-800">{{ __('edit_profile') }}</h1>
        <a href="{{ route('profile.show') }}" class="btn btn-secondary" style="min-height: 44px;">
            <i class="fas fa-arrow-left"></i> {{ __('back_to_profile') }}
        </a>
    </div>

    @if($errors->any())
        <div class="alert alert-danger">
            <h5 class="alert-heading">{{ __('validation_errors') }}</h5>
            <ul class="mb-0">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row">
        <div class="col-12 col-lg-8">
            <!-- Edit Form -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('personal_information') }}</h6>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('profile.update') }}" enctype="multipart/form-data" id="profileForm">
                        @csrf
                        @method('PUT')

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
                                <label for="email" class="form-label">{{ __('email_address') }} <span class="text-danger">*</span></label>
                                <input type="email" class="form-control @error('email') is-invalid @enderror"
                                       id="email" name="email" value="{{ old('email', $user->email) }}" required style="min-height: 44px;">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12 col-md-6">
                                <label for="phone_number" class="form-label">{{ __('phone_number') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control @error('phone_number') is-invalid @enderror"
                                       id="phone_number" name="phone_number" value="{{ old('phone_number', $user->phone_number) }}" required style="min-height: 44px;">
                                @error('phone_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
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

                        <!-- Role Specific Fields -->
                        @if($user->hasRole('member'))
                            <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('membership_information') }}</h5>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="membership_number" class="form-label">{{ __('membership_number') }}</label>
                                    <input type="text" class="form-control @error('membership_number') is-invalid @enderror"
                                           id="membership_number" name="membership_number"
                                           value="{{ old('membership_number', $user->membership_number) }}" readonly style="min-height: 44px;">
                                    <small class="text-muted">{{ __('membership_number_cannot_change') }}</small>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="membership_date" class="form-label">{{ __('membership_date') }}</label>
                                    <input type="date" class="form-control @error('membership_date') is-invalid @enderror"
                                           id="membership_date" name="membership_date"
                                           value="{{ old('membership_date', $user->membership_date ? $user->membership_date->format('Y-m-d') : '') }}" style="min-height: 44px;">
                                    @error('membership_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @elseif($user->hasRole('treasurer'))
                            <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('employment_information') }}</h5>
                            <div class="row g-3">
                                <div class="col-12 col-md-6">
                                    <label for="employee_id" class="form-label">{{ __('employee_id') }}</label>
                                    <input type="text" class="form-control @error('employee_id') is-invalid @enderror"
                                           id="employee_id" name="employee_id"
                                           value="{{ old('employee_id', $user->employee_id) }}" readonly style="min-height: 44px;">
                                    <small class="text-muted">{{ __('employee_id_cannot_change') }}</small>
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="position" class="form-label">{{ __('position') }}</label>
                                    <input type="text" class="form-control @error('position') is-invalid @enderror"
                                           id="position" name="position" value="{{ old('position', $user->position) }}" style="min-height: 44px;">
                                    @error('position')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>

                                <div class="col-12 col-md-6">
                                    <label for="employment_date" class="form-label">{{ __('employment_date') }}</label>
                                    <input type="date" class="form-control @error('employment_date') is-invalid @enderror"
                                           id="employment_date" name="employment_date"
                                           value="{{ old('employment_date', $user->employment_date ? $user->employment_date->format('Y-m-d') : '') }}" style="min-height: 44px;">
                                    @error('employment_date')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <!-- Next of Kin Information (Common for all) -->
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
                                       value="{{ old('next_of_kin_phone', $user->next_of_kin_phone) }}" required style="min-height: 44px;">
                                @error('next_of_kin_phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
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

                        <!-- Profile Photo -->
                        <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('profile_photo') }}</h5>
                        <div class="row g-3">
                            <div class="col-12">
                                <div class="d-flex align-items-center flex-wrap gap-3">
                                    <div>
                                        @if($user->profile_photo)
                                            <img src="{{ asset('storage/' . $user->profile_photo) }}"
                                                 class="rounded-circle"
                                                 style="width: 80px; height: 80px; object-fit: cover;"
                                                 alt="{{ $user->name }}" id="photoPreview">
                                        @else
                                            <div class="bg-primary text-white rounded-circle d-flex align-items-center justify-content-center"
                                                 style="width: 80px; height: 80px; font-size: 2rem;" id="photoPreview">
                                                {{ strtoupper(substr($user->name, 0, 2)) }}
                                            </div>
                                        @endif
                                    </div>
                                    <div class="flex-grow-1">
                                        <input type="file" class="form-control" id="profile_photo" name="profile_photo" accept="image/*" style="min-height: 44px;">
                                        <small class="text-muted">{{ __('max_size_2mb_formats') }}</small>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Change Password Section -->
                        <h5 class="border-bottom pb-2 mb-4 mt-4">{{ __('change_password') }}</h5>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label for="current_password" class="form-label">{{ __('current_password') }}</label>
                                <input type="password" class="form-control" id="current_password" name="current_password" style="min-height: 44px;">
                                <small class="text-muted">{{ __('leave_empty_keep_current') }}</small>
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="new_password" class="form-label">{{ __('new_password') }}</label>
                                <input type="password" class="form-control" id="new_password" name="new_password" style="min-height: 44px;">
                            </div>

                            <div class="col-12 col-md-4">
                                <label for="new_password_confirmation" class="form-label">{{ __('confirm_new_password') }}</label>
                                <input type="password" class="form-control" id="new_password_confirmation" name="new_password_confirmation" style="min-height: 44px;">
                            </div>
                        </div>

                        <hr class="mt-4 mb-4">

                        <div class="d-flex flex-wrap gap-2 justify-content-end">
                            <button type="button" class="btn btn-secondary" onclick="resetForm()" style="min-height: 44px;">{{ __('reset') }}</button>
                            <button type="submit" class="btn btn-primary" style="min-height: 44px;">
                                <i class="fas fa-save"></i> {{ __('update_profile') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-4">
            <!-- Profile Summary Card -->
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">{{ __('profile_summary') }}</h6>
                </div>
                <div class="card-body text-center">
                    @if($user->profile_photo)
                        <img src="{{ asset('storage/' . $user->profile_photo) }}"
                             class="rounded-circle img-fluid mb-3"
                             style="width: 120px; height: 120px; object-fit: cover;"
                             alt="{{ $user->name }}">
                    @else
                        <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center mx-auto mb-3"
                             style="width: 120px; height: 120px; font-size: 3rem;">
                            {{ strtoupper(substr($user->name, 0, 2)) }}
                        </div>
                    @endif

                    <h5>{{ $user->name }}</h5>
                    <p class="text-muted">
                        @foreach($user->roles as $role)
                            <span class="badge bg-{{ $role->name == 'admin' ? 'danger' : ($role->name == 'treasurer' ? 'info' : 'success') }} px-3 py-2">
                                {{ ucfirst($role->name) }}
                            </span>
                        @endforeach
                    </p>

                    <hr>

                    <div class="text-start">
                        <p><i class="fas fa-envelope me-2"></i> {{ $user->email }}</p>
                        <p><i class="fas fa-phone me-2"></i> {{ $user->phone_number ?? 'N/A' }}</p>
                        <p><i class="fas fa-map-marker-alt me-2"></i> {{ $user->address ?? 'N/A' }}</p>
                        @if($user->hasRole('member'))
                            <p><i class="fas fa-id-card me-2"></i> {{ $user->membership_number ?? 'N/A' }}</p>
                        @elseif($user->hasRole('treasurer'))
                            <p><i class="fas fa-id-badge me-2"></i> {{ $user->employee_id ?? 'N/A' }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <!-- Tips Card -->
            <div class="card shadow mb-4 bg-info text-white">
                <div class="card-body">
                    <h6 class="font-weight-bold"><i class="fas fa-info-circle me-2"></i> {{ __('profile_tips') }}</h6>
                    <ul class="mb-0 small">
                        <li>{{ __('tip_contact_info') }}</li>
                        <li>{{ __('tip_professional_photo') }}</li>
                        <li>{{ __('tip_next_of_kin') }}</li>
                        <li>{{ __('tip_change_password') }}</li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    // Preview image before upload
    document.getElementById('profile_photo').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            // Check file size (2MB limit)
            if (file.size > 2 * 1024 * 1024) {
                alert('{{ __('file_size_limit_2mb') }}');
                this.value = '';
                return;
            }

            // Check file type
            const validTypes = ['image/jpeg', 'image/png', 'image/gif'];
            if (!validTypes.includes(file.type)) {
                alert('{{ __('valid_image_formats') }}');
                this.value = '';
                return;
            }

            // Update file input label
            const label = this.nextElementSibling;
            if (label) {
                label.textContent = file.name;
            }

            // Show preview
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('photoPreview');
                if (preview.tagName === 'IMG') {
                    preview.src = e.target.result;
                } else {
                    // Replace div with image
                    const container = preview.parentNode;
                    const img = document.createElement('img');
                    img.src = e.target.result;
                    img.className = 'rounded-circle';
                    img.style.width = '80px';
                    img.style.height = '80px';
                    img.style.objectFit = 'cover';
                    img.id = 'photoPreview';
                    container.replaceChild(img, preview);
                }
            };
            reader.readAsDataURL(file);
        } else {
            // Reset label
            const label = this.nextElementSibling;
            if (label) {
                label.textContent = '{{ __('choose_new_photo') }}';
            }
        }
    });

    // Confirm before leaving with unsaved changes
    let formModified = false;
    const form = document.getElementById('profileForm');
    const inputs = form.querySelectorAll('input:not([type="password"]), select, textarea');

    inputs.forEach(input => {
        input.addEventListener('change', () => {
            formModified = true;
        });
        input.addEventListener('keyup', () => {
            formModified = true;
        });
    });

    // Password fields
    document.getElementById('current_password').addEventListener('input', () => {
        formModified = true;
    });
    document.getElementById('new_password').addEventListener('input', () => {
        formModified = true;
    });

    window.addEventListener('beforeunload', function(e) {
        if (formModified) {
            e.preventDefault();
            e.returnValue = '{{ __('unsaved_changes_warning') }}';
        }
    });

    form.addEventListener('submit', function() {
        formModified = false;
    });

    function resetForm() {
        if (confirm('{{ __('reset_form_confirm') }}')) {
            form.reset();
            formModified = false;

            // Reset file input label
            const fileInput = document.getElementById('profile_photo');
            const label = fileInput.nextElementSibling;
            if (label) {
                label.textContent = '{{ __('choose_new_photo') }}';
            }

            // Reload the page to get original values
            location.reload();
        }
    }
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
    }
</style>
@endpush