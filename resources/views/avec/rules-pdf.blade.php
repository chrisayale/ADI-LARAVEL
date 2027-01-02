{{-- The rules of an AVEC, drawn by DomPDF: no flex, no grid. Written in French, like the other printed documents. --}}
@php
    $money = fn ($amount) => str_replace(' ', "\u{a0}", $cycle->money($amount));
    $percent = fn ($rate) => format_amount($rate) . "\u{a0}%";
    $roles = ['president' => 'Président(e)', 'secretary' => 'Secrétaire', 'treasurer' => 'Trésorier(ère)', 'counter' => 'Compteurs d\'argent', 'key' => 'Détenteurs de clés'];
    $fines = ['absent' => 'Absence sans avertissement', 'late' => 'Retard à la réunion', 'rules' => 'Oubli des règles', 'card' => 'Perte de la carte de membre', 'key' => 'Oubli d\'une clé de la caisse', 'talking' => 'Bavardage pendant la réunion',
        'respect' => 'Manque de respect envers un membre', 'balances' => 'Oubli des soldes de la réunion précédente', 'duty' => 'Manquement d\'un membre du comité'];
    $social = $cycle->social_contribution > 0;
    $fee = $cycle->monthly_fee > 0;
    // The example of a loan, with the real rules: what three shares allow
    $lent = 3 * $cycle->share_price * $cycle->loan_multiple;
    $cost = round($lent * $cycle->monthly_fee / 100 * $cycle->max_loan_months, 2);
@endphp
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<title>Règlement intérieur {{ $cycle->name }}</title>
<style>
    @foreach ([500 => 'normal', 700 => 'bold', 800 => '800'] as $file => $weight)
    @font-face { font-family: '{{ $file === 800 ? 'MontserratX' : 'Montserrat' }}'; font-weight: {{ $weight === '800' ? 'normal' : $weight }}; src: url('{{ str_replace('\\', '/', resource_path("fonts/montserrat-{$file}.ttf")) }}') format('truetype'); }
    @endforeach
    @page { margin: 14mm 17mm 18mm; }
    body { margin: 0; font-family: Montserrat, sans-serif; font-size: 9.6pt; line-height: 1.22; color: #15301f; }
    table { width: 100%; border-collapse: collapse; }
    td, th { text-align: left; vertical-align: top; }
    .foot { position: fixed; bottom: -11mm; left: 0; right: 0; border-top: .2mm solid #d7e0da; padding-top: 1.5mm; font-size: 7.4pt; color: #5d7365; }
    .foot span { position: absolute; right: 0; font-weight: bold; color: #063d26; }
    .foot span:before { content: "Page " counter(page); }
    .head { margin-bottom: 6mm; padding: 5mm 7mm; background: #063d26; border-bottom: 1.2mm solid #d9a63c; color: #fff; }
    .head h1 { margin: 0 0 1mm; font-family: MontserratX, sans-serif; font-weight: normal; font-size: 21pt; line-height: 1.1; }
    .head p { margin: 0; font-size: 10pt; color: #f4d27f; }
    h2 { margin: 4.6mm 0 1.5mm; font-family: MontserratX, sans-serif; font-weight: normal; font-size: 11.5pt; line-height: 1.2; color: #063d26; page-break-after: avoid; }
    p { margin: 0 0 1.6mm; }
    ul { margin: 0 0 1.5mm; padding-left: 5mm; } li { margin-bottom: 1mm; }
    .facts td { padding: 1.25mm 0; border-bottom: .2mm solid #e3eae5; }
    .facts .k { width: 60mm; padding-right: 4mm; color: #4d6456; }
    .facts .v { font-weight: bold; }
    .facts tr, .sign tr { page-break-inside: avoid; }
    .blank { height: 7mm; border-bottom: .35mm dotted #33493c; }
    .facts .blank { border-bottom: .35mm dotted #33493c; }
    .sub { page-break-after: avoid; }
    .text { page-break-inside: avoid; margin-bottom: 2mm; padding: 2.4mm 3mm; background: #f4f8f1; border-left: 1mm solid #0a5a35; }
    .note { padding: 2.4mm 3mm; background: #fdf6e3; border-left: 1mm solid #d9a63c; font-size: 8.8pt; }
    .sign th { padding: 2mm; background: #063d26; color: #fff; font-size: 8.4pt; }
    .sign td { height: 10.5mm; padding: 0 2mm; border: .2mm solid #b9c8be; vertical-align: middle; }
    .last { page-break-before: always; }
</style>
</head>
<body>
<div class="foot"><span></span>Règlement intérieur · {{ $cycle->name }} · cycle {{ $cycle->number }}</div>

<div class="head"><h1>Règlement intérieur</h1><p>AVEC {{ $cycle->name }} · cycle {{ $cycle->number }}</p></div>
<p class="note">À lire à haute voix avant la signature, puis au moins une fois tous les trois mois. Les lignes en pointillé se remplissent à la main, avec l'accord de tous les membres.</p>

<h2>1. L'AVEC</h2>
<table class="facts">
    <tr><td class="k">Nom</td><td class="v">{{ $cycle->name }}</td></tr>
    @if ($sacco && $sacco->name !== $cycle->name)<tr><td class="k">Suivie par</td><td class="v">{{ $sacco->name }}</td></tr>@endif
    <tr><td class="k">Durée du cycle</td><td class="v">Du {{ $cycle->starts_on->format('d/m/Y') }} au {{ $cycle->ends_on->format('d/m/Y') }}</td></tr>
    <tr><td class="k">Réunions</td><td class="v">{{ $cycle->meeting_days === 7 ? 'Chaque semaine' : 'Toutes les deux semaines' }}</td></tr>
    <tr><td class="k">Nombre de membres</td><td class="v">{{ $members->count() }}</td></tr>
    <tr><td class="k">Jour, heure et lieu des réunions</td><td class="blank"></td></tr>
</table>
<p style="margin-top: 2mm">L'AVEC offre à ses membres {{ $social ? 'l\'épargne, le crédit et l\'aide sociale' : 'l\'épargne et le crédit' }}. Elle appartient à ses membres, qui la gèrent eux-mêmes.</p>

<h2>2. Qui peut être membre</h2>
<table class="facts">
    @foreach (['Âge minimum', 'Femmes, hommes ou les deux', 'Lieu de résidence', 'Autres conditions'] as $label)<tr><td class="k">{{ $label }}</td><td class="blank"></td></tr>@endforeach
</table>

<h2>3. Le comité de gestion</h2>
<table class="facts">
    @foreach ($committee as $role => $names)
        <tr><td class="k">{{ $roles[$role] }}</td>@if ($names->filter()->isEmpty())<td class="blank"></td>@else<td class="v">{{ $names->filter()->implode(', ') }}@if ($names->contains(null)) (à compléter : ................................................)@endif</td>@endif</tr>
    @endforeach
</table>
<ul style="margin-top: 2mm">
    <li>Le comité est élu pour un cycle, au plus un an. Une élection a lieu à chaque nouveau cycle.</li>
    <li>Le vote est secret. Il faut au moins deux candidats par poste, proposés par un autre membre.</li>
    <li>Un membre du comité quitte son poste si la majorité des membres le demande par un vote. Il est remplacé par une élection.</li>
    <li>Les détenteurs de clés ne font pas partie du comité et ne sont pas de la même famille.</li>
</ul>
<table class="facts"><tr><td class="k">Membres présents au minimum pour une élection</td><td class="blank"></td></tr></table>

<h2>4. Les réunions et la caisse</h2>
<ul>
    <li>L'argent est reçu et remis seulement pendant les réunions, devant tous les membres.</li>
    <li>La caisse est fermée par trois cadenas. Les livrets et l'argent y restent entre les réunions.</li>
    <li>À la fin de chaque réunion, l'argent est compté et annoncé à haute voix. Chacun retient les montants.</li>
</ul>

<h2>5. L'épargne</h2>
<ul>
    <li>Une part coûte <b>{{ $money($cycle->share_price) }}</b>. Ce prix ne change pas pendant le cycle.</li>
    <li>À chaque réunion, un membre achète {!! $cycle->max_shares > 1 ? "de <b>1 à {$cycle->max_shares} parts</b>" : '<b>1 part</b>' !!}.@if ($cycle->previous_cycle_id) À la première réunion du cycle, il peut en acheter plus pour aider le groupe à démarrer.@endif</li>
    <li>Un membre qui n'a pas de crédit en cours peut rendre des parts. Il reçoit leur prix d'achat.</li>
</ul>

<h2>6. Le crédit</h2>
<ul>
    <li>Les crédits commencent à la réunion n° {{ $cycle->first_loan_meeting }}.</li>
    <li>Un membre peut emprunter au plus <b>{{ $cycle->loan_multiple > 1 ? "{$cycle->loan_multiple} fois son épargne" : 'le montant de son épargne' }}</b>, pour <b>{{ $cycle->max_loan_months }} mois au maximum</b>.</li>
    <li>Il rembourse son crédit avant d'en prendre un autre, et toujours avant la fin du cycle.</li>
    @if ($fee)
        <li>Les frais de service sont de <b>{{ $percent($cycle->monthly_fee) }} par mois</b>. Ils sont ajoutés une seule fois, pour toute la durée du crédit.</li>
        <li>Exemple : pour {{ $money($lent) }} sur {{ $cycle->max_loan_months }} mois, les frais sont de {{ $money($cost) }} et le membre rembourse {{ $money($lent + $cost) }}.</li>
        <li>Si le crédit est remboursé en avance, les frais de chaque mois complet restant sont rendus.</li>
    @else
        <li>Il n'y a pas de frais de service : le membre rembourse seulement ce qu'il a emprunté.</li>
    @endif
    <li>@if ($cycle->late_fee > 0)En cas de retard, l'amende est de <b>{{ $percent($cycle->late_fee) }} du solde restant</b> pour chaque mois de retard, même commencé.@else{{ 'Il n\'y a pas d\'amende pour un crédit en retard.' }}@endif</li>
</ul>
<p class="sub"><b>Priorités pour les crédits et crédit d'un membre décédé</b></p>
@if (filled($rules['loans'] ?? null))<div class="text">{!! nl2br(e($rules['loans'])) !!}</div>@else<div class="blank"></div><div class="blank"></div><div class="blank"></div>@endif

<h2>7. Le fonds social</h2>
@if ($social)
    <ul>
        <li>Chaque membre verse <b>{{ $money($cycle->social_contribution) }}</b> à chaque réunion.</li>
        <li>Cet argent sert à aider, jamais à prêter. Il est gardé à part et n'est pas partagé à la fin du cycle.</li>
        <li>Une aide est donnée si la majorité des membres est d'accord.</li>
    </ul>
    <p class="sub"><b>Aides prévues</b></p>
    @if (filled($rules['social'] ?? null))<div class="text">{!! nl2br(e($rules['social'])) !!}</div>
    @else<table class="facts">@foreach (['Décès d\'un membre', 'Décès d\'un proche (conjoint, enfant, parent)', 'Soins médicaux, au maximum', 'Autre'] as $label)<tr><td class="k">{{ $label }}</td><td class="blank"></td></tr>@endforeach</table>@endif
@else
    <p>Ce groupe n'a pas de fonds social pour ce cycle.</p>
@endif

<h2>8. Les amendes</h2>
@if ($rules['fines'] ?? [])
    <table class="facts">@foreach ($fines as $key => $label)@if ($rules['fines'][$key] ?? null)<tr><td class="k" style="width: 110mm">{{ $label }}</td><td class="v">{{ $money($rules['fines'][$key]) }}</td></tr>@endif @endforeach</table>
    <p style="margin-top: 2mm">Les amendes entrent dans le fonds de crédit.</p>
@else
    <p>Aucune amende de réunion n'est prévue pour ce cycle.</p>
@endif

<h2>9. Départ et exclusion</h2>
<p>Un membre qui part avant la fin du cycle reçoit le prix de ses parts, moins son crédit{{ $social ? ', ses contributions sociales en retard' : '' }} et ses amendes.</p>
<p class="sub"><b>Raisons d'exclure un membre</b></p>
<div class="blank"></div><div class="blank"></div>

<h2>10. Le partage de fin de cycle</h2>
<ul>
    <li>Tous les crédits sont remboursés. Une dette qui reste est retenue sur les parts du membre.</li>
    <li>Le fonds de crédit est divisé par le nombre total de parts. Chacun reçoit selon ses parts.</li>
    <li>Les montants sont arrondis vers le bas. Le petit reste va au fonds social ou au cycle suivant.</li>
</ul>

@if (filled($rules['other'] ?? null))
    <h2>11. Autres règles</h2>
    <div class="text">{!! nl2br(e($rules['other'])) !!}</div>
@endif

<h2>{{ filled($rules['other'] ?? null) ? 12 : 11 }}. Changer ce règlement</h2>
<p>Tout membre peut proposer un changement. Il faut l'accord d'au moins deux tiers des membres. Le prix de la part, les limites et les frais ne changent pas avant le cycle suivant.</p>

<div class="last">
    <h2 style="margin-top: 0">Signatures</h2>
    <p>Nous avons écouté la lecture de ce règlement et nous l'acceptons.</p>
    <table style="margin: 2mm 0 4mm"><tr><td style="width: 18mm">Fait à</td><td class="blank"></td><td style="width: 14mm; text-align: center">le</td><td class="blank" style="width: 50mm"></td></tr></table>
    <table class="sign">
        <thead><tr><th style="width: 8mm">N°</th><th>Nom</th><th style="width: 36mm">Fonction</th><th style="width: 58mm">Signature ou empreinte</th></tr></thead>
        <tbody>@foreach ($members as $member)<tr><td>{{ $member->number }}</td><td><b>{{ $member->user->name }}</b></td><td>{{ ['counter' => 'Compteur d\'argent', 'key' => 'Détenteur de clé'][$member->role] ?? $roles[$member->role] ?? 'Membre' }}</td><td></td></tr>@endforeach</tbody>
    </table>
</div>
</body>
</html>
