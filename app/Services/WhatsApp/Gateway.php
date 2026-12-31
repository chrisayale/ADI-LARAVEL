<?php

namespace App\Services\WhatsApp;

use App\Models\AppSetting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Talks to the Go program that is linked to WhatsApp. */
class Gateway
{
    public static function enabled(): bool
    {
        return (bool) (config('whatsapp.url') && config('whatsapp.token'));
    }

    /** The number as WhatsApp needs it, or null when it cannot be a real one. */
    public static function number(?string $phone): ?string
    {
        $phone = User::normalizePhone($phone);

        return $phone && preg_match('/^\+[1-9][0-9]{7,14}$/D', $phone) ? $phone : null;
    }

    /** @return array{state: string, qr?: string, phone?: string, until?: string} */
    public function status(): array
    {
        if (! self::enabled()) {
            return ['state' => 'off'];
        }

        try {
            $response = $this->http(4)->get('/status');
        } catch (ConnectionException) {
            return ['state' => 'unreachable'];
        }

        $status = $response->successful() ? $response->json() : ['state' => 'unreachable'];
        // Kept for the invitations, which are also needed while the number is unlinked
        if (! empty($status['phone']) && $status['phone'] !== Contacts::ours()) {
            AppSetting::updateOrCreate(['key' => 'whatsapp_number'], ['value' => $status['phone']]);
        }

        return $status;
    }

    public function connected(): bool
    {
        return ! self::pausedSince() && $this->status()['state'] === 'connected';
    }

    /** Set when WhatsApp refuses a message, until the super admin resumes. */
    public static function pausedSince(): ?Carbon
    {
        return self::since('whatsapp_paused');
    }

    /** Set when WhatsApp refuses that we write first to someone. The people who wrote to us still get their messages. */
    public static function firstPausedSince(): ?Carbon
    {
        return self::since('whatsapp_first_paused');
    }

    private static function since(string $key): ?Carbon
    {
        $since = AppSetting::whereKey($key)->value('value');

        return $since ? Carbon::parse($since) : null;
    }

    /** Whether we may write to people who never wrote to ADI. */
    public function mayWriteFirst(): bool
    {
        if (self::firstPausedSince()) {
            return false;
        }
        $limited = $this->status()['limited'] ?? null; // WhatsApp itself says until when

        return ! $limited || Carbon::parse($limited)->isPast();
    }

    public static function resume(): void
    {
        AppSetting::whereKey(['whatsapp_paused', 'whatsapp_first_paused'])->delete();
    }

    private static function pause(): SendResult
    {
        AppSetting::updateOrCreate(['key' => 'whatsapp_paused'], ['value' => now()->toIso8601String()]);
        Log::warning('WhatsApp refused a message: sending is paused');

        return SendResult::Refused;
    }

    private static function pauseFirst(): SendResult
    {
        AppSetting::updateOrCreate(['key' => 'whatsapp_first_paused'], ['value' => now()->toIso8601String()]);
        Log::warning('WhatsApp refused a first message: only people who wrote to ADI get messages');

        return SendResult::Held;
    }

    public function link(): bool
    {
        return (bool) $this->post('/link')?->successful();
    }

    public function unlink(): bool
    {
        return (bool) $this->post('/unlink')?->successful();
    }

    /** @param string $id the same id is never shown twice to the member */
    public function send(string $phone, string $text, string $id): SendResult
    {
        // Every message we start goes through here, so the two rules have no exception
        if (self::pausedSince()) {
            return SendResult::Offline;
        }
        $first = ! Contacts::wrote($phone);
        if ($first && ! $this->mayWriteFirst()) {
            return SendResult::Held;
        }

        $response = $this->post('/send', ['to' => $phone, 'text' => $text, 'id' => $id]);

        return match ($response?->status()) {
            200 => SendResult::Sent,
            404 => SendResult::NoWhatsApp,
            423 => $first ? self::pauseFirst() : self::pause(),
            null, 503 => SendResult::Offline,
            default => SendResult::Failed,
        };
    }

    private function post(string $path, array $data = []): ?Response
    {
        if (! self::enabled()) {
            return null;
        }

        try {
            return $this->http(30)->post($path, $data);
        } catch (ConnectionException) {
            return null;
        }
    }

    private function http(int $seconds): PendingRequest
    {
        return Http::baseUrl(config('whatsapp.url'))->withToken(config('whatsapp.token'))->acceptJson()->connectTimeout(3)->timeout($seconds);
    }
}
