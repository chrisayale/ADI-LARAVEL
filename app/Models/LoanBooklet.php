<?php

namespace App\Models;

use App\Models\Concerns\BelongsToSacco;
use Illuminate\Database\Eloquent\Model;

/** The repayment booklet of one loan, kept by the member. It is printed once it is paid, as often as needed. */
class LoanBooklet extends Model
{
    use BelongsToSacco;

    /** The amounts are decided and money is still expected. */
    public const LOANS = ['approved', ...LoanApplication::RUNNING];

    protected $fillable = ['sacco_id', 'loan_application_id', 'user_id', 'payment_transaction_id', 'reason', 'price', 'printed_at', 'print_count', 'printed_by', 'cancelled_at'];

    protected $casts = ['price' => 'decimal:2', 'printed_at' => 'datetime', 'cancelled_at' => 'datetime', 'print_count' => 'integer'];

    public function loanApplication()
    {
        return $this->belongsTo(LoanApplication::class)->withTrashed();
    }

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function payment()
    {
        return $this->belongsTo(PaymentTransaction::class, 'payment_transaction_id')->withTrashed();
    }

    /** Why the booklet of this loan is paid; null: the one already paid must be printed first. */
    public static function nextReason(?self $booklet): ?string
    {
        return $booklet ? ($booklet->printed_at ? 'replacement' : null) : 'new';
    }

    public function markPrinted(User $by): void
    {
        $this->increment('print_count', 1, ['printed_at' => $this->printed_at ?? now(), 'printed_by' => $by->id]);
    }
}
