<?php

namespace App\Services\WhatsApp;

use Illuminate\Support\Str;

/**
 * Reads a sentence as people write it on WhatsApp: "Kavira a payé 9 500 fc" gives the amount, what
 * is asked and the words that are left, which are a name. Nothing leaves the server for this.
 */
class Sentence
{
    /** Words for each thing, without accents. A long word is also read with one wrong letter. */
    private const MEANINGS = [
        'cancel' => 'annuler annule annulation corriger corrige correction erreur supprimer supprime efface effacer',
        'negative' => 'pas jamais aucun aucune',
        'reject' => 'rejeter rejette rejet refuser refuse refus',
        'return' => 'renvoyer renvoie renvoi retourner',
        'approve' => 'approuver approuve accorder accorde accepter accepte approbation',
        'verify' => 'verifier verifie valider valide verification validation',
        'disburse' => 'decaisser decaisse decaissement debourser debourse deboursement',
        'entrust' => 'confier confie assigner assigne',
        'withdraw' => 'retrait retraits retirer retire',
        'deposit' => 'epargne epargner epargnes depot depots deposer depose akiba',
        'card' => 'carte cartes',
        'booklet' => 'carnet carnets livret',
        'repay' => 'rembourse rembourser remboursement remboursements paye payer paie paiement paiements verse verser versement versements recu encaisser encaisse malipo',
        'late' => 'retard retards retardataire retardataires impaye impayes',
        'collect' => 'collecter collecte collectes recouvrement recouvrer tournee',
        'cash' => 'caisse',
        'requests' => 'demande demandes dossier dossiers attente',
        'report' => 'rapport bilan',
        'question' => 'combien doit dois quand reste restant',
        'credit' => 'credit credits pret prets dette mkopo deni nyongo',
        'next' => 'echeance echeances prochain prochaine lini',
        'history' => 'historique operation operations',
        'want' => 'veux voudrais veut demander besoin nataka',
        'office' => 'probleme plainte reclamation parler',
    ];

    /** Said around the name of a person. */
    private const FILLING = 'le la les de du des un une au aux pour par et ou en dans sur avec son sa ses mon ma mes ce cet cette ces il elle je tu vous nous on est ete ai as va qui que quoi quel quelle quels '
        . 'aujourd hui maintenant svp stp plait moi fait faire mettre mets ajouter ajoute enregistrer enregistre noter note nouveau nouvelle vient venir somme montant argent fc cdf francs franc congolais client cliente '
        . 'membre membres madame monsieur mama maman papa mme mr solde situation compte chercher cherche trouver trouve voir montre montrer donne donner info infos a etait jour jours bonjour bonsoir salut encore deja tout tous toute toutes tres bien alors donc comment pourquoi peux peut pouvez puis chez sera connaitre savoir ca cela ici aussi nom numero code telephone '
        . 'cinq six sept huit neuf dix cent cents mille vingt trente quarante cinquante soixante deux trois quatre onze douze treize quatorze quinze seize';

    private const MONTHS = 'janvier|fevrier|mars|avril|mai|juin|juillet|aout|septembre|octobre|novembre|decembre';

    public ?string $loan = null;   // LN-2026-00002, or only its end: -00002

    public ?string $code = null;   // member number

    public ?string $phone = null;

    public ?float $amount = null;

    public ?int $days = null;

    public bool $severalAmounts = false;

    public bool $foreign = false;  // dollars, euros

    public bool $otherDay = false; // yesterday, a date

    /** @var string[] */
    public array $meanings = [];

    /** @var string[] what may be a name */
    public array $names = [];

    public function __construct(string $text)
    {
        $left = preg_replace('/(\d) ?(?:fc|cdf|francs?(?: congolais)?|f)\b/', '$1 ', self::plain($text));
        $take = function (string $pattern) use (&$left): ?array {
            if (! preg_match($pattern, $left, $found)) {
                return null;
            }
            $left = preg_replace($pattern, ' ', $left, 1);

            return $found;
        };

        if ($found = $take('/\bln[\s-]*(20\d{2})[\s-]+(\d{1,5})\b/')) {
            $this->loan = sprintf('LN-%s-%05d', $found[1], $found[2]);
        } elseif ($found = $take('/\bln[\s-]*(\d{1,5})\b/')) {
            $this->loan = sprintf('-%05d', $found[1]);
        }
        if ($found = $take('/\b[a-z]{2,6}-(?=[a-z0-9-]*\d)[a-z0-9]+(?:-[a-z0-9]+)*\b/')) {
            $this->code = $found[0];
        }
        if ($found = $take('/(?<!\d)(?:\+?243|0)(?:[\s.-]?\d){9}(?!\d)/')) {
            $this->phone = preg_replace('/[^\d+]/', '', $found[0]);
        }
        while ($found = $take('~\b(\d{1,2})[/-](\d{1,2})(?:[/-]\d{2,4})?\b|\b(\d{1,2})(?:er)? (' . self::MONTHS . ')(?: \d{4})?\b~')) {
            $month = ($found[4] ?? '') !== '' ? array_search($found[4], explode('|', self::MONTHS)) + 1 : (int) $found[2];
            $this->otherDay = $this->otherDay || [(int) ($found[1] ?: $found[3]), $month] !== [now()->day, now()->month];
        }
        if ($take('/\b(?:avant[ -]?hier|hier|demain|lundi|mardi|mercredi|jeudi|vendredi|samedi|dimanche|semaine derniere|mois dernier)\b/')) {
            $this->otherDay = true;
        }
        if ($take('/[$€]|\b(?:usd|dollars?|euros?)\b/u')) {
            $this->foreign = true;
        }
        if ($found = $take("/(?<!\\d)(?<!\\d[ .,])(\\d{1,3}) ?(jours?|semaines?|mois|j(?!'))\\b/")) {
            $this->days = $found[1] * ['j' => 1, 's' => 7, 'm' => 30][$found[2][0]];
        }

        $amounts = [];
        while ($found = $take('/(?<![\d.,])(\d{1,3}(?:([ .,])\d{3})(?:\2\d{3})*(?!\d)|\d{1,9}(?:[.,]\d{1,2})?(?!\d)) ?(k|mille|millions?)?\b/')) {
            $number = ($found[2] ?? '') !== '' ? (float) preg_replace('/\D/', '', $found[1]) : (float) str_replace(',', '.', $found[1]);
            $amounts[] = $number * match (($found[3] ?? '')[0] ?? '') {
                'k' => 1000, 'm' => $found[3] === 'mille' ? 1000 : 1000000, default => 1,
            };
        }
        $this->severalAmounts = count($amounts) > 1;
        $this->amount = count($amounts) === 1 && $amounts[0] > 0 ? round($amounts[0], 2) : null;

        $filling = array_flip(explode(' ', self::FILLING));
        foreach (preg_split('/[^a-z]+/', $left, -1, PREG_SPLIT_NO_EMPTY) as $word) {
            if ($meaning = self::meaning($word)) {
                $this->meanings[] = $meaning;
            } elseif (strlen($word) > 1 && ! isset($filling[$word])) {
                $this->names[] = $word;
            }
        }
    }

    public static function plain(string $text): string
    {
        $text = str_replace('€', ' euro ', $text); // Str::ascii would write EUR next to the number

        return trim(preg_replace('/\s+/', ' ', Str::lower(Str::ascii(preg_replace('/[\x{00A0}\x{202F}]/u', ' ', $text)))));
    }

    public function says(string ...$meanings): bool
    {
        return array_intersect($meanings, $this->meanings) !== [];
    }

    private static function meaning(string $word): ?string
    {
        static $known = null;
        if ($known === null) {
            foreach (self::MEANINGS as $meaning => $words) {
                $known = ($known ?? []) + array_fill_keys(explode(' ', $words), $meaning);
            }
        }
        if (isset($known[$word])) {
            return $known[$word];
        }
        if (strlen($word) >= 7) {
            foreach ($known as $other => $meaning) {
                if (strlen($other) >= 7 && levenshtein($word, $other) === 1) {
                    return $meaning;
                }
            }
        }

        return null;
    }

    /** How well the words of a sentence name this person: 2 exactly, 1 nearly, 0 not at all. */
    public static function naming(array $words, string $name): int
    {
        $parts = preg_split('/[^a-z0-9]+/', self::plain($name), -1, PREG_SPLIT_NO_EMPTY);
        $level = 2;
        foreach ($words as $word) {
            $best = 0;
            foreach ($parts as $part) {
                if ($part === $word || (strlen($word) >= 3 && str_starts_with($part, $word))) {
                    $best = 2;
                    break;
                }
                if (strlen($word) >= 4 && levenshtein($word, $part) <= (strlen($word) >= 7 ? 2 : 1)) {
                    $best = 1;
                }
            }
            $level = min($level, $best);
        }

        return $words ? $level : 0;
    }
}
