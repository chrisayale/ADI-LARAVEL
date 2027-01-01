<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanBooklet;
use App\Models\MemberCard;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Services\DailyActivity;
use App\Support\BookletPdf;
use App\Support\CollectedMoney;
use App\Support\LoanScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The repayment booklet of a loan: paid alone or with the card, printed in A5 or as a book, and the rating of the member. */
class LoanBookletTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2027-01-04 10:00:00');
        $this->createSaccoWithLoan();
        $this->users['admin']->sacco->update(['settings' => ['card_price' => 10000]]);
        $this->users['admin']->unsetRelation('sacco');
        $this->actingAs($this->users['admin']);
    }

    private function buy(array $items, array $more = [])
    {
        return $this->from('/admin/cards/pay')->post('/admin/cards/pay', $more + ['user_id' => $this->users['member']->id, 'items' => $items, 'price' => 10000, 'booklet_price' => 10000,
            'loan_id' => $this->loan->id, 'payment_method' => 'cash']);
    }

    private function booklet(): ?LoanBooklet
    {
        return $this->loan->fresh()->booklet;
    }

    public function test_the_member_buys_the_card_the_booklet_or_both(): void
    {
        $page = '/admin/cards/pay?user_id=' . $this->users['member']->id;
        $this->get($page)->assertOk()->assertSee('value="card"', false)->assertSee('value="booklet"', false)->assertSee($this->loan->application_number)->assertDontSee('bkt_');

        $this->buy([])->assertSessionHasErrors();
        $this->buy(['booklet'], ['booklet_price' => 5000])->assertSessionHasErrors('price');
        $this->assertSame(0, PaymentTransaction::count());

        $this->buy(['booklet'])->assertSessionHasNoErrors();
        $this->assertSame(['booklet_fee'], PaymentTransaction::pluck('payment_type')->all());
        $this->assertNull($this->users['member']->fresh()->card);
        $this->buy(['booklet'])->assertSessionHasErrors('price');

        $second = $this->createLoan();
        $this->buy(['card', 'booklet'], ['loan_id' => $second->id])->assertSessionHasNoErrors();
        $this->assertSame(['booklet_fee', 'card_fee', 'booklet_fee'], PaymentTransaction::orderBy('id')->pluck('payment_type')->all());
        $this->assertSame(3, PaymentTransaction::distinct()->count('receipt_number'));
        $this->assertSame(30000.0, (float) PaymentTransaction::sum('amount'));
        $this->get($page)->assertOk()->assertDontSee('bkt_')->assertDontSee('mk_');
    }

    public function test_when_one_item_is_refused_nothing_is_paid(): void
    {
        $this->buy(['card'])->assertSessionHasNoErrors();
        $this->buy(['card', 'booklet'])->assertSessionHasErrors('price');
        $this->assertSame([1, 0, 1], [MemberCard::count(), LoanBooklet::count(), PaymentTransaction::count()]);

        foreach (['pending', 'rejected', 'completed'] as $status) {
            $this->loan->update(['status' => $status]);
            $this->buy(['booklet'])->assertSessionHasErrors('price');
        }
    }

    public function test_the_price_is_10000_until_the_administrator_changes_it(): void
    {
        $sacco = $this->users['admin']->sacco;
        $this->assertSame(10000.0, $sacco->bookletPrice());
        $this->get('/admin/cards')->assertOk()->assertSee('name="booklet_price"', false)->assertDontSee('bkt_');
        $card = ['card_price' => 10000, 'card_months' => 12, 'card_warn' => 30];
        $this->put('/admin/cards/settings', $card + ['booklet_price' => 0])->assertSessionHasErrors('booklet_price');
        $this->put('/admin/cards/settings', $card + ['booklet_price' => 7000])->assertSessionHasNoErrors();
        $this->assertSame(7000.0, $sacco->fresh()->bookletPrice());
        $this->put('/admin/cards/settings', $card);
        $this->assertSame(7000.0, $sacco->fresh()->bookletPrice());
    }

    public function test_the_booklet_is_printed_in_both_formats_and_then_cannot_be_cancelled(): void
    {
        $this->buy(['booklet']);
        $url = '/admin/booklets/' . $this->booklet()->id . '/pdf';
        $a5 = $this->get($url)->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF', $a5->getContent());
        $this->assertStringContainsString('inline', $a5->headers->get('Content-Disposition'));
        $this->assertStringContainsString('attachment', $this->get("{$url}?format=book&save=1")->assertOk()->headers->get('Content-Disposition'));
        $this->assertSame(2, $this->booklet()->print_count);

        $this->delete('/admin/booklets/' . $this->booklet()->id)->assertSessionHas('error');
        $this->assertSame('completed', $this->booklet()->payment->status);

        // Lost: paid again, once the box is ticked
        $this->buy(['booklet'])->assertSessionHasErrors('price');
        $this->buy(['booklet'], ['booklet_lost' => 1])->assertSessionHasNoErrors();
        $this->assertSame('replacement', $this->booklet()->reason);

        $this->delete('/admin/booklets/' . $this->booklet()->id)->assertSessionHas('success');
        $this->assertSame('reversed', PaymentTransaction::latest('id')->first()->status);
        $this->assertSame('new', $this->booklet()->reason);
    }

    public function test_the_money_is_counted_announced_and_has_a_receipt(): void
    {
        config(['whatsapp.url' => 'http://whatsapp.test', 'whatsapp.token' => 'secret']);
        foreach (['member' => '+243970000001', 'treasurer' => '+243970000002'] as $role => $phone) {
            $this->users[$role]->update(['phone_number' => $phone]);
        }
        $this->buy(['booklet'])->assertSessionHasNoErrors();

        $this->assertSame(10000.0, (new CollectedMoney)->since());
        $this->assertSame(10000.0, (new CollectedMoney)->between(today()->toDateString(), today()->toDateString())['cards']);
        $this->assertSame(10000.0, app(DailyActivity::class)->of($this->users['admin']->sacco, today())['in']);
        $this->get(route('admin.payments.receipt', PaymentTransaction::sole()))->assertOk()->assertSee('Premier carnet')->assertSee($this->loan->application_number)->assertDontSee('bkt_');
        $this->get('/admin/dashboard')->assertOk()->assertDontSee('bkt_');
        $this->assertStringContainsString('carnet de remboursement', WhatsAppMessage::where('phone', '+243970000001')->sole()->body);
        $this->assertStringContainsString('Carnet de remboursement payé', WhatsAppMessage::where('phone', '+243970000002')->sole()->body);
    }

    public function test_another_sacco_or_another_role_has_no_access(): void
    {
        $this->buy(['booklet']);
        $url = '/admin/booklets/' . $this->booklet()->id;
        foreach (['collector', 'treasurer', 'member'] as $role) {
            $this->actingAs($this->users[$role])->get("{$url}/pdf")->assertForbidden();
        }
        $other = Sacco::forceCreate(['name' => 'FC B', 'code' => 'TB0001', 'status' => 'active']);
        $admin = User::forceCreate(['name' => 'Loin', 'email' => 'loin@example.test', 'password' => 'x', 'status' => 'active', 'sacco_id' => $other->id]);
        $admin->assignRole('admin');
        \App\Support\TenantContext::clear();
        $this->actingAs($admin)->get("{$url}/pdf")->assertNotFound();
        $this->delete($url)->assertNotFound();
    }

    public function test_the_code_of_the_loan_finds_the_member(): void
    {
        $code = $this->loan->application_number;
        $member = $this->users['member'];
        $this->assertTrue($this->get('/admin/cards/pay?search=' . mb_strtolower($code))->assertOk()->viewData('member')->is($member));
        $this->post('/admin/loans/find-member-qr', ['qr_code' => $code])->assertOk()->assertJsonPath('member.id', $member->id);
        $this->actingAs($this->users['collector'])->post(route('collector.payments.find-member-qr'), ['qr_code' => $code])->assertOk()->assertJsonPath('member.id', $member->id);
        $this->post(route('collector.payments.find-member-qr'), ['qr_code' => 'LN-0000-00000'])->assertNotFound();
    }

    public function test_the_pages_make_a_book_once_folded(): void
    {
        $order = fn (int $count) => array_map(fn ($side) => array_column($side, 'n'), BookletPdf::impose(array_map(fn ($n) => ['n' => $n], range(1, $count))));
        $this->assertSame([[8, 1], [2, 7], [6, 3], [4, 5]], $order(8));
        $this->assertSame([[12, 1], [2, 11], [10, 3], [4, 9], [8, 5], [6, 7]], $order(12));
    }

    public function test_the_table_follows_the_plan_and_fills_in_what_was_paid(): void
    {
        $this->buy(['booklet']);
        $this->installments()->first()->update(['amount_paid' => 3700, 'total_paid' => 3700, 'paid_date' => '2027-01-05', 'status' => 'paid']);
        $file = fn () => new BookletPdf($this->booklet()->load('loanApplication.repayments', 'loanApplication.user.sacco', 'loanApplication.guarantors'));
        $rows = $file()->rows();
        $this->assertSame([7400.0, 3700.0, 0], $rows->pluck('left')->map(fn ($left) => $left ?: 0)->all());
        $this->assertSame(['05/01/2027', null, null], $rows->map(fn ($row) => $row['paid_on']?->format('d/m/Y'))->all());

        // Approved only: the dates start the day after the money is expected to be handed over
        $this->loan->update(['status' => 'approved', 'repayment_frequency' => 'daily']);
        $this->travelTo('2027-01-10 10:00:00');
        $this->assertSame(['11/01/2027', '12/01/2027', '13/01/2027'], $file()->rows()->map(fn ($row) => $row['date']->format('d/m/Y'))->all());

        // Every installment is there once, and room is always left for what was not planned
        foreach ([1, 13, 14, 19, 30, 60] as $count) {
            $this->loan->repayments()->delete();
            foreach (range(1, $count) as $number) {
                $this->loan->repayments()->create(['repayment_number' => "R-{$number}", 'sacco_id' => $this->loan->sacco_id, 'installment_number' => $number, 'amount_due' => 100, 'due_date' => today()->addDays($number), 'status' => 'pending']);
            }
            $pages = collect($file()->pages())->where('kind', 'schedule');
            $this->assertSame(range(1, $count), $pages->flatMap(fn ($page) => $page['rows']->pluck('number'))->all());
            $this->assertGreaterThanOrEqual(5, $pages->last()['extra']);
            $this->assertLessThanOrEqual(19, $pages->max(fn ($page) => $page['rows']->count() + ($page['extra'] ? $page['extra'] + 1 : 0)));
        }
    }

    public function test_the_rounding_is_never_shown_as_interest(): void
    {
        // As in real life: the total saved with the loan already holds the rounding
        $this->loan->update(['amount_approved' => 250000, 'interest_rate' => 10, 'repayment_frequency' => 'daily', 'duration_value' => 30, 'amortization_method' => 'pato_ndogo', 'adjusted_daily_amount' => 9500, 'total_repayable' => 285000]);
        $this->loan->createRepaymentSchedule();
        $this->buy(['booklet'])->assertSessionHasNoErrors();
        $file = new BookletPdf($this->booklet()->load('loanApplication.repayments', 'loanApplication.user.sacco', 'loanApplication.guarantors'));
        $data = (fn () => $this->data())->call($file);
        $this->assertEquals([250000, 25000, 10000, 285000], [$data['lent'], $data['interest'], $data['rounding'], $data['total']]);
    }

    public function test_the_rating_follows_the_payments(): void
    {
        $score = fn () => LoanScore::of($this->loan->fresh()->load('repayments'));
        $pay = fn (int $number, string $date) => $this->installments()->firstWhere('installment_number', $number)->update(['amount_paid' => 3700, 'total_paid' => 3700, 'paid_date' => $date, 'status' => 'paid']);
        // Due on 5, 6 and 7 January
        $this->assertNull($score());
        $this->get('/admin/loans/' . $this->loan->id)->assertOk()->assertSee('Faire payer le carnet')->assertDontSee('Cotation du membre');

        $pay(1, '2027-01-05');
        $this->assertSame([false, 100, 'A'], [$score()['final'], $score()['score'], $score()['grade']]);
        $this->get('/admin/loans/' . $this->loan->id)->assertSee('Très fiable')->assertDontSee('bkt_');

        $pay(2, '2027-01-06');
        $pay(3, '2027-01-07');
        $this->assertSame([true, 100], [$score()['final'], $score()['score']]);

        // Two installments late, the last one by 9 days: 0 + 5 + 0 + 10 + 10
        $pay(2, '2027-01-08');
        $pay(3, '2027-01-16');
        $this->assertSame([1, 9, 9, 25, 'D'], [$score()['on_time'], $score()['longest'], $score()['days_after_end'], $score()['score'], $score()['grade']]);

        // Never paid: the end is judged without waiting
        $this->installments()->last()->update(['amount_paid' => 0, 'total_paid' => 0, 'paid_date' => null, 'status' => 'pending']);
        $this->travelTo('2027-02-20 10:00:00');
        $this->assertSame([false, 'D', 0], [$score()['final'], $score()['grade'], $score()['points']['repaid']]);
    }
}
