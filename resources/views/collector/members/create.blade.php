@extends('layouts.app')

@section('title', __('create_member'))

@section('styles')
<style>
    .auth-method-selector {
        display: flex;
        gap: 12px;
        margin-bottom: 16px;
    }

    .auth-method-btn {
        flex: 1;
        padding: 12px 20px;
        border: 2px solid #e2e8f0;
        border-radius: 10px;
        background: #fff;
        color: #475569;
        font-weight: 600;
        cursor: pointer;
        transition: all 0.2s ease;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .auth-method-btn.active {
        border-color: #198754;
        background: #dcfce7;
        color: #166534;
    }

    .auth-method-btn:hover:not(.active) {
        border-color: #cbd5e1;
        background: #f8fafc;
    }

    .auth-method-btn i {
        font-size: 1.125rem;
    }

    .auth-fields {
        display: none;
    }

    .auth-fields.active {
        display: block;
        animation: fadeIn 0.2s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(-4px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .form-label {
        font-weight: 500;
        color: #374151;
        margin-bottom: 6px;
    }

    .form-label .required {
        color: #dc2626;
    }

    .form-control, .form-select {
        border: 1px solid #d1d5db;
        border-radius: 8px;
        padding: 10px 14px;
        font-size: 0.9375rem;
        transition: all 0.2s ease;
    }

    .form-control:focus, .form-select:focus {
        border-color: #198754;
        box-shadow: 0 0 0 3px rgba(25, 135, 84, 0.15);
        outline: none;
    }

    .form-control.is-invalid, .form-select.is-invalid {
        border-color: #dc2626;
    }

    .invalid-feedback {
        font-size: 0.8125rem;
        margin-top: 4px;
    }

    .help-text {
        font-size: 0.8125rem;
        color: #94a3b8;
        margin-top: 4px;
        display: flex;
        align-items: center;
        gap: 4px;
    }

    .help-text i {
        color: #198754;
    }

    .password-strength {
        height: 4px;
        border-radius: 2px;
        background: #e2e8f0;
        margin-top: 8px;
        overflow: hidden;
    }

    .password-strength-bar {
        height: 100%;
        border-radius: 2px;
        transition: all 0.3s ease;
        width: 0%;
    }

    .password-strength-bar.weak { background: #dc2626; width: 25%; }
    .password-strength-bar.fair { background: #f59e0b; width: 50%; }
    .password-strength-bar.good { background: #3b82f6; width: 75%; }
    .password-strength-bar.strong { background: #198754; width: 100%; }

    .card-header-custom {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
    }

    .btn-submit {
        background: #198754;
        border: none;
        box-shadow: 0 2px 4px rgba(25, 135, 84, 0.2);
        transition: all 0.2s ease;
        padding: 12px 24px;
        font-weight: 600;
    }

    .btn-submit:hover {
        background: #157347;
        transform: translateY(-1px);
        box-shadow: 0 4px 8px rgba(25, 135, 84, 0.3);
    }

    .info-box {
        background: #eff6ff;
        border: 1px solid #bfdbfe;
        border-radius: 8px;
        padding: 16px;
        margin-bottom: 24px;
    }

    .info-box h6 {
        color: #1e40af;
        margin-bottom: 8px;
        display: flex;
        align-items: center;
        gap: 8px;
    }

    .info-box ul {
        margin: 0;
        padding-left: 20px;
        color: #374151;
    }

    .info-box li {
        margin-bottom: 4px;
    }

    .zone-badge {
        display: inline-flex;
        align-items: center;
        gap: 6px;
        padding: 8px 16px;
        background: #dcfce7;
        border-radius: 8px;
        color: #166534;
        font-weight: 500;
    }
</style>
@endsection

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="row justify-content-center">
        <div class="col-xl-10 col-lg-11">
            <div class="card shadow-sm border-0">
                <div class="card-header card-header-custom d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <h5 class="m-0 font-weight-bold text-primary d-flex align-items-center gap-2">
                        <i class="fas fa-user-plus"></i> {{ __('create_member') }}
                    </h5>
                    <a href="{{ route('collector.members.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-arrow-left me-2"></i> {{ __('back_to_list') }}
                    </a>
                </div>

                <div class="card-body p-4">
                    <!-- Info Box -->
                    <div class="info-box">
                        <h6><i class="fas fa-info-circle"></i> {{ __('member_creation_info') }}</h6>
                        <ul class="mb-0">
                            <li>{{ __('member_creation_rules') }}</li>
                            <li>{{ __('phone_format_rule') }}</li>
                            <li>{{ __('email_auto_generate_rule') }}</li>
                            <li>{{ __('auth_method_rule') }}</li>
                            <li>{{ __('membership_number_auto_rule') }}</li>
                            <li>{{ __('zone_restriction_rule') }}</li>
                        </ul>
                    </div>

                    <form method="POST" action="{{ route('collector.members.store') }}" id="memberForm" novalidate>
                        @csrf

                        <!-- Zone Selection (Auto-preselected if only one) -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">{{ __('zone') }} <span class="required">*</span></label>
                                <select name="zone_id" id="zone_id" class="form-select" required>
                                    <option value="">{{ __('select_zone') }}</option>
                                    @foreach($zones as $zone)
                                        <option value="{{ $zone->id }}" {{ $preselectedZone && $preselectedZone->id == $zone->id ? 'selected' : '' }}>
                                            {{ $zone->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($preselectedZone)
                                    <div class="help-text mt-2">
                                        <i class="fas fa-info-circle"></i>
                                        {{ __('zone_auto_selected', ['zone' => $preselectedZone->name]) }}
                                    </div>
                                @endif
                                @error('zone_id')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Membership Number Preview -->
                        <div class="row mb-4">
                            <div class="col-12">
                                <label class="form-label">{{ __('membership_number') }}</label>
                                <div class="input-group">
                                    <input type="text" class="form-control bg-light" value="{{ $membershipNumber }}" readonly>
                                    <span class="input-group-text bg-success text-white">
                                        <i class="fas fa-check"></i> {{ __('auto_generated') }}
                                    </span>
                                </div>
                                <div class="help-text">{{ __('membership_number_format', ['format' => $membershipNumber]) }}</div>
                            </div>
                        </div>

                        <!-- Personal Information -->
                        <h6 class="text-primary mb-3 border-bottom pb-2"><i class="fas fa-user me-2"></i> {{ __('personal_information') }}</h6>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="name" class="form-label">{{ __('full_name') }} <span class="required">*</span></label>
                                <input type="text"
                                       name="name"
                                       id="name"
                                       class="form-control @error('name') is-invalid @enderror"
                                       value="{{ old('name') }}"
                                       required
                                       placeholder="{{ __('enter_full_name') }}"
                                       autocomplete="name">
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="phone_number" class="form-label">{{ __('phone_number') }} <span class="required">*</span></label>
                                <input type="tel"
                                       name="phone_number"
                                       id="phone_number"
                                       class="form-control @error('phone_number') is-invalid @enderror"
                                       value="{{ old('phone_number') }}"
                                       required
                                       placeholder="+243XXXXXXXXX"
                                       pattern="^\+[0-9]{12}$"
                                       autocomplete="tel"
                                       maxlength="13">
                                @error('phone_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="help-text">
                                    <i class="fas fa-info-circle"></i>
                                    {{ __('phone_format_help') }}
                                </div>
                            </div>
                        </div>

                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="email" class="form-label">{{ __('email') }} <span class="text-muted">({{ __('optional') }})</span></label>
                                <input type="email"
                                       name="email"
                                       id="email"
                                       class="form-control @error('email') is-invalid @enderror"
                                       value="{{ old('email') }}"
                                       placeholder="jean.dupont@email.com"
                                       autocomplete="email">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="help-text">
                                    <i class="fas fa-magic"></i>
                                    {{ __('email_auto_generate_help') }}
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label for="address" class="form-label">{{ __('address') }}</label>
                                <input type="text"
                                       name="address"
                                       id="address"
                                       class="form-control"
                                       value="{{ old('address') }}"
                                       placeholder="{{ __('enter_address') }}"
                                       autocomplete="address-line1">
                            </div>
                        </div>

                        <div class="row mb-4">
                            <div class="col-md-4">
                                <label for="birth_date" class="form-label">{{ __('birth_date') }}</label>
                                <input type="date"
                                       name="birth_date"
                                       id="birth_date"
                                       class="form-control"
                                       value="{{ old('birth_date') }}"
                                       max="{{ now()->subYears(16)->format('Y-m-d') }}">
                            </div>
                            <div class="col-md-4">
                                <label for="gender" class="form-label">{{ __('gender') }}</label>
                                <select name="gender" id="gender" class="form-select">
                                    <option value="">{{ __('select_gender') }}</option>
                                    <option value="male" {{ old('gender') == 'male' ? 'selected' : '' }}>{{ __('male') }}</option>
                                    <option value="female" {{ old('gender') == 'female' ? 'selected' : '' }}>{{ __('female') }}</option>
                                    <option value="other" {{ old('gender') == 'other' ? 'selected' : '' }}>{{ __('other') }}</option>
                                </select>
                            </div>
                        </div>

                        <!-- Authentication Method Selector -->
                        <h6 class="text-primary mb-3 border-bottom pb-2"><i class="fas fa-lock me-2"></i> {{ __('authentication_method') }}</h6>

                        <div class="auth-method-selector" role="radiogroup" aria-label="{{ __('authentication_method') }}">
                            <button type="button" class="auth-method-btn active" data-method="password" onclick="selectAuthMethod('password')" role="radio" aria-checked="true">
                                <i class="fas fa-key"></i> {{ __('password') }}
                            </button>
                            <button type="button" class="auth-method-btn" data-method="pin" onclick="selectAuthMethod('pin')" role="radio" aria-checked="false">
                                <i class="fas fa-hashtag"></i> {{ __('pin_code') }}
                            </button>
                        </div>

                        <input type="hidden" name="auth_method" id="auth_method" value="password">

                        <!-- Password Fields -->
                        <div class="auth-fields active" id="password_fields" aria-live="polite">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="password" class="form-label">{{ __('password') }} <span class="required">*</span></label>
                                    <div class="position-relative">
                                        <input type="password"
                                               name="password"
                                               id="password"
                                               class="form-control @error('password') is-invalid @enderror"
                                               required
                                               placeholder="{{ __('enter_password') }}"
                                               autocomplete="new-password"
                                               minlength="8"
                                               oninput="checkPasswordStrength(this.value)">
                                        <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y me-2 p-0 text-muted" onclick="togglePasswordVisibility('password')" aria-label="{{ __('toggle_password_visibility') }}">
                                            <i class="fas fa-eye" id="password_toggle_icon"></i>
                                        </button>
                                    </div>
                                    @error('password')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="password-strength" id="password_strength">
                                        <div class="password-strength-bar" id="password_strength_bar"></div>
                                    </div>
                                    <small class="text-muted" id="password_strength_text">{{ __('password_min_8_chars') }}</small>
                                </div>
                                <div class="col-md-6">
                                    <label for="password_confirmation" class="form-label">{{ __('confirm_password') }} <span class="required">*</span></label>
                                    <div class="position-relative">
                                        <input type="password"
                                               name="password_confirmation"
                                               id="password_confirmation"
                                               class="form-control @error('password_confirmation') is-invalid @enderror"
                                               required
                                               placeholder="{{ __('confirm_password') }}"
                                               autocomplete="new-password">
                                        <button type="button" class="btn btn-link position-absolute top-50 end-0 translate-middle-y me-2 p-0 text-muted" onclick="togglePasswordVisibility('password_confirmation')" aria-label="{{ __('toggle_password_visibility') }}">
                                            <i class="fas fa-eye" id="password_confirmation_toggle_icon"></i>
                                        </button>
                                    </div>
                                    @error('password_confirmation')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- PIN Fields -->
                        <div class="auth-fields" id="pin_fields" aria-live="polite">
                            <div class="row mb-3">
                                <div class="col-md-6">
                                    <label for="pin" class="form-label">{{ __('pin_code') }} <span class="required">*</span></label>
                                    <input type="password"
                                           name="pin"
                                           id="pin"
                                           class="form-control @error('pin') is-invalid @enderror"
                                           required
                                           placeholder="••••"
                                           autocomplete="new-password"
                                           maxlength="4"
                                           pattern="[0-9]{4}"
                                           inputmode="numeric"
                                           oninput="validatePin(this)">
                                    @error('pin')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                    <div class="help-text">
                                        <i class="fas fa-shield-alt"></i>
                                        {{ __('pin_auto_password_help') }}
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <label for="pin_confirmation" class="form-label">{{ __('confirm_pin') }} <span class="required">*</span></label>
                                    <input type="password"
                                           name="pin_confirmation"
                                           id="pin_confirmation"
                                           class="form-control @error('pin_confirmation') is-invalid @enderror"
                                           required
                                           placeholder="••••"
                                           autocomplete="new-password"
                                           maxlength="4"
                                           pattern="[0-9]{4}"
                                           inputmode="numeric">
                                    @error('pin_confirmation')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Identity Document (Optional) -->
                        <h6 class="text-primary mb-3 border-bottom pb-2 mt-4"><i class="fas fa-id-card me-2"></i> {{ __('identity_document') }} <span class="text-muted">({{ __('optional') }})</span></h6>

                        <div class="row mb-4">
                            <div class="col-md-6">
                                <label for="id_document_type" class="form-label">{{ __('document_type') }}</label>
                                <select name="id_document_type" id="id_document_type" class="form-select">
                                    <option value="">{{ __('select_document_type') }}</option>
                                    <option value="cnip" {{ old('id_document_type') == 'cnip' ? 'selected' : '' }}>{{ __('cnip') }}</option>
                                    <option value="passport" {{ old('id_document_type') == 'passport' ? 'selected' : '' }}>{{ __('passport') }}</option>
                                    <option value="permit" {{ old('id_document_type') == 'permit' ? 'selected' : '' }}>{{ __('driving_permit') }}</option>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label for="id_document_number" class="form-label">{{ __('document_number') }}</label>
                                <input type="text"
                                       name="id_document_number"
                                       id="id_document_number"
                                       class="form-control @error('id_document_number') is-invalid @enderror"
                                       value="{{ old('id_document_number') }}"
                                       placeholder="{{ __('enter_document_number') }}"
                                       maxlength="50">
                                @error('id_document_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Submit Buttons -->
                        <div class="d-flex justify-content-end gap-3 pt-3 border-top">
                            <a href="{{ route('collector.members.index') }}" class="btn btn-outline-secondary btn-lg px-4">
                                <i class="fas fa-times me-2"></i> {{ __('cancel') }}
                            </a>
                            <button type="submit" class="btn btn-success btn-lg px-5 btn-submit">
                                <i class="fas fa-save me-2"></i> {{ __('create_member') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
// Authentication method selector
function selectAuthMethod(method) {
    // Update buttons
    document.querySelectorAll('.auth-method-btn').forEach(btn => {
        btn.classList.remove('active');
        btn.setAttribute('aria-checked', 'false');
    });
    document.querySelector('.auth-method-btn[data-method="' + method + '"]').classList.add('active');
    document.querySelector('.auth-method-btn[data-method="' + method + '"]').setAttribute('aria-checked', 'true');

    // Update hidden input
    document.getElementById('auth_method').value = method;

    // Show/hide fields
    document.getElementById('password_fields').classList.toggle('active', method === 'password');
    document.getElementById('pin_fields').classList.toggle('active', method === 'pin');

    // Update required attributes
    const passwordFields = ['password', 'password_confirmation'];
    const pinFields = ['pin', 'pin_confirmation'];

    if (method === 'password') {
        passwordFields.forEach(id => {
            document.getElementById(id).required = true;
            document.getElementById(id).setAttribute('aria-required', 'true');
        });
        pinFields.forEach(id => {
            document.getElementById(id).required = false;
            document.getElementById(id).removeAttribute('aria-required');
        });
    } else {
        pinFields.forEach(id => {
            document.getElementById(id).required = true;
            document.getElementById(id).setAttribute('aria-required', 'true');
        });
        passwordFields.forEach(id => {
            document.getElementById(id).required = false;
            document.getElementById(id).removeAttribute('aria-required');
        });
    }
}

// Toggle password visibility
function togglePasswordVisibility(fieldId) {
    const input = document.getElementById(fieldId);
    const icon = document.getElementById(fieldId + '_toggle_icon');

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}

// Password strength checker
function checkPasswordStrength(password) {
    const strengthBar = document.getElementById('password_strength_bar');
    const strengthText = document.getElementById('password_strength_text');

    if (!password) {
        strengthBar.style.width = '0%';
        strengthBar.className = 'password-strength-bar';
        strengthText.textContent = '{{ __('password_min_8_chars') }}';
        return;
    }

    let score = 0;
    // Length
    if (password.length >= 8) score++;
    if (password.length >= 12) score++;
    // Character variety
    if (/[a-z]/.test(password)) score++;
    if (/[A-Z]/.test(password)) score++;
    if (/[0-9]/.test(password)) score++;
    if (/[^a-zA-Z0-9]/.test(password)) score++;

    const levels = [
        { class: 'weak', text: '{{ __('password_very_weak') }}', width: '25%' },
        { class: 'fair', text: '{{ __('password_weak') }}', width: '50%' },
        { class: 'good', text: '{{ __('password_medium') }}', width: '75%' },
        { class: 'strong', text: '{{ __('password_strong') }}', width: '100%' }
    ];

    const level = levels[Math.min(score - 1, levels.length - 1)] || levels[0];
    strengthBar.className = 'password-strength-bar ' + level.class;
    strengthBar.style.width = level.width;
    strengthText.textContent = level.text;
}

// PIN validation
function validatePin(input) {
    // Only allow digits
    input.value = input.value.replace(/[^0-9]/g, '');

    // Limit to 4 digits
    if (input.value.length > 4) {
        input.value = input.value.slice(0, 4);
    }
}

// Phone number formatting helper
document.getElementById('phone_number')?.addEventListener('input', function(e) {
    let value = e.target.value.replace(/[^\d+]/g, '');

    // Ensure starts with +
    if (value && !value.startsWith('+')) {
        value = '+' + value;
    }

    // Limit to 13 characters (+ + 12 digits)
    if (value.length > 13) {
        value = value.slice(0, 13);
    }

    e.target.value = value;
});

// Form validation on submit
document.getElementById('memberForm')?.addEventListener('submit', function(e) {
    const authMethod = document.getElementById('auth_method').value;

    if (authMethod === 'pin') {
        const pin = document.getElementById('pin').value;
        const pinConfirm = document.getElementById('pin_confirmation').value;

        if (pin.length !== 4) {
            e.preventDefault();
            alert('{{ __('pin_must_be_4_digits') }}');
            document.getElementById('pin').focus();
            return false;
        }

        if (pin !== pinConfirm) {
            e.preventDefault();
            alert('{{ __('pin_confirmation_mismatch') }}');
            document.getElementById('pin_confirmation').focus();
            return false;
        }
    } else {
        const password = document.getElementById('password').value;
        const passwordConfirm = document.getElementById('password_confirmation').value;

        if (password.length < 8) {
            e.preventDefault();
            alert('{{ __('password_min_8_chars') }}');
            document.getElementById('password').focus();
            return false;
        }

        if (password !== passwordConfirm) {
            e.preventDefault();
            alert('{{ __('password_confirmation_mismatch') }}');
            document.getElementById('password_confirmation').focus();
            return false;
        }
    }

    // Show loading state
    const submitBtn = this.querySelector('button[type="submit"]');
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="fas fa-spinner fa-spin me-2"></i> {{ __('creating') }}...';
});

// Initialize password strength on load (for old values)
document.addEventListener('DOMContentLoaded', function() {
    const password = document.getElementById('password')?.value;
    if (password) {
        checkPasswordStrength(password);
    }
});
</script>
@endpush