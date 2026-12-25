{{-- Shown once, right after the account is created: only a hash of the password is stored --}}
@if (session('official_credentials'))
    <style>
        .creds { margin: 0 0 24px; padding: 22px 24px; border: 1px solid #e0bd2c; border-radius: 16px; background: #fffbe6; color: #17231c; }
        .creds > strong { display: block; font-size: 1.15rem; }
        .creds dl { margin: 14px 0; display: grid; grid-template-columns: auto minmax(0, 1fr); gap: 8px 20px; align-items: center; }
        .creds dt { font-weight: 400; color: #55635b; }
        .creds dd { margin: 0; }
        .creds code { font-size: 1.1rem; color: #17231c; user-select: all; overflow-wrap: anywhere; }
        .creds button { min-height: 46px; padding: 10px 20px; border: 0; border-radius: 10px; background: #0b5a2f; color: #fff; font-weight: 600; }
        .creds button:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
        .creds p { margin: 12px 0 0; }
    </style>
    <div class="creds" role="status">
        <strong>{{ __('official_credentials_title') }}</strong>
        <dl>
            <dt>{{ __('email') }}</dt><dd><code>{{ session('official_credentials')['email'] }}</code></dd>
            <dt>{{ __('password') }}</dt><dd><code>{{ session('official_credentials')['password'] }}</code></dd>
        </dl>
        <button type="button" id="copy-credentials">{{ __('oa_copy') }}</button>
        <p>{{ __('official_credentials_once') }}</p>
    </div>
    <script>
        document.getElementById('copy-credentials').addEventListener('click', async function () {
            const [email, password] = [...this.parentElement.querySelectorAll('code')].map(code => code.textContent);
            try {
                await navigator.clipboard.writeText({{ \Illuminate\Support\Js::from(__('oa_copy_text', ['url' => route('login')])) }}.replace('[email]', () => email).replace('[password]', () => password));
                this.textContent = {{ \Illuminate\Support\Js::from(__('oa_copied')) }};
            } catch (error) {
                this.textContent = {{ \Illuminate\Support\Js::from(__('oa_copy_failed')) }};
            }
        });
    </script>
@endif
