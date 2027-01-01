<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Activities;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The business activity of a member: chosen in the list of the FC, or specified in words; and the birth date. */
class MemberActivityTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
    }

    private function form(array $more = []): array
    {
        return $more + ['name' => 'Neema Bahati', 'phone_number' => '+243970000061', 'address' => 'Goma', 'national_id' => 'ID-61', 'status' => 'active', 'next_of_kin_name' => 'Paul',
            'next_of_kin_phone' => '+243970000099', 'next_of_kin_relationship' => 'Frère', 'auth_method' => 'pin', 'pin' => '7391', 'pin_confirmation' => '7391', 'role' => 'member',
            'zone_id' => $this->users['collector']->zone_id];
    }

    private function member(): User
    {
        return User::where('phone_number', '+243970000061')->sole();
    }

    public function test_the_office_chooses_an_activity_and_a_birth_date(): void
    {
        $this->actingAs($this->users['admin'])->get('/admin/users/create')->assertOk()->assertSee('<option value="Couture"', false)->assertSee('Autre (à préciser)')->assertSee('name="birth_date"', false);
        $this->post('/admin/users', $this->form())->assertSessionHasErrors('activity');
        $this->post('/admin/users', $this->form(['activity' => 'Inconnue']))->assertSessionHasErrors('activity');
        $this->post('/admin/users', $this->form(['activity' => Activities::OTHER, 'activity_other' => ' ']))->assertSessionHasErrors('activity_other');
        $this->post('/admin/users', $this->form(['activity' => 'Couture', 'birth_date' => today()->addDay()->toDateString()]))->assertSessionHasErrors('birth_date');
        $this->post('/admin/users', $this->form(['activity' => 'Couture', 'birth_date' => '1990-05-04']))->assertSessionHasNoErrors();

        $this->assertSame(['Couture', '1990-05-04'], [$this->member()->activity, $this->member()->birth_date->toDateString()]);
        $this->get('/admin/users/' . $this->member()->id)->assertOk()->assertSee('Couture')->assertSee('04/05/1990');

        // The staff has no business activity
        $this->post('/admin/users', $this->form(['role' => 'treasurer', 'phone_number' => '+243970000062', 'national_id' => 'ID-62']))->assertSessionHasNoErrors();
    }

    public function test_a_collector_specifies_another_activity(): void
    {
        $this->actingAs($this->users['collector'])->get('/collector/members/create')->assertOk()->assertSee('Autre (à préciser)')->assertSee('name="birth_date"', false);
        $this->post('/collector/members', $this->form())->assertSessionHasErrors('activity');
        $this->post('/collector/members', $this->form(['activity' => Activities::OTHER]))->assertSessionHasErrors('activity_other');
        // What was typed is still there after an error
        $this->post('/collector/members', $this->form(['activity' => Activities::OTHER, 'activity_other' => 'Vente de miel', 'pin' => '1']))->assertSessionHasErrors('pin');
        $this->get('/collector/members/create')->assertSee('value="Vente de miel"', false)->assertDontSee('id="activity-other"  hidden', false);

        $this->post('/collector/members', $this->form(['activity' => Activities::OTHER, 'activity_other' => '  Vente   de miel ']))->assertSessionHas('success');
        $this->assertSame('Vente de miel', $this->member()->activity);
        $this->get('/collector/members/' . $this->member()->id)->assertOk()->assertSee('Vente de miel');
        $this->actingAs($this->users['admin'])->get('/admin/activities')->assertOk()->assertSee('<h1>Activités commerciales</h1>', false)->assertSee('Vente de miel (1)');
        $this->get('/admin/users/' . $this->member()->id . '/edit')->assertOk()->assertSee('<option value="__other" selected', false)->assertSee('value="Vente de miel"', false);
    }

    public function test_an_activity_typed_by_hand_takes_the_spelling_of_the_list(): void
    {
        $this->actingAs($this->users['collector'])->post('/collector/members', $this->form(['activity' => Activities::OTHER, 'activity_other' => 'couture']))->assertSessionHas('success');
        $this->assertSame('Couture', $this->member()->activity);
    }

    public function test_the_administrator_prepares_the_list_and_old_members_keep_their_activity(): void
    {
        $this->users['member']->update(['activity' => 'Couture']);
        $sacco = $this->users['admin']->sacco;
        $sacco->update(['settings' => ['card_price' => 5000]]);

        $this->actingAs($this->users['admin'])->put('/admin/activities', ['activities' => " \n "])->assertSessionHasErrors('activities');
        $this->put('/admin/activities', ['activities' => str_repeat('a', 101)])->assertSessionHasErrors('activities');
        $this->put('/admin/activities', ['activities' => "Pharmacie\r\n\r\n  Vente  de miel\r\npharmacie\r\nAutre"])->assertSessionHasNoErrors();
        $this->assertSame(['Pharmacie', 'Vente de miel'], $sacco->fresh()->activities());
        $this->assertSame(5000, $sacco->fresh()->settings['card_price']);

        $this->users['collector']->unsetRelation('sacco');
        $this->actingAs($this->users['collector'])->get('/collector/members/create')->assertSee('<option value="Pharmacie"', false)->assertDontSee('<option value="Couture"', false);
        $this->assertSame('Couture', $this->users['member']->fresh()->activity);

        foreach (['collector', 'treasurer', 'member'] as $role) {
            $this->actingAs($this->users[$role])->get('/admin/activities')->assertForbidden();
            $this->put('/admin/activities', ['activities' => 'X'])->assertForbidden();
        }
    }

    public function test_a_member_from_before_can_be_saved_without_an_activity(): void
    {
        $member = $this->users['member'];
        $form = $this->form(['phone_number' => '+243970000063', 'activity' => '', 'birth_date' => '']);
        $this->actingAs($this->users['admin'])->put("/admin/users/{$member->id}", $form)->assertSessionHasNoErrors();
        $this->assertNull($member->fresh()->activity);
        $this->put("/admin/users/{$member->id}", ['activity' => 'Couture'] + $form)->assertSessionHasNoErrors();
        $this->assertSame('Couture', $member->fresh()->activity);
    }
}
