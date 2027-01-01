<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** Members offered while a name is typed, to record a repayment or savings. */
class MemberSuggestionsTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const PAGES = [
        'collector' => ['/collector/payments/collect', '/collector/savings/create'],
        'treasurer' => ['/treasurer/repayments/collect', '/treasurer/savings/create'],
        'admin' => ['/admin/payments/collect', '/admin/savings/create', '/admin/cards/pay'],
    ];

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
    }

    private function member(string $name, array $extra = []): User
    {
        $member = User::forceCreate($extra + ['name' => $name, 'email' => uniqid() . '@example.test', 'password' => 'x', 'sacco_id' => $this->users['admin']->sacco_id,
            'zone_id' => $this->users['collector']->zone_id, 'status' => 'active', 'membership_number' => 'MEM-' . User::withoutGlobalScopes()->count()]);

        return $member->assignRole('member');
    }

    private function names(string $role, string $page, string $typed): array
    {
        return $this->actingAs($this->users[$role])->getJson("{$page}?suggest=" . urlencode($typed))->assertOk()->json('people.*.name');
    }

    public function test_every_page_offers_the_members_and_opens_the_chosen_one(): void
    {
        $kavira = $this->member('KAVIRA HADIDJA', ['phone_number' => '+243990000777']);

        foreach (self::PAGES as $role => $pages) {
            foreach ($pages as $page) {
                $this->actingAs($this->users[$role])->get($page)->assertOk()->assertSee('id="ms-suggest"', false);
                $person = $this->getJson("{$page}?suggest=kav")->assertOk()->assertJsonCount(1, 'people')->json('people.0');
                $this->assertSame('KAVIRA HADIDJA', $person['name']);
                $this->assertStringContainsString('+243990000777', $person['details']);
                $this->assertStringEndsWith("{$page}?user_id={$kavira->id}", $person['url']);
                $this->get($person['url'])->assertOk()->assertSee('KAVIRA HADIDJA')->assertDontSee('id="ms-suggest"', false);
                $this->assertSame(['KAVIRA HADIDJA'], $this->names($role, $page, '0990000777'));
                $this->assertSame(['KAVIRA HADIDJA'], $this->names($role, $page, '#' . $kavira->membership_number));
            }
        }
    }

    public function test_only_the_people_of_the_page_are_offered(): void
    {
        $zone = Zone::forceCreate(['sacco_id' => $this->users['admin']->sacco_id, 'name' => 'Zone B', 'code' => 'ZB']);
        $other = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);
        $this->member('ZAWADI ICI');
        $this->member('ZAWADI AILLEURS', ['zone_id' => $zone->id]);
        $this->member('ZAWADI SUSPENDU', ['status' => 'suspended']);
        $this->member('ZAWADI AUTRE FC', ['sacco_id' => $other->id]);

        foreach (self::PAGES['collector'] as $page) {
            $this->assertSame(['ZAWADI ICI'], $this->names('collector', $page, 'zawadi'));
        }
        $this->assertSame(['ZAWADI AILLEURS', 'ZAWADI ICI'], $this->names('admin', '/admin/savings/create', 'zawadi'));
        $this->assertSame([], $this->names('admin', '/admin/savings/create', 'Test treasurer'));

        $this->users['collector']->zones()->detach();
        $this->assertSame([], $this->names('collector', '/collector/payments/collect', 'zawadi'));
        $this->actingAs($this->users['member'])->getJson('/collector/payments/collect?suggest=zawadi')->assertJsonMissingPath('people');
    }

    public function test_the_best_names_come_first_and_the_list_stays_short(): void
    {
        $this->member('BAKAMBA JEAN');
        $this->member('FURAHA KAMBALE');
        $this->member('KAMBERE ALINE');
        $this->assertSame(['KAMBERE ALINE', 'FURAHA KAMBALE', 'BAKAMBA JEAN'], $this->names('collector', '/collector/payments/collect', 'kamb'));
        $this->assertSame(['KAMBERE ALINE'], $this->names('collector', '/collector/payments/collect', 'aline kam'));

        foreach (range(1, 9) as $i) {
            $this->member("NEEMA {$i}");
        }
        $this->getJson('/collector/payments/collect?suggest=neema')->assertJsonCount(8, 'people')->assertJson(['more' => true]);
        $this->getJson('/collector/payments/collect?suggest=n')->assertJsonCount(0, 'people');
    }
}
