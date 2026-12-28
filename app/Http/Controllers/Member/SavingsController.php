<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Admin\Concerns\FindsMember;
use App\Http\Controllers\Controller;
use App\Support\MonthlyTotals;
use Illuminate\Http\Request;

class SavingsController extends Controller
{
    use FindsMember; // dates()

    /** The balance, where it comes from, and the last operations. */
    public function index()
    {
        $member = auth()->user();
        $year = today()->startOfYear()->toDateString();

        return view('member.savings.index', [
            'balance' => (float) $member->total_savings,
            'all' => $this->totals(),
            'year' => $this->totals(fn ($query) => $query->whereDate('transaction_date', '>=', $year)),
            'pending' => $member->savingsTransactions()->where('status', 'pending')->latest('transaction_date')->latest('id')->get(),
            'recent' => $member->savingsTransactions()->latest('transaction_date')->latest('id')->limit(8)->get(),
            'count' => $member->savingsTransactions()->count(),
            'months' => MonthlyTotals::lastSix(['deposits' => [$this->approved('deposit'), 'transaction_date'], 'withdrawals' => [$this->approved('withdrawal'), 'transaction_date']]),
        ]);
    }

    /** Every operation; the totals follow the chosen period. */
    public function transactions(Request $request)
    {
        [$from, $to] = $this->dates($request);
        $type = in_array($request->query('type'), ['deposit', 'withdrawal'], true) ? $request->query('type') : 'all';
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $word = '%' . mb_strtolower($search) . '%';
        $period = fn ($query) => $query
            ->when($from, fn ($query) => $query->whereDate('transaction_date', '>=', $from))
            ->when($to, fn ($query) => $query->whereDate('transaction_date', '<=', $to))
            ->when($search !== '', fn ($query) => $query->where(fn ($query) => $query
                ->whereRaw("LOWER(transaction_number) LIKE ?", [$word])->orWhereRaw("LOWER(receipt_number) LIKE ?", [$word])));
        $list = fn () => $period(auth()->user()->savingsTransactions());
        $counts = $list()->toBase()->selectRaw('transaction_type, COUNT(*) as total')->groupBy('transaction_type')->pluck('total', 'transaction_type');

        return view('member.savings.transactions', [
            'transactions' => $list()->with('recorder')->when($type !== 'all', fn ($query) => $query->where('transaction_type', $type))
                ->latest('transaction_date')->latest('id')->paginate(15)->withQueryString(),
            'counts' => ['all' => $counts->sum(), 'deposit' => $counts['deposit'] ?? 0, 'withdrawal' => $counts['withdrawal'] ?? 0],
            'totals' => $this->totals($period),
            'type' => $type, 'search' => $search, 'from' => $from, 'to' => $to,
        ]);
    }

    private function approved(string $type)
    {
        return auth()->user()->savingsTransactions()->where('transaction_type', $type)->where('status', 'approved');
    }

    /** @return array{deposits: float, withdrawals: float, net: float} approved operations only */
    private function totals(?callable $of = null): array
    {
        [$deposits, $withdrawals] = array_map(fn ($type) => (float) ($of ? $of($this->approved($type)) : $this->approved($type))->sum('amount'), ['deposit', 'withdrawal']);

        return ['deposits' => $deposits, 'withdrawals' => $withdrawals, 'net' => $deposits - $withdrawals];
    }
}
