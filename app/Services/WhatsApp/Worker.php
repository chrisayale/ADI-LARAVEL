<?php

namespace App\Services\WhatsApp;

use App\Http\Controllers\Admin\CardController;
use App\Http\Controllers\Admin\LoanController;
use App\Http\Controllers\Admin\PaymentController;
use App\Http\Controllers\Admin\SavingsController;
use App\Http\Controllers\Collector\CollectorController;
use App\Http\Controllers\Collector\Concerns\OwnMembers;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\Treasurer\LoanVerificationController;
use App\Http\Controllers\Treasurer\RepaymentController;
use App\Http\Controllers\Treasurer\SavingsController as TreasurerSavingsController;
use App\Models\LoanApplication;
use App\Models\LoanBooklet;
use App\Models\MemberCard;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Support\CollectedMoney;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

/**
 * The people of the FC work by writing to ADI: "Kavira 9500", "retards", "approuver Kavira".
 * Only from a number opened on the site with the password (see WhatsAppWorkController), and nothing
 * is saved before a clear yes. The operation itself is done by the pages of the site: same rules,
 * same receipts, same notifications.
 */
class Worker
{
    use OwnMembers;

    public const ROLES = ['admin', 'treasurer', 'collector', 'boss'];

    private const MINUTES = 30;

    private const TO_CONFIRM = 10; // minutes; an old question is never answered by chance

    private const LINES = 20;

    /** Who may do what. The pages of the site check it too. */
    private const MAY = [
        'repay' => ['admin', 'treasurer', 'collector'],
        'deposit' => ['admin', 'treasurer', 'collector'],
        'withdraw' => ['admin', 'treasurer', 'collector'],
        'verify' => ['treasurer'],
        'return' => ['treasurer'],
        'entrust' => ['admin'],
        'approve' => ['admin'],
        'reject' => ['admin'],
        'disburse' => ['admin'],
        'saving_yes' => ['admin'],
        'saving_no' => ['admin'],
        'card' => ['admin'],
        'booklet' => ['admin'],
        'message' => ['admin'],
    ];

    /** The requests each decision is about. */
    private const STATUSES = ['verify' => ['under_verification'], 'return' => ['under_verification'], 'entrust' => ['pending'], 'approve' => ['verified'],
        'reject' => ['pending', 'under_verification', 'verified', 'approved'], 'disburse' => ['approved']];

    private const YES = ['1', 'oui', 'ok', 'd accord', 'confirmer', 'je confirme', 'yes', 'ndiyo', 'oui enregistrer', 'oui confirmer'];

    private const NO = ['0', '2', 'non', 'annuler', 'annule', 'stop', 'no', 'hapana', 'non annuler'];

    private User $user;

    private string $role;

    private string $phone;

    private array $chat;

    /** The accounts that may work from this number. */
    public static function accounts(Collection $employees, string $phone): Collection
    {
        return $employees->filter(fn (User $user) => $user->status === 'active' && $user->whatsapp_work_phone === $phone
            && $user->sacco?->isActive() && $user->hasAnyRole(self::ROLES))->values();
    }

    /** @return string|null null when the message is for the account of a member with the same number */
    public function answer(string $phone, Collection $accounts, string $text, string $word, bool $isMember): ?string
    {
        $this->phone = $phone;
        $this->chat = Cache::get($this->key(), []) + ['account' => null, 'member' => null, 'command' => null, 'ask' => null, 'personal' => false];

        if ($isMember && in_array($word, ['mon compte', 'mon compte membre', 'membre'], true)) {
            $this->chat = ['personal' => true] + $this->chat;
            $this->forget();

            return null;
        }
        if (in_array($word, ['travail', 'travailler'], true)) {
            $this->chat['personal'] = false;
            $word = 'menu';
        }
        if ($isMember && $this->chat['personal']) {
            $this->keep();

            return null;
        }
        if (in_array($word, ['desactiver', 'verrouiller', 'fermer le travail'], true)) {
            User::whereKey($accounts->modelKeys())->update(['whatsapp_work_phone' => null]);
            Cache::forget($this->key());

            return $this->text('closed');
        }

        $user = $accounts->count() === 1 ? $accounts->first() : $accounts->find($this->chat['account']);
        if ($accounts->count() > 1) {
            $chosen = $this->chat['ask'] === 'account' && ctype_digit($word) && strlen($word) < 3 ? $accounts->get((int) $word - 1) : null;
            if ($chosen) {
                $user = $chosen;
                $word = 'menu';
            } elseif (! $user || in_array($word, ['changer de fc', 'changer de compte'], true)) {
                return $this->ask('account', null, $this->text('which_account') . "\n" . $accounts->map(fn (User $account, int $i) => Bot::number($i + 1) . ' ' . __($this->roleOf($account), [], Notifier::LOCALE) . " ({$account->sacco->name})")->implode("\n"));
            }
        }
        if ($this->chat['account'] !== $user->id) {
            $this->chat = ['account' => $user->id, 'member' => null, 'command' => null, 'ask' => null, 'personal' => false];
        }

        return $this->as($user, fn () => Str::limit($this->read($text, $word), 7500, '…'));
    }

    /** Like a page opened by this person: the same account, FC and language. */
    private function as(User $user, \Closure $work): string
    {
        $locale = app()->getLocale();
        $this->user = $user;
        $this->role = $this->roleOf($user);
        try {
            auth()->setUser($user);
            TenantContext::set($user->sacco);
            app()->setLocale(Notifier::LOCALE);

            return $work();
        } finally {
            app()->setLocale($locale);
            TenantContext::clear();
            auth()->forgetUser();
        }
    }

    private function roleOf(User $user): string
    {
        return collect(self::ROLES)->first(fn (string $role) => $user->hasRole($role));
    }

    // ---------- understanding

    private function read(string $text, string $word): string
    {
        if ($text === '') {
            $this->keep();

            return $this->text('text_only');
        }
        if (in_array($word, ['menu', 'aide', 'help', 'bonjour', 'bonsoir', 'salut', 'hello', 'jambo', 'mbote', 'start'], true) || ($word === '0' && ! $this->chat['ask'])) {
            $this->forget();

            return $this->menu();
        }
        if ($this->chat['ask'] && ($answer = $this->reply($text, $word)) !== null) {
            return $answer;
        }
        if (in_array($word, ['merci', 'merci beaucoup', 'ok merci', 'asante', 'ok', 'd accord'], true)) {
            return $this->say($this->text('welcome'));
        }
        if (preg_match('/^\s*(?:envoyer?z?\s+)?(?:un\s+)?(?:message|msg)\s+(?:à|a|au|pour)?\s*([^:\n]{2,80}?)\s*:\s*(.+)$/isu', $text, $found)) {
            return $this->start(['do' => 'message', 'text' => trim($found[2])], new Sentence($found[1]));
        }

        $said = new Sentence($text);
        $money = $said->amount !== null || $said->severalAmounts;
        $nobody = ! $said->names && ! $said->code && ! $said->phone;
        $saving = $said->says('deposit', 'withdraw');

        $do = match (true) {
            $said->says('cancel') => 'cancel',
            $said->says('reject') => $saving ? 'saving_no' : 'reject',
            $said->says('return') => 'return',
            $said->says('approve') => $saving ? 'saving_yes' : 'approve',
            $said->says('verify') => $saving ? 'saving_yes' : ($this->role === 'admin' ? 'approve' : 'verify'),
            $said->says('disburse') => 'disburse',
            $said->says('entrust') => 'entrust',
            $said->says('negative') => 'find',
            $said->says('cash') => 'cash',
            $said->says('report') => 'report',
            $said->says('late') && ! $money && $nobody => 'late',
            $said->says('question') && ! $money && $nobody => match (true) {
                ! $said->says('collect', 'repay') => 'find', // "combien reste-t-il ?": the person just shown
                str_contains($word, 'combien') => 'cash',
                default => 'due',
            },
            $said->says('question') && ! $money => 'find',
            $said->says('collect') && ! $money && $nobody => str_contains($word, 'mes collecte') || str_contains($word, 'collecte du jour') ? 'cash' : 'due',
            $said->says('withdraw') => 'withdraw',
            $said->says('deposit') => 'deposit',
            $said->says('card') => 'card',
            $said->says('booklet') => 'booklet',
            $said->says('repay', 'collect') => 'repay',
            $said->says('credit', 'requests') && $money => 'new_loan',
            $said->says('requests') && $nobody => 'requests',
            $money => 'repay',
            (str_starts_with($word, 'situation') || $said->says('credit')) && $nobody && ! $said->loan => 'situation',
            ! $nobody || $said->loan !== null => 'find',
            default => null,
        };

        return match ($do) {
            'late', 'due' => $this->people($do),
            'cash' => $this->cash(),
            'requests' => $this->requests(),
            'report' => $this->may(['admin', 'boss']) ? $this->say(app(EveningReports::class)->now($this->user)) : $this->say($this->text('not_yours')),
            'situation' => $this->situation(),
            'cancel' => $this->say($this->text('no_correction')),
            'new_loan' => $this->say($this->text('new_loan', ['url' => $this->may(['admin']) ? route('admin.loans.create') : route('login')])),
            null => $this->say($this->text('not_understood') . "\n\n" . $this->examples()),
            default => $this->start(['do' => $do, 'amount' => $said->amount], $said),
        };
    }

    /** The person or the request named in the sentence, else the one we were talking about. */
    private function start(array $command, Sentence $said): string
    {
        $do = $command['do'];
        if ($do !== 'find' && ! $this->may(self::MAY[$do])) {
            return $this->say($this->text('not_yours'));
        }
        if (in_array($do, ['repay', 'deposit', 'withdraw'], true)) {
            foreach (['foreign', 'otherDay', 'severalAmounts'] as $problem) {
                if ($said->$problem) {
                    return $this->say($this->text(Str::snake($problem)));
                }
            }
        }
        $service = match ($do) {
            'deposit', 'withdraw', 'saving_yes', 'saving_no' => 'savings',
            'repay', 'verify', 'return', 'entrust', 'approve', 'reject', 'disburse', 'booklet' => 'credit',
            default => null,
        };
        if ($service && ! offers($service)) {
            return $this->say(__('fs_not_offered'));
        }

        if ($said->loan) {
            $loan = LoanApplication::where('application_number', 'like', '%' . $said->loan)->whereIn('user_id', $this->members()->select('users.id'))->limit(2)->get();
            if ($loan->count() !== 1) {
                return $this->say($this->text('no_such_loan'));
            }
            $command += ['loan' => $loan[0]->id, 'member' => $loan[0]->user_id];

            return $this->go($command);
        }

        if ($said->names || $said->code || $said->phone) {
            [$found, $sure] = $this->named($said);
            if ($found->isEmpty()) {
                return $this->say($this->text($this->role === 'collector' ? 'nobody_in_zone' : 'nobody', ['name' => $said->names ? implode(' ', $said->names) : ($said->code ?? $said->phone)]));
            }
            // Only reading: one person found is shown at once, the name is on the answer
            if ($found->count() > 1 || (! $sure && $do !== 'find')) {
                return $this->choose('member', $command, $found->map(fn (User $member) => [$member->id, "{$member->name} ({$member->membership_number})"])->all(), $this->text($sure ? 'which_member' : 'did_you_mean'));
            }

            return $this->go(['member' => $found->first()->id] + $command);
        }

        // "9500" alone is for the person just shown; a decision is never guessed this way
        if (in_array($do, ['repay', 'deposit', 'withdraw', 'find', 'card', 'booklet'], true) && $this->chat['member']) {
            $command['member'] = $this->chat['member'];
        }

        return $this->go($command);
    }

    private function members()
    {
        return $this->role === 'collector' ? $this->ownMembers()
            : User::inCurrentSacco()->where('status', 'active')->whereHas('roles', fn ($roles) => $roles->where('name', 'member'));
    }

    /** @return array{0: Collection, 1: bool} the people found, and whether the words name them exactly */
    private function named(Sentence $said): array
    {
        $members = fn () => $this->members()->orderBy('name')->orderBy('id');
        if ($said->code) {
            return [$members()->withCode($said->code)->limit(10)->get(), true];
        }
        if ($said->phone) {
            return [$members()->withPhone($said->phone)->limit(10)->get(), true];
        }

        $levels = $members()->get(['users.id', 'users.name', 'users.membership_number'])->groupBy(fn (User $member) => Sentence::naming($said->names, $member->name));
        $found = $levels->get(2) ?? $levels->get(1) ?? null;
        if ($found) {
            return [$found->take(10)->values(), $levels->has(2)];
        }

        // One word is unknown: show who has the others, and let the person choose
        $near = ($levels->get(0) ?? collect())->filter(fn (User $member) => collect($said->names)->contains(fn (string $name) => Sentence::naming([$name], $member->name) === 2));

        return [$near->take(10)->values(), false];
    }

    // ---------- the conversation

    /** The answer to the last question; null when the person talks about something else. */
    private function reply(string $text, string $word): ?string
    {
        $ask = $this->chat['ask'];
        $command = $this->chat['command'] ?? [];

        if ($ask === 'confirm') {
            if (in_array($word, self::YES, true)) {
                return $this->confirm($command);
            }
            if (in_array($word, self::NO, true)) {
                $this->forget();

                return $this->text('cancelled');
            }
            // "No, it was savings": the mistake is corrected before it is saved
            $other = ['remboursement' => 'repay', 'rembourse' => 'repay', 'epargne' => 'deposit', 'depot' => 'deposit'][$word] ?? null;
            if ($other && in_array($command['do'], ['repay', 'deposit'], true)) {
                return $this->start(['do' => $other] + array_intersect_key($command, ['member' => 1, 'amount' => 1]), new Sentence(''));
            }
            $this->chat['ask'] = $this->chat['command'] = null;

            return ctype_digit($word) && strlen($word) < 3 ? $this->say($this->text('cancelled')) : null;
        }
        if ($word === '0' || in_array($word, ['annuler', 'annule', 'non'], true)) {
            $this->forget();

            return $this->text('cancelled');
        }
        if (isset($this->chat['options'])) {
            $chosen = ctype_digit($word) && strlen($word) < 3 ? ($this->chat['options'][(int) $word - 1] ?? null) : null;
            if ($chosen) {
                return $this->go([$ask => $chosen] + $command);
            }
            if (ctype_digit($word) && strlen($word) < 3) {
                return $this->text('choose_number');
            }
            $this->chat['ask'] = $this->chat['command'] = null;

            return null;
        }
        if ($ask === 'amount') {
            $said = new Sentence($text);
            if ($said->foreign || $said->otherDay || $said->severalAmounts || $said->amount === null) {
                if ($said->names || $said->meanings) {
                    $this->chat['ask'] = $this->chat['command'] = null;

                    return null;
                }

                return $this->text('amount_again');
            }
            if ($said->names) {
                return null; // another person and another amount
            }

            return $this->go(['amount' => $said->amount] + $command);
        }
        if ($ask === 'reason') {
            return mb_strlen($text) < 3 ? $this->text('ask_reason') : $this->go(['reason' => Str::limit($text, 480)] + $command);
        }

        return null;
    }

    /** Asks for what is missing, then for a yes. */
    private function go(array $command): string
    {
        $do = $command['do'];
        $member = isset($command['member']) ? $this->members()->with('zone')->find($command['member']) : null;
        if (isset($command['member']) && ! $member) {
            return $this->say($this->text('nobody_now'));
        }
        if ($do === 'find') {
            return $member ? $this->show($member) : $this->say($this->text('ask_name'));
        }
        if (isset(self::STATUSES[$do])) {
            return $this->decide($command, $member);
        }
        if (in_array($do, ['saving_yes', 'saving_no'], true)) {
            return $this->decideSaving($command, $member);
        }
        if (! $member) {
            return $this->say($this->text('ask_name'));
        }
        $this->chat['member'] = $member->id;

        return match ($do) {
            'repay' => $this->repay($command, $member),
            'deposit', 'withdraw' => $this->save($command, $member),
            'card', 'booklet' => $this->sell($command, $member),
            'message' => $this->ask('confirm', $command, $this->text('confirm_message', ['name' => $member->name, 'text' => $command['text']]) . $this->yesOrNo('send')),
        };
    }

    private function repay(array $command, User $member): string
    {
        $loans = $this->loansOf($member);
        if (isset($command['loan'])) {
            $loans = $loans->where('id', $command['loan'])->values();
        }
        if ($loans->isEmpty()) {
            return $this->say($this->text($this->role === 'treasurer' ? 'no_loan_entrusted' : 'no_loan', ['name' => $member->name]));
        }
        if ($loans->count() > 1) {
            return $this->choose('loan', $command, $loans->map(fn (LoanApplication $loan) => [$loan->id, "{$loan->application_number}, " . $this->text('left', ['amount' => Notifier::money($this->owed(collect([$loan]))['total'])])])->all(), $this->text('which_loan', ['name' => $member->name]));
        }
        $loan = $loans->first();
        $owed = $this->owed($loans);
        if (empty($command['amount'])) {
            return $this->ask('amount', ['loan' => $loan->id] + $command, $this->text('ask_repayment', ['name' => $member->name, 'due' => Notifier::money($owed['due']), 'total' => Notifier::money($owed['total'])]));
        }
        // Penalties are only taken by the collectors, like on the site
        $most = $this->role === 'collector' ? $owed['total'] : $owed['remaining'];
        if ($command['amount'] > $most) {
            return $this->ask('amount', ['loan' => $loan->id] + $command, $this->text('too_much', ['amount' => Notifier::money($command['amount']), 'name' => $member->name, 'most' => Notifier::money($most)]));
        }

        $already = PaymentTransaction::completed()->where('user_id', $member->id)->where('payment_type', 'loan_repayment')->whereDate('created_at', today())->with('recorder')->latest('id')->first();

        return $this->ask('confirm', ['loan' => $loan->id] + $command, $this->text('confirm_repay', [
            'name' => $member->name, 'number' => $member->membership_number ?? '-', 'loan' => $loan->application_number, 'amount' => Notifier::money($command['amount']),
            'due' => Notifier::money($owed['due']), 'left' => Notifier::money($owed['total'] - $command['amount']),
        ]) . ($already ? "\n\n" . $this->text('already', ['amount' => Notifier::money($already->amount), 'time' => $already->created_at->format('H:i'), 'by' => $already->recorder?->name ?? '-']) : '')
            . $this->yesOrNo('save') . (offers('savings') ? "\n" . $this->text('or_savings') : ''));
    }

    private function save(array $command, User $member): string
    {
        $balance = (float) $member->total_savings;
        $deposit = $command['do'] === 'deposit';
        if (empty($command['amount'])) {
            return $this->ask('amount', $command, $this->text($deposit ? 'ask_deposit' : 'ask_withdrawal', ['name' => $member->name, 'balance' => Notifier::money($balance)]));
        }
        if (! $deposit && $command['amount'] > $balance) {
            return $this->say($this->text('not_enough', ['name' => $member->name, 'balance' => Notifier::money($balance)]));
        }
        $loans = $deposit && offers('credit') ? $this->loansOf($member) : collect();
        $already = SavingsTransaction::where('user_id', $member->id)->where('transaction_type', $deposit ? 'deposit' : 'withdrawal')->where('status', '!=', 'rejected')->whereDate('created_at', today())->with('recorder')->latest('id')->first();

        return $this->ask('confirm', $command, $this->text($deposit ? 'confirm_deposit' : 'confirm_withdrawal', [
            'name' => $member->name, 'number' => $member->membership_number ?? '-', 'amount' => Notifier::money($command['amount']),
            'after' => Notifier::money($balance + ($deposit ? 1 : -1) * $command['amount']),
        ]) . ($already ? "\n\n" . $this->text('already', ['amount' => Notifier::money($already->amount), 'time' => $already->created_at->format('H:i'), 'by' => $already->recorder?->name ?? '-']) : '')
            . ($loans->isNotEmpty() ? "\n\n" . $this->text('has_loan', ['left' => Notifier::money($this->owed($loans)['total'])]) : '')
            . $this->yesOrNo('save') . ($loans->isNotEmpty() ? "\n" . $this->text('or_repayment') : ''));
    }

    private function sell(array $command, User $member): string
    {
        $card = $command['do'] === 'card';
        $price = $card ? (float) $this->user->sacco->cardSettings()['price'] : (float) $this->user->sacco->bookletPrice();
        if ($card && $price <= 0) {
            return $this->say(__('mk_no_price'));
        }
        $values = ['name' => $member->name, 'price' => Notifier::money($price)];
        if ($card) {
            // A lost card or a renewal changes what is due: it is decided on the page
            if ($member->card) {
                return $this->say($this->text('has_card', $values + ['date' => $member->card->expires_at->format('d/m/Y'), 'url' => route('admin.cards.create', ['user_id' => $member->id])]));
            }

            return $this->ask('confirm', $command + ['price' => $price], $this->text('confirm_card', $values) . $this->yesOrNo('save'));
        }

        $loans = $member->loanApplications()->whereIn('status', LoanBooklet::LOANS)->with('booklet')->latest('id')->get()->reject(fn ($loan) => $loan->booklet);
        if (isset($command['loan'])) {
            $loans = $loans->where('id', $command['loan']);
        }
        if ($loans->isEmpty()) {
            return $this->say($this->text('no_booklet', $values));
        }
        if ($loans->count() > 1) {
            return $this->choose('loan', $command, $loans->values()->map(fn (LoanApplication $loan) => [$loan->id, $loan->application_number])->all(), $this->text('which_loan', $values));
        }

        return $this->ask('confirm', ['loan' => $loans->first()->id, 'price' => $price] + $command, $this->text('confirm_booklet', $values + ['loan' => $loans->first()->application_number]) . $this->yesOrNo('save'));
    }

    private function requestsFor(string $do)
    {
        return LoanApplication::whereIn('status', self::STATUSES[$do])->where('incomplete', false)
            ->when($this->role === 'treasurer', fn ($loans) => $loans->where('treasurer_id', $this->user->id))->with('user')->orderBy('id');
    }

    private function decide(array $command, ?User $member): string
    {
        $do = $command['do'];
        $found = $this->requestsFor($do)->when($member, fn ($loans) => $loans->where('user_id', $member->id))->when($command['loan'] ?? null, fn ($loans, $id) => $loans->whereKey($id))->limit(10)->get();
        if ($found->isEmpty()) {
            return $this->say($this->text($member ? 'no_request_of' : 'no_request', ['name' => $member?->name]));
        }
        if ($found->count() > 1 || (! $member && ! isset($command['loan']))) {
            return $this->choose('loan', $command, $found->map(fn (LoanApplication $loan) => [$loan->id, "{$loan->user?->name}, {$loan->application_number}, " . Notifier::money($loan->amount_approved ?? $loan->amount_applied)])->all(), $this->text("which_{$do}"));
        }
        $loan = $found->first();
        $command = ['loan' => $loan->id, 'member' => $loan->user_id] + $command;
        if (in_array($do, ['reject', 'return', 'verify'], true) && empty($command['reason'])) {
            return $this->ask('reason', $command, $this->facts($loan) . "\n\n" . $this->text($do === 'verify' ? 'ask_note' : 'ask_reason'));
        }
        if ($do === 'entrust') {
            $treasurers = User::inCurrentSacco()->where('status', 'active')->whereHas('roles', fn ($roles) => $roles->where('name', 'treasurer'))->orderBy('name')->get();
            $treasurers = isset($command['treasurer']) ? $treasurers->where('id', $command['treasurer'])->values() : $treasurers;
            if ($treasurers->isEmpty()) {
                return $this->say($this->text('no_treasurer'));
            }
            if ($treasurers->count() > 1) {
                return $this->choose('treasurer', $command, $treasurers->map(fn (User $treasurer) => [$treasurer->id, $treasurer->name])->all(), $this->text('which_treasurer'));
            }
            $command['treasurer'] = $treasurers->first()->id;
        }
        if ($do === 'approve' && $loan->amortization_method !== 'pato_ndogo') {
            return $this->say($this->text('approve_on_site', ['url' => route('admin.loans.show', $loan)]));
        }

        return $this->ask('confirm', $command + ['seen' => $this->mark($loan)], $this->text("confirm_{$do}", ['treasurer' => isset($command['treasurer']) ? $treasurers->first()->name : '', 'reason' => $command['reason'] ?? ''])
            . "\n" . $this->facts($loan) . $this->yesOrNo('confirm'));
    }

    /** What the person read before saying yes; if it changed meanwhile, the question is asked again. */
    private function mark(LoanApplication $loan): string
    {
        return md5(json_encode([$loan->status, $loan->amount_applied, $loan->amount_approved, $loan->duration_value, $loan->repayment_frequency, $loan->adjusted_daily_amount, $loan->treasurer_id]));
    }

    private function facts(LoanApplication $loan): string
    {
        $payment = (float) ($loan->adjusted_daily_amount ?: $loan->monthly_repayment ?: $loan->theoretical_daily_amount);

        return $this->text('facts', [
            'name' => $loan->user?->name ?? '-', 'loan' => $loan->application_number, 'amount' => Notifier::money($loan->amount_approved ?? $loan->amount_applied),
            'status' => translate_status($loan->status), 'guarantors' => $loan->guarantors()->count(), 'documents' => $loan->documents()->count(),
        ]) . ($payment > 0 && $loan->duration_value ? "\n" . $this->text('terms', ['payment' => Notifier::money($payment), 'count' => $loan->duration_value, 'total' => Notifier::money($payment * $loan->duration_value)]) : '')
            . "\n" . route($this->role === 'treasurer' ? 'treasurer.verifications.show' : 'admin.loans.show', $loan);
    }

    private function decideSaving(array $command, ?User $member): string
    {
        $found = SavingsTransaction::where('status', 'pending')->when($member, fn ($query) => $query->where('user_id', $member->id))->when($command['saving'] ?? null, fn ($query, $id) => $query->whereKey($id))->with(['user', 'recorder'])->orderBy('id')->limit(10)->get();
        if ($found->isEmpty()) {
            return $this->say($this->text('no_saving'));
        }
        $line = fn (SavingsTransaction $saving) => $this->text("saving_{$saving->transaction_type}", ['amount' => Notifier::money($saving->amount), 'name' => $saving->user?->name ?? '-', 'by' => $saving->recorder?->name ?? '-', 'date' => $saving->transaction_date->format('d/m/Y')]);
        if ($found->count() > 1 || (! $member && ! isset($command['saving']))) {
            return $this->choose('saving', $command, $found->map(fn (SavingsTransaction $saving) => [$saving->id, $line($saving)])->all(), $this->text('which_saving'));
        }
        $command['saving'] = $found->first()->id;
        if ($command['do'] === 'saving_no' && empty($command['reason'])) {
            return $this->ask('reason', $command, $line($found->first()) . "\n\n" . $this->text('ask_reason'));
        }

        return $this->ask('confirm', $command, $this->text("confirm_{$command['do']}") . "\n" . $line($found->first()) . (isset($command['reason']) ? "\n" . $this->text('reason', ['reason' => $command['reason']]) : '') . $this->yesOrNo('confirm'));
    }

    // ---------- doing it, with the pages of the site

    private function confirm(array $command): string
    {
        $this->forget();
        if (now()->timestamp - ($command['at'] ?? 0) > self::TO_CONFIRM * 60) {
            return $this->text('too_late');
        }
        // Two "yes" in a row do it once
        if (! Cache::add("wa-work:done:{$command['token']}", 1, now()->addDay())) {
            return $this->text('done_already');
        }

        $member = isset($command['member']) ? $this->members()->find($command['member']) : null;
        if (isset($command['member']) && ! $member) {
            return $this->text('nobody_now');
        }
        $loan = isset($command['loan']) ? LoanApplication::find($command['loan']) : null;
        if (isset($command['seen']) && (! $loan || $this->mark($loan) !== $command['seen'])) {
            return $this->text('changed');
        }

        try {
            $response = $this->run($command, $member, $loan);
        } catch (ValidationException $e) {
            return $this->text('refused', ['reason' => $e->validator->errors()->first()]);
        } catch (HttpExceptionInterface $e) {
            return $this->text('refused', ['reason' => $e->getMessage() ?: $this->text('not_yours')]);
        } catch (\Throwable $e) {
            report($e);

            return $this->text('failed');
        }

        $session = $response->getSession();
        $error = $session->get('error') ?: $session->get('errors')?->first();
        $success = $session->get('success');
        $session->forget(['error', 'errors', 'success', '_old_input']);
        if ($error || ! $success) {
            return $error ? $this->text('refused', ['reason' => $error]) : $this->text('failed');
        }

        return trim("✅ {$success}\n" . match ($command['do']) {
            'repay' => "{$member->name} : " . Notifier::money($command['amount']) . "\n" . $this->text('left', ['amount' => Notifier::money(LoanApplication::with('repayments')->find($loan->id)->collectionSummary()['total'])]),
            'deposit', 'withdraw' => "{$member->name} : " . Notifier::money($command['amount']) . "\n" . $this->text('balance', ['amount' => Notifier::money($member->fresh()->total_savings)]),
            'approve' => $this->text('then_disburse', ['name' => $member->name]),
            'booklet', 'card' => $this->text('print', ['url' => route('admin.cards.create', ['user_id' => $member->id])]),
            default => $member?->name ?? '',
        });
    }

    private function run(array $command, ?User $member, ?LoanApplication $loan): RedirectResponse
    {
        $note = $this->text('by_whatsapp');
        $amount = $command['amount'] ?? null;
        $saving = isset($command['saving']) ? SavingsTransaction::findOrFail($command['saving']) : null;

        return match ($command['do']) {
            'repay' => $this->call([['admin' => PaymentController::class, 'treasurer' => RepaymentController::class, 'collector' => CollectorController::class][$this->role], $this->role === 'collector' ? 'processCollection' : 'process'], [
                'user_id' => $member->id, 'loan_id' => $loan->id, 'repayment_ids' => $this->installments($member, $loan), 'amount' => $amount, 'payment_method' => 'cash', 'notes' => $note,
            ]),
            'deposit', 'withdraw' => $this->call(match ($this->role) {
                'admin' => [SavingsController::class, 'store'], 'treasurer' => [TreasurerSavingsController::class, 'store'], 'collector' => [CollectorController::class, 'storeSavings'],
            }, [
                'user_id' => $member->id, 'member_id' => $member->id, 'transaction_type' => $command['do'] === 'deposit' ? 'deposit' : 'withdrawal', 'amount' => $amount, 'transaction_date' => today()->toDateString(),
                'payment_method' => 'cash', 'notes' => $note, 'status' => $this->role === 'collector' ? 'completed' : 'approved',
            ]),
            'card' => $this->call([CardController::class, 'store'], ['user_id' => $member->id, 'items' => ['card'], 'price' => $command['price'], 'payment_method' => 'cash']),
            'booklet' => $this->call([CardController::class, 'store'], ['user_id' => $member->id, 'items' => ['booklet'], 'booklet_price' => $command['price'], 'loan_id' => $loan->id, 'payment_method' => 'cash']),
            'message' => $this->call([NotificationController::class, 'send'], ['title' => $this->text('message_title', ['sacco' => $this->user->sacco->name]), 'message' => $command['text'], 'type' => 'admin_message', 'recipient_type' => 'specific', 'recipients' => [$member->id]]),
            // The question names them: who says yes has checked them
            'verify' => $this->call([LoanVerificationController::class, 'verify'], ['verification_notes' => "{$command['reason']} ({$note})", 'guarantors_verified' => 1, 'collateral_verified' => 1, 'documents_verified' => 1], ['loan' => $loan]),
            'return' => $this->call([LoanVerificationController::class, 'reject'], ['rejection_reason' => $command['reason']], ['loan' => $loan]),
            'entrust' => $this->call([LoanController::class, 'assignTreasurer'], ['treasurer_id' => $command['treasurer']], ['loan' => $loan]),
            'approve' => $this->call([LoanController::class, 'approve'], [
                'amount_approved' => $loan->amount_applied, 'interest_rate' => $loan->interest_rate, 'duration_value' => $loan->duration_value, 'repayment_frequency' => $loan->repayment_frequency ?? 'daily',
                'amortization_method' => $loan->amortization_method, 'adjusted_daily_amount' => $loan->adjusted_daily_amount, 'apply_late_penalty' => (int) $loan->apply_late_penalty,
                'late_penalty_amount' => $loan->late_penalty_amount ?? LoanRequest::PENALTY, 'approval_notes' => $note,
            ], ['loan' => $loan]),
            'reject' => $this->call([LoanController::class, 'reject'], ['rejection_reason' => $command['reason']], ['loan' => $loan]),
            'disburse' => $this->call([LoanController::class, 'disburse'], ['disbursement_method' => 'cash', 'disbursement_notes' => $note], ['loan' => $loan]),
            'saving_yes' => $this->call([SavingsController::class, 'approve'], [], ['saving' => $saving]),
            'saving_no' => $this->call([SavingsController::class, 'reject'], ['rejection_reason' => $command['reason']], ['saving' => $saving]),
        };
    }

    private function call(array $action, array $data, array $models = []): RedirectResponse
    {
        session()->forget(['error', 'errors', 'success']);
        $request = Request::create('/', 'POST', $data);
        $request->setUserResolver(fn () => $this->user);

        return app()->call([app($action[0]), $action[1]], ['request' => $request] + $models);
    }

    /** The installments ticked by the page: what is late or due today, else the next one. The rest of the amount is carried over. */
    private function installments(User $member, LoanApplication $loan): array
    {
        $open = ($this->loansOf($member)->firstWhere('id', $loan->id)?->repayments ?? collect())
            ->filter(fn ($repayment) => $this->role === 'collector' ? $repayment->collectable_amount > 0 : $repayment->status !== 'paid')->values();

        return $open->filter(fn ($repayment) => $repayment->due_date <= today())->pluck('id')->all() ?: $open->take(1)->pluck('id')->all();
    }

    private function loansOf(User $member): Collection
    {
        return $this->loansToCollect($member->id)
            ->when($this->role === 'treasurer', fn ($loans) => $loans->where('treasurer_id', $this->user->id))
            ->filter(fn (LoanApplication $loan) => $this->owed(collect([$loan]))[$this->role === 'collector' ? 'total' : 'remaining'] > 0)->values();
    }

    // ---------- answers that only read

    private function show(User $member): string
    {
        $this->chat['member'] = $member->id;
        $lines = [$this->text('member', ['name' => $member->name, 'number' => $member->membership_number ?? '-', 'phone' => $member->phone_number ?: '-', 'zone' => $member->zone?->name ?? '-'])];
        if (offers('savings')) {
            $lines[] = $this->text('balance', ['amount' => Notifier::money($member->total_savings)]);
        }
        $loans = offers('credit') ? $this->loansToCollect($member->id) : collect();
        foreach ($loans as $loan) {
            $owed = $this->owed(collect([$loan]));
            $lines[] = "\n" . $this->text('loan', ['loan' => $loan->application_number, 'paid' => Notifier::money($owed['paid']), 'left' => Notifier::money($owed['total']), 'due' => Notifier::money($owed['due'])])
                . ($owed['late_days'] ? "\n" . $this->text('late_since', ['days' => $owed['late_days']]) : '')
                . (! $owed['late_days'] && $owed['next'] ? "\n" . $this->text('next', ['date' => $owed['next']->format('d/m/Y')]) : '');
        }
        $waiting = LoanApplication::where('user_id', $member->id)->whereIn('status', ['pending', 'under_verification', 'verified', 'approved'])->orderBy('id')->get();
        foreach ($waiting as $loan) {
            $lines[] = "\n{$loan->application_number} : " . translate_status($loan->status) . ', ' . Notifier::money($loan->amount_approved ?? $loan->amount_applied);
        }
        if ($last = PaymentTransaction::completed()->where('user_id', $member->id)->where('payment_type', 'loan_repayment')->latest('payment_date')->latest('id')->first()) {
            $lines[] = "\n" . $this->text('last', ['amount' => Notifier::money($last->amount), 'date' => $last->payment_date->format('d/m/Y')]);
        }
        if ($loans->isNotEmpty() && $this->may(self::MAY['repay'])) {
            $lines[] = "\n" . $this->text('hint_amount');
        }

        return $this->say(implode("\n", $lines));
    }

    private function people(string $which): string
    {
        if (! offers('credit')) {
            return $this->say(__('fs_not_offered'));
        }
        $members = $this->members()->select('users.id');
        $clients = LoanApplication::whereIn('user_id', $members)->collectable(LoanApplication::RUNNING)
            ->with(['user', 'repayments' => fn ($repayments) => $repayments->orderBy('due_date')->orderBy('installment_number')])->get()
            ->each(fn ($loan) => $this->withPenalties($loan))->groupBy('user_id')
            ->map(fn ($loans) => ['member' => $loans->first()->user] + $this->owed($loans))
            ->filter(fn (array $client) => $which === 'late' ? $client['late_days'] > 0 : $client['due'] > 0)
            ->sortByDesc('late_days')->values();
        if ($clients->isEmpty()) {
            return $this->say($this->text("none_{$which}"));
        }

        $text = $this->text($which, ['count' => $clients->count(), 'amount' => Notifier::money($clients->sum('due'))]);
        $options = $clients->take(self::LINES)->map(fn (array $client) => [$client['member']->id, $client['member']->name . ' : *' . Notifier::money($client['due']) . '*' . ($client['late_days'] ? ', ' . $this->text('days', ['days' => $client['late_days']]) : '')])->all();

        return $this->choose('member', ['do' => 'find'], $options, $text, $clients->count() > self::LINES ? $this->text('more', ['count' => $clients->count() - self::LINES]) . "\n" . $this->text('open_one') : $this->text('open_one'));
    }

    private function cash(): string
    {
        $all = $this->may(['admin', 'boss']);
        $sums = (new CollectedMoney($all ? null : $this->user))->between(today()->toDateString(), today()->toDateString());

        return $this->say($this->text($all ? 'cash_all' : 'cash_mine', ['date' => today()->format('d/m/Y')] + array_map(Notifier::money(...), $sums)));
    }

    private function situation(): string
    {
        return $this->say(match (true) {
            $this->may(['admin', 'boss', 'treasurer']) && offers('credit') => app(LoanSituation::class)->now($this->user),
            default => $this->text('ask_name'),
        });
    }

    private function requests(): string
    {
        if (! $this->may(['admin', 'treasurer'])) {
            return $this->say($this->text('not_yours'));
        }
        $blocks = [];
        foreach ($this->role === 'admin' ? ['pending' => 'entrust', 'under_verification' => null, 'verified' => 'approve', 'approved' => 'disburse'] : ['under_verification' => 'verify'] as $status => $do) {
            $loans = LoanApplication::where('status', $status)->when($this->role === 'treasurer', fn ($query) => $query->where('treasurer_id', $this->user->id))->with('user')->orderBy('id')->get();
            if ($loans->isNotEmpty()) {
                $blocks[] = $this->text("requests_{$status}", ['count' => $loans->count()]) . "\n"
                    . $loans->take(10)->map(fn (LoanApplication $loan) => "- {$loan->user?->name}, {$loan->application_number}, " . Notifier::money($loan->amount_approved ?? $loan->amount_applied) . ($loan->incomplete ? ' (' . $this->text('incomplete') . ')' : ''))->implode("\n")
                    . ($do ? "\n" . $this->text("how_{$do}") : '');
            }
        }
        if ($this->role === 'admin' && offers('savings') && ($count = SavingsTransaction::where('status', 'pending')->count())) {
            $blocks[] = $this->text('requests_savings', ['count' => $count]);
        }

        return $this->say(implode("\n\n", $blocks) ?: $this->text('no_request'));
    }

    private function menu(): string
    {
        return $this->say($this->text('hello', ['name' => strtok($this->user->name, ' '), 'role' => __($this->role), 'sacco' => $this->user->sacco->name]) . "\n\n" . $this->examples());
    }

    private function examples(): string
    {
        $lines = [
            $this->may(self::MAY['repay']) && offers('credit') ? 'repay' : null,
            $this->may(self::MAY['deposit']) && offers('savings') ? 'savings' : null,
            'find', offers('credit') ? 'lists' : null, 'cash',
            $this->may(['admin', 'treasurer']) && offers('credit') ? "decide_{$this->role}" : null,
            $this->may(['admin']) ? 'admin' : null,
            $this->may(['admin', 'boss']) ? 'report' : null,
        ];

        return collect($lines)->filter()->map(fn (string $line) => $this->text("menu_{$line}"))->implode("\n") . "\n\n" . $this->text('menu_end')
            . (PhoneCodes::members($this->phone)->isNotEmpty() ? "\n" . $this->text('menu_personal') : '');
    }

    // ---------- small tools

    private function may(array $roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    /** @param  array<int, array{0: int, 1: string}>  $options */
    private function choose(string $field, array $command, array $options, string $question, ?string $end = null): string
    {
        $this->chat['options'] = array_column($options, 0);

        return $this->ask($field, $command, "{$question}\n" . collect($options)->map(fn (array $option, int $i) => Bot::number($i + 1) . " {$option[1]}")->implode("\n") . "\n\n" . ($end ?? $this->text('choose_number')), true);
    }

    private function ask(string $field, ?array $command, string $question, bool $options = false): string
    {
        if (! $options) {
            unset($this->chat['options']);
        }
        if ($field === 'confirm') {
            $command = ['token' => Str::random(20), 'at' => now()->timestamp] + $command;
        }
        $this->chat = ['ask' => $field, 'command' => $command] + $this->chat;
        $this->keep();

        return $question;
    }

    private function say(string $answer): string
    {
        $this->forget();

        return $answer;
    }

    /** The question is over; the person we talk about stays. */
    private function forget(): void
    {
        unset($this->chat['options']);
        $this->chat['ask'] = $this->chat['command'] = null;
        $this->keep();
    }

    private function keep(): void
    {
        Cache::put($this->key(), $this->chat, now()->addMinutes(self::MINUTES));
    }

    private function key(): string
    {
        return "wa-work:chat:{$this->phone}";
    }

    private function yesOrNo(string $yes): string
    {
        return "\n\n" . $this->text("yes_{$yes}") . "\n" . $this->text('no');
    }

    private function text(string $key, array $values = []): string
    {
        return __("wk_{$key}", $values, Notifier::LOCALE);
    }
}
