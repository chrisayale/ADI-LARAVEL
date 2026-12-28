<?php

namespace Tests\Feature;

use App\Models\MemberCard;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\User;
use App\Services\DailyActivity;
use App\Support\CollectedMoney;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** A membership card is paid, printed, then paid again when it expires. The FC chooses the price and the validity. */
class CardManagementTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-12-28 10:00:00');
        $this->createSaccoWithLoan();
        $this->actingAs($this->users['admin']);
    }

    private function choose(float $price = 5000, int $months = 12, int $warn = 30)
    {
        $answer = $this->put(route('admin.cards.settings'), ['card_price' => $price, 'card_months' => $months, 'card_warn' => $warn]);
        auth()->user()->unsetRelation('sacco'); // as on a new visit

        return $answer;
    }

    private function payCard(float $price = 5000, array $extra = [])
    {
        return $this->from(route('admin.cards.create'))->post(route('admin.cards.store'), ['user_id' => $this->users['member']->id, 'price' => $price, 'payment_method' => 'cash'] + $extra);
    }

    private function card(): ?MemberCard
    {
        return $this->users['member']->fresh()->card;
    }

    public function test_nothing_is_printed_before_the_card_is_paid(): void
    {
        $member = $this->users['member'];
        $desk = route('admin.cards.create', ['user_id' => $member->id]);
        $picture = ['card_image' => 'x', 'card_image_back' => 'x'];

        $this->get(route('admin.users.pvc-card', $member))->assertRedirect($desk)->assertSessionHas('error');
        $this->get(route('admin.users.pvc-card.download', $member))->assertRedirect($desk);
        $this->post(route('admin.users.download-pvc-card', $member), $picture)->assertRedirect($desk);

        // Without a price, nobody can pay
        $this->get($desk)->assertOk()->assertSee(__('mk_set_price'))->assertDontSee('id="card-form"', false);
        $this->payCard()->assertSessionHasErrors('price');
        $this->assertNull($this->card());

        $this->choose()->assertSessionHas('success');
        $this->get($desk)->assertOk()->assertSee('id="card-form"', false)->assertSee('28/12/2027')->assertDontSee('mk_');
        $this->payCard()->assertRedirect($desk);
        $this->get(route('admin.users.pvc-card', $member))->assertOk()->assertSee('28/12/2027')->assertDontSee('mk_');
    }

    public function test_the_price_and_the_validity_come_from_the_settings(): void
    {
        $this->choose(7500, 24);
        $this->payCard(7500);
        $card = $this->card();
        $this->assertSame(['7500.00', '2028-12-28', 'new', 'to_print'], [$card->price, $card->expires_at->toDateString(), $card->reason, $card->state()]);
        $this->assertDatabaseHas('payment_transactions', ['id' => $card->payment_transaction_id, 'payment_type' => 'card_fee', 'amount' => 7500, 'status' => 'completed', 'recorded_by' => $this->users['admin']->id]);

        // New settings: the card already paid does not change, and the other settings of the FC stay
        $sacco = $this->users['admin']->sacco()->first();
        $sacco->update(['settings' => $sacco->settings + ['contact_email' => 'fc@example.test']]);
        auth()->user()->unsetRelation('sacco');
        $this->choose(9000, 6);
        $this->assertSame(['7500.00', '2028-12-28'], [$this->card()->price, $this->card()->expires_at->toDateString()]);
        $this->assertSame('fc@example.test', $sacco->fresh()->settings['contact_email']);

        $this->from(route('admin.cards.index'))->put(route('admin.cards.settings'), ['card_price' => 0, 'card_months' => 0, 'card_warn' => 0])->assertSessionHasErrors(['card_price', 'card_months', 'card_warn']);
    }

    public function test_an_amount_that_is_no_longer_the_price_is_refused(): void
    {
        $this->choose(5000);
        $this->payCard(4000)->assertSessionHasErrors('price');
        $this->assertSame(0, MemberCard::count());
    }

    public function test_the_same_card_is_never_paid_twice(): void
    {
        $this->choose();
        $this->payCard();
        $this->payCard()->assertSessionHasErrors(['price' => __('mk_already_paid')]);

        // Printed and valid: only a lost card is paid again, with a full period
        $this->post(route('admin.cards.printed', $this->card()))->assertNoContent();
        $this->payCard()->assertSessionHasErrors('price');
        $this->assertSame(1, MemberCard::count());
        $this->travelTo('2027-03-01 10:00:00');
        $this->payCard(5000, ['lost' => 1])->assertSessionHasNoErrors();
        $this->assertSame(['replacement', '2028-03-01', 'to_print'], [$this->card()->reason, $this->card()->expires_at->toDateString(), $this->card()->state()]);
        $this->assertSame(2, PaymentTransaction::where('payment_type', 'card_fee')->count());
    }

    public function test_a_card_expires_and_is_renewed(): void
    {
        $this->choose(5000, 12, 45);
        $this->payCard();
        $first = $this->card();
        $first->markPrinted($this->users['admin']);

        $this->assertSame('valid', $this->stateOn('2027-11-12'));
        $this->assertSame('soon', $this->stateOn('2027-11-13'));
        $this->assertSame('soon', $this->stateOn('2027-12-28')); // the last day is still good
        $this->get(route('admin.users.pvc-card', $this->users['member']))->assertOk();
        $this->assertSame('expired', $this->stateOn('2027-12-29'));
        $this->get(route('admin.users.pvc-card', $this->users['member']))->assertRedirect(route('admin.cards.create', ['user_id' => $this->users['member']->id]));
        $this->post(route('admin.cards.printed', $first))->assertForbidden();

        // Late: a full period from today. In time: the days left are kept.
        $this->payCard();
        $this->assertSame(['renewal', '2028-12-29'], [$this->card()->reason, $this->card()->expires_at->toDateString()]);
        $this->card()->markPrinted($this->users['admin']);
        $this->travelTo('2028-12-01 10:00:00');
        $this->payCard();
        $this->assertSame(['renewal', '2029-12-29'], [$this->card()->reason, $this->card()->expires_at->toDateString()]);
    }

    private function stateOn(string $day): string
    {
        $this->travelTo("{$day} 23:00:00");
        $card = $this->card();
        // The list must sort the card like the card itself
        foreach (MemberCard::STATES as $state) {
            $this->assertSame($state === $card->state(), MemberCard::whereKey($card->id)->inState($state, 45)->exists(), "{$state} on {$day}");
        }

        return $card->state();
    }

    public function test_the_pdf_and_the_printer_are_counted(): void
    {
        $this->choose();
        $this->payCard();
        $side = 'data:image/jpeg;base64,' . base64_encode(file_get_contents(__DIR__ . '/../fixtures/pixel.jpg'));
        $this->post(route('admin.users.download-pvc-card', $this->users['member']), ['card_image' => $side, 'card_image_back' => $side])->assertOk();
        $this->post(route('admin.cards.printed', $this->card()))->assertNoContent();

        $this->assertSame([2, 'valid', $this->users['admin']->id], [$this->card()->print_count, $this->card()->state(), $this->card()->printed_by]);
    }

    public function test_a_payment_typed_by_mistake_is_cancelled_until_it_is_printed(): void
    {
        $this->choose();
        $this->payCard();
        $card = $this->card();
        $this->delete(route('admin.cards.cancel', $card))->assertSessionHas('success');
        $this->assertNull($this->card());
        $this->assertSame('reversed', $card->payment->fresh()->status);
        $this->assertSame(0.0, (new CollectedMoney())->since());
        $this->get(route('admin.payments.receipt', $card->payment_transaction_id))->assertOk()->assertSee(__('mk_receipt_cancelled'));

        $this->payCard();
        $this->card()->markPrinted($this->users['admin']);
        $this->delete(route('admin.cards.cancel', $this->card()))->assertSessionHas('error');
        $this->assertNotNull($this->card());
    }

    public function test_the_money_is_counted_apart_from_the_repayments(): void
    {
        $this->choose();
        $this->payCard();
        $sums = (new CollectedMoney())->between(today()->toDateString(), today()->toDateString());
        $this->assertSame([0.0, 5000.0, 5000.0], [$sums['repaid'], $sums['cards'], $sums['net']]);

        $flows = $this->get(route('admin.dashboard'))->assertOk()->assertSee(__('ad_todo_cards'))->assertDontSee('mk_')->viewData('flows');
        // The loan of 10,000 given today is in the result too
        $this->assertSame([5000.0, -5000.0], [$flows['today']['cards'], $flows['month']['net']]);
        $this->assertSame(0, $this->get(route('admin.payments.history'))->assertOk()->viewData('transactions')->total());
        $december = $this->get(route('admin.reports.financial-summary'))->assertOk()->viewData('months')->last();
        $this->assertSame([5000.0, 0.0, 5000.0], [$december['cards'], $december['repaid'], $december['net']]);

        $day = app(DailyActivity::class)->of($this->users['admin']->sacco, today());
        $this->assertSame([['count' => 1, 'amount' => 5000.0], 5000.0], [$day['money']['cards'], $day['in']]);

        $this->get(route('admin.payments.receipt', $this->card()->payment_transaction_id))->assertOk()
            ->assertSee(__('mk_reason_new'))->assertSee('28/12/2027')->assertSee(__('mk_back_card'))->assertDontSee('mk_');
    }

    public function test_the_member_is_told_on_whatsapp(): void
    {
        config(['whatsapp.url' => 'http://whatsapp.test', 'whatsapp.token' => 'token']);
        $this->users['member']->forceFill(['phone_number' => '+243970000001'])->save();
        \App\Services\WhatsApp\Contacts::remember('+243970000001');
        $this->choose();
        $this->payCard();

        $text = \App\Models\WhatsAppMessage::where('event_key', "payment:{$this->card()->payment_transaction_id}")->value('body');
        $this->assertStringContainsString('5 000 CDF', $text);
        $this->assertStringContainsString('28/12/2027', $text);
    }

    public function test_the_list_sorts_the_members_by_state(): void
    {
        $this->choose();
        $list = fn (array $query = []) => $this->get(route('admin.cards.index', $query))->assertOk()->assertDontSee('mk_');
        $this->assertSame(1, $list()->viewData('counts')['none']);
        $this->payCard();
        $this->assertSame(['all' => 1, 'none' => 0, 'to_print' => 1, 'valid' => 0, 'soon' => 0, 'expired' => 0], $list()->viewData('counts')->all());
        $list(['status' => 'to_print'])->assertSee('Test member')->assertSee(__('mk_print'));
        $list(['status' => 'expired'])->assertSee(__('mk_none'));
        $list(['search' => 'nobody'])->assertSee(__('la_none_match'));

        foreach ([route('admin.users.show', $this->users['member']), route('admin.users.index')] as $page) {
            $this->get($page)->assertOk()->assertSee(route('admin.users.pvc-card', $this->users['member']))->assertDontSee('mk_');
        }
    }

    public function test_members_see_their_card_but_manage_nothing(): void
    {
        $this->choose();
        $this->payCard();
        $card = $this->card();
        $this->actingAs($this->users['member']->fresh())->get(route('member.dashboard'))->assertOk()->assertSee(__('mk_my_to_print'))->assertSee('28/12/2027')->assertDontSee('mk_');
        foreach (['member', 'collector', 'treasurer'] as $role) {
            $this->actingAs($this->users[$role]->fresh());
            $this->get(route('admin.cards.index'))->assertForbidden();
            $this->payCard()->assertForbidden();
            $this->post(route('admin.cards.printed', $card))->assertForbidden();
        }
    }

    public function test_an_expired_card_is_reported_when_the_member_is_looked_for(): void
    {
        $this->choose();
        $this->payCard();
        $this->travelTo('2028-01-05 10:00:00');
        $this->get(route('admin.savings.create', ['user_id' => $this->users['member']->id]))->assertOk()->assertSee(__('mk_expired_since', ['date' => '28/12/2027']));
    }

    public function test_another_fc_sees_and_touches_nothing(): void
    {
        $this->choose();
        $this->payCard();
        $card = $this->card();
        $other = Sacco::forceCreate(['name' => 'FC B', 'code' => 'TB0001', 'status' => 'active', 'settings' => ['card_price' => 5000]]);
        $admin = User::forceCreate(['name' => 'Admin B', 'email' => 'b@example.test', 'password' => bcrypt('secret'), 'sacco_id' => $other->id, 'status' => 'active']);
        $admin->assignRole('admin');

        $this->actingAs($admin);
        $this->assertSame([0, 0.0], [$this->get(route('admin.cards.index'))->assertOk()->viewData('counts')['all'], $this->get(route('admin.cards.index'))->viewData('income')]);
        $this->payCard()->assertSessionHasErrors('user_id');
        $this->post(route('admin.cards.printed', $card))->assertNotFound();
        $this->delete(route('admin.cards.cancel', $card))->assertNotFound();
        $this->get(route('admin.users.pvc-card', $this->users['member']))->assertNotFound();
    }
}
