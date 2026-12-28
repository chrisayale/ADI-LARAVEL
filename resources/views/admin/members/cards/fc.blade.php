{{-- Model of the card in the name of the FC: its name in large, ADI in small --}}
@php
    $fcName = $user->sacco?->name ?? config('app.name');
    $title = \App\Support\CardText::fit($fcName, 47, 19.5, 9.4);
    $backTitle = \App\Support\CardText::fit($fcName, 43, 9.5, 5.2, 3);
    $holder = \App\Support\CardText::fit($user->name, 45, 6.6, 3.5, 2);
@endphp
@if ($side === 'style')
<style>
    .fc { position: absolute; inset: 0; font-family: Montserrat, Arial, sans-serif; color: #fff; }
    .fc > * { position: absolute; }
    .fc-art { top: 0; left: 0; width: 100%; height: 100%; }
    .fc-seal { top: 4.8mm; left: 4.5mm; width: 11mm; height: 11mm; border: .45mm solid #f0cf7c; border-radius: 50%; background: #042c1b; }
    .fc-seal span { position: absolute; inset: .55mm; border: .15mm solid #d9a63c; border-radius: 50%; font-size: 3.9mm; font-weight: 800; line-height: 8.9mm; text-align: center; color: #f7dc8f; }
    .fc-kind { top: 7.1mm; left: 17.6mm; font-size: 2.15mm; font-weight: 700; line-height: 3.3mm; color: #fff; }
    .fc-kind b { display: block; font-weight: 600; color: #f7dc8f; }
    .fc-title { top: 18.4mm; left: 4.5mm; width: 47mm; height: 19.5mm; display: flex; flex-direction: column; justify-content: center; font-weight: 800; line-height: 1.04; white-space: nowrap; color: #fff; }
    .fc-holder { top: 47mm; left: 4.5mm; width: 47mm; height: 6.8mm; display: flex; flex-direction: column; justify-content: center; font-weight: 800; line-height: 1.04; white-space: nowrap; color: #063d26; }
    .fc-qr { top: 55mm; left: 4.5mm; width: 23.4mm; height: 23.4mm; overflow: hidden; background: #fff; border: .4mm solid #d9a63c; border-radius: 1.6mm; }
    /* The picture has a wide white margin: part of it is left outside the frame */
    .fc-qr img { position: absolute; top: -1.3mm; left: -1.3mm; width: 25.2mm; height: 25.2mm; }
    .fc-facts { top: 56.2mm; left: 30mm; width: 22mm; margin: 0; color: #063d26; }
    .fc-facts dt { font-size: 1.75mm; font-weight: 500; line-height: 2.6mm; color: #47604f; }
    .fc-facts dd { margin: 0 0 1.9mm; font-size: 2.3mm; font-weight: 700; line-height: 3.1mm; white-space: nowrap; }
    .fc-adi { left: 4.5mm; width: 45mm; height: 3.2mm; display: flex; align-items: center; gap: .8mm; font-size: 1.5mm; font-weight: 500; line-height: 3.2mm; color: #47604f; }
    .fc-adi img { width: 3.2mm; height: 3.2mm; }
    .fc-front .fc-adi { top: 80.1mm; }
    .fc-back-title { top: 7mm; left: 3.5mm; width: 47mm; height: 10mm; display: flex; flex-direction: column; justify-content: center; text-align: center; font-weight: 800; line-height: 1.04; white-space: nowrap; color: #f7dc8f; }
    .fc-rules { top: 20.5mm; left: 5mm; width: 44mm; text-align: center; font-size: 2.1mm; font-weight: 500; line-height: 3.2mm; color: #fff; }
    .fc-rules strong { display: block; margin-bottom: 1.4mm; font-size: 2.6mm; font-weight: 700; color: #f7dc8f; }
    .fc-contact { top: 44.5mm; left: 9mm; width: 42mm; margin: 0; padding: 0; list-style: none; font-size: 2.35mm; font-weight: 600; color: #fff; }
    .fc-contact li { display: flex; align-items: center; height: 4.8mm; line-height: 4.8mm; white-space: nowrap; }
    .fc-contact i { width: 5mm; font-size: 2.5mm; color: #f0cf7c; }
    .fc-goals { top: 66.2mm; left: 15.6mm; width: 23mm; display: flex; gap: 1.1mm; }
    .fc-goals span { width: 6.8mm; height: 6.8mm; border-radius: .7mm; text-align: center; color: #fff; font-size: 2mm; font-weight: 800; line-height: 2.5mm; padding-top: .4mm; }
    .fc-goals i { display: block; font-size: 2.7mm; line-height: 3.2mm; }
    .fc-back .fc-adi { top: 80.2mm; left: 4.5mm; justify-content: center; }
</style>
@elseif ($side === 'front')
<div class="fc fc-front">
    <img class="fc-art" src="{{ asset('cards/fc-front.svg') }}" alt="">
    <div class="fc-seal"><span>{{ \App\Support\CardText::initials($fcName) }}</span></div>
    <div class="fc-kind">{{ __('mc_card') }}<b>{{ __('mc_fc') }}</b></div>
    <div class="fc-title" style="font-size: {{ $title['size'] }}mm">@foreach ($title['lines'] as $line)<span>{{ $line }}</span>@endforeach</div>
    <div class="fc-holder" style="font-size: {{ $holder['size'] }}mm">@foreach ($holder['lines'] as $line)<span>{{ $line }}</span>@endforeach</div>
    <div class="fc-qr"><img src="{!! $qrCodeSvg !!}" alt="{{ __('member_code') }}"></div>
    <dl class="fc-facts">
        <dt>{{ __('mc_number') }}</dt><dd>{{ $user->membership_number }}</dd>
        <dt>{{ __('mc_since') }}</dt><dd>{{ $memberSince }}</dd>
        <dt>{{ __('mc_expires') }}</dt><dd>{{ $expiryDate }}</dd>
    </dl>
    <div class="fc-adi"><img src="{{ asset('logo-small.png') }}" alt=""><span>{{ __('mc_powered') }}</span></div>
</div>
@else
<div class="fc fc-back">
    <img class="fc-art" src="{{ asset('cards/fc-back.svg') }}" alt="">
    <div class="fc-back-title" style="font-size: {{ $backTitle['size'] }}mm">@foreach ($backTitle['lines'] as $line)<span>{{ $line }}</span>@endforeach</div>
    <div class="fc-rules"><strong>{{ __('mc_rules') }}</strong>{{ __('mc_rules_text') }}</div>
    {{-- Contacts confirmed for every card --}}
    <ul class="fc-contact">
        <li><i class="fas fa-phone" aria-hidden="true"></i>+243 825 391 607</li>
        <li><i class="fas fa-envelope" aria-hidden="true"></i>info@adi-digital.cd</li>
        <li><i class="fas fa-globe" aria-hidden="true"></i>www.adi-digital.cd</li>
        <li><i class="fas fa-location-dot" aria-hidden="true"></i>{{ __('mc_city') }}</li>
    </ul>
    <div class="fc-goals" role="img" aria-label="{{ __('mc_goals') }}">
        <span style="background: #e5243b">1<i class="fas fa-people-group"></i></span><span style="background: #b57d14">2<i class="fas fa-bowl-food"></i></span><span style="background: #a21942">8<i class="fas fa-chart-line"></i></span>
    </div>
    <div class="fc-adi"><img src="{{ asset('logo-small.png') }}" alt=""><span>{{ __('mc_powered') }}</span></div>
</div>
@endif
