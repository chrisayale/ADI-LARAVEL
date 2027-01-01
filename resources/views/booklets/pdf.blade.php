{{-- The repayment booklet, drawn by DomPDF: no flex, no grid, sizes in mm. Written in French, like the messages sent to the members. --}}
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Carnet de remboursement {{ $loan->application_number }}</title>
<style>
    @foreach ([500 => 'normal', 700 => 'bold', 800 => '800'] as $file => $weight)
    @font-face { font-family: '{{ $file === 800 ? 'MontserratX' : 'Montserrat' }}'; font-weight: {{ $weight === '800' ? 'normal' : $weight }}; src: url('{{ str_replace('\\', '/', resource_path("fonts/montserrat-{$file}.ttf")) }}') format('truetype'); }
    @endforeach
    @page { margin: 0; }
    * { box-sizing: border-box; }
    body { margin: 0; font-family: Montserrat, sans-serif; font-size: 8.4pt; line-height: 1.35; color: #15301f; }
    .sheet { position: relative; width: {{ $book ? 297 : 148 }}mm; height: 209mm; }
    .sheet + .sheet { page-break-before: always; }
    .page { position: absolute; top: 0; width: 148mm; height: 209mm; }
    .right { left: 148.5mm; }
    .x { font-family: MontserratX, sans-serif; font-weight: normal; }
    .abs { position: absolute; }
    table { border-collapse: collapse; }
    td, th { padding: 0; vertical-align: middle; text-align: left; }

    .bar { position: absolute; top: 0; left: 0; width: 148mm; height: 15mm; background: #063d26; }
    .bar-line { position: absolute; top: 15mm; left: 0; width: 148mm; height: 1mm; background: #d9a63c; }
    .bar-title { position: absolute; top: 4.1mm; left: 10mm; width: 90mm; font-size: 12.5pt; line-height: 6.4mm; color: #fff; }
    .bar-code { position: absolute; top: 5.9mm; right: 10mm; width: 45mm; text-align: right; font-size: 7.6pt; font-weight: bold; color: #f4d27f; }
    .foot { position: absolute; top: 201.5mm; left: 10mm; width: 128mm; border-top: .2mm solid #d7e0da; padding-top: 1.2mm; font-size: 6.4pt; color: #5d7365; }
    .foot b { position: absolute; right: 0; color: #063d26; }
    .in { position: absolute; top: 21mm; left: 10mm; width: 128mm; }
    h2 { margin: 0 0 2mm; font-family: MontserratX, sans-serif; font-weight: normal; font-size: 10pt; line-height: 1.2; color: #063d26; }
    p { margin: 0 0 1.6mm; }
    .soft { color: #5d7365; }

    .facts { width: 100%; }
    .facts td { padding: 1.35mm 0; border-bottom: .2mm solid #e3eae5; }
    .facts td.k { width: 44mm; color: #5d7365; }
    .facts td.v { font-weight: bold; }
    .big td { width: 33.33%; padding: 2.6mm 2mm; text-align: center; background: #f1f7ec; border: .6mm solid #fff; }
    .big span { display: block; font-size: 6.6pt; color: #5d7365; }
    .big b { display: block; margin-top: .6mm; font-family: MontserratX, sans-serif; font-weight: normal; font-size: 11.5pt; line-height: 1.1; color: #063d26; }
    .big .gold { background: #063d26; }
    .big .gold span { color: #cfe0d5; } .big .gold b { color: #f4d27f; }
    .note { padding: 2mm 2.6mm; background: #fdf6e3; border-left: 1mm solid #d9a63c; font-size: 7.4pt; }

    .art { margin: 0 0 1.75mm; font-size: 7.9pt; line-height: 1.34; }
    .art b { color: #063d26; }
    .sign { width: 100%; }
    .sign td { width: 50%; height: 30mm; padding: 2mm 2.4mm; border: .3mm solid #9fb3a6; vertical-align: top; font-size: 7.2pt; }
    .sign b { display: block; font-size: 8.4pt; color: #063d26; }

    .plan { width: 128mm; font-size: 7.3pt; }
    .plan th { height: 9mm; background: #063d26; color: #fff; font-size: 6.3pt; line-height: 1.15; text-align: center; border: .2mm solid #2c5d45; }
    .plan th.hand { background: #d9a63c; color: #2b1f00; border-color: #c08f2b; }
    .plan td { height: 8.35mm; text-align: center; border: .2mm solid #b9c8be; white-space: nowrap; }
    .plan tr.even td { background: #f4f8f1; }
    .plan td.n { font-family: MontserratX, sans-serif; color: #063d26; }
    .plan td.num { text-align: right; padding-right: 1.4mm; }
    .plan td.due { font-weight: bold; }
    .plan td.extra { height: 7.4mm; text-align: left; padding-left: 2mm; background: #fdf6e3; font-weight: bold; color: #5b4300; }

    .marks { width: 128mm; font-size: 7.3pt; }
    .marks th { height: 7mm; padding: 0 1.6mm; background: #063d26; color: #fff; font-size: 6.6pt; }
    .marks td { padding: 1mm 1.6mm; border: .2mm solid #b9c8be; line-height: 1.25; }
    .marks .c { text-align: center; }
    .marks small { display: block; font-size: 6.3pt; color: #5d7365; }
    .marks .got { font-family: MontserratX, sans-serif; font-size: 9pt; color: #063d26; text-align: center; }
    .grades { width: 128mm; }
    .grades td { width: 25%; padding: 1.6mm 1mm; text-align: center; border: .6mm solid #fff; background: #f1f7ec; font-size: 6.5pt; line-height: 1.25; }
    .grades b { display: block; font-family: MontserratX, sans-serif; font-weight: normal; font-size: 15pt; line-height: 1; color: #063d26; }
    .grades .on { background: #063d26; color: #fff; } .grades .on b { color: #f4d27f; }
    .box { display: inline-block; width: 3.6mm; height: 3.6mm; border: .35mm solid #063d26; background: #fff; vertical-align: middle; }
    .choice td { padding: 1.5mm 0; font-size: 8.4pt; } .choice td.b { width: 7mm; }
    .line { border-bottom: .25mm dotted #5d7365; height: 7.4mm; }
</style>
</head>
<body>
@foreach ($sheets as $sides)
<div class="sheet">
    @foreach ($sides as $page)
    <div class="page{{ $loop->index ? ' right' : '' }}">@include('booklets.page', $page + ['page' => $page])</div>
    @endforeach
</div>
@endforeach
</body>
</html>
