<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanRepayment;
use App\Models\PaymentTransaction;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Support\SqlDate;
use App\Support\TenantContext;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ReportController extends Controller
{
    /** Rows shown on the page; the file has them all. */
    private const SHOWN = 100;

    private const LOAN_STATUSES = ['pending', 'under_verification', 'verified', 'approved', 'rejected', 'disbursed', 'completed', 'defaulted'];

    /** Deposits and withdrawals of a period: this month when nothing is chosen. */
    public function savings(Request $request)
    {
        if ($errors = $this->wrongPeriod($request, ['user_id' => ['nullable', User::inCurrentSaccoRule()]])) {
            return redirect()->route('admin.reports.savings')->withErrors($errors);
        }
        [$dateFrom, $dateTo] = $this->period($request, now()->startOfMonth());

        $transactions = TenantContext::scope(SavingsTransaction::query())->with(['user', 'recorder'])
            ->whereDate('transaction_date', '>=', $dateFrom->toDateString())->whereDate('transaction_date', '<=', $dateTo->toDateString())
            ->when($request->filled('user_id'), fn ($query) => $query->where('user_id', $request->user_id))
            ->orderByDesc('transaction_date')->orderByDesc('id')->get();

        if ($request->query('format') === 'csv') {
            return $this->csv('epargne', $dateFrom, $dateTo, ['ph_when', 'ad_member', 'rt_member_number', 'sv_operation', 'ph_paid', 'sv_after', 'sd_status', 'receipt', 'ph_by'], $transactions->map(fn ($row) => [
                $row->transaction_date->format('d/m/Y'), $row->user?->name, $row->user?->membership_number, __($row->transaction_type), (float) $row->amount,
                $row->status === 'approved' ? (float) $row->balance_after : null, translate_status($row->status), $row->receipt_number, $row->recorder?->name,
            ]));
        }

        $approved = $transactions->where('status', 'approved');
        $sum = fn (Collection $rows, string $type) => (float) $rows->where('transaction_type', $type)->sum('amount');
        // One bar per day, or per month when the period is long
        $byMonth = $dateFrom->diffInDays($dateTo) > 62;

        return view('admin.reports.savings_report', [
            'transactions' => $transactions, 'shown' => self::SHOWN, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo,
            'summary' => ['deposits' => $sum($approved, 'deposit'), 'withdrawals' => $sum($approved, 'withdrawal'), 'pending' => (float) $transactions->where('status', 'pending')->sum('amount')],
            'chart' => $approved->sortBy('transaction_date')->groupBy(fn ($row) => $row->transaction_date->format($byMonth ? 'Y-m' : 'Y-m-d'))->map(fn ($rows) => [
                'label' => $rows->first()->transaction_date->translatedFormat($byMonth ? 'M Y' : 'd M'), 'deposits' => $sum($rows, 'deposit'), 'withdrawals' => $sum($rows, 'withdrawal'),
            ])->values(),
            'savers' => $approved->where('transaction_type', 'deposit')->groupBy('user_id')->map(fn ($rows) => ['name' => $rows->first()->user?->name, 'amount' => (float) $rows->sum('amount')])->sortByDesc('amount')->take(6)->values(),
            'members' => $this->members()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'membership_number']),
            'userId' => $request->user_id,
        ]);
    }

    /** Loans asked for during a period: this year when nothing is chosen. */
    public function loans(Request $request)
    {
        if ($errors = $this->wrongPeriod($request, ['status' => 'nullable|in:all,' . implode(',', self::LOAN_STATUSES)])) {
            return redirect()->route('admin.reports.loans')->withErrors($errors);
        }
        [$dateFrom, $dateTo] = $this->period($request, now()->startOfYear());
        $status = $request->filled('status') && $request->status !== 'all' ? $request->status : '';

        $loans = TenantContext::scope(LoanApplication::query())->with(['user', 'treasurer'])
            ->withSum('repayments as repaid', 'amount_paid')
            ->withSum(['repayments as left' => fn ($repayments) => $repayments->whereIn('status', ['pending', 'partial'])], DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid'))
            ->withLateSince()
            ->whereBetween('created_at', [$dateFrom, $dateTo]) // the last day until midnight
            ->when($status, fn ($query) => $query->where('status', $status))
            ->orderByDesc('created_at')->orderByDesc('id')->get();
        // Only a running loan still has money to repay
        $loans->each(function ($loan) {
            $running = in_array($loan->status, LoanApplication::RUNNING, true);
            $loan->left = $running ? (float) $loan->left : 0.0;
            $loan->late_since = $running ? $loan->late_since : null;
        });
        $granted = $loans->whereIn('status', LoanApplication::GRANTED);

        if ($request->query('format') === 'csv') {
            return $this->csv('prets', $dateFrom, $dateTo, ['ph_when', 'rt_loan_number', 'ad_member', 'rt_member_number', 'rt_asked', 'rt_granted', 'rt_repaid', 'rt_left', 'rt_late_days', 'sd_status', 'treasurer'], $loans->map(fn ($loan) => [
                $loan->created_at->format('d/m/Y'), $loan->application_number, $loan->user?->name, $loan->user?->membership_number, (float) $loan->amount_applied,
                (float) $loan->amount_approved, (float) $loan->repaid, $loan->left, $loan->late_days, translate_status($loan->status), $loan->treasurer?->name,
            ]));
        }

        return view('admin.reports.loan_report', [
            'loans' => $loans, 'shown' => self::SHOWN, 'dateFrom' => $dateFrom, 'dateTo' => $dateTo, 'status' => $status, 'statuses' => self::LOAN_STATUSES,
            'summary' => ['asked' => (float) $loans->sum('amount_applied'), 'granted' => (float) $granted->sum('amount_approved'), 'repaid' => (float) $loans->sum('repaid'), 'left' => (float) $loans->sum('left'), 'late' => $loans->filter(fn ($loan) => $loan->late_days > 0)->count()],
            'statusCounts' => collect(self::LOAN_STATUSES)->mapWithKeys(fn ($name) => [$name => $loans->where('status', $name)->count()])->filter(),
            'chart' => $loans->sortBy('created_at')->groupBy(fn ($loan) => $loan->created_at->format('Y-m'))->map(fn ($month) => [
                'label' => $month->first()->created_at->translatedFormat('M Y'), 'asked' => (float) $month->sum('amount_applied'),
                'granted' => (float) $month->whereIn('status', LoanApplication::GRANTED)->sum('amount_approved'),
            ])->values(),
        ]);
    }

    /** Money in and out, month by month, for a year. */
    public function financialSummary(Request $request)
    {
        $year = $request->query('year');
        $year = is_string($year) && ctype_digit($year) && $year >= 2020 && $year <= now()->year ? (int) $year : now()->year;
        $between = [Carbon::create($year)->startOfYear(), Carbon::create($year)->endOfYear()];
        $byMonth = fn ($query) => $query->groupBy('month')->get()->keyBy('month');

        $savings = $byMonth(TenantContext::scope(SavingsTransaction::query())->whereYear('transaction_date', $year)->where('status', 'approved')->select(
            SqlDate::month('transaction_date'),
            DB::raw("SUM(CASE WHEN transaction_type = 'deposit' THEN amount ELSE 0 END) as deposits"),
            DB::raw("SUM(CASE WHEN transaction_type = 'withdrawal' THEN amount ELSE 0 END) as withdrawals"),
        ));
        // Money given to the members; older loans may have no date of payment
        $date = 'COALESCE(disbursed_at, approved_at, created_at)';
        $loans = $byMonth(TenantContext::scope(LoanApplication::query())->whereIn('status', [...LoanApplication::RUNNING, 'completed'])
            ->whereBetween(DB::raw($date), $between)->select(SqlDate::month($date), DB::raw('SUM(amount_approved) as lent'), DB::raw('COUNT(*) as loans')));
        $repaid = $byMonth(TenantContext::scope(PaymentTransaction::query())->completed()->where('payment_type', 'loan_repayment')->whereYear('payment_date', $year)
            ->select(SqlDate::month('payment_date'), DB::raw('SUM(amount) as repaid')));

        $cards = $byMonth(TenantContext::scope(PaymentTransaction::query())->completed()->whereIn('payment_type', PaymentTransaction::FEES)->whereYear('payment_date', $year)
            ->select(SqlDate::month('payment_date'), DB::raw('SUM(amount) as cards')));

        $last = $year === now()->year ? now()->month : 12;
        $months = collect(range(1, $last))->map(function (int $month) use ($year, $savings, $loans, $repaid, $cards) {
            $row = ['label' => Carbon::create($year, $month)->translatedFormat('F'), 'short' => Carbon::create($year, $month)->translatedFormat('M'),
                'deposits' => (float) ($savings[$month]->deposits ?? 0), 'withdrawals' => (float) ($savings[$month]->withdrawals ?? 0),
                'lent' => (float) ($loans[$month]->lent ?? 0), 'loans' => (int) ($loans[$month]->loans ?? 0), 'repaid' => (float) ($repaid[$month]->repaid ?? 0), 'cards' => (float) ($cards[$month]->cards ?? 0)];

            return $row + ['net' => $row['deposits'] + $row['repaid'] + $row['cards'] - $row['withdrawals'] - $row['lent']];
        });

        if ($request->query('format') === 'csv') {
            return $this->csv('resume-financier', $between[0], $between[1], ['rt_month', 'ad_deposits', 'ad_withdrawals', 'rt_lent', 'rt_received', 'db_cards', 'rt_net'], $months->map(fn ($row) => [$row['label'], $row['deposits'], $row['withdrawals'], $row['lent'], $row['repaid'], $row['cards'], $row['net']]));
        }

        $running = fn () => TenantContext::scope(LoanApplication::query())->whereIn('status', LoanApplication::RUNNING);

        return view('admin.reports.financial_summary', [
            'months' => $months, 'year' => $year,
            'totals' => [
                'total_deposits' => $months->sum('deposits'), 'total_withdrawals' => $months->sum('withdrawals'),
                'lent' => $months->sum('lent'), 'loans' => $months->sum('loans'), 'repaid' => $months->sum('repaid'), 'cards' => $months->sum('cards'), 'net' => $months->sum('net'),
                'total_members' => $this->members()->count(), 'active_members' => $this->members()->where('status', 'active')->count(),
                'running' => $running()->count(), 'late' => $running()->late()->count(),
                'left' => (float) LoanRepayment::whereIn('loan_application_id', $running()->select('id'))->whereIn('status', ['pending', 'partial'])->sum(DB::raw('COALESCE(adjusted_amount, amount_due) - amount_paid')),
                'savings' => (float) TenantContext::scope(SavingsTransaction::query())->where('status', 'approved')->sum(DB::raw("CASE transaction_type WHEN 'deposit' THEN amount WHEN 'withdrawal' THEN -amount ELSE 0 END")),
            ],
        ]);
    }

    private function members()
    {
        return TenantContext::scope(User::whereHas('roles', fn ($roles) => $roles->where('name', 'member')));
    }

    private function wrongPeriod(Request $request, array $rules)
    {
        $validator = Validator::make($request->query(), $rules + ['date_from' => 'nullable|date_format:Y-m-d', 'date_to' => 'nullable|date_format:Y-m-d' . ($request->filled('date_from') ? '|after_or_equal:date_from' : '')],
            [], ['date_from' => __('sv_from'), 'date_to' => __('sv_to')]);

        return $validator->fails() ? $validator->errors() : null;
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request, Carbon $default): array
    {
        $to = $request->filled('date_to') ? Carbon::parse($request->date_to)->endOfDay() : now()->endOfDay();
        $from = $request->filled('date_from') ? Carbon::parse($request->date_from)->startOfDay() : $default->min($to->copy()->startOfDay());

        return [$from, $to];
    }

    /** A file for Excel: accents, columns and numbers open as they should in French. */
    private function csv(string $name, Carbon $from, Carbon $to, array $columns, Collection $rows)
    {
        // A name starting with = would run as a formula
        $cell = fn ($value) => match (true) {
            is_float($value) => number_format($value, 2, ',', ''),
            is_string($value) && preg_match('/^[=+\-@\t\r]/', $value) === 1 => "'" . $value,
            default => $value,
        };

        return response()->streamDownload(function () use ($columns, $rows, $cell) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, array_map(fn ($key) => __($key), $columns), ';', '"', '');
            $rows->each(fn ($row) => fputcsv($file, array_map($cell, $row), ';', '"', ''));
            fclose($file);
        }, "{$name}-{$from->format('Y-m-d')}-{$to->format('Y-m-d')}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
