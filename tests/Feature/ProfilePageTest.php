<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** "My profile": one page for every role. */
class ProfilePageTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        foreach (['boss' => $this->users['admin']->sacco_id, 'super_admin' => null] as $role => $sacco) {
            Role::findOrCreate($role, 'web');
            $this->users[$role] = User::forceCreate(['name' => "Test {$role}", 'email' => "{$role}@example.test", 'password' => bcrypt('secret'), 'sacco_id' => $sacco, 'status' => 'active']);
            $this->users[$role]->assignRole($role);
        }
    }

    public function test_every_role_sees_its_profile_with_its_own_figures(): void
    {
        $figures = [
            'admin' => ['total_members' => 1, 'treasurers' => 1, 'pending_loans' => 0, 'active_loans' => 1],
            'treasurer' => ['assigned_loans' => 1, 'pending_verification' => 0, 'verified_loans' => 0],
            'collector' => ['assigned_zones' => 1, 'members_in_zones' => 1, 'collections_this_month' => '0 CDF'],
            'boss' => ['total_members' => 1, 'zones' => 1, 'active_loans' => 1],
            'super_admin' => ['pf_saccos' => \App\Models\Sacco::where('status', 'active')->count(), 'total_members' => 1, 'pending_applications' => 0],
            'member' => ['total_savings' => '0 CDF', 'active_loans' => 1, 'pending_applications' => 0],
        ];
        foreach ($figures as $role => $expected) {
            $page = $this->actingAs($this->users[$role])->get(route('profile.show'))->assertOk()->assertSee("Test {$role}")->assertDontSee('N/A');
            $actual = array_map(fn ($figure) => is_string($figure) ? preg_replace('/\s/u', ' ', $figure) : $figure, $page->viewData('figures'));
            $this->assertSame($expected, $actual, $role);
            $this->assertDoesNotMatchRegularExpression('/>\s*(pf_|sd_|rq_)[a-z_]+\s*</', $page->getContent(), $role);
        }
    }

    public function test_a_collector_without_zone_has_no_member(): void
    {
        $this->users['collector']->zones()->detach();
        $page = $this->actingAs($this->users['collector'])->get(route('profile.show'))->assertOk()->assertSee(__('no_zone_assigned'));
        $this->assertSame(0, $page->viewData('figures')['members_in_zones']);
    }

    public function test_the_page_lists_what_is_missing_and_the_photo_can_be_changed(): void
    {
        Storage::fake('public');
        $member = $this->users['member'];
        $this->actingAs($member)->get(route('profile.show'))->assertSee(route('profile.edit') . '#phone_number', false);

        $this->postJson(route('profile.update-photo'), ['profile_photo' => UploadedFile::fake()->create('a.pdf', 10, 'application/pdf')])->assertUnprocessable();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==');
        $this->postJson(route('profile.update-photo'), ['profile_photo' => UploadedFile::fake()->createWithContent('a.png', $png)])->assertOk();
        Storage::disk('public')->assertExists($member->fresh()->profile_photo);

        $member->fresh()->update(['phone_number' => '+243970000001', 'address' => 'Goma', 'national_id' => 'X1', 'next_of_kin_name' => 'A', 'next_of_kin_phone' => '+243970000002']);
        $this->actingAs($member->fresh())->get(route('profile.show'))->assertSee(__('pf_complete_text'))->assertDontSee('#phone_number', false);
    }

    public function test_every_role_can_open_and_save_the_form(): void
    {
        foreach ($this->users as $role => $user) {
            $html = $this->actingAs($user)->get(route('profile.edit'))->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/>\s*(pf_|pe_|sr_|tip_)[a-z_]+\s*</', $html, $role);
            $this->assertSame($role === 'member', str_contains($html, 'id="membership_date"'), $role);
            $this->assertStringNotContainsString('name="membership_date"', $html);
            $this->assertSame($role === 'treasurer', str_contains($html, 'name="position"'), $role);
            $this->assertStringNotContainsString('name="membership_number"', $html);

            // Exactly what the form sends
            preg_match_all('/<(?:input|textarea)[^>]* name="([a-z_]+)"/', $html, $found);
            $sent = array_fill_keys(array_diff($found[1], ['_token', '_method', 'profile_photo']), null);
            $sent = ['name' => "Nouveau {$role}", 'email' => $user->email, 'phone_number' => '0970 000 001', 'next_of_kin_name' => 'Amina'] + $sent;
            $this->put(route('profile.update'), $sent)->assertSessionHasNoErrors()->assertRedirect(route('profile.show'));

            $saved = $user->fresh();
            $this->assertSame(["Nouveau {$role}", '+243970000001', 'Amina'], [$saved->name, $saved->phone_number, $saved->next_of_kin_name]);
            $this->assertSame([$user->membership_number, $user->password], [$saved->membership_number, $saved->password]);
        }
    }

    public function test_only_the_admin_changes_the_membership_date(): void
    {
        $member = $this->users['member'];
        $member->update(['membership_date' => '2026-01-15']);
        $form = ['name' => $member->name, 'email' => $member->email, 'membership_date' => '2030-01-01'];

        foreach (['profile.update', 'member.profile.update'] as $route) {
            $this->actingAs($member)->put(route($route), $form)->assertSessionHasNoErrors();
            $this->put(route($route), array_diff_key($form, ['membership_date' => 1]))->assertSessionHasNoErrors();
            $this->assertSame('2026-01-15', $member->fresh()->membership_date->format('Y-m-d'), $route);
        }

        $page = $this->actingAs($this->users['admin'])->get(route('admin.users.edit', $member))->assertOk()->getContent();
        $this->assertStringContainsString('name="membership_date"', $page);
        $this->put(route('admin.users.update', $member), $form + ['role' => 'member', 'auth_method' => 'password', 'national_id' => 'N1', 'status' => 'active', 'phone_number' => '+243970000001', 'address' => 'Goma', 'zone_id' => $member->zone_id, 'birth_date' => '1990-01-01', 'gender' => 'female',
            'id_document_type' => 'passport', 'id_document_number' => 'P1', 'next_of_kin_name' => 'Amina', 'next_of_kin_phone' => '+243970000002', 'next_of_kin_relationship' => 'x'])->assertSessionHasNoErrors();
        $this->assertSame('2030-01-01', $member->fresh()->membership_date->format('Y-m-d'));
    }

    public function test_the_form_shows_each_error_next_to_its_field_and_never_the_passwords(): void
    {
        $this->actingAs($this->users['member'])->from(route('profile.edit'))->followingRedirects()
            ->put(route('profile.update'), ['name' => 'Jeanne', 'email' => 'member@example.test', 'address' => 'Goma centre', 'current_password' => 'mauvais-secret', 'new_password' => 'nouveau-secret', 'new_password_confirmation' => 'nouveau-secret'])
            ->assertOk()->assertSee('id="current_password-error"', false)->assertSee('Goma centre')->assertDontSee('mauvais-secret')->assertDontSee('nouveau-secret');
    }
}
