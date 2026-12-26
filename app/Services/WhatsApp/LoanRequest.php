<?php

namespace App\Services\WhatsApp;

use App\Models\LoanApplication;
use App\Models\MemberNotification;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * A loan asked on WhatsApp: an amount, a number of days, and the promise to pay every day.
 * The amount to pay is the exact one: rounding it is decided by hand at the office.
 * It stays incomplete until the member comes to the office with the guarantors and documents.
 */
class LoanRequest
{
    // Same limits as the form
    public const MIN = 10000;

    public const MAX = 10000000;

    public const MAX_DAYS = 365;

    public const PENALTY = 2000;

    /** "100 000", "100.000 FC", "100k", "1 million". Null when it is not clear, or not in francs. */
    public static function amount(string $text): ?int
    {
        $text = self::plain($text);
        if (preg_match('/[$€]|usd|dollar|euro/', $text)) {
            return null;
        }
        $text = preg_replace('/ ?(cdf|fc|francs?( congolais)?)$/', '', $text);
        $amount = match (true) {
            (bool) preg_match('/^\d{1,3}(?:([ .,])\d{3})(?:\1\d{3})*$|^\d{1,9}$/', $text) => (int) preg_replace('/\D/', '', $text),
            (bool) preg_match('/^(\d{1,5}) ?(?:k|mille)$/', $text, $found) => $found[1] * 1000,
            (bool) preg_match('/^(\d{1,2}) ?millions?$/', $text, $found) => $found[1] * 1000000,
            default => null,
        };

        return $amount >= self::MIN && $amount <= self::MAX ? $amount : null;
    }

    /** "30", "30 jours", "2 semaines", "3 mois" (of 30 days). */
    public static function days(string $text): ?int
    {
        if (! preg_match('/^(\d{1,3}) ?(j|jours?|semaines?|mois)?$/', self::plain($text), $found)) {
            return null;
        }
        $days = $found[1] * match (substr($found[2] ?? 'j', 0, 1)) {
            's' => 7,
            'm' => 30,
            default => 1,
        };

        return $days >= 1 && $days <= self::MAX_DAYS ? $days : null;
    }

    private static function plain(string $text): string
    {
        return trim(preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', mb_strtolower($text)));
    }

    /** @return array{daily: float, interest: float, total: float} */
    public static function figures(int $amount, int $days): array
    {
        $terms = LoanApplication::patoNdogoTerms($amount, 'daily', $days);

        return [
            'daily' => $terms['theoretical_daily_amount'],
            'interest' => round($amount * LoanApplication::patoNdogoRate('daily', $days), 2),
            'total' => round($amount * (1 + LoanApplication::patoNdogoRate('daily', $days)), 2),
        ];
    }

    /** A request the SACCO is already studying: the member cannot send another one here. */
    public static function studied(User $member): ?LoanApplication
    {
        return LoanApplication::allSaccos()->where('user_id', $member->id)->where('incomplete', false)
            ->whereIn('status', ['pending', 'under_verification', 'verified', 'approved'])->latest('id')->first();
    }

    /** Null when a request is already studied. A new amount replaces the request that is not completed yet. */
    public static function send(User $member, int $amount, int $days): ?LoanApplication
    {
        return DB::transaction(function () use ($member, $amount, $days) {
            User::whereKey($member->id)->lockForUpdate()->first(); // one request at a time
            if (self::studied($member)) {
                return null;
            }

            $data = [
                'adjusted_daily_amount' => null,
                'total_surplus_amount' => 0,
                'surplus_type' => 'none',
            ] + LoanApplication::patoNdogoTerms($amount, 'daily', $days) + [
                'amount_applied' => $amount,
                'amortization_method' => 'pato_ndogo',
                'repayment_frequency' => 'daily',
                'duration_value' => $days,
                'apply_late_penalty' => true,
                'late_penalty_amount' => self::PENALTY,
            ];
            if ($loan = LoanApplication::incompleteFor($member->id)) {
                $loan->update($data);

                return $loan;
            }

            $loan = LoanApplication::create($data + [
                'user_id' => $member->id,
                'sacco_id' => $member->sacco_id,
                'created_by' => $member->id,
                'status' => 'pending',
                'incomplete' => true,
                'has_collateral' => false,
                'collateral_type' => 'N/A',
                'collateral_description' => 'Aucune garantie',
                'collateral_value' => 0,
            ]);
            self::tellTheOffice($member, $loan);

            return $loan;
        });
    }

    private static function tellTheOffice(User $member, LoanApplication $loan): void
    {
        foreach (User::where('sacco_id', $member->sacco_id)->role('admin')->where('status', 'active')->get() as $admin) {
            MemberNotification::create([
                'user_id' => $admin->id,
                'sender_id' => $member->id,
                'sacco_id' => $member->sacco_id,
                'title' => __('wa_request_title', [], Notifier::LOCALE),
                'message' => __('wa_request_text', [
                    'name' => $member->name,
                    'member_number' => $member->membership_number ?? '-',
                    'phone' => $member->phone_number,
                    'number' => $loan->application_number,
                    'amount' => Notifier::money($loan->amount_applied),
                    'days' => $loan->duration_value,
                    'daily' => Notifier::money($loan->theoretical_daily_amount),
                ], Notifier::LOCALE),
                'type' => 'loan_update',
                'data' => [],
            ]);
        }
    }
}
