<?php

namespace App\Services\WhatsApp;

use App\Models\MemberNotification;
use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Asks to join a SACCO, or to create one, with a few questions. Both requests are incomplete:
 * the office of the SACCO, or the super admin, completes them before accepting.
 */
class Newcomer
{
    private const JOIN = ['devenir membre', 'adhesion', 'adherer', 'rejoindre', 'rejoindre une fc', 'rejoindre un sacco'];

    private const CREATE = ['creer une fc', 'creer fc', 'creation fc', 'nouvelle fc', 'creer un sacco', 'creer sacco', 'creation sacco', 'nouveau sacco'];

    private const LISTED = 20;

    private const TRIES = 3; // wrong answers in a row: another robot gets no endless conversation

    private const PER_DAY = 3; // requests from one number

    /**
     * @param  array  $chat  what the conversation remembers
     * @return array{0: string, 1: ?string, 2: array}|null the answer, the next step and what to remember; null when it is not for us
     */
    public function answer(string $phone, array $chat, string $text, string $word, bool $isMember): ?array
    {
        $step = (string) $chat['step'];
        $asked = str_starts_with($step, 'new_') && $step !== 'new_menu';

        if (! $asked) {
            $menu = $step === 'new_menu';

            return match (true) {
                $step === 'message' => null, // a member is writing to the SACCO
                in_array($word, self::JOIN, true) || ($menu && $word === '1') => $this->join(),
                in_array($word, self::CREATE, true) || ($menu && $word === '2') => $this->create($phone),
                default => null,
            };
        }

        if (in_array($word, ['0', 'menu', 'bonjour', 'annuler', 'stop'], true)) {
            return $isMember ? null : [$this->text('unknown'), 'new_menu', []];
        }

        $data = array_diff_key($chat, array_flip(['user', 'step', 'tries']));
        $text = Str::squish($text);
        [$answer, $next, $data] = match ($step) {
            'new_sacco_name' => $this->saccoName($text, $data),
            'new_sacco_members' => $this->saccoMembers($word, $data),
            'new_sacco_place' => $this->saccoPlace($text, $data),
            'new_sacco_services' => $this->saccoServices($phone, $word, $data),
            'new_join_sacco' => $this->joinSacco($word, $data),
            'new_join_name' => $this->joinName($text, $data),
            'new_join_gender' => $this->joinGender($word, $data),
            'new_join_phone' => $this->joinPhone($phone, $text, $word, $data),
        };

        if ($next === false) {
            $tries = ($chat['tries'] ?? 0) + 1;

            return $tries >= self::TRIES ? [$this->text('new_gave_up'), null, []] : [$answer, $step, $data + ['tries' => $tries]];
        }

        return [$answer, $next, $data];
    }

    private function text(string $key, array $values = []): string
    {
        return __("wa_bot_{$key}", $values, Notifier::LOCALE);
    }

    private function ask(string $key, string $step, array $data, array $values = []): array
    {
        return [$this->text($key, $values) . "\n\n" . $this->text('new_cancel'), $step, $data];
    }

    /** The question stays the same. */
    private function wrong(string $key, array $data, array $values = []): array
    {
        return [$this->text($key, $values) . "\n\n" . $this->text('new_cancel'), false, $data];
    }

    private function allowed(string $phone): bool
    {
        return RateLimiter::attempt("wa-new:{$phone}", self::PER_DAY, fn () => true, 86400);
    }

    // ---------- create a SACCO

    private function create(string $phone): array
    {
        $waiting = RequestSacco::where('requested_from', $phone)->where('status', 'pending')->latest('id')->first();

        return $waiting
            ? [$this->text('new_sacco_waiting', ['name' => $waiting->name, 'code' => $waiting->code]), null, []]
            : $this->ask('new_sacco_name', 'new_sacco_name', []);
    }

    private function saccoName(string $text, array $data): array
    {
        return mb_strlen($text) >= 3 && mb_strlen($text) <= 100 && preg_match('/\p{L}/u', $text)
            ? $this->ask('new_sacco_members', 'new_sacco_members', ['name' => $text])
            : $this->wrong('new_sacco_bad_name', $data);
    }

    private function saccoMembers(string $word, array $data): array
    {
        // "25", "1 200", "25 membres"
        $count = preg_match('/^(\d{1,3}(?: \d{3})+|\d{1,6})(?: (?:membres?|personnes?))?$/', $word, $found) ? (int) str_replace(' ', '', $found[1]) : 0;

        return $count >= 1 && $count <= 100000
            ? $this->ask('new_sacco_place', 'new_sacco_place', $data + ['members' => $count])
            : $this->wrong('new_sacco_bad_members', $data);
    }

    private function saccoPlace(string $text, array $data): array
    {
        if (mb_strlen($text) < 2 || mb_strlen($text) > 100 || ! preg_match('/\p{L}/u', $text)) {
            return $this->wrong('new_sacco_bad_place', $data);
        }

        return $this->ask('new_sacco_services', 'new_sacco_services', $data + ['place' => $text]);
    }

    /** "2", "1 3", "1, 2 et 3", "123" */
    private function saccoServices(string $phone, string $word, array $data): array
    {
        $numbers = array_unique(preg_split('/ (?:et )?|(?<=\d)(?=\d)/', $word, -1, PREG_SPLIT_NO_EMPTY));
        $services = array_map(fn (string $number) => ctype_digit($number) ? Sacco::REQUESTED_SERVICES[(int) $number - 1] ?? null : null, $numbers);
        if (! $services || in_array(null, $services, true)) {
            return $this->wrong('new_sacco_bad_services', $data);
        }
        if (! $this->allowed($phone)) {
            return [$this->text('new_limit'), null, []];
        }

        $request = DB::transaction(fn () => RequestSacco::submit([
            'name' => $data['name'],
            'member_count' => $data['members'],
            'city_village' => $data['place'],
            'services' => $services,
            'applicant_phone' => $phone,
            'requested_from' => $phone,
        ]));

        return [$this->text('new_sacco_sent', ['name' => $request->name, 'members' => $request->member_count, 'place' => $data['place'], 'code' => $request->code,
            'services' => collect($request->services)->map(fn (string $service) => __("fs_{$service}", [], Notifier::LOCALE))->implode(', ')]), null, []];
    }

    // ---------- join a SACCO

    private function saccos(): Collection
    {
        return Sacco::where('status', 'active')->orderBy('name')->orderBy('id')->get(['id', 'name', 'city_quartier', 'territory']);
    }

    private function join(): array
    {
        $saccos = $this->saccos();

        return $saccos->isEmpty() ? [$this->text('new_no_sacco'), null, []] : $this->offer($saccos);
    }

    private function offer(Collection $saccos): array
    {
        $shown = $saccos->take(self::LISTED)->values();
        $lines = $shown->map(function (Sacco $sacco, int $i) {
            $place = $sacco->city_quartier ?: $sacco->territory;

            return Bot::number($i + 1) . " {$sacco->name}" . ($place ? " ({$place})" : '');
        });

        return $this->ask('new_join_sacco', 'new_join_sacco', ['listed' => $shown->modelKeys()], [
            'list' => $lines->implode("\n") . ($saccos->count() > self::LISTED ? "\n" . $this->text('new_join_more', ['count' => $saccos->count() - self::LISTED]) : ''),
        ]);
    }

    private function joinSacco(string $word, array $data): array
    {
        $saccos = $this->saccos();
        if (ctype_digit($word)) {
            $sacco = strlen($word) < 4 ? $saccos->find($data['listed'][(int) $word - 1] ?? 0) : null;
        } else {
            $found = strlen($word) < 2 ? collect() : $saccos->filter(fn (Sacco $sacco) => str_contains(
                preg_replace('/[^a-z0-9]+/', ' ', Str::lower(Str::ascii("{$sacco->name} {$sacco->city_quartier} {$sacco->territory}"))), $word));
            if ($found->count() > 1) {
                return $this->offer($found);
            }
            $sacco = $found->first();
        }

        return $sacco
            ? $this->ask('new_join_name', 'new_join_name', ['sacco' => $sacco->id], ['sacco' => $sacco->name])
            : $this->wrong('new_join_bad_sacco', $data);
    }

    private function joinName(string $text, array $data): array
    {
        // At least two words, letters only
        return mb_strlen($text) <= 100 && preg_match("/^[\p{L}\p{M}][\p{L}\p{M}'’.-]*(?: [\p{L}\p{M}'’.-]+)+$/u", $text)
            ? $this->ask('new_join_gender', 'new_join_gender', $data + ['name' => $text])
            : $this->wrong('new_join_bad_name', $data);
    }

    private function joinGender(string $word, array $data): array
    {
        $gender = match ($word) {
            '1', 'homme', 'masculin', 'm', 'h' => 'male',
            '2', 'femme', 'feminin', 'f' => 'female',
            default => null,
        };

        return $gender
            ? $this->ask('new_join_phone', 'new_join_phone', $data + ['gender' => $gender])
            : $this->wrong('new_join_gender', $data);
    }

    private function joinPhone(string $from, string $text, string $word, array $data): array
    {
        if ($word === '2') {
            return $this->ask('new_join_other_phone', 'new_join_phone', $data);
        }
        $phone = $word === '1' ? $from : Gateway::number($text);
        // The form of the office takes a "+" and 12 digits
        if (! $phone || ($phone !== $from && ! preg_match('/^\+[0-9]{12}$/', $phone))) {
            return $this->wrong('new_join_bad_phone', $data);
        }

        $sacco = $this->saccos()->find($data['sacco']);
        if (! $sacco) {
            return [$this->text('new_no_sacco'), null, []];
        }
        $known = User::withPhone($phone)->where('sacco_id', $sacco->id);
        // Said about their own number only: nobody learns here who is a member
        if ($phone === $from && (clone $known)->role('member')->exists()) {
            return $this->wrong('new_join_known', $data, ['sacco' => $sacco->name]);
        }
        if ((clone $known)->where('requested_from', $from)->where('status', 'pending')->exists()) {
            return [$this->text('new_join_waiting', ['sacco' => $sacco->name]), null, []];
        }
        if (! $this->allowed($from)) {
            return [$this->text('new_limit'), null, []];
        }

        $hasAccount = $known->exists();
        DB::transaction(function () use ($data, $sacco, $phone, $from, $hasAccount) {
            // No role before the office accepts: this is not a member yet, and nobody can sign in with it
            $user = User::forceCreate([
                'name' => $data['name'],
                'gender' => $data['gender'],
                'phone_number' => $phone,
                'requested_from' => $from,
                'email' => User::freeEmail($data['name']),
                'password' => Str::random(40),
                'status' => 'pending',
                'sacco_id' => $sacco->id,
            ]);
            $this->tellTheOffice($user, $hasAccount);
        });

        return [trim($this->text('new_join_sent', [
            'sacco' => $sacco->name,
            'name' => $data['name'],
            'phone' => $phone,
            'contact' => implode("\n", array_filter(Sacco::find($sacco->id)->contact())),
        ])), null, []];
    }

    private function tellTheOffice(User $user, bool $hasAccount): void
    {
        $lines = [__('wa_join_text', ['name' => $user->name, 'gender' => __($user->gender, [], Notifier::LOCALE), 'phone' => $user->phone_number], Notifier::LOCALE)];
        if ($user->phone_number !== $user->requested_from) {
            $lines[] = __('wa_join_other_phone', ['phone' => $user->requested_from], Notifier::LOCALE);
        }
        if ($hasAccount) {
            $lines[] = __('wa_join_has_account', [], Notifier::LOCALE);
        }

        foreach (User::where('sacco_id', $user->sacco_id)->role('admin')->where('status', 'active')->get() as $admin) {
            MemberNotification::create([
                'user_id' => $admin->id,
                'sacco_id' => $user->sacco_id,
                'title' => __('wa_join_title', [], Notifier::LOCALE),
                'message' => implode("\n", $lines) . "\n\n" . __('wa_join_todo', [], Notifier::LOCALE),
                'type' => 'system',
                'data' => [],
            ]);
        }
    }
}
