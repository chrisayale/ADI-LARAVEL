<?php

namespace App\Services\WhatsApp;

use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\MemberNotification;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Support\Facades\DB;

/**
 * Announces on WhatsApp what happens on the site. Messages are only written down here;
 * the command whatsapp:send delivers them, so that WhatsApp never slows down a payment.
 */
class Notifier
{
    // Always French, like the letters of the SACCO: nobody chooses a language on WhatsApp
    public const LOCALE = 'fr';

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
        LoanApplication::updated(fn ($model) => $model->wasChanged('status') ? $announce('loan', $model) : null);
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
    }

    public function savings(SavingsTransaction $transaction): void
    {
        if (! in_array($transaction->status, ['approved', 'rejected'], true)) {
            return;
        }

        $this->queue($transaction->user, "savings:{$transaction->id}:{$transaction->status}", $this->text("wa_{$transaction->transaction_type}_{$transaction->status}", [
            'amount' => self::money($transaction->amount),
            'balance' => self::money($transaction->user->total_savings),
        ]));
    }

    public function loan(LoanApplication $loan): void
    {
        // The money itself is announced by payment()
        if (in_array($loan->status, ['approved', 'rejected'], true)) {
            $this->queue($loan->user, "loan:{$loan->id}:{$loan->status}", $this->text("wa_loan_{$loan->status}", [
                'number' => $loan->application_number,
                'amount' => self::money($loan->amount_approved ?? $loan->amount_applied),
            ]));
        }
    }

    /** The day before an installment is due, and the day after when it is not paid. */
    public function reminders(): int
    {
        if (! Gateway::enabled()) {
            return 0;
        }

        $count = 0;
        foreach (['due' => today()->addDay(), 'late' => today()->subDay()] as $kind => $day) {
            LoanRepayment::allSaccos()->with('loanApplication.user')
                ->whereDate('due_date', $day)->whereIn('status', ['pending', 'partial'])
                ->whereHas('loanApplication', fn ($loan) => $loan->where('status', 'disbursed'))
                ->chunkById(200, function ($repayments) use ($kind, &$count) {
                    foreach ($repayments as $repayment) {
                        $count += (int) $this->queue($repayment->loanApplication->user, "{$kind}:{$repayment->id}:{$repayment->due_date->toDateString()}", $this->text("wa_{$kind}", [
                            'amount' => self::money($repayment->principal_balance),
                            'date' => $repayment->due_date->format('d/m/Y'),
                        ]));
                    }
                });
        }

        return $count;
    }

    private function text(string $key, array $values = []): string
    {
        return __($key, $values, self::LOCALE);
    }

    private function queue(?User $user, string $event, string $text): bool
    {
        $phone = Gateway::number($user?->phone_number);
        if (! Gateway::enabled() || ! $phone || $user->trashed() || $user->status !== 'active' || ! $user->fresh()?->whatsapp_notifications) {
            return false;
        }

        $sacco = $user->sacco?->name ?? 'ADI';
        $hello = $this->text('wa_hello', ['name' => strtok($user->name, ' ')]);

        return (bool) WhatsAppMessage::insertOrIgnore([
            'user_id' => $user->id,
            'phone' => $phone,
            'body' => mb_strimwidth("{$hello}\n\n{$text}", 0, 3500, '…') . "\n\n_{$sacco}_\n" . $this->text(Bot::enabled() ? 'wa_footer' : 'wa_footer_no_bot'),
            'event_key' => $event,
            'status' => 'pending',
            'available_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
