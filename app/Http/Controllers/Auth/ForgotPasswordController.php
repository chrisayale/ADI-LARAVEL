<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\LoginService;
use App\Services\WhatsApp\Gateway;
use App\Services\WhatsApp\PhoneCodes;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/** Forgotten PIN: phone number, code received on WhatsApp, new PIN. */
class ForgotPasswordController extends Controller
{
    private const SESSION = 'phone_code';

    public function __construct(private PhoneCodes $codes) {}

    public function show(Request $request)
    {
        abort_unless(Gateway::enabled(), 404);
        $state = $this->state($request);
        $members = $state['verified'] ? $this->members($state) : collect();

        return view('auth.forgot', [
            'step' => $state['verified'] ? 'secret' : ($state['request'] ? 'code' : 'phone'),
            'phone' => $state['phone'],
            'members' => $members,
            'member' => $members->count() === 1 ? $members->first() : $members->firstWhere('id', (int) $request->query('account')),
        ]);
    }

    public function send(Request $request, Gateway $gateway)
    {
        abort_unless(Gateway::enabled(), 404);
        $phone = Gateway::number($request->validate(['phone' => 'required|string|max:30'])['phone']);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('fp_bad_phone')]);
        }
        if (! $gateway->connected()) {
            throw ValidationException::withMessages(['phone' => __('fp_offline')]);
        }
        if ($wait = $this->codes->wait($phone)) {
            throw ValidationException::withMessages(['phone' => __('fp_wait', ['minutes' => (int) ceil($wait / 60)])]);
        }

        $request->session()->put(self::SESSION, ['phone' => $phone, 'request' => $this->codes->start($phone), 'verified' => null]);

        return redirect()->route('forgot.show');
    }

    public function verify(Request $request)
    {
        $state = $this->state($request);
        $code = preg_replace('/\s+/', '', $request->validate(['code' => 'required|string|max:20'])['code']);

        if (! $state['request'] || ! $this->codes->verify($state['request'], $code)) {
            throw ValidationException::withMessages(['code' => __('fp_bad_code')]);
        }

        $request->session()->regenerate();
        $request->session()->put(self::SESSION, ['phone' => $state['phone'], 'request' => null, 'verified' => now()->getTimestamp()]);

        return redirect()->route('forgot.show');
    }

    public function change(Request $request, LoginService $logins)
    {
        $state = $this->state($request);
        /** @var ?User $member */
        $member = $state['verified'] ? $this->members($state)->find((int) $request->input('account')) : null;
        if (! $member) {
            return redirect()->route('forgot.show')->with('error', __('fp_expired'));
        }

        $secret = $request->validate(['secret' => ['required', 'string', 'confirmed', ...($member->pin_code ? ['digits:4'] : ['min:8', 'max:72'])]],
            [], ['secret' => __($member->pin_code ? 'fp_new_pin' : 'fp_new_password')])['secret'];

        $this->codes->changeSecret($member, $secret, $logins);
        $request->session()->forget(self::SESSION);

        return redirect()->route('login')->with('status', __('fp_done'));
    }

    public function restart(Request $request)
    {
        $request->session()->forget(self::SESSION);

        return redirect()->route('forgot.show');
    }

    /** @return array{phone: ?string, request: ?string, verified: ?int} */
    private function state(Request $request): array
    {
        $state = $request->session()->get(self::SESSION, []) + ['phone' => null, 'request' => null, 'verified' => null];
        if ($state['verified'] && $state['verified'] < now()->subMinutes(PhoneCodes::MINUTES)->getTimestamp()) {
            $request->session()->forget(self::SESSION);

            return ['phone' => null, 'request' => null, 'verified' => null];
        }

        return $state;
    }

    private function members(array $state): Collection
    {
        return PhoneCodes::members($state['phone']);
    }
}
