<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\WhatsAppMessage;
use App\Services\WhatsApp\Bot;
use App\Services\WhatsApp\Contacts;
use App\Services\WhatsApp\Gateway;
use App\Services\WhatsApp\Notifier;
use App\Services\WhatsApp\SendResult;
use chillerlan\QRCode\Output\QRMarkupSVG;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** The WhatsApp number of the platform. */
class WhatsAppController extends Controller
{
    public function __construct(private Gateway $gateway) {}

    public function index()
    {
        // Without the text: it holds the amounts of the members
        $messages = WhatsAppMessage::with(['user.sacco', 'guarantor.loanApplication.user.sacco'])->latest('id')->limit(15)->get();

        return view('super-admin.whatsapp', [
            'status' => $this->describe(),
            'bot' => Bot::enabled(),
            'counts' => WhatsAppMessage::where('created_at', '>=', now()->subDays(7))->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
            'messages' => $messages,
            'contacts' => DB::table('whatsapp_contacts')->whereIn('phone', $messages->pluck('phone'))->pluck('phone')->all(),
            'paused' => Gateway::pausedSince(),
            'firstPaused' => Gateway::firstPausedSince(),
            'invite' => Contacts::link(),
        ]);
    }

    public function status()
    {
        return response()->json($this->describe())->header('Cache-Control', 'no-store');
    }

    public function link()
    {
        return $this->back($this->gateway->link(), null);
    }

    public function unlink()
    {
        return $this->back($this->gateway->unlink(), 'wp_unlinked');
    }

    public function resume()
    {
        Gateway::resume();

        return $this->back(true, 'wp_resumed');
    }

    public function bot(Request $request)
    {
        $request->validate(['enabled' => 'required|boolean']);
        $on = $request->boolean('enabled');
        Bot::enable($on);

        return $this->back(true, $on ? 'wp_bot_enabled' : 'wp_bot_disabled');
    }

    public function test(Request $request)
    {
        $phone = Gateway::number($request->validate(['phone' => 'required|string|max:30'])['phone']);
        if (! $phone) {
            return back()->withErrors(['phone' => __('fp_bad_phone')])->withInput();
        }

        if (Gateway::pausedSince()) {
            return back()->withErrors(['phone' => __('wp_paused_text')])->withInput();
        }

        $result = $this->gateway->send($phone, __('wa_test', [], Notifier::LOCALE), 'test:' . Str::uuid());

        return $result === SendResult::Sent
            ? back()->with('success', __('wp_test_sent', ['phone' => $phone]))
            : back()->withErrors(['phone' => __(match ($result) {
                SendResult::NoWhatsApp => 'wp_no_whatsapp',
                SendResult::Held => 'wp_first_held',
                SendResult::Refused => 'wp_paused_text',
                default => 'wp_failed',
            })])->withInput();
    }

    private function back(bool $ok, ?string $message)
    {
        $redirect = redirect()->route('super-admin.whatsapp.index');

        return $ok ? ($message ? $redirect->with('success', __($message)) : $redirect) : $redirect->with('error', __('wp_failed'));
    }

    private function date(string $date): string
    {
        return Carbon::parse($date)->timezone(config('app.timezone'))->format('d/m/Y H:i');
    }

    /** @return array{state: string, label: string, phone: ?string, cut: ?string, limited: ?string, qr: ?string} */
    private function describe(): array
    {
        $status = $this->gateway->status();

        return [
            'state' => $status['state'],
            'label' => __("wp_state_{$status['state']}"),
            'phone' => $status['phone'] ?? null,
            // Why the number was unlinked, in the words of WhatsApp
            'cut' => empty($status['reason']) || $status['state'] === 'connected' ? null : __('wp_cut', ['date' => $this->date($status['since']), 'reason' => $status['reason']]),
            'limited' => empty($status['limited']) || Carbon::parse($status['limited'])->isPast() ? null : __('wp_limited', ['date' => $this->date($status['limited'])]),
            'qr' => isset($status['qr']) ? (new QRCode(new QROptions([
                'outputInterface' => QRMarkupSVG::class, 'outputBase64' => true, 'drawLightModules' => false,
            ])))->render($status['qr']) : null,
        ];
    }
}
