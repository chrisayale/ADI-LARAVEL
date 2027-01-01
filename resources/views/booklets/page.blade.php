@php
    $money = fn ($amount) => str_replace(' ', "\u{a0}", format_amount($amount));
    $cdf = fn ($amount) => $money($amount) . "\u{a0}CDF";
    $day = fn ($date) => $date?->format('d/m/Y');
    $titles = ['identity' => 'Le membre et son crédit', 'contract' => 'Contrat de crédit', 'schedule' => 'Tableau de remboursement', 'score' => 'Cotation du membre', 'decision' => 'Décision finale', 'notes' => 'Notes'];
    $penalty = $loan->apply_late_penalty && $loan->late_penalty_amount > 0 ? (float) $loan->late_penalty_amount : 0;
    $first = $rows->first()['date'] ?? null;
    $last = $rows->last()['date'] ?? null;
@endphp
@if (isset($titles[$kind]))
    <div class="bar"></div><div class="bar-line"></div>
    <div class="bar-title x">{{ $titles[$kind] }}</div><div class="bar-code">{{ $loan->application_number }}</div>
    <div class="foot"><b>{{ $number }} / {{ $count }}</b>{{ $sacco->name }} · {{ $member->name }}</div>
@endif

@if ($kind === 'cover')
    @php
        $name = \App\Support\CardText::fit($sacco->name, 88, 17, 9, 2);
        $holder = \App\Support\CardText::fit($member->name, 124, 15, 7.4, 2);
        $art = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 148 210" width="148" height="210">'
            . '<rect x="0" y="0" width="148" height="210" fill="#063d26"/>'
            . '<path d="M0 0 L148 0 L148 42 C110 62 60 20 0 52 Z" fill="#0a5a35"/>'
            . '<path d="M0 118 C45 98 95 142 148 116 L148 210 L0 210 Z" fill="#d9a63c"/>'
            . '<path d="M0 121 C45 101 95 145 148 119 L148 210 L0 210 Z" fill="#fdf9ee"/>'
            . '</svg>';
    @endphp
    <img class="abs" style="top: 0; left: 0; width: 148.6mm; height: 210mm" src="data:image/svg+xml;base64,{{ base64_encode($art) }}" alt="">
    <div class="abs" style="top: 11mm; left: 12mm; width: 20mm; height: 20mm; border: .7mm solid #f0cf7c; border-radius: 10mm; background: #042c1b; text-align: center">
        <div class="x" style="padding-top: 5.6mm; font-size: 17pt; line-height: 1; color: #f7dc8f">{{ \App\Support\CardText::initials($sacco->name) }}</div></div>
    <div class="abs x" style="top: 12mm; left: 37mm; width: 100mm; font-size: {{ $name['size'] * .96 }}mm; line-height: 1.05; color: #fff">{!! implode('<br>', array_map('e', $name['lines'])) !!}</div>
    <div class="abs" style="top: {{ 13 + count($name['lines']) * $name['size'] * 1.05 }}mm; left: 37mm; font-size: 8pt; font-weight: bold; color: #f4d27f">{{ __("mc_fc", [], "fr") }}</div>

    <div class="abs x" style="top: 48mm; left: 12mm; width: 126mm; font-size: 27pt; line-height: 1.04; color: #fff">Carnet de<br>remboursement</div>
    <div class="abs" style="top: 78mm; left: 12mm; width: 22mm; height: 1.1mm; background: #d9a63c"></div>
    <div class="abs" style="top: 82mm; left: 12mm; font-size: 7.6pt; color: #cfe0d5">Ce carnet appartient à</div>
    <div class="abs x" style="top: 86.5mm; left: 12mm; width: 124mm; font-size: {{ $holder['size'] * .96 }}mm; line-height: 1.08; color: #f7dc8f">{!! implode('<br>', array_map('e', $holder['lines'])) !!}</div>

    @foreach ([[21, $loanCode, 'Code du crédit', $loan->application_number], [83, $memberCode, 'Code du membre', $member->membership_number]] as [$x, $code, $label, $text])
        <div class="abs" style="top: 136mm; left: {{ $x }}mm; width: 44mm; text-align: center">
            <div style="width: 36mm; height: 36mm; margin: 0 2.4mm; padding: 1.6mm; border: .6mm solid #d9a63c; border-radius: 2.4mm; background: #fff"><img src="{{ $code }}" style="width: 36mm; height: 36mm" alt=""></div>
            <div style="margin-top: 2mm; font-size: 7.4pt; color: #5d7365">{{ $label }}</div><div style="font-size: 9pt; font-weight: bold; color: #063d26">{{ $text }}</div>
        </div>
    @endforeach
    <img class="abs" style="top: 197.6mm; left: 51mm; width: 5.4mm" src="{{ $logo }}" alt=""><div class="abs" style="top: 198.2mm; left: 58mm; width: 60mm; font-size: 7.2pt; color: #47604f">Propulsé par ADI-digital</div>

@elseif ($kind === 'identity')
    <div class="in">
        <table style="width: 128mm; margin-bottom: 3mm"><tr>
            <td style="width: 27mm">@if ($photo)<img src="{{ $photo }}" style="width: 23mm; height: 23mm; border: .6mm solid #d9a63c; border-radius: 2mm" alt="">@else<div class="x" style="width: 23mm; height: 16mm; padding-top: 7mm; border: .6mm solid #d9a63c; border-radius: 2mm; background: #f1f7ec; text-align: center; font-size: 20pt; line-height: 1; color: #063d26">{{ \App\Support\CardText::initials($member->name) }}</div>@endif</td>
            <td><div class="x" style="font-size: 13pt; line-height: 1.15; color: #063d26">{{ $member->name }}</div><div class="soft">Membre {{ $member->membership_number }}</div></td>
        </tr></table>
        <table class="facts" style="margin-bottom: 5mm">
            @foreach (array_filter(['Téléphone' => $member->phone_number, 'Date de naissance' => $day($member->birth_date), 'Activité commerciale' => $member->activity, 'Adresse' => \Illuminate\Support\Str::limit((string) $member->address, 75), 'Zone' => $member->zone?->name,
                'Pièce d\'identité' => $member->national_id ?: $member->id_document_number, 'Garant' => \Illuminate\Support\Str::limit($loan->guarantors->map(fn ($one) => trim($one->name . ' ' . $one->phone))->implode(', '), 95)]) as $label => $value)
                <tr><td class="k">{{ $label }}</td><td class="v">{{ $value }}</td></tr>
            @endforeach
        </table>
        <h2>Son crédit</h2>
        <table class="big" style="width: 128mm; margin-bottom: 3mm"><tr>
            <td><span>Montant reçu</span><b>{{ $cdf($lent) }}</b></td><td class="gold"><span>À verser {{ $period[2] }}</span><b>{{ $cdf($installment) }}</b></td><td><span>Nombre de versements</span><b>{{ $rows->count() }}</b></td>
        </tr></table>
        <table class="facts">
            @foreach (array_filter(['Intérêts' => $cdf($interest), 'Arrondi, réglé à la fin du crédit' => $rounding > 0 ? $cdf($rounding) : null, 'Total à verser' => $cdf($total), 'Premier versement' => $day($first), 'Dernier versement' => $day($last),
                'Amende de retard' => $penalty ? $cdf($penalty) . ' par ' . $period[0] . ' de retard' : 'Aucune']) as $label => $value)
                <tr><td class="k">{{ $label }}</td><td class="v">{{ $value }}</td></tr>
            @endforeach
        </table>
        @if ($estimated)<div class="note" style="margin-top: 3.5mm">Les dates de ce carnet sont valables si l'argent est remis le {{ $day($estimated) }}. Sinon, imprimez-le de nouveau après la remise.</div>@endif
    </div>

@elseif ($kind === 'contract')
    <div class="in">
        <p class="soft" style="font-size: 7.9pt">Entre <b style="color: #15301f">{{ $sacco->name }}</b>, ci-après « la FC », et <b style="color: #15301f">{{ $member->name }}</b>, membre {{ $member->membership_number }}, ci-après « le membre ».</p>
        @php
            $articles = [
                'Le crédit' => "La FC prête au membre {$cdf($lent)}. Le membre accepte de verser en tout {$cdf($total)}, intérêts compris" . ($rounding > 0 ? " ; l'arrondi de {$cdf($rounding)} est réglé avec le membre à la fin du crédit" : '') . '.',
                'Les versements' => "Le membre fait {$rows->count()} versements, un par {$period[0]}, du {$day($first)} au {$day($last)}, selon le tableau de ce carnet. Il peut payer en avance.",
                'Le carnet' => 'Le membre garde ce carnet et le présente à chaque versement. Le collecteur écrit la date et le montant reçu, puis les deux signent. Une ligne sans les deux signatures n\'est pas complète.',
                'La preuve' => 'Chaque versement est aussi enregistré dans le système, qui donne un reçu. En cas de différence, le carnet, les reçus et le système sont comparés en présence du membre.',
                'Le retard' => $penalty ? "Un versement en retard donne une amende de {$cdf($penalty)} par {$period[0]} de retard" . ($loan->repayment_frequency === 'daily' ? ', pendant ' . \App\Services\LoanPenaltyService::MAX_DAYS . ' jours au plus pour tout le crédit.' : '.') . ' Le membre prévient la FC dès qu\'il a une difficulté.' : 'Ce crédit n\'a pas d\'amende de retard. Le membre prévient la FC dès qu\'il a une difficulté.',
                'La garantie' => ($loan->guarantors->isNotEmpty() ? 'Le crédit est garanti par ' . $loan->guarantors->pluck('name')->implode(', ') . '. Si le membre ne paie pas, la FC contacte le garant.' : 'Aucun garant n\'est enregistré pour ce crédit.') . ($loan->has_collateral && $loan->collateral_description ? ' Bien donné en garantie : ' . \Illuminate\Support\Str::limit($loan->collateral_description, 90) . '.' : ''),
                'La fin du crédit' => 'Le crédit est terminé quand tout est payé, amendes comprises. La FC remplit alors la cotation et la décision finale de ce carnet.',
            ];
        @endphp
        @foreach ($articles as $title => $text)<p class="art"><b>{{ $loop->iteration }}. {{ $title }}.</b> {{ $text }}</p>@endforeach
        <p style="margin: 3.4mm 0 2.4mm; font-size: 7.9pt">Fait en deux exemplaires à ______________________ , le ____ / ____ / ________</p>
        <table class="sign"><tr>
            <td><b>Le membre</b>{{ $member->name }}<br><span class="soft">Écrire « lu et approuvé », puis signer</span></td>
            <td><b>Pour la FC</b>Nom : ______________________<br><span class="soft">Signature et cachet</span></td>
        </tr></table>
    </div>

@elseif ($kind === 'schedule')
    <div class="in" style="top: 19.5mm">
        <table class="plan">
            <tr><th style="width: 7mm">N°</th><th style="width: 18mm">Date prévue</th><th style="width: 13.5mm">À payer (CDF)</th><th style="width: 15mm">Reste après (CDF)</th><th class="hand" style="width: 17mm">Payé le</th><th class="hand" style="width: 14mm">Montant<br>reçu</th><th class="hand" style="width: 18mm">Signature collecteur</th><th class="hand" style="width: 18mm">Signature membre</th></tr>
            @foreach ($page['rows'] as $row)
                <tr @if ($loop->even) class="even" @endif><td class="n">{{ $row['number'] }}</td><td>{{ $day($row['date']) }}</td><td class="num due">{{ $money($row['amount']) }}</td><td class="num">{{ $money($row['left']) }}</td><td>{{ $day($row['paid_on']) }}</td><td class="num">{{ $row['paid'] > 0 ? $money($row['paid']) : '' }}</td><td></td><td></td></tr>
            @endforeach
            @if ($extra)
                <tr><td class="extra" colspan="8">Amendes et versements non prévus (écrire le motif)</td></tr>
                @for ($i = 0; $i < $extra; $i++)<tr><td></td><td colspan="3"></td><td></td><td></td><td></td><td></td></tr>@endfor
            @endif
        </table>
    </div>

@elseif ($kind === 'score')
    @php
        $lines = [
            'punctual' => ['Versements payés à la date prévue', '95 % et plus : 40 · 80 % : 30 · 60 % : 20 · 40 % : 10', $score ? $score['on_time'] . ' sur ' . $score['due'] : ''],
            'delay' => ['Plus long retard', 'Aucun : 20 · 1 à 3 j : 15 · 4 à 7 j : 10 · 8 à 15 j : 5', $score ? ($score['longest'] ? $score['longest'] . ' jours' : 'Aucun') : ''],
            'end' => ['Crédit fini à la date prévue', 'Oui : 20 · jusqu\'à 7 jours après : 10', $score ? ($score['days_after_end'] ? $score['days_after_end'] . ' j après' : 'Oui') : ''],
            'penalty' => ['Amendes de retard', 'Aucune : 10 · toutes payées : 5', $score ? ($score['penalties'] > 0 ? $cdf($score['penalties']) : 'Aucune') : ''],
            'repaid' => ['Crédit payé en totalité', 'Oui : 10 · non : 0', $score ? 'Oui' : ''],
        ];
        $grades = ['A' => ['85 à 100', 'Très fiable'], 'B' => ['70 à 84', 'Fiable'], 'C' => ['50 à 69', 'À surveiller'], 'D' => ['0 à 49', 'Risqué']];
    @endphp
    <div class="in">
        <p class="soft">{{ $score ? 'Calculée par le système à partir des paiements enregistrés.' : 'À remplir à la fin du crédit. Le système fait le même calcul : réimprimez le carnet pour l\'obtenir.' }}</p>
        <table class="marks" style="margin-bottom: 3.5mm">
            <tr><th style="width: 69mm">Ce que montrent les paiements</th><th class="c" style="width: 29mm">Résultat</th><th class="c" style="width: 18mm">Points</th></tr>
            @foreach ($lines as $key => [$label, $scale, $result])<tr><td><b>{{ $label }}</b><small>{{ $scale }}</small></td><td class="c">{{ $result }}</td><td class="got">{{ $score['points'][$key] ?? '' }}<span class="soft" style="font-family: Montserrat; font-size: 7pt"> / {{ \App\Support\LoanScore::POINTS[$key] }}</span></td></tr>@endforeach
            <tr><td colspan="2" style="background: #063d26; color: #fff; text-align: right; font-weight: bold; border-color: #063d26">Cotation totale</td><td class="got" style="background: #fdf6e3">{{ $score['score'] ?? '' }}<span class="soft" style="font-family: Montserrat; font-size: 7pt"> / 100</span></td></tr>
        </table>
        <table class="grades" style="margin-bottom: 3.5mm"><tr>@foreach ($grades as $grade => [$range, $meaning])<td @if (($score['grade'] ?? null) === $grade) class="on" @endif><b>{{ $grade }}</b>{{ $range }}<br>{{ $meaning }}</td>@endforeach</tr></table>
        <h2>Avis du collecteur</h2>
        <table class="marks">
            <tr><th style="width: 80mm">Ce que le système ne voit pas</th><th class="c">Oui</th><th class="c">Moyen</th><th class="c">Non</th></tr>
            @foreach (['Le membre est facile à joindre et à trouver', 'Son activité commerciale marche bien', 'Il prévient quand il a une difficulté', 'Son carnet est bien tenu et signé', 'Son garant est joignable et coopère'] as $question)<tr><td>{{ $question }}</td>@for ($i = 0; $i < 3; $i++)<td class="c"><span class="box"></span></td>@endfor</tr>@endforeach
        </table>
        <p style="margin-top: 3mm; font-size: 7.6pt">Crédits déjà terminés avant celui-ci : <b>{{ $finished }}</b></p>
    </div>

@elseif ($kind === 'decision')
    <div class="in">
        <p class="soft">À remplir ensemble, quand le crédit est terminé et la cotation faite.</p>
        <h2>Peut-on encore lui faire confiance ?</h2>
        <table class="choice" style="width: 128mm; margin-bottom: 2mm">
            @foreach (['Oui, avec un montant plus élevé', 'Oui, avec le même montant', 'Oui, avec un montant plus petit ou un garant de plus', 'Pas maintenant, à revoir le ____ / ____ / ________', 'Non, plus de crédit'] as $choice)<tr><td class="b"><span class="box"></span></td><td>{{ $choice }}</td></tr>@endforeach
        </table>
        <table style="width: 128mm; margin: 2mm 0 4mm"><tr><td style="width: 42mm; padding: 2.6mm; background: #063d26; color: #fff; font-weight: bold">Prochain crédit, au plus</td><td style="padding: 2.6mm; border: .4mm solid #063d26; text-align: right; font-weight: bold">CDF</td></tr></table>
        <h2>Motif et conditions</h2>
        @for ($i = 0; $i < 3; $i++)<div class="line"></div>@endfor
        <h2 style="margin-top: 5mm">Signatures</h2>
        <table class="sign">
            <tr><td style="height: 21mm"><b>Le collecteur</b>Nom :</td><td style="height: 21mm"><b>La trésorerie</b>Nom :</td></tr>
            <tr><td style="height: 21mm"><b>L'administration</b>Nom :</td><td style="height: 21mm"><b>Le membre</b>{{ $member->name }}</td></tr>
        </table>
        <p style="margin-top: 3mm">Date de la décision : ____ / ____ / ________</p>
    </div>

@elseif ($kind === 'notes')
    <div class="in">@for ($i = 0; $i < 21; $i++)<div class="line" style="height: 8.2mm"></div>@endfor</div>

@elseif ($kind === 'back')
    <div class="abs" style="top: 0; left: 0; width: 148.6mm; height: 209.8mm; background: #063d26"></div>
    <div class="abs" style="top: 24mm; left: 16mm; width: 116mm; color: #fff">
        <div class="x" style="font-size: 16pt; line-height: 1.15; color: #f7dc8f; margin-bottom: 6mm">Pour bien rembourser</div>
        @foreach (['Mettez l\'argent du versement de côté chaque jour.', 'Présentez ce carnet à chaque versement.', 'Vérifiez la date et le montant avant de signer.', 'Ne donnez jamais d\'argent sans signature du collecteur.', 'Prévenez votre FC avant d\'être en retard.'] as $tip)
            <table style="margin-bottom: 3.6mm"><tr><td style="width: 11mm"><div class="x" style="width: 7.4mm; height: 5.6mm; padding-top: 1.8mm; border-radius: 3.7mm; background: #d9a63c; color: #2b1f00; text-align: center; font-size: 9pt; line-height: 1">{{ $loop->iteration }}</div></td><td style="font-size: 9.4pt; color: #fff">{{ $tip }}</td></tr></table>
        @endforeach
    </div>
    <div class="abs" style="top: 118mm; left: 16mm; width: 104mm; height: 42mm; padding: 5mm 6mm; border: .4mm solid #d9a63c; border-radius: 3mm; color: #fff">
        <div class="x" style="font-size: 10.5pt; color: #f7dc8f; margin-bottom: 2mm">Carnet trouvé ?</div>
        <div style="font-size: 8.6pt; margin-bottom: 3mm">Merci de prévenir {{ $sacco->name }}.</div>
        {{-- Contacts confirmed for every card --}}
        <div style="font-size: 9pt; font-weight: bold; line-height: 1.6">+243 825 391 607<br>info@adi-digital.cd<br>www.adi-digital.cd<br>Ville de Goma</div>
    </div>
    <img class="abs" style="top: 184mm; left: 69mm; width: 10mm" src="{{ $logo }}" alt=""><div class="abs" style="top: 196mm; left: 0; width: 148mm; text-align: center; font-size: 7.4pt; color: #cfe0d5">Propulsé par ADI-digital</div>
@endif
