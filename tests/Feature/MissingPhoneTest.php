<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The numbers of members recorded without a phone are typed on one page. */
class MissingPhoneTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->users['member']->forceFill(['name' => 'Deja Joint', 'phone_number' => '0970000001'])->save();
        $this->actingAs($this->users['admin']);
    }

    private function member(string $name, ?int $sacco = null, ?int $zone = null): User
    {
        return User::forceCreate(['name' => $name, 'email' => uniqid() . '@example.test', 'password' => 'secret123', 'status' => 'active', 'membership_number' => uniqid('M-'),
            'sacco_id' => $sacco ?? $this->users['admin']->sacco_id, 'zone_id' => $zone])->assignRole('member');
    }

    public function test_good_numbers_are_saved_and_the_others_stay_on_the_page(): void
    {
        [$a, $b, $c, $d] = [$this->member('Aline'), $this->member('Brigitte'), $this->member('Chance'), $this->member('Denise')];
        $this->get('/admin/users')->assertOk()->assertSee('Téléphones à compléter (4)');
        $this->get('/admin/users/phones')->assertOk()->assertSee('Aline')->assertDontSee('Deja Joint')->assertDontSee('mp_');

        $this->post('/admin/users/phones', ['phones' => [$a->id => '0970 000 011', $b->id => '123', $c->id => '+243970000001', $d->id => '']])->assertRedirect('/admin/users/phones')->assertSessionHas('success');
        $this->assertSame(['+243970000011', null, null, null], collect([$a, $b, $c, $d])->map(fn ($user) => $user->fresh()->phone_number)->all());
        $this->get('/admin/users/phones')->assertSee('value="123"', false)->assertSee('Numéro non valable')->assertSee('déjà celui de Deja Joint')->assertDontSee('Aline');

        // The same phone for two people, once confirmed
        $this->post('/admin/users/phones', ['phones' => [$c->id => '+243970000001'], 'shared' => [$c->id => '1']])->assertSessionHasNoErrors();
        $this->assertSame('+243970000001', $c->fresh()->phone_number);

        // The same new number typed twice is asked about as well
        $this->post('/admin/users/phones', ['phones' => [$b->id => '0970000012', $d->id => '0970000012']])->assertSessionHasErrors("shared.{$d->id}");
        $this->assertNull($d->fresh()->phone_number);
        $this->assertSame(0, WhatsAppMessage::count());
    }

    public function test_a_number_is_never_replaced_and_other_saccos_and_roles_are_out_of_reach(): void
    {
        $foreign = $this->member('Loin', Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active'])->id);
        $this->users['collector']->forceFill(['phone_number' => null])->save();
        $ids = [$foreign->id, $this->users['member']->id, $this->users['collector']->id];
        $this->get('/admin/users/phones')->assertDontSee('Loin')->assertSee('Tous les membres ont un numéro');
        $this->post('/admin/users/phones', ['phones' => array_fill_keys($ids, '0970000033')]);
        $this->assertSame(0, User::where('phone_number', '+243970000033')->count());

        foreach (['collector', 'treasurer', 'member'] as $role) {
            $this->actingAs($this->users[$role])->get('/admin/users/phones')->assertForbidden();
            $this->post('/admin/users/phones', ['phones' => [1 => '0970000034']])->assertForbidden();
        }
    }

    public function test_the_list_can_be_read_zone_by_zone(): void
    {
        $zone = Zone::forceCreate(['sacco_id' => $this->users['admin']->sacco_id, 'name' => 'Bureau', 'code' => 'BU']);
        $this->member('Dans Bureau', null, $zone->id);
        $this->member('Ailleurs');
        $this->get("/admin/users/phones?zone={$zone->id}")->assertOk()->assertSee('Dans Bureau')->assertDontSee('Ailleurs');
        $this->post('/admin/users/phones', ['zone' => $zone->id, 'phones' => [999999 => '0970000001']])->assertRedirect("/admin/users/phones?zone={$zone->id}");
    }
}
