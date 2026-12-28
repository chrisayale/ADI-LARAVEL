<?php

namespace App\Support;

use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Support\Collection;

/** The money of the members received by one person: repayments of loans and deposits of savings. */
class CollectedMoney
{
    public function __construct(private User $person)
    {
    }

    /** @return float since a date, or since the beginning */
    public function since(?string $date = null): float
    {
        return (float) $this->repayments()->when($date, fn ($query) => $query->whereDate('payment_date', '>=', $date))->sum('amount')
            + (float) $this->deposits()->when($date, fn ($query) => $query->whereDate('transaction_date', '>=', $date))->sum('amount');
    }

    /** @return Collection<int, array{label: string, repaid: float, saved: float}> the last six months */
    public function months(): Collection
    {
        return MonthlyTotals::lastSix(['repaid' => [$this->repayments(), 'payment_date'], 'saved' => [$this->deposits(), 'transaction_date']]);
    }

    /** The last operations recorded, whatever their kind. */
    public function latest(int $count = 10): Collection
    {
        $payments = PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->where('recorded_by', $this->person->id)->with('user')->latest()->limit($count)->get()
            ->map(fn ($row) => (object) ['at' => $row->created_at, 'date' => $row->payment_date, 'member' => $row->user, 'kind' => 'pn_repayment', 'out' => false, 'amount' => $row->amount, 'status' => 'approved', 'link' => route('admin.payments.receipt', $row)]);
        $savings = SavingsTransaction::where('recorded_by', $this->person->id)->with('user')->latest()->limit($count)->get()
            ->map(fn ($row) => (object) ['at' => $row->created_at, 'date' => $row->transaction_date, 'member' => $row->user, 'kind' => $row->transaction_type, 'out' => $row->transaction_type === 'withdrawal', 'amount' => $row->amount, 'status' => $row->status, 'link' => route('admin.savings.show', $row)]);

        return $payments->concat($savings)->sortByDesc('at')->take($count)->values();
    }

    private function repayments()
    {
        return PaymentTransaction::completed()->where('payment_type', 'loan_repayment')->where('recorded_by', $this->person->id);
    }

    private function deposits()
    {
        return SavingsTransaction::where('status', 'approved')->where('transaction_type', 'deposit')->where('recorded_by', $this->person->id);
    }
}
