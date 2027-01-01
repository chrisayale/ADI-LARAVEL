<?php

namespace App\Services\WhatsApp;

use App\Models\LoanApplication;
use App\Models\LoanGuarantor;
use App\Models\LoanRepayment;
use App\Models\MemberNotification;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\Zone;
use App\Services\StaffAccess;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Announces on WhatsApp what happens on the site. Messages are only written down here;
 * the command whatsapp:send delivers them, so that WhatsApp never slows down a payment.
 */
class Notifier
{
    // Always French, like the letters of the SACCO: nobody chooses a language on WhatsApp
    public const LOCALE = 'fr';

    private const DAYS_BEFORE = [3, 1, 0];

    private const LAST_LATE_DAY = 63;

    /** Announce what the application saves. Called once, when it starts. */
    public static function listen(): void
    {
        $announce = function (string $method, $model) {
            // Once the whole operation is saved, and never at its expense
            DB::afterCommit(fn () => rescue(fn () => app(self::class)->$method($model)));
        };

        MemberNotification::created(fn ($model) => $announce('notification', $model));
        PaymentTransaction::created(fn ($model) => $announce('payment', $model));
        SavingsTransaction::created(fn ($model) => $announce('savings', $model));
        SavingsTransaction::updated(fn ($model) => $model->wasChanged('status') ? $announce('savings', $model) : null);
        LoanApplication::created(fn ($model) => $announce('loan', $model));
        LoanApplication::updated(fn ($model) => $model->wasChanged(['status', 'incomplete']) ? $announce('loan', $model) : null);
        LoanApplication::updated(fn ($model) => $model->wasChanged('treasurer_id') && $model->treasurer_id && $model->status === 'under_verification' ? $announce('entrusted', $model) : null);
        // A new member gets the role after the account: the pages that create one call welcome()
        User::updated(fn ($model) => $model->wasChanged('status') && $model->status === 'active' ? $announce('welcome', $model) : null);
        User::updated(fn ($model) => $model->wasChanged(['phone_number', 'password', 'pin_code']) ? $announce('renewWelcome', $model) : null);
        User::updated(fn ($model) => $model->wasChanged('zone_id') ? $announce('movedToZone', $model) : null);
    }

    public static function money(float|string $amount): string
    {
        $amount = round((float) $amount, 2);

        return number_format($amount, floor($amount) === $amount ? 0 : 2, ',', ' ') . ' CDF';
    }

    public function notification(MemberNotification $notification): void
    {
        $this->queue($notification->user, "notification:{$notification->id}", "*{$notification->title}*\n\n{$notification->message}");
    }

    public function payment(PaymentTransaction $payment): void
    {
        if ($payment->payment_type === 'loan_disbursement') {
            $this->queue($payment->user, "payment:{$payment->id}", $this->text('wa_disbursed', ['amount' => self::money($payment->amount)]));

            return;
        }

        if ($payment->payment_type === 'card_fee') {
            $this->queue($payment->user, "payment:{$payment->id}", $this->text('wa_card_paid', [
                'amount' => self::money($payment->amount), 'receipt' => $payment->receipt_number, 'date' => $payment->memberCard->expires_at->format('d/m/Y'),
            ]));

            return;
        }

        if ($payment->payment_type === 'booklet_fee') {
            $this->queue($payment->user, "payment:{$payment->id}", $this->text('wa_booklet_paid', [
                'amount' => self::money($payment->amount), 'receipt' => $payment->receipt_number, 'number' => $payment->booklet->loanApplication->application_number,
            ]));

            return;
        }

        $loan = $payment->payment_type === 'loan_repayment' ? $payment->loanRepayment?->loanApplication : null;
        if (! $loan) {
            return;
        }
        $left = $loan->load('repayments')->collectionSummary()['total'];

        $this->queue($payment->user, "payment:{$payment->id}", $this->text('wa_payment', [
            'amount' => self::money($payment->amount),
            'receipt' => $payment->receipt_number,
            'left' => $left > 0 ? $this->text('wa_left', ['amount' => self::money($left)]) : $this->text('wa_fully_paid'),
        ]));
        $this->guarantors($loan, "payment:{$payment->id}", 'wa_g_payment', [
            'amount' => self::money($payment->amount),
            'left' => $left > 0 ? $this->text('wa_left', ['amount' => self::money($left)]) : $this->text('wa_g_fully_paid'),
        ]);
    }

    public function savings(SavingsTransaction $transaction): void
    {
        $this->queue($transaction->user, "savings:{$transaction->id}:{$transaction->status}", $this->text("wa_{$transaction->transaction_type}_{$transaction->status}", [
            'amount' => self::money($transaction->amount),
            'balance' => self::money($transaction->user->total_savings),
        ]));
    }

    public function loan(LoanApplication $loan): void
    {
        if ($loan->incomplete && $loan->status === 'pending') {
            return; // the bot has just answered; the office completes it first
        }
        if ($loan->status === 'disbursed') {
            $this->zoneLoan($loan);
        }
        // The money itself is announced by payment()
        if (in_array($loan->status, ['pending', 'approved', 'rejected'], true)) {
            $this->queue($loan->user, "loan:{$loan->id}:{$loan->status}", $this->text("wa_loan_{$loan->status}", [
                'number' => $loan->application_number,
                'amount' => self::money($loan->amount_approved ?? $loan->amount_applied),
            ]));
        }
        if (in_array($loan->status, ['under_verification', 'verified'], true)) {
            $this->queue($loan->user, "loan:{$loan->id}:{$loan->status}", $this->text("wa_loan_{$loan->status}", ['number' => $loan->application_number]));
        }
        if ($loan->status === 'completed') {
            // Late penalties may still be owed once the installments are paid
            $left = $loan->load('repayments')->collectionSummary()['total'];
            $this->queue($loan->user, "loan:{$loan->id}:completed", $this->text($left > 0 ? 'wa_loan_completed_left' : 'wa_loan_completed', [
                'number' => $loan->application_number,
                'left' => self::money($left),
            ]));
        }
        if (in_array($loan->status, ['pending', 'approved', 'rejected', 'disbursed'], true)) {
            $this->guarantors($loan, "loan:{$loan->id}:{$loan->status}", "wa_g_{$loan->status}", ['amount' => self::money($loan->amount_approved ?? $loan->amount_applied)]);
        }
    }

    /** Tells the treasurer, on the site and on WhatsApp, that a loan request waits for their check. */
    public function entrusted(LoanApplication $loan): void
    {
        // The WhatsApp message follows from the notification
        MemberNotification::create([
            'user_id' => $loan->treasurer_id,
            'sender_id' => auth()->id(),
            'sacco_id' => $loan->sacco_id,
            'title' => $this->text('wa_entrusted_title'),
            'message' => $this->text('wa_entrusted', [
                'loan' => $loan->application_number,
                'name' => $loan->user?->name ?? '-',
                'number' => $loan->user?->membership_number ?? '-',
                'phone' => $loan->user?->phone_number ?: '-',
                'amount' => self::money($loan->amount_applied),
                'url' => route('treasurer.verifications.show', $loan),
            ]),
            'type' => 'loan_update',
            'data' => [],
        ]);
    }

    /** The account is open. Never the PIN or the password: they are given by hand. */
    public function welcome(User $member): void
    {
        foreach (StaffAccess::ROLES as $role) {
            if ($member->hasRole($role)) {
                $this->welcomeStaff($member, $role);

                return;
            }
        }
        if ($member->hasRole('member')) {
            $this->queue($member, "welcome:{$member->id}", $this->text('wa_welcome', [
                'sacco' => $member->sacco?->name ?? 'ADI',
                'number' => $member->membership_number ?? '-',
                'url' => route('login'),
            ]));
            $this->zoneMember($member, false);
        }
    }

    public function movedToZone(User $member): void
    {
        $this->zoneMember($member, true);
    }

    /** Tells the collectors of the zone that they have one more member to visit. */
    private function zoneMember(User $member, bool $moved): void
    {
        if ($member->status !== 'active' || ! $member->hasRole('member')) {
            return; // told when the account opens
        }

        $loans = LoanApplication::allSaccos()->with('repayments')->where('user_id', $member->id)->collectable(LoanApplication::RUNNING)->get();
        $left = $loans->sum(fn (LoanApplication $loan) => $loan->collectionSummary()['total']);

        $this->collectors($member, function (User $collector, Zone $zone) use ($member, $moved, $left) {
            $event = "zone-member:{$member->id}:{$zone->id}:{$collector->id}:";
            // An account closed and opened again is not a new member of the zone
            if (! $moved && WhatsAppMessage::where('event_key', 'like', "{$event}%")->exists()) {
                return;
            }
            $this->queue($collector, $event . today()->toDateString(), $this->text('wa_zone_member', $this->memberValues($member, $zone))
                . ($left > 0 ? "\n" . $this->text('wa_zone_member_loan', ['left' => self::money($left)]) : ''));
        });
    }

    /** Tells the collectors of the zone of the borrower that a loan starts, with what to collect. */
    private function zoneLoan(LoanApplication $loan): void
    {
        $repayments = $loan->repayments()->orderBy('installment_number')->get();
        if (! $loan->user || $repayments->isEmpty()) {
            return;
        }

        $this->collectors($loan->user, fn (User $collector, Zone $zone) => $this->queue($collector, "zone-loan:{$loan->id}:{$collector->id}", $this->text('wa_zone_loan', $this->memberValues($loan->user, $zone) + [
            'loan' => $loan->application_number,
            'amount' => self::money($loan->amount_approved ?? $loan->amount_applied),
            'count' => $repayments->count(),
            'installment' => self::money($repayments->first()->principal_balance),
            'first' => $repayments->first()->due_date->format('d/m/Y'),
            'last' => $repayments->last()->due_date->format('d/m/Y'),
            'total' => self::money($repayments->sum('principal_balance')),
        ])));
    }

    /** The active collectors of the member's zone, except the one who is doing it. */
    private function collectors(User $member, \Closure $tell): void
    {
        $zone = $member->zone_id ? Zone::allSaccos()->find($member->zone_id) : null;
        $zone?->collectors()->where('status', 'active')->where('users.id', '!=', auth()->id() ?? 0)->get()->each(fn (User $collector) => $tell($collector, $zone));
    }

    private function memberValues(User $member, Zone $zone): array
    {
        return ['zone' => $zone->name, 'name' => $member->name, 'number' => $member->membership_number ?? '-', 'phone' => $member->phone_number ?: '-', 'address' => $member->address ?: '-'];
    }

    /** The access still waits for the first message of the person: a corrected number or a new code changes it. */
    public function renewWelcome(User $user): void
    {
        if (WhatsAppMessage::where('event_key', "welcome:{$user->id}")->where('status', 'pending')->delete()) {
            $this->welcome($user);
        }
    }

    /** The address, the login and a link to choose the PIN or password: the secret itself is never written. */
    private function welcomeStaff(User $user, string $role): void
    {
        $zones = $role === 'collector' ? $user->zones()->orderBy('name')->pluck('zones.name')->implode(', ') : '';

        $this->queue($user, "welcome:{$user->id}", $this->text('wa_staff_welcome', [
            'role' => $this->text($role),
            'sacco' => $user->sacco?->name ?? 'ADI',
            'url' => route('login'),
            'login' => Gateway::number($user->phone_number),
            'email' => $user->email,
            'link' => StaffAccess::link($user),
            'days' => StaffAccess::HOURS / 24,
            'work' => ($zones ? $this->text('wa_staff_zones', ['zones' => $zones]) . "\n" : '') . $this->text("wa_staff_{$role}"),
        ]));
    }

    /**
     * Tells a collector, on the site and on WhatsApp, which zones were given or taken away.
     *
     * @param  array  $changes  what sync() returned
     */
    public function zones(User $collector, array $changes): void
    {
        $names = fn (array $ids) => Zone::allSaccos()->whereKey($ids)->orderBy('name')->pluck('name')->implode(', ');
        $lines = [];
        if ($changes['attached']) {
            $lines[] = $this->text('wa_zones_added', ['zones' => $names($changes['attached'])]);
        }
        if ($changes['detached']) {
            $lines[] = $this->text('wa_zones_removed', ['zones' => $names($changes['detached'])]);
        }
        if (! $lines) {
            return;
        }

        $all = $collector->zones()->orderBy('name')->get();
        $lines[] = $all->isEmpty() ? $this->text('wa_zones_none') : $this->text('wa_zones_now', [
            'zones' => $all->map(fn (Zone $zone) => $this->text('wa_zones_line', [
                'zone' => $zone->name,
                'count' => User::role('member')->where('zone_id', $zone->id)->where('status', 'active')->count(),
            ]))->implode("\n"),
        ]);

        // The WhatsApp message follows from the notification
        MemberNotification::create([
            'user_id' => $collector->id,
            'sender_id' => auth()->id(),
            'sacco_id' => $collector->sacco_id,
            'title' => $this->text('wa_zones_title'),
            'message' => implode("\n\n", $lines),
            'type' => 'system',
            'data' => [],
        ]);
    }

    /**
     * Every morning: installments that are close, and those that are late. One message per
     * loan and per day at most, whatever it holds: too many messages get the number blocked.
     */
    public function reminders(): int
    {
        if (! Gateway::enabled()) {
            return 0;
        }

        $count = 0;
        LoanApplication::allSaccos()->with(['user.sacco', 'repayments'])->whereIn('status', LoanApplication::RUNNING)
            ->chunkById(200, function ($loans) use (&$count) {
                foreach ($loans as $loan) {
                    $late = $this->late($loan);
                    $event = "reminder:{$loan->id}:" . today()->toDateString();
                    $lines = array_filter([$late ? "{$late}\n" . $this->text('wa_late_advice') : null, $this->due($loan)]);
                    $count += (int) ($lines && $this->queue($loan->user, $event, implode("\n\n", $lines)));
                    // Guarantors only hear about the delays, not about every coming date
                    $count += $late ? $this->guarantors($loan, $event, 'wa_g_late', ['late' => $late]) : 0;
                }
            });

        return $count;
    }

    /** On the first day of the month: savings, loans and next installment of each member. */
    public function statements(): int
    {
        if (! Gateway::enabled()) {
            return 0;
        }

        $count = 0;
        User::role('member')->with('sacco')->where('status', 'active')->where('whatsapp_notifications', true)->whereNotNull('phone_number')
            ->chunkById(200, function ($members) use (&$count) {
                $loans = LoanApplication::allSaccos()->with('repayments')->whereIn('user_id', $members->modelKeys())
                    ->whereIn('status', LoanApplication::RUNNING)->orderBy('id')->get()->groupBy('user_id');

                foreach ($members as $member) {
                    $savings = (float) $member->total_savings;
                    $own = $loans->get($member->id, collect());
                    if ($savings == 0 && $own->isEmpty()) {
                        continue; // nothing to tell
                    }

                    $lines = $own->map(function (LoanApplication $loan) {
                        $next = $this->unpaid($loan)->first(fn (LoanRepayment $repayment) => $repayment->due_date->gte(today()));

                        return $this->text('wa_statement_loan', ['number' => $loan->application_number, 'left' => self::money($loan->collectionSummary()['total'])])
                            . ($next ? "\n" . $this->text('wa_statement_next', ['date' => $next->due_date->format('d/m/Y'), 'amount' => self::money($next->principal_balance)]) : '');
                    })->prepend($this->text('wa_statement', ['date' => today()->format('d/m/Y'), 'savings' => self::money($savings)]));

                    $count += (int) $this->queue($member, "statement:{$member->id}:" . today()->format('Y-m'), $lines->implode("\n\n"));
                }
            });

        return $count;
    }

    private function unpaid(LoanApplication $loan): Collection
    {
        return $loan->repayments->whereIn('status', ['pending', 'partial'])->filter(fn (LoanRepayment $repayment) => $repayment->principal_balance > 0)->sortBy('due_date')->values();
    }

    /** Three days before, the day before and the day itself. */
    private function due(LoanApplication $loan): ?string
    {
        $next = $this->unpaid($loan)->first(fn (LoanRepayment $repayment) => $repayment->due_date->gte(today()));
        $days = $next ? $this->days(today(), $next->due_date) : null;

        return in_array($days, self::DAYS_BEFORE, true)
            ? $this->text("wa_due_{$days}", ['amount' => self::money($next->principal_balance), 'date' => $next->due_date->format('d/m/Y')])
            : null;
    }

    /** One, three and seven days after the oldest unpaid date, then every week for two months. */
    private function late(LoanApplication $loan): ?string
    {
        $late = $this->unpaid($loan)->filter(fn (LoanRepayment $repayment) => $repayment->due_date->lt(today()));
        $days = $late->isEmpty() ? 0 : $this->days($late->first()->due_date, today());
        if (! in_array($days, [1, 3], true) && ($days === 0 || $days % 7 !== 0 || $days > self::LAST_LATE_DAY)) {
            return null;
        }
        $penalties = $loan->collectionSummary()['penalties'];

        return $this->text('wa_late', [
            'count' => $late->count(),
            'date' => $late->first()->due_date->format('d/m/Y'),
            'amount' => self::money($late->sum('principal_balance')),
        ]) . ($penalties > 0 ? "\n" . $this->text('wa_late_penalties', ['amount' => self::money($penalties)]) : '');
    }

    private function days(\DateTimeInterface $from, \DateTimeInterface $to): int
    {
        return (int) round(Carbon::parse($from)->startOfDay()->diffInDays(Carbon::parse($to)->startOfDay()));
    }

    private function text(string $key, array $values = []): string
    {
        return __($key, $values, self::LOCALE);
    }

    /** Writes a message for someone with an account, once per event. */
    public function queue(?User $user, string $event, string $text): bool
    {
        $phone = Gateway::number($user?->phone_number);
        if (! Gateway::enabled() || ! $phone || $user->trashed() || $user->status !== 'active' || ! $user->fresh()?->whatsapp_notifications) {
            return false;
        }

        return $this->write(['user_id' => $user->id], $phone, $user->name, $user->sacco?->name, $event, $text, Bot::enabled() && $user->hasRole('member') ? 'wa_footer' : 'wa_footer_no_bot');
    }

    /**
     * Tells the guarantors of a loan. Their numbers are typed by someone else: until the SACCO has
     * checked them, they only learn that they were named, and whether the request was refused.
     *
     * @return int messages written
     */
    private function guarantors(LoanApplication $loan, string $event, string $key, array $values): int
    {
        if (! Gateway::enabled()) {
            return 0;
        }

        $checked = ! in_array($loan->status, ['pending', 'rejected'], true);
        $borrower = $loan->user;
        $sacco = $borrower?->sacco;
        $text = $this->text($key, $values + [
            'borrower' => $borrower?->name ?? '-',
            'number' => $loan->application_number,
            'sacco' => $sacco?->name ?? 'ADI',
            'contact' => implode("\n", array_filter($sacco?->contact() ?? [])),
        ]);

        return LoanGuarantor::allSaccos()->where('loan_application_id', $loan->id)
            ->when($checked, fn ($query) => $query->where('status', 'approved'), fn ($query) => $query->where('status', '!=', 'rejected'))
            ->orderBy('id')->get()
            ->filter(fn (LoanGuarantor $guarantor) => Gateway::number($guarantor->phone) && Gateway::number($guarantor->phone) !== Gateway::number($borrower?->phone_number))
            ->unique(fn (LoanGuarantor $guarantor) => Gateway::number($guarantor->phone))
            ->reject(fn (LoanGuarantor $guarantor) => DB::table('whatsapp_stops')->where('phone', Gateway::number($guarantor->phone))->exists())
            ->filter(fn (LoanGuarantor $guarantor) => $this->write(['loan_guarantor_id' => $guarantor->id], Gateway::number($guarantor->phone), $guarantor->name,
                $sacco?->name, "{$event}:guarantor:{$guarantor->id}", trim($text), 'wa_footer_no_bot'))
            ->count();
    }

    /** Tells the decision to someone who asked something on WhatsApp and has no account. */
    public function applicant(string $phone, ?string $name, ?string $sacco, string $event, string $key, array $values): bool
    {
        return Gateway::enabled() && ! DB::table('whatsapp_stops')->where('phone', $phone)->exists()
            && $this->write([], $phone, (string) $name, $sacco, $event, trim($this->text($key, $values)), 'wa_footer_no_bot');
    }

    private function write(array $recipient, string $phone, string $name, ?string $sacco, string $event, string $text, string $footer): bool
    {
        $sacco ??= 'ADI';
        $hello = $name === '' ? $this->text('wa_hello_nobody') : $this->text('wa_hello', ['name' => strtok($name, ' ')]);

        return (bool) WhatsAppMessage::insertOrIgnore([
            ...$recipient,
            'phone' => $phone,
            'body' => mb_strimwidth("{$hello}\n\n{$text}", 0, 3500, '…') . "\n\n_{$sacco}_\n" . $this->text($footer),
            'event_key' => $event,
            'status' => 'pending',
            'available_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
