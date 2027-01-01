<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PaymentTransaction extends Model
{
    use HasFactory, SoftDeletes, \App\Models\Concerns\BelongsToSacco;

    protected $fillable = [
        'transaction_number',
        'user_id',
        'loan_repayment_id',
        'amount',
        'payment_type',
        'payment_method',
        'reference_number',
        'payment_date',
        'receipt_number',
        'notes',
        'details',
        'recorded_by',
        'status',
        'sacco_id'
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'details' => 'array',
        'payment_date' => 'date'
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function loanRepayment()
    {
        return $this->belongsTo(LoanRepayment::class);
    }

    /** What a member buys from the FC: the membership card and the repayment booklet. */
    public const FEES = ['card_fee', 'booklet_fee'];

    /** The repayment booklet paid with this money (booklet_fee). */
    public function booklet()
    {
        return $this->hasOne(LoanBooklet::class);
    }

    /** The membership card paid with this money (card_fee). */
    public function memberCard()
    {
        return $this->hasOne(MemberCard::class);
    }

    /** The SACCO that received the money. */
    public function sacco()
    {
        return $this->belongsTo(Sacco::class);
    }

    /**
     * What this payment covered and what is left after it: the receipt must not
     * change with the next payments.
     *
     * @param array<int, array{number: int, due_date: string, amount: float, settled: bool}> $installments
     */
    public function keepDetails(array $installments, float $penalty, LoanApplication $loan): void
    {
        $this->update(['details' => [
            'installments' => $installments,
            'penalty' => round($penalty, 2),
            'left' => $loan->fresh('repayments')->collectionSummary(),
        ]]);
    }

    public function recorder()
    {
        return $this->belongsTo(User::class, 'recorded_by')->withTrashed();
    }

    public function scopeCompleted($query)
    {
        return $query->where('status', 'completed');
    }

    public function scopeByType($query, $type)
    {
        return $query->where('payment_type', $type);
    }
}
