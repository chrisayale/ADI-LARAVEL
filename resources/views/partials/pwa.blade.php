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
    #install-offer { position: fixed; z-index: 1045; right: 16px; bottom: 16px; width: calc(100% - 32px); max-width: 420px; padding: 18px; display: grid; grid-template-columns: 56px 1fr; gap: 4px 14px; align-items: center; border: 1px solid #dde6e0; border-radius: 16px; background: #fff; color: #17231c; line-height: 1.45; box-shadow: 0 10px 34px rgba(6, 30, 17, .28); }
    #install-offer img { width: 56px; height: 56px; border: 1px solid #dde6e0; border-radius: 13px; }
    #install-offer strong { display: block; font-size: 1.1rem; }
    #install-offer div:last-child { grid-column: 1 / -1; margin-top: 12px; display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
    #install-offer button { min-height: 46px; border: 1px solid #0b5a2f; border-radius: 10px; background: #0b5a2f; color: #fff; font-weight: 600; }
    #install-offer button[data-later] { border-color: #a9b8af; background: #fff; color: #0b5a2f; }
    #install-offer button:focus-visible, #install-help button:focus-visible { outline: 3px solid #8ed60a; outline-offset: 3px; }
    @media print { #install-offer { display: none; } }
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

        const saved = { get: name => { try { return localStorage.getItem(name); } catch (e) { return null; } }, set: (name, value) => { try { value === null ? localStorage.removeItem(name) : localStorage.setItem(name, value); } catch (e) {} } };
        const apple = /iPhone|iPad|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
        const steps = {{ Illuminate\Support\Js::from(collect(['apple', 'android', 'computer'])->mapWithKeys(fn ($device) => [$device => '<li>' . collect([1, 2, 3])->map(fn ($step) => e(__("ap_{$device}_{$step}")))->implode('</li><li>') . '</li>'])) }}[apple ? 'apple' : /Android/.test(navigator.userAgent) ? 'android' : 'computer'];
        let offer = null, card = null, help = null;

        function hide() { card?.remove(); card = null; }
        function installed() { saved.set('adi-installed', '1'); offer = null; hide(); help?.close(); root.classList.remove('can-install'); }
        // On every visit until it is installed; "Later" leaves the person alone for a day
        function propose() {
            if (card || !root.classList.contains('can-install') || Date.now() - saved.get('adi-later') < 864e5) return;
            card = document.createElement('div');
            card.id = 'install-offer';
            card.setAttribute('role', 'region');
            card.setAttribute('aria-label', {{ Illuminate\Support\Js::from(__('ap_install')) }});
            card.innerHTML = {{ Illuminate\Support\Js::from('<img src="' . asset('icons/app-192.png') . '" alt=""><div><strong>' . e(__('ap_title')) . '</strong>' . e(__('ap_text')) . '</div><div><button type="button" data-later>' . e(__('ap_later')) . '</button><button type="button" data-install>' . e(__('ap_do')) . '</button></div>') }};
            document.body.append(card);
        }
        async function start() {
            if (matchMedia('(display-mode: standalone)').matches || navigator.standalone) return installed();
            // Browsers that cannot install say nothing
            if (!apple && !('onbeforeinstallprompt' in window)) return;
            const apps = await (navigator.getInstalledRelatedApps?.() ?? Promise.resolve([])).catch(() => []);
            if (!offer && (apps.length || saved.get('adi-installed'))) return;
            root.classList.add('can-install');
            propose();
        }
        document.addEventListener('DOMContentLoaded', start);
        // The browser is ready to install (it may wait for a first tap): also the sign that it is not installed any more
        window.addEventListener('beforeinstallprompt', event => {
            event.preventDefault();
            offer = event;
            saved.set('adi-installed', null);
            root.classList.add('can-install');
            if (document.body) propose();
        });
        window.addEventListener('appinstalled', installed);
        document.addEventListener('click', function (event) {
            if (event.target.closest('[data-later]')) { saved.set('adi-later', Date.now()); return hide(); }
            if (!event.target.closest('[data-install]')) return;
            hide();
            if (offer) {
                // The browser accepts one question per offer; it makes another one later
                offer.prompt();
                offer.userChoice.then(choice => { offer = null; if (choice.outcome !== 'accepted') saved.set('adi-later', Date.now()); });
                return;
            }
            help = document.createElement('dialog');
            help.id = 'install-help';
            help.innerHTML = {{ Illuminate\Support\Js::from('<h2>' . e(__('ap_install')) . '</h2><ol></ol><form method="dialog"><button>' . e(__('close')) . '</button></form>') }};
            help.querySelector('ol').innerHTML = steps;
            help.addEventListener('close', () => { help?.remove(); help = null; });
            document.body.append(help);
            help.showModal();
        });
    })();
</script>
