<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LoanApplication;
use App\Models\LoanBooklet;
use App\Models\MemberCard;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * What a member buys: the membership card, printed once paid and paid again when it expires, and the
 * repayment booklet of a loan. One payment may cover both; each has its own receipt.
 */
class CardController extends Controller
{
    use Concerns\FindsMember;

    private const METHODS = ['cash', 'mobile_money', 'bank_transfer'];

    public function index(Request $request)
    {
        $settings = $request->user()->sacco->cardSettings();
        $search = is_string($request->query('search')) ? mb_substr(trim($request->query('search')), 0, 100) : '';
        $states = ['none', ...MemberCard::STATES];
        $state = in_array($request->query('status'), $states, true) ? $request->query('status') : 'all';
        $zone = $request->integer('zone') ?: null;

        $members = fn () => User::inCurrentSacco()->role('member')->where('status', 'active');
        $in = fn ($query, string $state) => match ($state) {
            'all' => $query,
            'none' => $query->whereDoesntHave('card'),
            default => $query->whereHas('card', fn ($cards) => $cards->inState($state, $settings['warn'])),
        };
        $matching = fn () => $members()->when($search !== '', fn ($query) => $query->matching($search))->when($zone, fn ($query) => $query->where('zone_id', $zone));
        $counts = fn ($query) => collect(['all', ...$states])->mapWithKeys(fn ($name) => [$name => $in($query(), $name)->count()]);
        $income = fn () => PaymentTransaction::completed()->where('payment_type', 'card_fee');

        return view('admin.cards.index', [
            'members' => $in($matching(), $state)->with(['zone', 'card.sacco', 'card.payment'])->orderBy('name')->orderBy('id')->paginate(20)->withQueryString()->fragment('list'),
            'counts' => $counts($matching), 'totals' => $counts($members), 'states' => $states, 'state' => $state,
            'month' => (float) $income()->whereDate('payment_date', '>=', today()->startOfMonth())->sum('amount'),
            'income' => (float) $income()->sum('amount'),
            'zones' => Zone::orderBy('name')->pluck('name', 'id'),
            'settings' => $settings, 'search' => $search, 'zone' => $zone, 'filtered' => $search !== '' || $zone,
        ]);
    }

    /** The card of one member: what to pay, or what to print, and the former cards. */
    public function create(Request $request)
    {
        $found = $this->findMember($request, true);
        $settings = $request->user()->sacco->cardSettings();
        $card = $found['member']?->card;

        return view('admin.cards.create', $found + ['settings' => $settings, 'card' => $card, 'methods' => self::METHODS] + ($found['member'] ? [
            'reason' => MemberCard::nextReason($card),
            'expires' => MemberCard::nextExpiry($card, $settings['months']),
            'cards' => $found['member']->cards()->with(['payment.recorder', 'sacco'])->latest('id')->get(),
            'loans' => $found['member']->loanApplications()->whereIn('status', LoanBooklet::LOANS)->with('booklet')->latest('id')->get(),
            'booklets' => LoanBooklet::where('user_id', $found['member']->id)->with(['payment.recorder', 'loanApplication'])->latest('id')->get(),
            'bookletPrice' => $request->user()->sacco->bookletPrice(),
        ] : []));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', User::inCurrentSaccoRule()],
            'items' => 'nullable|array|min:1',
            'items.*' => 'in:card,booklet',
            'price' => 'nullable|numeric',
            'booklet_price' => 'nullable|numeric',
            'loan_id' => 'nullable|integer',
            'booklet_lost' => 'nullable|boolean',
            'payment_method' => 'required|in:' . implode(',', self::METHODS),
            'reference_number' => 'nullable|string|max:100',
            'lost' => 'nullable|boolean',
        ]);
        $sacco = $request->user()->sacco;
        $settings = $sacco->cardSettings();
        $items = $data['items'] ?? ['card'];
        $stop = fn (string $message) => throw ValidationException::withMessages(['price' => $message]);
        // The page may have been open while a price was changed
        $changed = fn (string $field, float $price) => round((float) ($data[$field] ?? 0), 2) !== round($price, 2);
        if (in_array('card', $items, true)) {
            $settings['price'] || $stop(__('mk_no_price'));
            $changed('price', $settings['price']) && $stop(__('mk_price_changed'));
        }
        if (in_array('booklet', $items, true)) {
            $changed('booklet_price', $sacco->bookletPrice()) && $stop(__('mk_price_changed'));
        }

        [$card, $booklet] = DB::transaction(function () use ($request, $data, $items, $settings, $sacco, $stop) {
            // A second click waits here, then finds everything already paid
            $member = User::inCurrentSacco()->role('member')->where('status', 'active')->whereKey($data['user_id'])->lockForUpdate()->firstOrFail();
            if (! $member->membership_number) {
                $stop(__('no_membership_number'));
            }

            return [
                in_array('card', $items, true) ? $this->sellCard($request, $member, $settings, $stop) : null,
                in_array('booklet', $items, true) ? $this->sellBooklet($request, $member, $sacco->bookletPrice(), $stop) : null,
            ];
        });

        return redirect()->route('admin.cards.create', ['user_id' => $data['user_id']])->with('success', implode(' ', array_filter([
            $card ? __('mk_paid_ok', ['date' => $card->expires_at->format('d/m/Y')]) : null,
            $booklet ? __('bkt_paid_ok', ['number' => $booklet->loanApplication->application_number]) : null,
        ])));
    }

    private function sellCard(Request $request, User $member, array $settings, \Closure $stop): MemberCard
    {
        $current = $member->card;
        $reason = MemberCard::nextReason($current) ?? $stop(__('mk_already_paid'));
        if ($reason === 'replacement' && ! $request->boolean('lost')) {
            $stop(__('mk_still_valid', ['date' => $current->expires_at->format('d/m/Y')]));
        }

        return MemberCard::create([
            'sacco_id' => $member->sacco_id, 'user_id' => $member->id, 'payment_transaction_id' => $this->receive($request, $member, 'card_fee', $settings['price'])->id, 'reason' => $reason,
            'price' => $settings['price'], 'valid_from' => today(), 'expires_at' => MemberCard::nextExpiry($current, $settings['months']),
        ]);
    }

    private function sellBooklet(Request $request, User $member, float $price, \Closure $stop): LoanBooklet
    {
        $loan = LoanApplication::where('user_id', $member->id)->whereIn('status', LoanBooklet::LOANS)->find($request->integer('loan_id')) ?? $stop(__('bkt_no_loan'));
        $reason = LoanBooklet::nextReason($loan->booklet) ?? $stop(__('bkt_already_paid'));
        if ($reason === 'replacement' && ! $request->boolean('booklet_lost')) {
            $stop(__('bkt_still_there'));
        }

        return LoanBooklet::create([
            'sacco_id' => $member->sacco_id, 'loan_application_id' => $loan->id, 'user_id' => $member->id, 'reason' => $reason, 'price' => $price,
            'payment_transaction_id' => $this->receive($request, $member, 'booklet_fee', $price)->id,
        ]);
    }

    private function receive(Request $request, User $member, string $type, float $amount): PaymentTransaction
    {
        $number = str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT);

        return PaymentTransaction::create([
            'transaction_number' => 'TXN-' . date('Y') . '-' . $number, 'receipt_number' => 'RCT-' . date('Ymd') . '-' . $number,
            'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => $amount, 'payment_type' => $type,
            'payment_method' => $request->payment_method, 'reference_number' => $request->reference_number,
            'payment_date' => now(), 'recorded_by' => $request->user()->id, 'status' => 'completed',
        ]);
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'card_price' => 'required|numeric|min:1|max:10000000',
            'card_months' => 'required|integer|min:1|max:120',
            'card_warn' => 'required|integer|min:1|max:180',
            'booklet_price' => 'nullable|numeric|min:1|max:10000000',
        ], [], ['booklet_price' => __('bkt_price'), 'card_price' => __('mk_price'), 'card_months' => __('mk_months'), 'card_warn' => __('mk_warn')]);
        $sacco = $request->user()->sacco;
        $sacco->update(['settings' => ['card_price' => round((float) $data['card_price'], 2), 'card_months' => (int) $data['card_months'], 'card_warn' => (int) $data['card_warn'],
            'booklet_price' => round((float) ($data['booklet_price'] ?? $sacco->bookletPrice()), 2)] + ($sacco->settings ?? [])]);

        return redirect()->route('admin.cards.index')->with('success', __('mk_settings_ok'));
    }

    /** Called by the page of the card when the browser prints it or saves its picture. */
    public function printed(Request $request, MemberCard $card)
    {
        abort_unless($card->printable(), 403);
        $card->markPrinted($request->user());

        return response()->noContent();
    }

    /** A payment typed for the wrong member. Once printed, a card cannot be cancelled. */
    public function cancel(MemberCard $card)
    {
        $done = DB::transaction(function () use ($card) {
            $card = MemberCard::whereKey($card->id)->lockForUpdate()->first();
            if ($card->printed_at || $card->cancelled_at) {
                return false;
            }
            $card->update(['cancelled_at' => now()]);
            // The receipt is kept, the money is no longer counted
            $card->payment->update(['status' => 'reversed']);

            return true;
        });

        return redirect()->route('admin.cards.create', ['user_id' => $card->user_id])->with($done ? 'success' : 'error', __($done ? 'mk_cancel_ok' : 'mk_cancel_no'));
    }
}
