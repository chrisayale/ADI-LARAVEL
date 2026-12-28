{{-- First model of the card: the ADI brand in large --}}
@if ($side === 'style')
<style>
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

    /* FC of the member - between the name and the code frame.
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
</style>
@elseif ($side === 'front')
    <img src="{{ asset('card-background.png') }}" class="card-bg" alt="">

    <!-- FRONT SIDE - Vertical Portrait -->
    <div class="card-front">
        <!-- QR Code - Centered at 18mm -->
        <div class="qr-frame">
            <img src="{!! $qrCodeSvg !!}" alt="{{ __('member_code') }}" />
        </div>

        <!-- Member Name - Centered in Blue Band -->
        <div class="member-name">{{ strtoupper(Str::limit($user->name, 15)) }}</div>

        <!-- FC of the member -->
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
@else
    <img src="{{ asset('card-background-verso.png') }}" class="card-bg" alt="">
    <div class="side-indicator">{{ __('back') }}</div>
@endif
