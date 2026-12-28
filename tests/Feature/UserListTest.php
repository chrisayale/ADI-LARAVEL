<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The list of the people of a SACCO, for its admin. */
class UserListTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->users['member']->update(['name' => 'ALINE JACK TEMEKE', 'phone_number' => '+243970000001', 'pin_code' => bcrypt('1234')]);
        $this->member('BEA KASO', ['zone_id' => null]);
        $this->saving($this->users['member'], 5000);
        $this->saving($this->users['member'], 1500, 'withdrawal');
        $this->saving($this->users['member'], 9000, 'deposit', 'pending');
        $this->actingAs($this->users['admin']);
    }

    private function member(string $name, array $more = []): User
    {
        $user = User::forceCreate($more + ['name' => $name, 'email' => uniqid() . '@example.test', 'password' => 'x', 'status' => 'active',
            'sacco_id' => $this->users['admin']->sacco_id, 'zone_id' => $this->users['member']->zone_id, 'membership_number' => uniqid('MEM-')]);

        return tap($user)->assignRole('member');
    }

    private function saving(User $user, float $amount, string $type = 'deposit', string $status = 'approved'): void
    {
        SavingsTransaction::forceCreate(['transaction_number' => uniqid('SAV-'), 'user_id' => $user->id, 'sacco_id' => $user->sacco_id, 'amount' => $amount, 'transaction_type' => $type,
            'transaction_date' => today(), 'recorded_by' => $this->users['admin']->id, 'status' => $status, 'balance_after' => 0]);
    }

    /** @return string[] names of the list */
    private function names(array $query): array
    {
        return $this->get(route('admin.users.index', $query))->assertOk()->viewData('users')->pluck('name')->all();
    }

    public function test_the_figures_and_the_rows_show_the_real_amounts(): void
    {
        $page = $this->get(route('admin.users.index'))->assertOk();
        $this->assertSame([2, 3, 3500.0, 11100.0], [$page->viewData('memberCount'), $page->viewData('staffCount'), $page->viewData('savings'), $page->viewData('left')]);
        $this->assertSame(['phone' => 1, 'pin' => 1, 'zone' => 1], $page->viewData('todo'));
        $this->assertSame(['all' => 5, 'member' => 2, 'collector' => 1, 'treasurer' => 1, 'boss' => 0, 'admin' => 1], $page->viewData('counts')->all());
        $page->assertSee('3 500 CDF')->assertSee('11 100 CDF')->assertSee('Zone A');
        $this->assertDoesNotMatchRegularExpression('/>\s*(ul_|la_|lo_|sd_|mp_|wa_)[a-z_]+\s*</', $page->getContent());

        $this->installments()->first()->update(['due_date' => today()->subDays(4)]);
        $page = $this->get(route('admin.users.index', ['need' => 'late']))->assertSee(__('lo_late_since', ['count' => 4]));
        $this->assertSame(['ALINE JACK TEMEKE'], $page->viewData('users')->pluck('name')->all());
        $this->assertSame(1, $page->viewData('todo')['late']);
    }

    public function test_the_search_ignores_capitals_word_order_and_the_way_a_phone_is_written(): void
    {
        foreach (['aline', 'Temeke aline', '0970 000 001', '+243970000001', '00243970000001', 'tst-member', 'MEMBER@example.test'] as $search) {
            $this->assertSame(['ALINE JACK TEMEKE'], $this->names(['search' => $search]), $search);
        }
        $this->assertSame([], $this->names(['search' => 'aline kaso']));
        $this->get(route('admin.users.index', ['search' => 'personne']))->assertSee(__('la_none_match'));
    }

    public function test_the_filters_choose_the_right_people(): void
    {
        $this->assertSame(['BEA KASO'], $this->names(['need' => 'phone']));
        $this->assertSame(['BEA KASO'], $this->names(['need' => 'pin']));
        $this->assertSame(['BEA KASO'], $this->names(['zone' => 'none']));
        $this->assertSame(['ALINE JACK TEMEKE'], $this->names(['need' => 'loan']));
        $this->assertSame(['ALINE JACK TEMEKE', 'Test collector'], $this->names(['zone' => $this->users['member']->zone_id]));
        $this->assertSame('ALINE JACK TEMEKE', $this->names(['sort' => 'savings', 'role' => 'member'])[0]);
        $this->assertSame(['Test treasurer'], $this->names(['role' => 'treasurer']));
        // Old or wrong addresses show the whole list
        $this->assertCount(5, $this->names(['role' => 'pirate', 'status' => 'all', 'zone' => '999', 'need' => 'x']));
        $this->get('/admin/users?search[]=a&role[]=b')->assertOk();
    }

    public function test_nothing_of_another_sacco_is_counted(): void
    {
        $other = Sacco::forceCreate(['name' => 'Autre', 'code' => 'AU0001', 'status' => 'active']);
        $zone = Zone::forceCreate(['sacco_id' => $other->id, 'name' => 'Zone Lointaine', 'code' => 'ZL']);
        $this->saving($this->member('LOIN', ['sacco_id' => $other->id, 'zone_id' => $zone->id]), 77000);

        $page = $this->get(route('admin.users.index'))->assertOk()->assertDontSee('LOIN')->assertDontSee('Zone Lointaine');
        $this->assertSame([2, 3500.0], [$page->viewData('memberCount'), $page->viewData('savings')]);
        $this->assertSame([], $this->names(['search' => 'loin']));
    }

    public function test_more_people_do_not_cost_more_queries(): void
    {
        $count = function () {
            DB::flushQueryLog();
            DB::enableQueryLog();
            $this->get(route('admin.users.index'))->assertOk();

            return count(DB::getQueryLog());
        };
        $count();
        $before = $count();
        for ($i = 0; $i < 10; $i++) {
            $this->member("MEMBRE {$i}");
        }
        $this->assertSame($before, $count());
    }
}
