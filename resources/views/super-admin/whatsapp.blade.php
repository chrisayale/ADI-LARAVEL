@extends('layouts.app')

@section('title', __('wp_title') . ' - ADI-digital')

@include('partials.dashboard-styles')

@push('styles')
<style>
    .wp-line { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 16px 24px; }
    .wp-line strong { display: block; font-size: 1.15rem; }
    .wp-line form { margin: 0; }
    .wp-qr { margin-top: 20px; display: grid; grid-template-columns: 260px 1fr; gap: 24px; align-items: center; }
    .wp-qr img { width: 260px; max-width: 100%; aspect-ratio: 1; background: #fff; border: 1px solid var(--line); border-radius: 12px; }
    .wp-qr p { margin: 0; max-width: 46ch; }
    .wp-test { display: flex; flex-wrap: wrap; align-items: flex-end; gap: 12px; }
    .wp-test label { display: block; margin-bottom: 6px; font-weight: 500; }
    .wp-test input { width: 280px; max-width: 100%; height: 46px; padding: 0 14px; border: 1px solid #a9b8af; border-radius: 10px; }
    .wp-error { margin: 8px 0 0; color: #b42318; }
    .sd-btn[type=submit] { border: 0; }
    .sd-btn.light[type=submit] { border: 1px solid #a9b8af; }
    .wp-rules { margin: 10px 0 0; padding-left: 1.2em; }
    .wp-rules li + li { margin-top: 8px; }
    .wp-week { display: flex; flex-wrap: wrap; gap: 6px 26px; margin: 0 0 10px; color: var(--muted); }
    @media (max-width: 640px) { .wp-qr { grid-template-columns: 1fr; } .wp-test > div, .wp-test input, .wp-test .sd-btn { width: 100%; } }
</style>
@endpush

@section('content')
<div class="sd">
    <div class="sd-head"><div><h1>{{ __('wp_title') }}</h1><p>{{ __('wp_intro') }}</p></div></div>

    @error('phone') <p class="wp-error" role="alert">{{ $message }}</p> @enderror

    @if ($paused || $firstPaused)
        <div class="sd-box" role="alert" style="border-color: #b42318">
            <h2 style="color: #b42318">{{ __($paused ? 'wp_paused' : 'wp_first_paused', ['date' => ($paused ?? $firstPaused)->timezone(config('app.timezone'))->format('d/m/Y H:i')]) }}</h2>
            <p style="margin: 8px 0 14px; max-width: 70ch">{{ __($paused ? 'wp_paused_text' : 'wp_first_paused_text') }}</p>
            <form method="POST" action="{{ route('super-admin.whatsapp.resume') }}" onsubmit="return confirm(@js(__('wp_resume_sure')))">@csrf<button type="submit" class="sd-btn light">{{ __('wp_resume') }}</button></form>
        </div>
    @endif

    <div class="sd-box" id="wp" data-state="{{ $status['state'] }}" data-url="{{ route('super-admin.whatsapp.status') }}">
        <div class="wp-line">
            <div role="status">
                <span @class(['sd-state', 'off' => $status['state'] !== 'connected'])>{{ $status['label'] }}</span>
                @if ($status['phone']) <strong>{{ $status['phone'] }}</strong> @endif
                @foreach (array_filter([$status['cut'], $status['limited']]) as $line) <p style="margin: 8px 0 0; max-width: 60ch">{{ $line }}</p> @endforeach
            </div>
            @if ($status['state'] === 'unlinked')
                <form method="POST" action="{{ route('super-admin.whatsapp.link') }}">@csrf<button type="submit" class="sd-btn"><i class="fas fa-qrcode" aria-hidden="true"></i>{{ __('wp_link') }}</button></form>
            @elseif ($status['phone'])
                <form method="POST" action="{{ route('super-admin.whatsapp.unlink') }}" onsubmit="return confirm(@js(__('wp_unlink_sure')))">@csrf<button type="submit" class="sd-btn light">{{ __('wp_unlink') }}</button></form>
            @endif
        </div>
        @if ($status['qr'])
            <div class="wp-qr"><img src="{{ $status['qr'] }}" alt="{{ __('wp_scan_alt') }}"><p>{{ __('wp_scan') }}</p></div>
        @endif
    </div>

    <div class="sd-box">
        <h2>{{ __('wp_bot') }}</h2>
        <div class="wp-line" style="margin-top: 14px">
            <div>
                <span @class(['sd-state', 'off' => ! $bot])>{{ __($bot ? 'wp_bot_on' : 'wp_bot_off') }}</span>
                <p style="margin: 8px 0 0; max-width: 60ch">{{ __($bot ? 'wp_bot_on_help' : 'wp_bot_off_help') }}</p>
            </div>
            <form method="POST" action="{{ route('super-admin.whatsapp.bot') }}">
                @csrf
                <input type="hidden" name="enabled" value="{{ $bot ? 0 : 1 }}">
                <button type="submit" @class(['sd-btn', 'light' => $bot])>{{ __($bot ? 'wp_bot_disable' : 'wp_bot_enable') }}</button>
            </form>
        </div>
    </div>

    @if ($status['state'] === 'connected')
        <div class="sd-box">
            <h2>{{ __('wp_test') }}</h2>
            <form class="wp-test" method="POST" action="{{ route('super-admin.whatsapp.test') }}" style="margin-top: 14px">
                @csrf
                <div><label for="phone">{{ __('wp_test_phone') }}</label><input type="tel" name="phone" id="phone" value="{{ old('phone') }}" maxlength="30" required></div>
                <button type="submit" class="sd-btn">{{ __('wp_test_send') }}</button>
            </form>
        </div>
    @endif

    <div class="sd-box">
        <h2>{{ __('wp_rules') }}</h2>
        <ul class="wp-rules">@foreach ([1, 2, 3, 4] as $rule) <li>{{ __("wp_rule_{$rule}") }}</li> @endforeach</ul>
        @if ($invite) <p style="margin: 14px 0 0">{{ __('wp_invite') }} <a href="{{ $invite }}" target="_blank" rel="noopener">{{ $invite }}</a></p> @endif
    </div>

    <div class="sd-box">
        <div class="sd-top"><h2>{{ __('wp_recent') }}</h2></div>
        @if ($messages->isEmpty())
            <p class="sd-done">{{ __('wp_none') }}</p>
        @else
            <p class="wp-week"><span>{{ __('wp_week') }} :</span>@foreach ($counts as $name => $total) <span>{{ __("wp_msg_{$name}") }} <b>{{ $total }}</b></span> @endforeach</p>
            <table>
                <thead><tr><th>{{ __('wp_date') }}</th><th>{{ __('wp_member') }}</th><th>FC</th><th>{{ __('wp_phone') }}</th><th>{{ __('wp_result') }}</th></tr></thead>
                <tbody>
                    @foreach ($messages as $message)
                        <tr>
                            <td data-label="{{ __('wp_date') }}">{{ $message->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="{{ __('wp_member') }}">{{ $message->user?->name ?? $message->guarantor?->name }}@if ($message->guarantor) ({{ __('guarantor') }}) @endif</td>
                            <td data-label="FC">{{ ($message->user ?? $message->guarantor?->loanApplication?->user)?->sacco?->name ?? '-' }}</td>
                            <td data-label="{{ __('wp_phone') }}">{{ $message->phone }}</td>
                            <td data-label="{{ __('wp_result') }}"><span @class(['sd-state', 'off' => ! in_array($message->status, ['sent', 'pending'])])>{{ __($firstPaused && $message->status === 'pending' && ! in_array($message->phone, $contacts, true) ? 'wp_msg_first' : "wp_msg_{$message->status}") }}</span></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endsection

@push('scripts')
<script>
    // While a phone is being linked: show the next code, then reload once the state changes
    (function () {
        const box = document.getElementById('wp');
        if (!['qr', 'connecting'].includes(box.dataset.state)) return;
        setInterval(async function () {
            try {
                const answer = await fetch(box.dataset.url, { headers: { Accept: 'application/json' } });
                if (!answer.ok) return;
                const now = await answer.json();
                if (now.state !== box.dataset.state) return location.reload();
                const image = box.querySelector('.wp-qr img');
                if (image && now.qr && image.src !== now.qr) image.src = now.qr;
            } catch (error) { /* next try in three seconds */ }
        }, 3000);
    })();
</script>
@endpush
