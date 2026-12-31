<?php

namespace App\Services\WhatsApp;

use App\Services\StaffAccess;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\DB;

/** Delivers the waiting messages, one by one. */
class Outbox
{
    private const MAX_ATTEMPTS = 5;

    /** Messages per run (every minute) to people who never wrote to ADI: a burst of them gets the number cut off. */
    private const FIRST_PER_RUN = 1;

    public function __construct(private Gateway $gateway) {}

    /** @return int messages sent */
    public function deliver(int $seconds): int
    {
        // After a long breakdown, old news would arrive all at once: not useful, and it gets the number blocked
        WhatsAppMessage::where('status', 'pending')->where('created_at', '<', now()->subDay())
            // The access waits as long as its link works
            ->where(fn ($query) => $query->where('event_key', 'not like', 'welcome:%')->orWhere('created_at', '<', now()->subHours(StaffAccess::HOURS)))
            ->update(['status' => 'expired']);

        $first = 0; // how many more people who never wrote to us may get a message in this run
        $ready = function () use (&$first) {
            return WhatsAppMessage::where('status', 'pending')->where('available_at', '<=', now())
                ->when($first <= 0, fn ($query) => $query->whereIn('phone', DB::table('whatsapp_contacts')->select('phone')));
        };
        if (WhatsAppMessage::where('status', 'pending')->where('available_at', '<=', now())->exists() && $this->gateway->mayWriteFirst()) {
            $first = self::FIRST_PER_RUN;
        }
        if (! $ready()->exists() || ! $this->gateway->connected()) {
            return 0;
        }

        $sent = 0;
        $end = microtime(true) + $seconds;
        while (microtime(true) < $end && $message = $ready()->orderBy('id')->first()) {
            $result = $this->gateway->send($message->phone, $message->body, "message:{$message->id}");
            if ($result === SendResult::Offline) {
                break;
            }
            if ($result === SendResult::Held) {
                $first = 0; // it waits until sending resumes or the person writes; the others go on

                continue;
            }
            $first -= Contacts::wrote($message->phone) ? 0 : 1;

            $attempts = $message->attempts + 1;
            $message->update(match (true) {
                $result === SendResult::Sent => ['status' => 'sent', 'sent_at' => now(), 'attempts' => $attempts],
                $result === SendResult::NoWhatsApp => ['status' => 'no_whatsapp', 'attempts' => $attempts],
                $result === SendResult::Refused, $attempts >= self::MAX_ATTEMPTS => ['status' => 'failed', 'attempts' => $attempts],
                default => ['attempts' => $attempts, 'available_at' => now()->addMinutes(5 * $attempts)],
            });
            $sent += (int) ($result === SendResult::Sent);
            if ($result === SendResult::Refused) {
                break;
            }
        }

        return $sent;
    }
}
