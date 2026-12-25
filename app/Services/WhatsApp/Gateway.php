<?php

namespace App\Services\WhatsApp;

use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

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

        return $response->successful() ? $response->json() : ['state' => 'unreachable'];
    }

    public function connected(): bool
    {
        return $this->status()['state'] === 'connected';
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
        $response = $this->post('/send', ['to' => $phone, 'text' => $text, 'id' => $id]);

        return match ($response?->status()) {
            200 => SendResult::Sent,
            404 => SendResult::NoWhatsApp,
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
