<?php

namespace App\Services\WhatsApp;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * The numbers that wrote to ADI. We also write first to the others, but slowly, and no longer
 * once WhatsApp refuses it: it cuts off a number that insists (see Gateway::send).
 */
class Contacts
{
    public static function remember(string $phone): void
    {
        DB::table('whatsapp_contacts')->insertOrIgnore(['phone' => $phone, 'created_at' => now()]);
    }

    public static function wrote(string $phone): bool
    {
        return DB::table('whatsapp_contacts')->where('phone', $phone)->exists();
    }

    /** The number of ADI, also while it is unlinked. */
    public static function ours(): ?string
    {
        return AppSetting::whereKey('whatsapp_number')->value('value');
    }

    /** Opens WhatsApp with "Bonjour" ready to be sent to ADI. */
    public static function link(): ?string
    {
        return ($ours = self::ours()) ? 'https://wa.me/' . ltrim($ours, '+') . '?text=Bonjour' : null;
    }

    /** @return array{link: string, share: string}|null what to pass on to someone we cannot write to first at the moment */
    public static function invitation(?User $user): ?array
    {
        $phone = Gateway::number($user?->phone_number);
        $link = self::link();
        if (! $phone || ! $link || ! Gateway::enabled() || ! Gateway::firstPausedSince() || self::wrote($phone)) {
            return null;
        }
        $text = __('wa_invite', ['name' => $user->name, 'sacco' => $user->sacco?->name ?? 'ADI', 'link' => $link], Notifier::LOCALE);

        // Opens the WhatsApp of the person who clicks, whom the new user knows
        return ['link' => $link, 'share' => 'https://wa.me/' . ltrim($phone, '+') . '?text=' . rawurlencode($text)];
    }
}
