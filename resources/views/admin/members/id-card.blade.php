{{-- resources/views/admin/members/id-card.blade.php --}}
{{-- PVC Membership ID Card (CR80 Portrait: 53.98mm x 85.6mm) --}}
{{-- Precision positioning: only 4 dynamic values over background image --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ __('membership_card') }} - {{ $user->membership_number }}</title>
    <!-- html2canvas for PNG/JPG download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <style>
        @page {
            size: 53.98mm 85.6mm;
            margin: 0;
            padding: 0;
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        /* Screen styles - center the card on the preview page */
        html, body {
            width: 100%;
            height: 100vh;
            margin: 0;
            padding: 0;
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            -webkit-font-smoothing: antialiased;
            -moz-osx-font-smoothing: grayscale;
            background-color: #f3f4f6;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            overflow: hidden;
        }

        .cards-wrapper {
            display: flex;
            gap: 16px;
            justify-content: center;
            align-items: center;
            flex-wrap: wrap;
        }

        .card-container {
            position: relative;
            width: 53.98mm;
            height: 85.6mm;
            overflow: hidden;
            display: flex;
            justify-content: center;
            align-items: center;
            filter: drop-shadow(0 4px 12px rgba(0,0,0,0.15));
        }

        .card-wrapper {
            position: relative;
            width: 53.98mm;
            height: 85.6mm;
            transform-origin: center center;
            transition: transform 0.1s ease-out;
        }

        .card {
            position: relative;
            width: 53.98mm;
            height: 85.6mm;
            overflow: hidden;
            border-radius: 2.5mm;
            page-break-inside: avoid;
            page-break-after: avoid;
            page-break-before: avoid;
        }

        /* Print styles - strict single page, no centering for PDF */
        @media print {
            @page {
                size: 53.98mm 85.6mm;
                margin: 0;
                padding: 0;
            }
            html, body {
                width: 53.98mm;
                height: 85.6mm;
                margin: 0;
                padding: 0;
                overflow: hidden;
                background-color: transparent;
                display: block;
            }
            .cards-wrapper {
                display: none; /* Hide screen preview in print */
            }
            .card-container {
                width: 53.98mm;
                height: 85.6mm;
                transform: none !important;
                filter: none !important;
            }
            .card-wrapper {
                transform: none !important;
            }
            * {
                page-break-inside: avoid !important;
                page-break-after: avoid !important;
                page-break-before: avoid !important;
            }
        }

        /* Zoom controls */
        .zoom-controls {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 16px;
            padding: 8px 16px;
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
            z-index: 10;
        }

        .zoom-controls label {
            font-size: 13px;
            font-weight: 500;
            color: #374151;
            white-space: nowrap;
        }

        .zoom-controls input[type="range"] {
            width: 200px;
            height: 6px;
            -webkit-appearance: none;
            appearance: none;
            background: #e5e7eb;
            border-radius: 3px;
            outline: none;
            cursor: pointer;
        }

        .zoom-controls input[type="range"]::-webkit-slider-thumb {
            -webkit-appearance: none;
            appearance: none;
            width: 18px;
            height: 18px;
            background: #3b82f6;
            border-radius: 50%;
            cursor: pointer;
            transition: background 0.2s, transform 0.2s;
        }

        .zoom-controls input[type="range"]::-webkit-slider-thumb:hover {
            background: #2563eb;
            transform: scale(1.1);
        }

        .zoom-controls input[type="range"]::-moz-range-thumb {
            width: 18px;
            height: 18px;
            background: #3b82f6;
            border: none;
            border-radius: 50%;
            cursor: pointer;
        }

        .zoom-controls .zoom-value {
            font-size: 13px;
            font-weight: 600;
            color: #1f2937;
            min-width: 50px;
            text-align: right;
        }

        .zoom-controls button {
            padding: 6px 12px;
            font-size: 12px;
            font-weight: 500;
            color: #374151;
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            border-radius: 6px;
            cursor: pointer;
            transition: background 0.2s, color 0.2s;
        }

        .zoom-controls button:hover {
            background: #e5e7eb;
            color: #1f2937;
        }

        .zoom-controls button:active {
            background: #d1d5db;
        }

        .zoom-controls .download-btn {
            background: #3b82f6;
            color: white;
            border-color: #3b82f6;
        }

        .zoom-controls .download-btn:hover {
            background: #2563eb;
            border-color: #2563eb;
            color: white;
        }

        .zoom-controls .download-btn:active {
            background: #1d4ed8;
            border-color: #1d4ed8;
        }

        .zoom-controls .pdf-btn {
            background: #059669;
            color: white;
            border-color: #059669;
        }

        .zoom-controls .pdf-btn:hover {
            background: #047857;
            border-color: #047857;
            color: white;
        }

        .zoom-controls .pdf-btn:active {
            background: #065f46;
            border-color: #065f46;
        }

        /* Background image as <img> tag - z-index 1 */
        .card-bg {
            position: absolute;
            top: 0;
            /* Same as object-fit: cover for a 2:3 picture; html2canvas ignores object-fit */
            left: -1.54mm;
            width: 57.07mm;
            height: 85.6mm;
            z-index: 1;
        }

        /* Dynamic content elements - z-index 2, absolute positioning only */
        .qr-frame,
        .member-name,
        .member-sacco,
        .member-code-value,
        .member-expiry-value {
            position: absolute;
            z-index: 2;
        }

        /* QR Frame - Centered at top: 25mm (moved down 2mm), size extended horizontally */
        .qr-frame {
            top: 25mm;
            left: 50%;
            transform: translateX(-50%);
            width: 25mm;  /* Increased from 22mm to 25mm (extended 3mm total: 2mm left + 1mm right) */
            height: 22mm;
            background: #ffffff;
            border: 3px solid #f59e0b;
            border-radius: 2.5mm;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 0;  /* No padding - QR fills entire frame */
            box-shadow:
                0 4px 16px rgba(0,0,0,0.15),
                0 0 0 1px rgba(245,158,11,0.3),
                inset 0 0 0 1px rgba(255,255,255,0.8);
        }

        .qr-frame img {
            width: auto; /* Keeps the code square in the downloaded files */
            height: 100%;
            display: block;
        }

        /* Member Name - Fixed left alignment matching member code frame exactly */
        .member-name {
            top: 50mm; /* Adjusted to center vertically in yellow badge */
            left: 75%; /* Same horizontal anchor as member code */
            transform: translateX(-50%) translateX(-12mm); /* Matches member-code-value exactly: -12mm from center */
            text-align: left; /* Strict left alignment - names start at same position as code */
            font-size: 3.2mm;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.04mm;
            line-height: 1.1;
            text-transform: uppercase;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 42mm; /* Ensures 15 chars fit within card width */
        }

        /* SACCO of the member - between the name and the code frame.
           Long names get a smaller size (set inline) and may use two lines. */
        .member-sacco {
            top: 53.2mm;
            left: 5.4mm;
            width: 46mm;
            height: 3mm;
            overflow: hidden;
            font-weight: 700;
            color: #fde047;
            line-height: 1.05;
            text-align: center;
            text-transform: uppercase;
        }

        /* Member Code Value - Centered in white rounded frame, matching member name style */
        .member-code-value {
            top: 57.5mm; /* Centered vertically in white oval slot (moved down 1mm) */
            left: 75%;
            transform: translateX(-50%) translateX(-12mm); /* Centered horizontally then shifted 12mm left total */
            font-size: 2.8mm;           /* Reduced from 3.2mm for better breathing room in frame */
            font-weight: 700;           /* Same weight as member name */
            color: #ffffff;             /* White text color */
            letter-spacing: 0.04mm;     /* Same letter-spacing as member name */
            font-family: inherit;       /* Same font as member name (Helvetica Neue/Helvetica/Arial) */
            text-align: center;         /* Perfectly centered */
            white-space: nowrap;
            font-style: italic;         /* Italic style as requested */
            text-shadow: 0 2px 4px rgba(0,0,0,0.5); /* Same shadow as member name for readability on light bg */
            text-transform: none;       /* Keep membership number format (e.g., MEM-2024-001) */
        }

        /* Expiry Value - Centered in YELLOW/WHITE SLOT, matching member code style */
        .member-expiry-value {
            top: 62.5mm;
            left: 75%;
            transform: translateX(-50%) translateX(-7mm); /* Moved 1mm right from -8mm */
            font-size: 3.2mm;
            font-weight: 700;
            color: #ffffff;
            letter-spacing: 0.04mm;
            font-family: inherit;
            text-align: center;
            white-space: nowrap;
            font-style: italic;
            text-shadow: 0 2px 4px rgba(0,0,0,0.5);
        }

        /* Side indicator */
        .side-indicator {
            position: absolute;
            bottom: 1mm;
            right: 1.5mm;
            z-index: 2;
            font-size: 1.1mm;
            color: rgba(255,255,255,0.7);
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.05mm;
            text-shadow: 0 1px 2px rgba(0,0,0,0.3);
        }

        /* Back side (minimal) */
        .card-back {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: #f8fafc;
            padding: 3.5mm;
            text-align: center;
            display: flex;
            flex-direction: column;
            justify-content: center;
            align-items: center;
            gap: 3mm;
        }

        .back-qr-frame {
            width: 35mm;
            height: 35mm;
            background: #ffffff;
            border: 1.5px solid #d1d5db;
            border-radius: 2.5mm;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2mm;
            box-shadow: 0 1px 4px rgba(0,0,0,0.04);
            margin: 0 auto;
        }

        .back-qr-frame img {
            width: 100%;
            height: 100%;
            display: block;
        }

        .back-caption {
            font-size: 1.8mm;
            font-weight: 500;
            color: #6b7280;
            text-transform: uppercase;
            letter-spacing: 0.08mm;
        }

        .back-legal {
            font-size: 1.5mm;
            color: #9ca3af;
            line-height: 1.4;
            max-width: 42mm;
        }

        .hidden {
            display: none !important;
        }
    </style>
</head>
<body>
    <!-- Zoom Controls -->
    <div class="zoom-controls" id="zoomControls">
        <label for="zoomSlider">{{ __('zoom') }}:</label>
        <input type="range" id="zoomSlider" min="0.5" max="3" step="0.1" value="1" aria-label="{{ __('zoom_level') }}">
        <span class="zoom-value" id="zoomValue">100%</span>
        <button type="button" id="zoomIn" aria-label="{{ __('zoom_in') }}">+</button>
        <button type="button" id="zoomOut" aria-label="{{ __('zoom_out') }}">-</button>
        <button type="button" id="zoomReset" aria-label="{{ __('zoom_reset') }}">{{ __('reset') }}</button>
        <button type="button" id="downloadPng" aria-label="{{ __('download_png_label') }}" class="download-btn">{{ __('download_png_label') }}</button>
        <button type="button" id="downloadPdf" aria-label="{{ __('download_pdf') }}" class="download-btn pdf-btn">{{ __('download_pdf') }}</button>
    </div>

    <!-- Hidden form for PDF download via html2canvas -->
    <form id="pdfDownloadForm" method="POST" action="{{ route('admin.users.download-pvc-card', $user) }}" style="display: none;">
        @csrf
        <input type="hidden" name="card_image" id="cardImageInput">
        <input type="hidden" name="card_image_back" id="cardImageBackInput">
    </form>

    <!-- Cards Container with Zoom -->
    <div class="cards-wrapper" id="cardsWrapper">
        <!-- FRONT CARD -->
        <div class="card-container">
            <div class="card-wrapper" id="cardWrapperFront">
                <div class="card">
                    <!-- Background Image as <img> with Base64 data URI for universal rendering -->
                    <img src="{!! $bgBase64 ?? '' !!}" class="card-bg" alt="Background">

                    <!-- FRONT SIDE - Vertical Portrait -->
                    <div class="card-front">
                        <!-- QR Code - Centered at 18mm -->
                        <div class="qr-frame">
                            <img src="{!! $qrCodeSvg ?? '' !!}" alt="{{ __('member_code') }}" />
                        </div>

                        <!-- Member Name - Centered in Blue Band -->
                        <div class="member-name">{{ strtoupper($displayName ?? $user->name) }}</div>

                        <!-- SACCO of the member -->
                        @if($user->sacco)
                            @php
                                $saccoName = Str::limit($user->sacco->name, 66);
                                $saccoSize = max(1.4, min(2.3, round(60 / max(1, mb_strlen($saccoName)), 2)));
                            @endphp
                            <div class="member-sacco" style="font-size: {{ $saccoSize }}mm;">{{ $saccoName }}</div>
                        @endif

                        <!-- Member Code Value Only - Centered in Yellow/White Slot -->
                        <div class="member-code-value">CODE : {{ $user->membership_number }}</div>

                        <!-- Expiry Value Only - Centered in Yellow/White Slot (Black) -->
                        <div class="member-expiry-value">{{ $expiryDate }}</div>

                        <div class="side-indicator">{{ __('front') }}</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BACK CARD (Verso) -->
        <div class="card-container">
            <div class="card-wrapper" id="cardWrapperBack">
                <div class="card">
                    <!-- Verso Background Image as <img> with Base64 data URI -->
                    <img src="{!! $bgVersoBase64 ?? '' !!}" class="card-bg" alt="Background Verso">
                    <div class="side-indicator">{{ __('back') }}</div>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Toggle front/back view for preview (press 'B' key) - legacy, kept for compatibility
        document.addEventListener('keydown', function(e) {
            if (e.key === 'b' || e.key === 'B') {
                const front = document.querySelector('.card-front');
                const back = document.querySelector('.card-back');
                if (front && back) {
                    if (front.classList.contains('hidden')) {
                        front.classList.remove('hidden');
                        back.classList.add('hidden');
                    } else {
                        front.classList.add('hidden');
                        back.classList.remove('hidden');
                    }
                }
            }
        });

        // Zoom functionality - applies to both card wrappers
        (function() {
            const slider = document.getElementById('zoomSlider');
            const valueDisplay = document.getElementById('zoomValue');
            const cardWrapperFront = document.getElementById('cardWrapperFront');
            const cardWrapperBack = document.getElementById('cardWrapperBack');
            const zoomInBtn = document.getElementById('zoomIn');
            const zoomOutBtn = document.getElementById('zoomOut');
            const zoomResetBtn = document.getElementById('zoomReset');

            function updateZoom(scale) {
                if (cardWrapperFront) cardWrapperFront.style.transform = 'scale(' + scale + ')';
                if (cardWrapperBack) cardWrapperBack.style.transform = 'scale(' + scale + ')';
                valueDisplay.textContent = Math.round(scale * 100) + '%';
                slider.value = scale;
            }

            slider.addEventListener('input', function() {
                updateZoom(parseFloat(this.value));
            });

            zoomInBtn.addEventListener('click', function() {
                const current = parseFloat(slider.value);
                const next = Math.min(3, current + 0.1);
                updateZoom(next);
            });

            zoomOutBtn.addEventListener('click', function() {
                const current = parseFloat(slider.value);
                const next = Math.max(0.5, current - 0.1);
                updateZoom(next);
            });

            zoomResetBtn.addEventListener('click', function() {
                updateZoom(1);
            });

            // Keyboard shortcuts for zoom
            document.addEventListener('keydown', function(e) {
                // Ctrl/Cmd + Plus/Minus for zoom
                if ((e.ctrlKey || e.metaKey) && (e.key === '+' || e.key === '=')) {
                    e.preventDefault();
                    const current = parseFloat(slider.value);
                    const next = Math.min(3, current + 0.1);
                    updateZoom(next);
                } else if ((e.ctrlKey || e.metaKey) && e.key === '-') {
                    e.preventDefault();
                    const current = parseFloat(slider.value);
                    const next = Math.max(0.5, current - 0.1);
                    updateZoom(next);
                } else if ((e.ctrlKey || e.metaKey) && e.key === '0') {
                    e.preventDefault();
                    updateZoom(1);
                }
            });
        })();

        // Downloads: each side is captured on its own, so none is lost or stretched
        (function() {
            async function captureSide(id) {
                const side = document.getElementById(id);
                return html2canvas(side, {
                    scale: 5,
                    useCORS: true,
                    logging: false,
                    backgroundColor: null,
                    width: side.offsetWidth,
                    height: side.offsetHeight,
                    // The zoom of the preview must not change the file
                    onclone: function(copy) { copy.getElementById(id).style.transform = 'none'; }
                });
            }

            function onDownload(buttonId, busyLabel, label, action) {
                const button = document.getElementById(buttonId);
                button.addEventListener('click', async function() {
                    button.disabled = true;
                    button.textContent = busyLabel + '...';
                    try {
                        await action(await captureSide('cardWrapperFront'), await captureSide('cardWrapperBack'));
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