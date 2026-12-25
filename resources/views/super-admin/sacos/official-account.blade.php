@extends('layouts.app')

@section('title', __('oa_title') . ' - ' . $sacco->name)

@include('partials.dashboard-styles')
@include('partials.form-styles')

@section('content')
<div class="sd">
    <div class="sd-head">
        <div>
            <h1>{{ __('oa_title') }}</h1>
            <p>{{ $sacco->name }} · {{ $sacco->code }}</p>
        </div>
        <a class="sd-btn light" href="{{ route('super-admin.sacos.index') }}">{{ __('sd_all_saccos') }}</a>
    </div>

    @include('partials.official-credentials')

    <form class="fm" method="POST" action="{{ route('super-admin.sacos.official-account.update', $sacco) }}" autocomplete="off">
        @csrf
        <div>
            <section class="sd-box">
                <h2>{{ __($officialUser ? 'oa_edit' : 'oa_create') }}</h2>
                <p class="fm-intro">{{ $officialUser ? __('oa_edit_intro', ['date' => $officialUser->created_at->format('d/m/Y')]) : __('oa_create_intro') }}</p>
                <div class="fm-grid">
                    <div class="fm-wide">
                        <label for="email">{{ __('oa_email') }} <b aria-hidden="true">*</b></label>
                        <input class="fm-input" type="email" id="email" name="email" value="{{ old('email', $officialUser?->email ?? $suggestedEmail) }}" maxlength="255" required aria-describedby="email-help @error('email') email-error @enderror" @error('email') aria-invalid="true" @enderror>
                        <p class="fm-help" id="email-help">{{ __('oa_email_help') }}</p>
                        @error('email')<p class="fm-error" id="email-error">{{ $message }}</p>@enderror
                    </div>
                    <div class="fm-wide">
                        <label for="password">{{ __($officialUser ? 'oa_new_password' : 'oa_password') }}</label>
                        <div class="fm-with">
                            {{-- Visible on purpose: it is chosen for someone else and must be handed over --}}
                            <input class="fm-input" type="text" id="password" name="password" minlength="8" maxlength="72" autocomplete="off" autocapitalize="off" spellcheck="false" aria-describedby="password-help @error('password') password-error @enderror" @error('password') aria-invalid="true" @enderror>
                            <button class="sd-btn light" type="button" id="generate">{{ __('oa_generate') }}</button>
                        </div>
                        <p class="fm-help" id="password-help">{{ __($officialUser ? 'oa_new_password_help' : 'oa_password_help') }}</p>
                        @error('password')<p class="fm-error" id="password-error">{{ $message }}</p>@enderror
                    </div>
                    @if ($officialUser)
                        <fieldset class="fm-wide">
                            <legend>{{ __('oa_access') }}</legend>
                            <div class="fm-choice">
                                @foreach (['active', 'inactive'] as $state)
                                    <label class="fm-option"><input type="radio" name="status" value="{{ $state }}" @checked(old('status', $officialUser->status === 'active' ? 'active' : 'inactive') === $state)>{{ __("oa_access_{$state}") }}</label>
                                @endforeach
                            </div>
                            @error('status')<p class="fm-error">{{ $message }}</p>@enderror
                        </fieldset>
                    @endif
                </div>
            </section>
            <div class="fm-send">
                <button class="sd-btn" type="submit">{{ __($officialUser ? 'oa_save' : 'oa_submit') }}</button>
                <a class="sd-btn light" href="{{ route('super-admin.sacos.index') }}">{{ __('cancel') }}</a>
            </div>
        </div>
        <aside class="sd-box fm-side">
            <h2>{{ __('oa_role') }}</h2>
            <ol><li>{{ __('oa_role_1') }}</li><li>{{ __('oa_role_2') }}</li><li>{{ __('oa_role_3') }}</li></ol>
        </aside>
    </form>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('generate').addEventListener('click', () => {
        const characters = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
        const field = document.getElementById('password');
        field.value = Array.from(crypto.getRandomValues(new Uint32Array(12)), number => characters[number % characters.length]).join('');
        field.focus();
        field.select();
    });
</script>
@endpush
