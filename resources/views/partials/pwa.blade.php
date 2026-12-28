{{-- In the <head> of every layout: makes the site installable. See public/sw.js --}}
<link rel="manifest" href="{{ asset('manifest.json') }}">
<meta name="theme-color" content="#0b5a2f">
<link rel="apple-touch-icon" href="{{ asset('icons/apple-touch-icon.png') }}">
<meta name="apple-mobile-web-app-title" content="ADI-digital">
<style>
    html:not(.can-install) [data-install-box] { display: none !important; }
    #install-help { width: calc(100% - 32px); max-width: 420px; margin: auto; padding: 26px; border: 0; border-radius: 16px; color: #17231c; line-height: 1.55; }
    #install-help::backdrop { background: rgba(6, 30, 17, .6); }
    #install-help h2 { margin: 0 0 12px; font-size: 1.3rem; }
    #install-help ol { margin: 0 0 20px; padding-left: 22px; }
    #install-help button { width: 100%; min-height: 46px; border: 0; border-radius: 10px; background: #0b5a2f; color: #fff; font-weight: 600; }
</style>
<script>
    (function () {
        const root = document.documentElement;
        try { localStorage.setItem('adi-lang', root.lang); } catch (e) {}
        if ('serviceWorker' in navigator) window.addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));

        // Without a connection a form stays on the screen, with what was typed
        window.addEventListener('submit', function (event) {
            if (navigator.onLine) return;
            event.preventDefault();
            event.stopImmediatePropagation();
            alert({{ Illuminate\Support\Js::from(__('ap_offline')) }});
        }, true);

        let offer = null;
        const installed = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
        const apple = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        // An iPhone never offers it by itself: the person does it from the Share menu
        if (apple && !installed) root.classList.add('can-install');
        window.addEventListener('beforeinstallprompt', event => { event.preventDefault(); offer = event; root.classList.add('can-install'); });
        window.addEventListener('appinstalled', () => { offer = null; root.classList.remove('can-install'); });
        document.addEventListener('click', function (event) {
            if (!event.target.closest('[data-install]')) return;
            if (offer) {
                offer.prompt();
                offer.userChoice.then(() => { offer = null; root.classList.remove('can-install'); });
            } else {
                const help = document.createElement('dialog');
                help.id = 'install-help';
                help.innerHTML = {{ Illuminate\Support\Js::from('<h2>' . e(__('ap_install')) . '</h2><ol><li>' . e(__('ap_step_share')) . '</li><li>' . e(__('ap_step_add')) . '</li><li>' . e(__('ap_step_ok')) . '</li></ol><form method="dialog"><button>' . e(__('close')) . '</button></form>') }};
                help.addEventListener('close', () => help.remove());
                document.body.append(help);
                help.showModal();
            }
        });
    })();
</script>
