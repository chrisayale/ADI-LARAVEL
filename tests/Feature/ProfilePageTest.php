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
}
