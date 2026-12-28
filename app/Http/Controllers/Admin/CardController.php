<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MemberCard;
use App\Models\PaymentTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The membership cards: the member pays, the card is printed, and it is paid again when it expires. */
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
        ] : []));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', User::inCurrentSaccoRule()],
            'price' => 'required|numeric',
            'payment_method' => 'required|in:' . implode(',', self::METHODS),
            'reference_number' => 'nullable|string|max:100',
            'lost' => 'nullable|boolean',
        ]);
        $settings = $request->user()->sacco->cardSettings();
        $stop = fn (string $message) => throw ValidationException::withMessages(['price' => $message]);
        if (! $settings['price']) {
            $stop(__('mk_no_price'));
        }
        // The page may have been open while the price was changed
        if (round((float) $data['price'], 2) !== round($settings['price'], 2)) {
            $stop(__('mk_price_changed'));
        }

        $card = DB::transaction(function () use ($request, $data, $settings, $stop) {
            // A second click waits here, then finds the card already paid
            $member = User::inCurrentSacco()->role('member')->where('status', 'active')->whereKey($data['user_id'])->lockForUpdate()->firstOrFail();
            if (! $member->membership_number) {
                $stop(__('no_membership_number'));
            }
            $current = $member->card;
            $reason = MemberCard::nextReason($current) ?? $stop(__('mk_already_paid'));
            if ($reason === 'replacement' && ! $request->boolean('lost')) {
                $stop(__('mk_still_valid', ['date' => $current->expires_at->format('d/m/Y')]));
            }

            $number = str_pad(PaymentTransaction::allSaccos()->withTrashed()->max('id') + 1, 6, '0', STR_PAD_LEFT);
            $payment = PaymentTransaction::create([
                'transaction_number' => 'TXN-' . date('Y') . '-' . $number, 'receipt_number' => 'RCT-' . date('Ymd') . '-' . $number,
                'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => $settings['price'], 'payment_type' => 'card_fee',
                'payment_method' => $data['payment_method'], 'reference_number' => $data['reference_number'] ?? null,
                'payment_date' => now(), 'recorded_by' => $request->user()->id, 'status' => 'completed',
            ]);

            return MemberCard::create([
                'sacco_id' => $member->sacco_id, 'user_id' => $member->id, 'payment_transaction_id' => $payment->id, 'reason' => $reason,
                'price' => $settings['price'], 'valid_from' => today(), 'expires_at' => MemberCard::nextExpiry($current, $settings['months']),
            ]);
        });

        return redirect()->route('admin.cards.create', ['user_id' => $card->user_id])->with('success', __('mk_paid_ok', ['date' => $card->expires_at->format('d/m/Y')]));
    }

    public function settings(Request $request)
    {
        $data = $request->validate([
            'card_price' => 'required|numeric|min:1|max:10000000',
            'card_months' => 'required|integer|min:1|max:120',
            'card_warn' => 'required|integer|min:1|max:180',
        ], [], ['card_price' => __('mk_price'), 'card_months' => __('mk_months'), 'card_warn' => __('mk_warn')]);
        $sacco = $request->user()->sacco;
        $sacco->update(['settings' => ['card_price' => round((float) $data['card_price'], 2), 'card_months' => (int) $data['card_months'], 'card_warn' => (int) $data['card_warn']] + ($sacco->settings ?? [])]);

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
