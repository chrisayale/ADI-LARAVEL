<?php

namespace App\Services\WhatsApp;

use App\Models\AppSetting;
use App\Models\AvecMember;
use App\Models\LoanApplication;
use App\Models\LoanGuarantor;
use App\Models\MemberNotification;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\Tontine;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

/**
 * Answers the members on WhatsApp with a menu of numbers. WhatsApp guarantees the number
 * of the sender: a member only ever sees the accounts saved with that number.
 */
class Bot
{
    private const STAFF = ['super_admin', 'admin', 'boss', 'treasurer', 'collector'];

    /** The answers that need a service of the FC; one of them is enough. */
    private const NEEDS = ['savings' => ['savings'], 'loan' => ['credit'], 'next' => ['credit'], 'request' => ['credit'], 'groups' => ['avec', 'tontine']];

    private const MINUTES = 30; // a conversation is forgotten after this

    private const WORDS = [
        'menu' => ['0', 'menu', 'bonjour', 'bonsoir', 'salut', 'hello', 'hi', 'aide', 'help', 'jambo', 'mbote', 'start'],
        'savings' => ['1', 'epargne', 'mon epargne', 'solde', 'mon solde'],
        'loan' => ['2', 'credit', 'mon credit', 'pret', 'mon pret', 'dette'],
        'next' => ['3', 'echeance', 'prochaine echeance'],
        'history' => ['4', 'operations', 'paiements', 'historique'],
        'contact' => ['5', 'message', 'contact', 'agent'],
        'request' => ['6', 'demande', 'demande de credit', 'demander un credit', 'nouveau credit', 'demander credit'],
        'accounts' => ['7', 'compte', 'changer de compte'],
        'newcomer' => ['8'],
        'groups' => ['9', 'avec', 'mon avec', 'tontine', 'ma tontine', 'likelemba', 'moziki', 'kitemo', 'parts', 'mes parts'],
        'stop' => ['stop', 'arret', 'arreter'],
        'resume' => ['reprendre'],
    ];

    private const SITUATION = ['situation', 'situation credit', 'situation credits', 'situation de credit', 'situation des credits'];

    /** On until the super admin turns it off. Notifications and codes do not depend on it. */
    public static function enabled(): bool
    {
        return AppSetting::whereKey('whatsapp_bot')->value('value') !== '0';
    }

    public static function enable(bool $on): void
    {
        AppSetting::updateOrCreate(['key' => 'whatsapp_bot'], ['value' => $on ? '1' : '0']);
    }

    /** @return string the answer, empty to stay silent */
    public function answer(string $from, string $text): string
    {
        $phone = Gateway::number($from);
        if (! $phone) {
            return '';
        }
        Contacts::remember($phone);
        // Another robot, or someone playing: silence, or the two would talk forever
        $works = User::withPhone($phone)->where('whatsapp_work_phone', $phone)->exists();
        if (! RateLimiter::attempt("wa-bot:{$phone}", $works ? 150 : 30, fn () => true, 600)) {
            return '';
        }

        $text = trim($text);
        $word = trim(preg_replace('/[^a-z0-9 ]+/', ' ', Str::lower(Str::ascii($text))));
        $action = collect(self::WORDS)->search(fn (array $words) => in_array($word, $words, true)) ?: null;

        // Turned off: silence, but a member can always stop the notifications, which still go out
        $enabled = self::enabled();
        if (! $enabled && ! in_array($action, ['stop', 'resume'], true)) {
            return '';
        }

        $members = PhoneCodes::members($phone);
        $isGuarantor = LoanGuarantor::allSaccos()->where('phone', $phone)->where('status', '!=', 'rejected')->exists();

        $employees = User::withPhone($phone)->role(self::STAFF)->with(['roles', 'sacco'])->orderBy('id')->get();
        $staff = $employees->where('status', 'active')->modelKeys();

        if (in_array($action, ['stop', 'resume'], true) && ($isGuarantor || $staff || $members->isNotEmpty() || WhatsAppMessage::where('phone', $phone)->exists())) {
            User::whereKey([...$members->modelKeys(), ...$staff])->update(['whatsapp_notifications' => $action === 'resume']);
            DB::table('whatsapp_stops')->where('phone', $phone)->delete();
            if ($action === 'stop') {
                DB::table('whatsapp_stops')->insertOrIgnore(['phone' => $phone, 'created_at' => now()]);
            }

            return $this->text($action);
        }

        $chat = Cache::get("wa-bot:chat:{$phone}", []) + ['user' => null, 'step' => null];
        if (! $enabled) {
            return ''; // STOP from someone we never wrote to
        }
        if ($works && ($accounts = Worker::accounts($employees, $phone))->isNotEmpty() && ($answer = app(Worker::class)->answer($phone, $accounts, $text, $word, $members->isNotEmpty())) !== null) {
            return $answer;
        }
        $working = fn (string $role) => User::withPhone($phone)->role($role)->where('status', 'active')->whereHas('sacco', fn ($sacco) => $sacco->where('status', 'active'))->with('sacco')->orderBy('id')->get();
        $bosses = $working('boss');
        $treasurers = $working('treasurer');
        if (in_array($word, self::SITUATION, true) && $treasurers->isNotEmpty()) {
            return $treasurers->map(fn (User $treasurer) => app(LoanSituation::class)->now($treasurer))->implode("\n\n");
        }
        if ($word === 'rapport' && $bosses->isNotEmpty()) {
            // Whatever the conversation was about, it goes on afterwards
            return $bosses->map(fn (User $boss) => app(EveningReports::class)->now($boss))->implode("\n\n");
        }
        // Someone who works for a SACCO already has an account: no question about joining or creating one
        $isEmployee = $members->isEmpty() && $employees->isNotEmpty();
        if (! $isEmployee && $new = (new Newcomer)->answer($phone, $chat, $text, $word, $members->isNotEmpty())) {
            return $this->keep($phone, $chat['user'], $new[1], $new[0], $new[2]);
        }

        if ($members->isEmpty()) {
            // Whatever is written gets the menu, but not without end: the other side may be a robot
            if (! RateLimiter::attempt("wa-bot:unknown:{$phone}", 10, fn () => true, 600) || ! RateLimiter::attempt("wa-bot:unknown-day:{$phone}", 40, fn () => true, 86400)) {
                return '';
            }

            if ($isEmployee) {
                return $this->keep($phone, null, null, implode("\n\n", array_filter([
                    $this->employee($employees),
                    $bosses->isNotEmpty() ? $this->text('boss') : null,
                    $treasurers->isNotEmpty() ? $this->text('treasurer') : null,
                    $isGuarantor ? $this->guarantees($phone) : null,
                ])));
            }

            return $this->keep($phone, null, 'new_menu', $isGuarantor ? $this->guarantees($phone) . "\n\n" . $this->text('new_menu') : $this->text('unknown'));
        }

        $member = $members->count() === 1 ? $members->first() : $members->find($chat['user']);

        if ($chat['step'] === 'account') {
            $member = ctype_digit($word) && strlen($word) < 4 ? $members->get((int) $word - 1) : null;
            if ($member) {
                return $this->remember($phone, $member, null, $this->menu($member, $members));
            }
        }
        if (! $member || ($action === 'accounts' && $members->count() > 1)) {
            return $this->remember($phone, null, 'account', $this->accounts($members));
        }
        if ($chat['step'] === 'message' && $action !== 'menu') {
            return $text === ''
                ? $this->text('text_only')
                : $this->remember($phone, $member, null, $this->forward($member, $text));
        }

        // Numbers are answers here, except 0; a word of the menu leaves the request
        if (in_array($chat['step'], ['loan_amount', 'loan_days', 'loan_confirm'], true) && ($action === null || ($action !== 'menu' && ctype_digit($word)))) {
            return $this->request($phone, $member, $chat, $text, $word);
        }

        $said = $action === null && $chat['step'] === null && $text !== '' ? new Sentence($text) : null;
        if ($said) {
            if (in_array($word, ['merci', 'merci beaucoup', 'ok merci', 'asante', 'asante sana', 'ok', 'd accord'], true)) {
                return $this->remember($phone, $member, null, $this->back($this->text('welcome')));
            }
            $action = $this->meaning($said);
            if ($action === 'request' && $this->has($member, 'request')) {
                return $this->startRequest($phone, $member, $said);
            }
        }
        if (! $this->has($member, $action)) {
            $action = 'menu';
        }

        return match ($action) {
            'menu' => $this->remember($phone, $member, null, $this->menu($member, $members)),
            'savings' => $this->remember($phone, $member, null, $this->savings($member)),
            'loan' => $this->remember($phone, $member, null, $this->loans($member)),
            'next' => $this->remember($phone, $member, null, $this->next($member)),
            'history' => $this->remember($phone, $member, null, $this->history($member)),
            'contact' => $this->remember($phone, $member, 'message', $this->contact($member)),
            'request' => $this->startRequest($phone, $member),
            'groups' => $this->remember($phone, $member, null, $this->groups($member)),
            'newcomer' => $this->remember($phone, $member, 'new_menu', $this->back($this->text('new_menu'))),
            default => $this->remember($phone, $member, null, ($text === '' ? $this->text('text_only') : $this->text('not_understood')) . "\n\n" . $this->menu($member, $members)),
        };
    }

    /** What a member asks with a sentence. It only shows figures, or starts a question: nothing is saved here. */
    private function meaning(Sentence $said): ?string
    {
        return match (true) {
            $said->says('office') => 'contact',
            $said->says('want') && $said->says('credit') => 'request',
            $said->says('next') => 'next',
            $said->says('repay') && $said->amount !== null, $said->says('history') => 'history',
            $said->says('deposit', 'withdraw') => 'savings',
            $said->says('question', 'late', 'credit') => 'loan',
            $said->says('repay') => 'next',
            default => null,
        };
    }

    /** The accounts of someone who works for a SACCO. */
    private function employee(Collection $employees): string
    {
        $active = $employees->where('status', 'active');
        $lines = ($active->isEmpty() ? $employees : $active)->map(fn (User $user) => $this->text($active->isEmpty() ? 'staff_closed' : 'staff_account', [
            'role' => __(collect(self::STAFF)->first(fn (string $role) => $user->hasRole($role)), [], Notifier::LOCALE),
            'sacco' => $user->sacco?->name ?? 'ADI',
        ]));

        return $this->text('staff_hello', ['name' => strtok($employees->first()->name, ' ')]) . "\n\n" . $lines->unique()->implode("\n")
            . ($active->isEmpty() ? '' : "\n\n" . $this->text('staff', ['url' => route('login')])
                . ($active->contains(fn (User $user) => $user->hasAnyRole(Worker::ROLES)) ? "\n\n" . __('wk_invite', ['url' => route('profile.show') . '#whatsapp'], Notifier::LOCALE) : ''));
    }

    /** 12 becomes 1️⃣2️⃣ */
    public static function number(int $number): string
    {
        return preg_replace('/\d/', "\$0\u{FE0F}\u{20E3}", (string) $number);
    }

    private function remember(string $phone, ?User $member, ?string $step, string $answer, array $data = []): string
    {
        return $this->keep($phone, $member?->id, $step, $answer, $data);
    }

    private function keep(string $phone, ?int $user, ?string $step, string $answer, array $data = []): string
    {
        Cache::put("wa-bot:chat:{$phone}", ['user' => $user, 'step' => $step] + $data, now()->addMinutes(self::MINUTES));

        return $answer;
    }

    private function startRequest(string $phone, User $member, ?Sentence $said = null): string
    {
        if ($studied = LoanRequest::studied($member)) {
            return $this->remember($phone, $member, null, $this->back($this->text('request_studied', ['number' => $studied->application_number])));
        }

        // "Je veux un crédit de 100 000 pour 30 jours": what is already said is not asked again
        $amount = $said && ! $said->foreign ? LoanRequest::amount((string) $said->amount) : null;
        if ($amount && $days = LoanRequest::days((string) $said->days)) {
            return $this->remember($phone, $member, 'loan_confirm', $this->offer($amount, $days), ['amount' => $amount, 'days' => $days]);
        }
        if ($amount) {
            return $this->remember($phone, $member, 'loan_days', $this->text('request_days', ['amount' => Notifier::money($amount)] + $this->limits()), ['amount' => $amount]);
        }

        return $this->remember($phone, $member, 'loan_amount', $this->text('request_amount', $this->limits()));
    }

    private function limits(): array
    {
        return ['min' => Notifier::money(LoanRequest::MIN), 'max' => Notifier::money(LoanRequest::MAX), 'days' => LoanRequest::MAX_DAYS];
    }

    /** Amount, then number of days, then the promise to pay that much every day. */
    private function request(string $phone, User $member, array $chat, string $text, string $word): string
    {
        $data = ['amount' => $chat['amount'] ?? null, 'days' => $chat['days'] ?? null];

        if ($chat['step'] === 'loan_amount') {
            $amount = LoanRequest::amount($text);

            return $amount
                ? $this->remember($phone, $member, 'loan_days', $this->text('request_days', ['amount' => Notifier::money($amount)] + $this->limits()), ['amount' => $amount])
                : $this->remember($phone, $member, 'loan_amount', $this->text('request_bad_amount', $this->limits()));
        }

        if ($chat['step'] === 'loan_days') {
            $days = LoanRequest::days($text);
            if (! $days) {
                return $this->remember($phone, $member, 'loan_days', $this->text('request_bad_days', $this->limits()), $data);
            }

            return $this->remember($phone, $member, 'loan_confirm', $this->offer($data['amount'], $days), ['amount' => $data['amount'], 'days' => $days]);
        }

        if (in_array($word, ['2', 'non'], true)) {
            return $this->remember($phone, $member, 'loan_amount', $this->text('request_amount', $this->limits()));
        }
        if (! in_array($word, ['1', 'oui'], true)) {
            return $this->remember($phone, $member, 'loan_confirm', $this->text('request_yes_or_no') . "\n\n" . $this->offer($data['amount'], $data['days']), $data);
        }

        $loan = LoanRequest::send($member, $data['amount'], $data['days']);
        if (! $loan) {
            return $this->startRequest($phone, $member);
        }

        return $this->remember($phone, $member, null, $this->back(trim($this->text('request_sent', [
            'number' => $loan->application_number,
            'sacco' => $member->sacco->name,
            'contact' => implode("\n", array_filter($member->sacco->contact())),
        ]))));
    }

    private function offer(int $amount, int $days): string
    {
        $figures = LoanRequest::figures($amount, $days);

        return $this->text('request_offer', [
            'amount' => Notifier::money($amount),
            'days' => $days,
            'interest' => Notifier::money($figures['interest']),
            'daily' => Notifier::money($figures['daily']),
            'total' => Notifier::money($figures['total']),
            'penalty' => Notifier::money(LoanRequest::PENALTY),
        ]);
    }

    private function text(string $key, array $values = []): string
    {
        return __("wa_bot_{$key}", $values, Notifier::LOCALE);
    }

    private function back(string $answer): string
    {
        return "{$answer}\n\n" . $this->text('back');
    }

    private function has(User $member, ?string $action): bool
    {
        return ! isset(self::NEEDS[$action]) || array_intersect(self::NEEDS[$action], $member->sacco->services()) !== [];
    }

    /** The shares and the loan of the AVEC, the turns of the tontines. */
    private function groups(User $member): string
    {
        $avec = AvecMember::where('user_id', $member->id)->whereNull('left_on')->whereHas('cycle', fn ($cycles) => $cycles->withoutGlobalScopes()->where('status', 'open')->where('sacco_id', $member->sacco_id))
            ->with(['cycle' => fn ($cycles) => $cycles->withoutGlobalScopes()])->orderBy('id')->get()
            ->map(function (AvecMember $place) {
                $shares = $place->shares();
                $loan = $place->openLoan();

                return $this->text('avec', ['name' => $place->cycle->name, 'shares' => $shares, 'amount' => $place->cycle->money($shares * $place->cycle->share_price)])
                    . ($loan ? "\n" . $this->text('avec_loan', ['amount' => $place->cycle->money($loan->balance()), 'date' => $loan->due_on->format('d/m/Y')]) : '');
            });
        $tontines = Tontine::allSaccos()->where('sacco_id', $member->sacco_id)->where('status', 'running')->whereHas('members', fn ($members) => $members->where('user_id', $member->id))->orderBy('id')->get()
            ->flatMap(fn (Tontine $tontine) => $tontine->hands()->where('user_id', $member->id)->map(function ($place) use ($tontine) {
                $paid = $place->entries()->where('type', 'payment')->pluck('round');
                $next = collect(range(1, $tontine->members()->count()))->first(fn (int $round) => ! $paid->contains($round) && $tontine->owes($place->position, $round));

                return $this->text('tontine', ['name' => $tontine->name . ($place->hands > 1 ? ' (' . $this->text('hand', ['number' => $place->hand]) . ')' : ''), 'number' => $place->position, 'date' => $tontine->dateOf($place->position)->format('d/m/Y')])
                    . ($next ? "\n" . $this->text('tontine_next', ['amount' => $tontine->money($tontine->amount), 'date' => $tontine->dateOf($next)->format('d/m/Y')]) : '');
            }));

        return $this->back($avec->concat($tontines)->implode("\n\n") ?: $this->text('no_group'));
    }

    private function menu(User $member, Collection $members): string
    {
        // Only the lines of what the FC works with
        $menu = $this->text('menu', ['name' => strtok($member->name, ' '), 'sacco' => $member->sacco->name]);
        foreach (self::NEEDS as $action => $services) {
            if (! $this->has($member, $action)) {
                $menu = preg_replace('/\n' . self::WORDS[$action][0] . '\x{FE0F}[^\n]*/u', '', $menu);
            }
        }

        return $menu . ($this->has($member, 'groups') ? "\n" . $this->text('menu_groups') : '')
            . ($members->count() > 1 ? "\n" . $this->text('menu_accounts') : '') . "\n" . $this->text('menu_newcomer') . "\n\n" . $this->text('menu_stop');
    }

    private function accounts(Collection $members): string
    {
        return $this->text('accounts') . "\n" . $members->map(fn (User $member, int $i) => self::number($i + 1) . " {$member->name} ({$member->sacco->name})")->implode("\n");
    }

    private function savings(User $member): string
    {
        $pending = (float) SavingsTransaction::allSaccos()->where('user_id', $member->id)->pending()->sum('amount');

        return $this->back($this->text('savings', ['amount' => Notifier::money($member->total_savings)])
            . ($pending > 0 ? "\n" . $this->text('savings_pending', ['amount' => Notifier::money($pending)]) : ''));
    }

    /** Loans with something left to pay, late penalties included. */
    private function activeLoans(User $member): Collection
    {
        return LoanApplication::allSaccos()->where('user_id', $member->id)->collectable()->with('repayments')->orderBy('id')->get();
    }

    private function loans(User $member): string
    {
        $loans = $this->activeLoans($member)->map(function (LoanApplication $loan) {
            $sum = $loan->collectionSummary();

            return $this->text('loan', ['number' => $loan->application_number, 'paid' => Notifier::money($sum['paid']), 'left' => Notifier::money($sum['remaining'])])
                . ($sum['penalties'] > 0 ? "\n" . $this->text('penalties', ['amount' => Notifier::money($sum['penalties']), 'total' => Notifier::money($sum['total'])]) : '');
        });

        // Requests that are still being studied
        $waiting = LoanApplication::allSaccos()->where('user_id', $member->id)
            ->whereIn('status', ['pending', 'under_verification', 'verified', 'approved'])->orderBy('id')->get()
            ->map(fn (LoanApplication $loan) => $this->text('loan_waiting', ['number' => $loan->application_number, 'status' => __($loan->incomplete && $loan->status === 'pending' ? 'wa_bot_request_to_complete' : $loan->status, [], Notifier::LOCALE)]));

        return $this->back($loans->concat($waiting)->implode("\n\n") ?: $this->text('no_loan'));
    }

    /** For someone without an account: the running loans this number was checked as a guarantor of. */
    private function guarantees(string $phone): string
    {
        $loans = LoanApplication::allSaccos()->whereIn('status', LoanApplication::RUNNING)
            ->whereIn('id', LoanGuarantor::allSaccos()->where('phone', $phone)->where('status', 'approved')->select('loan_application_id'))
            ->with(['user', 'repayments'])->orderBy('id')->limit(10)->get()
            ->map(function (LoanApplication $loan) {
                $late = $loan->repayments->whereIn('status', ['pending', 'partial'])->filter(fn ($repayment) => $repayment->due_date->lt(today()));

                return $this->text('guarantee', ['number' => $loan->application_number, 'borrower' => $loan->user?->name ?? '-', 'left' => Notifier::money($loan->collectionSummary()['total'])])
                    . ($late->isNotEmpty() ? "\n" . $this->text('late', ['count' => $late->count(), 'amount' => Notifier::money($late->sum('principal_balance'))]) : '');
            });

        return $loans->isEmpty() ? $this->text('no_guarantee') : $this->text('guarantees') . "\n\n" . $loans->implode("\n\n");
    }

    private function next(User $member): string
    {
        $lines = $this->activeLoans($member)->map(function (LoanApplication $loan) {
            $unpaid = $loan->repayments->whereIn('status', ['pending', 'partial'])->sortBy('due_date');
            $late = $unpaid->filter(fn ($repayment) => $repayment->due_date->lt(today()));
            $next = $unpaid->first(fn ($repayment) => $repayment->due_date->gte(today()));

            return collect([
                "*{$loan->application_number}*",
                $late->isNotEmpty() ? $this->text('late', ['count' => $late->count(), 'amount' => Notifier::money($late->sum('principal_balance'))]) : null,
                $next ? $this->text('next', ['date' => $next->due_date->format('d/m/Y'), 'amount' => Notifier::money($next->principal_balance)]) : null,
            ])->filter();
        })->filter(fn (Collection $lines) => $lines->count() > 1)->map(fn (Collection $lines) => $lines->implode("\n"));

        return $this->back($lines->implode("\n\n") ?: $this->text('no_installment'));
    }

    private function history(User $member): string
    {
        $savings = SavingsTransaction::allSaccos()->where('user_id', $member->id)->approved()->latest('id')->limit(5)->get()
            ->map(fn ($item) => [$item->created_at, $item->transaction_type, $item->amount]);
        $payments = PaymentTransaction::allSaccos()->where('user_id', $member->id)->completed()->latest('id')->limit(5)->get()
            ->map(fn ($item) => [$item->created_at, $item->payment_type, $item->amount]);

        $lines = $savings->concat($payments)->sortByDesc(fn ($line) => $line[0])->take(5)
            ->map(fn ($line) => $line[0]->format('d/m/Y') . ' : ' . $this->text("line_{$line[1]}") . ' ' . Notifier::money($line[2]));

        return $this->back($lines->isEmpty() ? $this->text('no_history') : $this->text('history') . "\n" . $lines->implode("\n"));
    }

    private function contact(User $member): string
    {
        $contact = array_filter($member->sacco->contact());

        return "*{$member->sacco->name}*\n" . ($contact ? implode("\n", $contact) . "\n" : '') . "\n" . $this->text('write');
    }

    private function forward(User $member, string $text): string
    {
        $admins = User::where('sacco_id', $member->sacco_id)->role('admin')->where('status', 'active')->get();
        foreach ($admins as $admin) {
            MemberNotification::create([
                'user_id' => $admin->id,
                'sender_id' => $member->id,
                'sacco_id' => $member->sacco_id,
                'title' => __('wa_from_member', ['name' => Str::limit($member->name, 60)], Notifier::LOCALE),
                'message' => Str::limit($text, 1000) . "\n\n{$member->membership_number} · {$member->phone_number}",
                'type' => 'admin_message',
                'data' => [],
            ]);
        }

        return $this->back($this->text($admins->isEmpty() ? 'nobody' : 'forwarded'));
    }
}
