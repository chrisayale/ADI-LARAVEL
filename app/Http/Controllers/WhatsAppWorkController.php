<?php

namespace App\Http\Controllers;

use App\Services\WhatsApp\Gateway;
use App\Services\WhatsApp\Notifier;
use App\Services\WhatsApp\Worker;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/** Opens or closes the work on WhatsApp, for the number of the profile. Opening it needs the password again. */
class WhatsAppWorkController extends Controller
{
    public function store(Request $request, Notifier $notifier): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user->hasAnyRole(Worker::ROLES) && $user->sacco_id, 403);
        $request->validate(['secret' => 'required|string|max:255']);
        $back = fn (string $error) => redirect()->to(route('profile.show') . '#whatsapp')->with('error', __($error));

        $phone = Gateway::number($user->phone_number);
        if (! $phone) {
            return $back('wk_page_no_phone');
        }
        if (! RateLimiter::attempt("wa-work:open:{$user->id}", 5, fn () => true, 900)) {
            return $back('wk_page_wait');
        }
        if (! Hash::check($request->secret, $user->password) && ! ($user->pin_code && ! $user->hasRole('admin') && Hash::check($request->secret, $user->pin_code))) {
            return $back('wk_page_wrong');
        }

        RateLimiter::clear("wa-work:open:{$user->id}");
        $user->forceFill(['whatsapp_work_phone' => $phone])->save();
        $notifier->queue($user, 'work-open:' . now()->timestamp . ":{$user->id}", __('wk_opened', [], Notifier::LOCALE));

        return redirect()->to(route('profile.show') . '#whatsapp')->with('success', __('wk_page_opened'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        $request->user()->forceFill(['whatsapp_work_phone' => null])->save();

        return redirect()->to(route('profile.show') . '#whatsapp')->with('success', __('wk_page_closed'));
    }
}
