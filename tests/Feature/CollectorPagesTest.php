<?php

namespace Tests\Feature;

use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The pages of a collector only show their own zones and their own work, with exact totals. */
class CollectorPagesTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private Zone $elsewhere;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->loan->repayments()->update(['amount_due' => 5000, 'due_date' => today()->addDays(10)->toDateString()]);
        $this->loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->subDays(3)->toDateString()]);
        $this->loan->forceFill(['apply_late_penalty' => false])->save();
        $this->elsewhere = Zone::forceCreate(['sacco_id' => $this->loan->sacco_id, 'name' => 'Zone Ailleurs', 'code' => 'ZX']);
        $this->actingAs($this->users['collector']);
    }

    public function test_the_dashboard_shows_the_day_and_who_has_to_pay(): void
    {
        $this->saving(9000);
        $this->saving(1500, ['transaction_type' => 'withdrawal']);
        $this->saving(7777, ['status' => 'pending']);
        $this->saving(4444, ['transaction_date' => today()->subDay()]);
        $this->pay('collector', '/collector/payments/process', 2000, [1])->assertSessionMissing('error');

        $page = $this->get('/collector/dashboard')->assertOk()->assertSee('Test member')->assertSee('3 000 CDF')->assertDontSee('Zone Ailleurs');
        $this->assertSame(['repaid' => 2000.0, 'saved' => 9000.0, 'withdrawn' => 1500.0, 'cards' => 0.0, 'net' => 9500.0], $page->viewData('today'));
        $this->assertSame([3, 3000.0], [$page->viewData('due')->sole()->late_days, $page->viewData('due')->sole()->due]);
        $this->assertSame([1, 1, 3000.0], [$page->viewData('zones')->sole()->members, $page->viewData('zones')->sole()->late, $page->viewData('zones')->sole()->due]);
        // The last recorded first, whatever the day written on it
        $this->assertSame('pn_repayment', $page->viewData('operations')->first()->kind);
    }

    public function test_a_collector_without_zone_sees_nobody(): void
    {
        $this->users['collector']->zones()->detach();

        foreach (['dashboard', 'payments/collect', 'members', 'members/create'] as $page) {
            $this->get("/collector/$page")->assertOk()->assertSee(__('cp_no_zone'))->assertDontSee('TST-member');
        }
        $this->get('/collector/savings/create?search=TST-member')->assertOk()->assertDontSee('saving-form');
        $this->get('/collector/members/' . $this->users['member']->id)->assertForbidden();
    }

    public function test_members_of_other_zones_are_never_found(): void
    {
        $other = $this->person('Voisin Ailleurs', $this->elsewhere->id);

        foreach (['payments/collect', 'savings/create'] as $page) {
            $this->get("/collector/$page?search=Voisin")->assertOk()->assertDontSee('TST-voisin-ailleurs');
            $this->get("/collector/$page?user_id=$other->id")->assertOk()->assertDontSee('Voisin Ailleurs');
            $this->get("/collector/$page?search=tst-MEMBER")->assertOk()->assertSee('name="' . ($page === 'savings/create' ? 'member_id' : 'user_id') . '"', false);
        }
        $this->get('/collector/members?zone_id=' . $this->elsewhere->id)->assertOk()->assertDontSee('Voisin Ailleurs');
        $this->get("/collector/members/$other->id")->assertForbidden();
    }

    public function test_two_people_with_the_same_name_are_both_proposed(): void
    {
        $this->person('Test Membre Deux', $this->users['member']->zone_id);
        $this->users['member']->update(['name' => 'Test Membre Un']);

        $this->get('/collector/payments/collect?search=membre')->assertOk()->assertSee('Test Membre Un')->assertSee('Test Membre Deux')->assertDontSee('payment-form');
    }

    public function test_late_installments_are_ready_and_the_far_ones_are_folded(): void
    {
        $lines = $this->installments();
        $html = $this->get('/collector/payments/collect?user_id=' . $this->users['member']->id)->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/value="' . $lines[0]->id . '"[^>]* checked/', $html);
        $this->assertDoesNotMatchRegularExpression('/value="' . $lines[1]->id . '"[^>]* checked/', $html);
        // The next one stays in sight; every line stays in the page, for the balance of the loan
        $folded = strpos($html, '<details class="cp-more"');
        $this->assertLessThan($folded, strpos($html, 'value="' . $lines[1]->id . '"'));
        $this->assertGreaterThan($folded, strpos($html, 'value="' . $lines[2]->id . '"'));
        $this->assertSame($lines->count(), substr_count($html, 'class="repayment-checkbox'));
    }

    public function test_the_member_list_filters_late_and_free_members(): void
    {
        $free = $this->person('Sans Credit', $this->users['member']->zone_id);
        $this->saving(6000);
        $names = fn (string $query) => $this->get("/collector/members?$query")->assertOk()->viewData('members')->pluck('id')->all();

        $this->assertSame([$this->users['member']->id], $names('show=late'));
        $this->assertSame([$this->users['member']->id], $names('show=loan'));
        $this->assertSame([$free->id], $names('show=none'));
        $this->assertSame([$free->id], $names('search=CREDIT'));
        $this->assertSame(['all' => 2, 'late' => 1, 'loan' => 1, 'none' => 1], $this->get('/collector/members')->assertSee('6 000 CDF')->viewData('counts')->all());
    }

    public function test_the_member_page_counts_only_approved_savings(): void
    {
        $this->saving(6000);
        $this->saving(9999, ['status' => 'pending']);

        $page = $this->get('/collector/members/' . $this->users['member']->id)->assertOk()->assertSee('6 000 CDF')->assertDontSee('cp_');
        $this->assertSame(6000.0, $page->viewData('balance'));
    }

    public function test_the_operations_are_one_list_and_the_totals_follow_the_dates(): void
    {
        $this->saving(4000, ['transaction_date' => today()->subDays(40)]);
        $this->saving(1000, ['transaction_type' => 'withdrawal']);
        $this->saving(5555, ['recorded_by' => $this->users['admin']->id]);
        $this->travel(1)->minutes();
        $this->pay('collector', '/collector/payments/process', 2500, [1]);
        $list = fn (string $query = '') => $this->get("/collector/transactions?$query")->assertOk()->assertDontSee('5 555');

        $this->assertSame(['repayment', 'withdrawal', 'deposit'], $list()->viewData('rows')->pluck('kind')->all());
        $this->assertSame(['repaid' => 2500.0, 'saved' => 4000.0, 'withdrawn' => 1000.0, 'cards' => 0.0, 'net' => 5500.0], $list()->viewData('sums'));
        $this->assertSame(0.0, $list('date_from=' . today()->toDateString())->viewData('sums')['saved']);
        $this->assertSame(['withdrawal'], $list('type=withdrawal')->viewData('rows')->pluck('kind')->all());
        $list('type[]=x&date_from=nope')->assertSee('2 500 CDF');
    }

    public function test_a_new_member_is_created_with_a_local_phone_number(): void
    {
        $data = ['activity' => 'Couture', 'name' => 'Neema Nouvelle', 'phone_number' => '0970 000 123', 'zone_id' => $this->users['member']->zone_id, 'auth_method' => 'pin', 'pin' => '4826', 'pin_confirmation' => '1111'];

        $this->post('/collector/members', $data)->assertSessionHasErrors('pin');
        $this->assertNull(session()->getOldInput('pin'), 'The code must not stay in the session');
        $this->get('/collector/members/create')->assertOk()->assertSee('Neema Nouvelle');

        $this->post('/collector/members', ['pin_confirmation' => '4826', 'zone_id' => $this->elsewhere->id] + $data)->assertSessionHasErrors('zone_id');
        $this->post('/collector/members', ['pin_confirmation' => '4826'] + $data)->assertSessionHas('success');
        $this->assertSame('+243970000123', User::where('name', 'Neema Nouvelle')->sole()->phone_number);
    }

    private function person(string $name, int $zone): User
    {
        $user = User::forceCreate(['name' => $name, 'email' => str($name)->slug() . '@example.test', 'password' => 'x', 'sacco_id' => $this->loan->sacco_id, 'zone_id' => $zone,
            'status' => 'active', 'membership_number' => 'TST-' . str($name)->slug()]);
        $user->assignRole('member');

        return $user;
    }

    private function saving(float $amount, array $data = []): SavingsTransaction
    {
        static $number = 0;

        return SavingsTransaction::forceCreate($data + ['transaction_number' => 'S-' . ++$number, 'user_id' => $this->users['member']->id, 'sacco_id' => $this->loan->sacco_id, 'amount' => $amount,
            'transaction_type' => 'deposit', 'transaction_date' => today(), 'recorded_by' => $this->users['collector']->id, 'status' => 'approved', 'balance_after' => $amount]);
    }
}
