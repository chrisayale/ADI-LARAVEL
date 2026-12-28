{{-- Membership card of a member, CR80 portrait (53.98mm x 85.6mm): preview, downloads and printing --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('membership_card') }} - {{ $user->membership_number }}</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}">
    <link href="{{ asset('vendor/fonts-5.3.1/fonts.css') }}" rel="stylesheet">
    <link href="{{ asset('vendor/font-awesome-6.4.0/css/all.min.css') }}" rel="stylesheet">
    <script src="{{ asset('vendor/html2canvas-1.4.1/html2canvas.min.js') }}"></script>
    <style>
        @page { size: 53.98mm 85.6mm; margin: 0; }
        * { box-sizing: border-box; }
        body { --z: 1.5; margin: 0; min-height: 100vh; background: #e9f0eb; color: #17231c; font-family: Poppins, Arial, sans-serif; line-height: 1.5; }
        .bar { background: #fff; border-bottom: 1px solid #dde6e0; }
        .bar-in, .tools { max-width: 1100px; margin: 0 auto; padding: 14px 20px; display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px 24px; }
        h1 { margin: 0; font: 700 1.35rem/1.25 Montserrat, Arial, sans-serif; overflow-wrap: anywhere; }
        .bar p { margin: 2px 0 0; color: #55635b; }
        .set { display: flex; flex-wrap: wrap; align-items: center; gap: 10px; }
        .btn { display: inline-flex; align-items: center; justify-content: center; min-height: 44px; min-width: 44px; padding: 8px 18px; border: 1px solid #a9b8af; border-radius: 10px; background: #fff; color: #0b5a2f; font: 600 .95rem Poppins, Arial, sans-serif; text-decoration: none; cursor: pointer; }
        .btn:hover { background: #eff6e4; }
        .btn.main { background: #0b5a2f; border-color: #0b5a2f; color: #fff; }
        .btn.main:hover { background: #063d20; }
        .btn[aria-current] { background: #e6f3d0; border-color: #0b5a2f; }
        .btn:disabled { opacity: .6; cursor: wait; }
        :focus-visible { outline: 3px solid #3f9a0c; outline-offset: 2px; }
        input[type="range"] { width: 150px; accent-color: #0b5a2f; }
        .zoom-value { min-width: 3.2em; text-align: right; }
        .cards-wrapper { display: flex; flex-wrap: wrap; justify-content: safe center; gap: 40px 48px; padding: 20px 20px 64px; overflow-x: auto; }
        figure { margin: 0; }
        figcaption { margin-top: 22px; text-align: center; color: #55635b; }
        .card-container { width: calc(53.98mm * var(--z)); height: calc(85.6mm * var(--z)); border-radius: calc(3.18mm * var(--z)); box-shadow: 0 18px 40px rgba(6, 61, 32, .28); }
        .card-wrapper { width: 53.98mm; height: 85.6mm; transform: scale(var(--z)); transform-origin: 0 0; }
        .card { position: relative; width: 53.98mm; height: 85.6mm; overflow: hidden; border-radius: 3.18mm; line-height: 1.2; }
        @media (max-width: 640px) { .bar-in .set { width: 100%; } .bar-in .set .btn { width: calc(50% - 5px); padding: 8px; } .zoom label { display: none; } }
        @media print {
            body { min-height: 0; background: none; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
            .bar, .tools, figcaption { display: none; }
            .cards-wrapper { display: block; padding: 0; }
            figure { overflow: hidden; width: 53.98mm; height: 85.6mm; break-inside: avoid; }
            figure + figure { break-before: page; }
            .card-container { width: 53.98mm; height: 85.6mm; box-shadow: none; }
            .card-wrapper { transform: none; }
            .card { border-radius: 0; }
        }
    </style>
    @include("admin.members.cards.{$model}", ['side' => 'style'])
</head>
<body>
    <header class="bar">
        <div class="bar-in">
            <div>
                <h1>{{ __('mc_of', ['name' => $user->name]) }}</h1>
                <p>{{ $user->sacco?->name }}, {{ $user->membership_number }} · {{ __('mk_until', ['date' => $expiryDate]) }} · {{ trans_choice('mk_prints', $card->print_count, ['count' => $card->print_count]) }}</p>
            </div>
            <div class="set">
                <button type="button" id="downloadPdf" class="btn main">{{ __('download_pdf') }}</button>
                <button type="button" id="downloadPng" class="btn">{{ __('download_png_label') }}</button>
                <button type="button" onclick="window.print()" class="btn">{{ __('mc_print') }}</button>
                <a class="btn" href="{{ route('admin.cards.index') }}">{{ __('mk_title') }}</a>
                <a class="btn" href="{{ route('admin.users.show', $user) }}">{{ __('mc_back') }}</a>
            </div>
        </div>
    </header>

    <div class="tools">
        <nav class="set" aria-label="{{ __('mc_model') }}">
            @foreach (['fc', 'adi'] as $name)
                <a class="btn" href="{{ route('admin.users.pvc-card', ['user' => $user] + ($name === 'fc' ? [] : ['model' => $name])) }}" @if ($name === $model) aria-current="page" @endif>{{ __("mc_model_{$name}") }}</a>
            @endforeach
        </nav>
        <div class="set zoom">
            <label for="zoomSlider">{{ __('zoom') }}</label>
            <button type="button" id="zoomOut" class="btn" aria-label="{{ __('zoom_out') }}">−</button>
            <input type="range" id="zoomSlider" min="0.5" max="3" step="0.1" value="1.5" aria-label="{{ __('zoom_level') }}">
            <button type="button" id="zoomIn" class="btn" aria-label="{{ __('zoom_in') }}">+</button>
            <span class="zoom-value" id="zoomValue">150%</span>
        </div>
    </div>

    <form id="pdfDownloadForm" method="POST" action="{{ route('admin.users.download-pvc-card', $user) }}" hidden>
        @csrf
        <input type="hidden" name="card_image" id="cardImageInput">
        <input type="hidden" name="card_image_back" id="cardImageBackInput">
    </form>

    <main class="cards-wrapper">
        @foreach (['front' => 'Front', 'back' => 'Back'] as $side => $id)
            <figure>
                <div class="card-container"><div class="card-wrapper" id="cardWrapper{{ $id }}"><div class="card">
                    @include("admin.members.cards.{$model}", ['side' => $side])
                </div></div></div>
                <figcaption>{{ __($side === 'front' ? 'mc_front' : 'mc_back_side') }}</figcaption>
            </figure>
        @endforeach
    </main>

    <script>
        (function() {
            const slider = document.getElementById('zoomSlider');
            function zoom(scale) {
                scale = Math.round(Math.min(3, Math.max(0.5, scale)) * 10) / 10;
                document.body.style.setProperty('--z', scale);
                document.getElementById('zoomValue').textContent = Math.round(scale * 100) + '%';
                slider.value = scale;
            }
            slider.addEventListener('input', function() { zoom(parseFloat(this.value)); });
            document.getElementById('zoomIn').addEventListener('click', function() { zoom(parseFloat(slider.value) + 0.1); });
            document.getElementById('zoomOut').addEventListener('click', function() { zoom(parseFloat(slider.value) - 0.1); });
            // The whole card in the width of a phone
            zoom(Math.min(1.7, Math.floor((window.innerWidth - 40) / 20.4) / 10));
        })();

        // The card becomes "printed" in the list, also with Ctrl+P (the PDF is counted by the server)
        function markPrinted() {
            fetch(@json(route('admin.cards.printed', $card)), { method: 'POST', keepalive: true, headers: { 'X-CSRF-TOKEN': @json(csrf_token()), 'Accept': 'application/json' } }).catch(function() {});
        }
        window.addEventListener('beforeprint', markPrinted);

        // Downloads: each side is captured on its own, so none is lost or stretched
        (function() {
            async function captureSide(id, square) {
                const side = document.getElementById(id);
                return html2canvas(side, {
                    scale: 5,
                    useCORS: true,
                    logging: false,
                    backgroundColor: null,
                    width: side.offsetWidth,
                    height: side.offsetHeight,
                    // The zoom of the preview must not change the file
                    onclone: function(copy) {
                        const side = copy.getElementById(id);
                        side.style.transform = 'none';
                        // The printer cuts the corners itself: no white corner in the PDF
                        if (square) side.querySelector('.card').style.borderRadius = '0';
                    }
                });
            }

            function onDownload(buttonId, busyLabel, label, action) {
                const button = document.getElementById(buttonId);
                button.addEventListener('click', async function() {
                    button.disabled = true;
                    button.textContent = busyLabel;
                    try {
                        await document.fonts.ready;
                        const square = buttonId === 'downloadPdf';
                        await action(await captureSide('cardWrapperFront', square), await captureSide('cardWrapperBack', square));
                    } catch (error) {
                        console.error('Card download:', error);
                        alert(@json(__('download_error')));
                    } finally {
                        button.disabled = false;
                        button.textContent = label;
                    }
                });
            }

            // One picture, both sides next to each other
            onDownload('downloadPng', @json(__('downloading')), @json(__('download_png_label')), function(front, back) {
                const gap = 80;
                const sheet = document.createElement('canvas');
                sheet.width = front.width + gap + back.width;
                sheet.height = Math.max(front.height, back.height);
                const pen = sheet.getContext('2d');
                pen.drawImage(front, 0, 0);
                pen.drawImage(back, front.width + gap, 0);

                const link = document.createElement('a');
                link.download = @json('carte-membre-' . $user->membership_number . '.png');
                link.href = sheet.toDataURL('image/png');
                link.click();
                markPrinted();
            });

            // One page per side, built by the server
            onDownload('downloadPdf', @json(__('generating_pdf')), @json(__('download_pdf')), function(front, back) {
                const asJpeg = function(side) {
                    const page = document.createElement('canvas');
                    page.width = side.width;
                    page.height = side.height;
                    const pen = page.getContext('2d');
                    pen.fillStyle = '#ffffff';
                    pen.fillRect(0, 0, page.width, page.height);
                    pen.drawImage(side, 0, 0);
                    return page.toDataURL('image/jpeg', 0.95);
                };
                document.getElementById('cardImageInput').value = asJpeg(front);
                document.getElementById('cardImageBackInput').value = asJpeg(back);
                document.getElementById('pdfDownloadForm').submit();
            });

            // Opened from a "download" link of the member list
            @if(request()->boolean('download'))
                window.addEventListener('load', function() {
                    history.replaceState(null, '', location.pathname);
                    document.getElementById('downloadPdf').click();
                });
            @endif
        })();
    </script>
</body>
</html>
