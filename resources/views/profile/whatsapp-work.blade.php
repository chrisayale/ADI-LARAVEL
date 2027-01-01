@php
    $number = \App\Services\WhatsApp\Gateway::number($user->phone_number);
    $open = $number && $user->whatsapp_work_phone === $number;
    $link = \App\Services\WhatsApp\Contacts::link();
@endphp
<section class="sd-box dt-side" id="whatsapp">
    <h2>{{ __('wk_page_title') }}</h2>
    @if ($open)
        <p class="sd-done" style="padding: 0"><i class="fas fa-circle-check" aria-hidden="true"></i>{{ __('wk_page_on', ['phone' => $number]) }}</p>
        <p>{{ __('wk_page_lost') }}</p>
        @if ($link)<a class="sd-btn" href="{{ $link }}" target="_blank" rel="noopener">{{ __('wk_page_go') }}</a>@endif
        <form method="POST" action="{{ route('profile.whatsapp.close') }}" style="margin-top: 12px">
            @csrf @method('DELETE')
            <button class="sd-btn light">{{ __('wk_page_close') }}</button>
        </form>
    @elseif (! $number)
        <p>{{ __('wk_page_no_phone') }}</p>
        <a class="sd-btn light" href="{{ route('profile.edit') }}#phone_number">{{ __('edit_profile') }}</a>
    @else
        <p>{{ __('wk_page_text', ['phone' => $number]) }}</p>
        <form method="POST" action="{{ route('profile.whatsapp.open') }}">
            @csrf
            <label for="wk-secret" style="display: block; margin-bottom: 8px; font-weight: 600">{{ __('wk_page_secret') }}</label>
            <input id="wk-secret" type="password" name="secret" class="form-control" required autocomplete="current-password" style="min-height: 46px; margin-bottom: 12px">
            <button class="sd-btn">{{ __('wk_page_open') }}</button>
        </form>
    @endif
</section>
