<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSacco;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** A membership card that was paid for. It may be printed until it expires; the member then pays for another one. */
class MemberCard extends Model
{
    use BelongsToSacco;

    public const STATES = ['to_print', 'valid', 'soon', 'expired'];

    protected $fillable = ['sacco_id', 'user_id', 'payment_transaction_id', 'reason', 'price', 'valid_from', 'expires_at', 'printed_at', 'print_count', 'printed_by', 'cancelled_at'];

    protected $casts = ['price' => 'decimal:2', 'valid_from' => 'date', 'expires_at' => 'date', 'printed_at' => 'datetime', 'cancelled_at' => 'datetime', 'print_count' => 'integer'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function sacco()
    {
        return $this->belongsTo(Sacco::class);
    }

    public function payment()
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id')->withTrashed();
    }

    /** The last day is still valid. */
    public function state(): string
    {
        return match (true) {
            $this->expires_at < today() => 'expired',
            $this->printed_at === null => 'to_print',
            $this->expires_at <= today()->addDays($this->sacco->cardSettings()['warn']) => 'soon',
            default => 'valid',
        };
    }

    public function printable(): bool
    {
        return $this->cancelled_at === null && $this->expires_at >= today();
    }

    /** The same rules as state(), for a list. */
    public function scopeInState($query, string $state, int $warn)
    {
        if ($state === 'expired') {
            return $query->whereDate('expires_at', '<', today());
        }
        $query->whereDate('expires_at', '>=', today());
        if ($state === 'to_print') {
            return $query->whereNull('printed_at');
        }

        return $query->whereNotNull('printed_at')->whereDate('expires_at', $state === 'soon' ? '<=' : '>', today()->addDays($warn));
    }

    /** Why a member with this card pays again; null: the card already paid must be printed first. */
    public static function nextReason(?self $card): ?string
    {
        return match ($card?->state()) {
            null => 'new',
            'to_print' => null,
            'valid' => 'replacement',
            default => 'renewal',
        };
    }

    /** The last day of a card paid today. The days left on the former card are never lost. */
    public static function nextExpiry(?self $card, int $months): Carbon
    {
        $end = today()->addMonthsNoOverflow($months);
        if (! $card || $card->expires_at < today()) {
            return $end;
        }

        return self::nextReason($card) === 'renewal' ? $card->expires_at->copy()->addMonthsNoOverflow($months) : $end->max($card->expires_at);
    }

    public function markPrinted(User $by): void
    {
        $this->increment('print_count', 1, ['printed_at' => $this->printed_at ?? now(), 'printed_by' => $by->id]);
    }
}
