<?php

namespace App\Services\WhatsApp;

use App\Models\WhatsAppMessage;

/** Delivers the waiting messages, one by one. */
class Outbox
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private Gateway $gateway) {}

    /** @return int messages sent */
    public function deliver(int $seconds): int
    {
        // After a long breakdown, old news would arrive all at once: not useful, and it gets the number blocked
        WhatsAppMessage::where('status', 'pending')->where('created_at', '<', now()->subDay())->update(['status' => 'expired']);

        if (! WhatsAppMessage::where('status', 'pending')->exists() || ! $this->gateway->connected()) {
            return 0;
        }

        $sent = 0;
        $end = microtime(true) + $seconds;
        while (microtime(true) < $end && $message = WhatsAppMessage::where('status', 'pending')->where('available_at', '<=', now())->orderBy('id')->first()) {
            $result = $this->gateway->send($message->phone, $message->body, "message:{$message->id}");
            if ($result === SendResult::Offline) {
                break;
            }

            $attempts = $message->attempts + 1;
            $message->update(match (true) {
                $result === SendResult::Sent => ['status' => 'sent', 'sent_at' => now(), 'attempts' => $attempts],
                $result === SendResult::NoWhatsApp => ['status' => 'no_whatsapp', 'attempts' => $attempts],
                $attempts >= self::MAX_ATTEMPTS => ['status' => 'failed', 'attempts' => $attempts],
                default => ['attempts' => $attempts, 'available_at' => now()->addMinutes(5 * $attempts)],
            });
            $sent += (int) ($result === SendResult::Sent);
        }

        return $sent;
    }
}
