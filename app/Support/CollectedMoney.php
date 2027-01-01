<?php

namespace App\Support;

use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/** The money of the members received by one person, or by everyone in the SACCO: repayments of loans, deposits of savings, membership cards and repayment booklets. */
class CollectedMoney
{
    public function __construct(private ?User $person = null)
    {
    }

    /** @return float since a date, or since the beginning */
    public function since(?string $date = null): float
    {
        return (float) $this->payments('loan_repayment')->when($date, fn ($query) => $query->whereDate('payment_date', '>=', $date))->sum('amount')
            + (float) $this->payments(...PaymentTransaction::FEES)->when($date, fn ($query) => $query->whereDate('payment_date', '>=', $date))->sum('amount')
            + (float) $this->savings('deposit')->when($date, fn ($query) => $query->whereDate('transaction_date', '>=', $date))->sum('amount');
    }

    /** @return array{repaid: float, saved: float, withdrawn: float, cards: float, net: float} between two dates, both included */
    public function between(?string $from, ?string $to): array
    {
        $sum = fn ($query, string $date) => (float) $this->during($query, $date, $from, $to)->sum('amount');
        $sums = [
            'repaid' => $sum($this->payments('loan_repayment'), 'payment_date'),
            'saved' => $sum($this->savings('deposit'), 'transaction_date'),
            'withdrawn' => $sum($this->savings('withdrawal'), 'transaction_date'),
            'cards' => $sum($this->payments(...PaymentTransaction::FEES), 'payment_date'),
        ];

        return $sums + ['net' => $sums['repaid'] + $sums['saved'] + $sums['cards'] - $sums['withdrawn']];
    }

    /** Every operation recorded, whatever its status: id, kind (repayment, deposit or withdrawal) and created_at. */
    public function history(?string $from, ?string $to): Builder
    {
        $payments = $this->during(PaymentTransaction::where('payment_type', 'loan_repayment')->when($this->person, fn ($query) => $query->where('recorded_by', $this->person->id)), 'payment_date', $from, $to)
            ->select('id', DB::raw("'repayment' as kind"), 'created_at')->toBase();
        $savings = $this->during(SavingsTransaction::query()->when($this->person, fn ($query) => $query->where('recorded_by', $this->person->id)), 'transaction_date', $from, $to)
            ->select('id', 'transaction_type as kind', 'created_at')->toBase();

        return DB::query()->fromSub($payments->unionAll($savings), 'operations');
    }

    /** @return Collection<int, array{label: string, repaid: float, saved: float}> the last six months */
    public function months(): Collection
    {
        return MonthlyTotals::lastSix(['repaid' => [$this->payments('loan_repayment'), 'payment_date'], 'saved' => [$this->savings('deposit'), 'transaction_date']]);
    }

    /** The last operations recorded, whatever their kind; with links to the pages of $area: admin, collector or treasurer. */
    public function latest(int $count = 10, string $area = 'admin'): Collection
    {
        $payments = PaymentTransaction::completed()->whereIn('payment_type', ['loan_repayment', ...PaymentTransaction::FEES])->when($this->person, fn ($query) => $query->where('recorded_by', $this->person->id))->with('user')->latest()->limit($count)->get()
            ->map(fn ($row) => (object) ['at' => $row->created_at, 'date' => $row->payment_date, 'member' => $row->user, 'kind' => ['card_fee' => 'mk_payment', 'booklet_fee' => 'bkt_title'][$row->payment_type] ?? 'pn_repayment', 'out' => false, 'amount' => $row->amount, 'status' => 'approved', 'link' => route(['admin' => 'admin.payments.receipt', 'collector' => 'collector.payments.receipt', 'treasurer' => 'treasurer.repayments.receipt'][$area], $row)]);
        $savings = SavingsTransaction::query()->when($this->person, fn ($query) => $query->where('recorded_by', $this->person->id))->with('user')->latest()->limit($count)->get()
            ->map(fn ($row) => (object) ['at' => $row->created_at, 'date' => $row->transaction_date, 'member' => $row->user, 'kind' => $row->transaction_type, 'out' => $row->transaction_type === 'withdrawal', 'amount' => $row->amount, 'status' => $row->status, 'link' => $area === 'collector' ? null : route("{$area}.savings.show", $row)]);

        return $payments->concat($savings)->sortByDesc('at')->take($count)->values();
    }

    private function payments(string ...$types)
    {
        return PaymentTransaction::completed()->whereIn('payment_type', $types)->when($this->person, fn ($query) => $query->where('recorded_by', $this->person->id));
    }

    private function during($query, string $column, ?string $from, ?string $to)
    {
        return $query->when($from, fn ($query) => $query->whereDate($column, '>=', $from))->when($to, fn ($query) => $query->whereDate($column, '<=', $to));
    }

    private function savings(string $type)
    {
        return SavingsTransaction::where('status', 'approved')->where('transaction_type', $type)->when($this->person, fn ($query) => $query->where('recorded_by', $this->person->id));
    }
}
