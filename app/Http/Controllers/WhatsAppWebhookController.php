<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\Bot;
use App\Services\WhatsApp\Gateway;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/** Messages of the members, handed over by the Go program. */
class WhatsAppWebhookController extends Controller
{
    public function __invoke(Request $request, Bot $bot): JsonResponse
    {
        abort_unless(Gateway::enabled() && hash_equals((string) config('whatsapp.token'), (string) $request->bearerToken()), 404);

        $data = $request->validate(['id' => 'required|string|max:128', 'from' => 'required|string|max:20', 'text' => 'present|nullable|string']);

        // The same message delivered twice gets one answer
        if (! Cache::add('wa-in:' . hash('sha256', "{$data['from']}|{$data['id']}"), 1, now()->addMinutes(15))) {
            return response()->json(['reply' => '']);
        }

        return response()->json(['reply' => $bot->answer($data['from'], (string) $data['text'])]);
    }
}
