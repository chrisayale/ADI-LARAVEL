<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The lists of the collectors and of the zones, for the admin of a SACCO. */
class CollectorAndZoneListTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private Zone $empty;

    private Zone $foreign;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $sacco = $this->users['admin']->sacco_id;
        $this->empty = Zone::forceCreate(['sacco_id' => $sacco, 'name' => 'Zone Vide', 'code' => 'ZV']);
        $other = Sacco::forceCreate(['name' => 'Autre', 'code' => 'AU0001', 'status' => 'active']);
        $this->foreign = Zone::forceCreate(['sacco_id' => $other->id, 'name' => 'Zone Lointaine', 'code' => 'ZL']);
        $far = User::forceCreate(['name' => 'LOIN', 'email' => 'loin@example.test', 'password' => 'x', 'status' => 'active', 'sacco_id' => $other->id, 'zone_id' => $this->foreign->id])->assignRole('member', 'collector');

        $this->money($sacco, $this->users['member'], $this->users['collector']);
        $this->money($other->id, $far, $far);
        $this->actingAs($this->users['admin']);
    }

    /** 2,000 repaid and 5,000 saved today, 1,000 repaid two months ago; 700 still waiting. */
    private function money(int $sacco, User $member, User $by): void
    {
        foreach ([[2000, today()], [1000, today()->subMonthsNoOverflow(2)]] as [$amount, $date]) {
            PaymentTransaction::forceCreate(['transaction_number' => uniqid('T'), 'receipt_number' => uniqid('R'), 'user_id' => $member->id, 'sacco_id' => $sacco, 'amount' => $amount, 'payment_type' => 'loan_repayment',
                'payment_method' => 'cash', 'payment_date' => $date, 'recorded_by' => $by->id, 'status' => 'completed']);
        }
        foreach ([[5000, 'approved'], [700, 'pending']] as [$amount, $status]) {
            SavingsTransaction::forceCreate(['transaction_number' => uniqid('S'), 'user_id' => $member->id, 'sacco_id' => $sacco, 'amount' => $amount, 'transaction_type' => 'deposit',
                'transaction_date' => today(), 'recorded_by' => $by->id, 'status' => $status, 'balance_after' => 0]);
        }
    }

    private function assertTranslated($page): void
    {
        $this->assertDoesNotMatchRegularExpression('/>\s*(ul|la|lo|sd|cl|zn|wa)_[a-z_]+\s*</', $page->getContent());
        $page->assertDontSee('LOIN')->assertDontSee('Zone Lointaine');
    }

    public function test_the_collectors_show_the_members_they_follow_and_the_money_received(): void
    {
        $page = $this->get(route('admin.collectors.index'))->assertOk()->assertSee('7 000 CDF');
        $this->assertSame([1, 1, 7000.0, 7000.0], [$page->viewData('total'), $page->viewData('followed'), $page->viewData('receivedToday'), $page->viewData('receivedMonth')]);
        $this->assertSame(['empty' => 1], $page->viewData('todo'));
        $this->assertTranslated($page);

        $this->installments()->first()->update(['due_date' => today()->subDay()]);
        $this->get(route('admin.collectors.index'))->assertSee(trans_choice('cl_late', 1, ['count' => 1]));

        $this->users['collector']->zones()->detach();
        $names = fn (array $query) => $this->get(route('admin.collectors.index', $query))->assertOk()->viewData('collectors')->pluck('name')->all();
        $this->assertSame(['Test collector'], $names(['zone' => 'none']));
        $this->assertSame([], $names(['zone' => $this->empty->id]));
        $this->assertSame(['Test collector'], $names(['search' => 'COLLECTOR test', 'zone' => $this->foreign->id]));
        $this->assertSame([], $names(['status' => 'suspended']));
        $this->get('/admin/collectors?search[]=a&zone[]=1&status=all')->assertOk();
    }

    public function test_the_zones_show_their_members_savings_and_loans(): void
    {
        $page = $this->get(route('admin.zones.index'))->assertOk()->assertSee('5 000 CDF')->assertSee('11 100 CDF');
        $this->assertSame([2, 1, 5000.0, 11100.0], [$page->viewData('total'), $page->viewData('members'), (float) $page->viewData('savings'), (float) $page->viewData('left')]);
        $this->assertSame(['collector' => 1, 'empty' => 1], $page->viewData('todo'));
        $this->assertTranslated($page);

        $names = fn (array $query) => $this->get(route('admin.zones.index', $query))->assertOk()->viewData('zones')->pluck('name')->values()->all();
        $this->assertSame(['Zone Vide'], $names(['need' => 'collector']));
        $this->assertSame(['Zone Vide'], $names(['search' => 'VIDE']));
        $this->assertSame(['Zone A', 'Zone Vide'], $names(['sort' => 'savings']));
        $this->assertSame([], $names(['status' => 'inactive']));
        $this->get('/admin/zones?search[]=a&need[]=1')->assertOk();
        // Only a zone that nobody uses can be deleted
        $page->assertSee(route('admin.zones.destroy', $this->empty) . '" onsubmit', false)->assertDontSee('action="' . route('admin.zones.destroy', $this->users['member']->zone_id) . '" onsubmit', false);
    }

    public function test_a_zone_of_another_sacco_cannot_be_given(): void
    {
        $collector = $this->users['collector'];
        $this->post(route('admin.collectors.assign-zones', $collector), ['zones' => [$this->foreign->id]])->assertSessionHasErrors('zones.0');
        $this->assertSame(['Zone A'], $collector->zones()->pluck('name')->all());

        $this->post(route('admin.collectors.assign-zones', $collector), ['zones' => [$this->empty->id]])->assertSessionHasNoErrors();
        $this->assertSame(['Zone Vide'], $collector->zones()->pluck('name')->all());
    }
}
