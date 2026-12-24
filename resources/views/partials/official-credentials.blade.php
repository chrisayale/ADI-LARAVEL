{{-- Shown once, right after the account is created: only a hash of the password is stored --}}
@if (session('official_credentials'))
    <div class="alert alert-warning" role="status">
        <strong>{{ __('official_credentials_title') }}</strong>
        <div>{{ __('email') }} : <code>{{ session('official_credentials')['email'] }}</code></div>
        <div>{{ __('password') }} : <code>{{ session('official_credentials')['password'] }}</code></div>
        <small>{{ __('official_credentials_once') }}</small>
    </div>
@endif
