<?php

namespace App\Services\WhatsApp;

use App\Models\LoanApplication;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Tells the treasurers and the administrators of the FC about each movement of its money, as soon
 * as it is saved, with the name of the person who recorded it: a mistake is seen the same day.
 * The money of the AVEC and tontine groups belongs to the groups and is not announced here.
 */
class Movements
{
    private const ROLES = ['treasurer', 'admin'];

    public function __construct(private Notifier $notifier) {}

    /** Called once, when the application starts, after Notifier::listen(): the member hears first. */
    public static function listen(): void
    {
        $announce = function (string $method, $model) {
            // Once the whole operation is saved, and never at its expense
            DB::afterCommit(fn () => rescue(fn () => app(self::class)->$method($model)));
        };

        PaymentTransaction::created(fn ($model) => $announce('payment', $model));
        PaymentTransaction::updated(fn ($model) => $model->wasChanged('status') ? $announce('payment', $model) : null);
        SavingsTransaction::created(fn ($model) => $announce('savings', $model));
        SavingsTransaction::updated(fn ($model) => $model->wasChanged('status') ? $announce('savings', $model) : null);
        LoanApplication::updated(fn ($model) => $model->wasChanged('surplus_refunded') && $model->surplus_refunded > 0 ? $announce('refund', $model) : null);
    }

    public function payment(PaymentTransaction $payment): void
    {
        $cancelled = $payment->status === 'reversed';
        if (! $cancelled && $payment->status !== 'completed') {
            return;
        }
        $loan = $payment->payment_type === 'loan_repayment' ? $payment->loanRepayment?->loanApplication : null;
        $number = $payment->payment_type === 'booklet_fee' ? $payment->booklet?->loanApplication?->application_number : $loan?->application_number;

        $this->tell($payment->sacco_id, "payment:{$payment->id}:{$payment->status}", $cancelled ? 'wa_move_cancelled' : "wa_move_{$payment->payment_type}", $payment->amount, $payment->user, [
            'wa_move_loan' => $number,
            'wa_move_left' => $loan ? Notifier::money($loan->load('repayments')->collectionSummary()['total']) : null,
            'wa_move_receipt' => $payment->receipt_number,
            // Who cancelled is not always who recorded
            'wa_move_by' => $cancelled ? auth()->user()?->name : $payment->recorder?->name,
        ]);
    }

    public function savings(SavingsTransaction $transaction): void
    {
        $this->tell($transaction->sacco_id, "savings:{$transaction->id}:{$transaction->status}", "wa_move_{$transaction->transaction_type}_{$transaction->status}", $transaction->amount, $transaction->user, [
            'wa_move_savings' => Notifier::money($transaction->user?->total_savings ?? 0),
            'wa_move_receipt' => $transaction->receipt_number,
            'wa_move_by' => $transaction->recorder?->name,
        ]);
    }

    /** What the member paid above the cost of a finished loan, given back in cash: no transaction is recorded for it. */
    public function refund(LoanApplication $loan): void
    {
        $this->tell($loan->sacco_id, "refund:{$loan->id}", 'wa_move_refund', $loan->surplus_refunded, $loan->user, [
            'wa_move_loan' => $loan->application_number,
            'wa_move_by' => User::withTrashed()->find($loan->surplus_settled_by)?->name,
        ]);
    }

    /** @param  array<string, ?string>  $lines  text key => value; empty ones are left out */
    private function tell(?int $sacco, string $event, string $title, float|string $amount, ?User $member, array $lines): void
    {
        if (! $sacco || ! Gateway::enabled()) {
            return;
        }

        $text = fn (string $key, string $value) => __($key, ['value' => $value], Notifier::LOCALE);
        $lines = ['wa_move_member' => $member ? $member->name . ($member->membership_number ? " ({$member->membership_number})" : '') : null, ...$lines, 'wa_move_at' => now()->format('d/m/Y H:i')];
        $body = $text($title, Notifier::money($amount)) . "\n\n" . collect($lines)->filter()->map(fn (string $value, string $key) => $text($key, $value))->implode("\n");

        User::where('sacco_id', $sacco)->where('status', 'active')->whereNotNull('phone_number')
            ->whereHas('roles', fn ($roles) => $roles->whereIn('name', self::ROLES))->orderBy('id')->get()
            ->unique(fn (User $user) => Gateway::number($user->phone_number) ?? "none:{$user->id}")
            ->each(fn (User $user) => $this->notifier->queue($user, "movement:{$event}:{$user->id}", $body));
    }
}
