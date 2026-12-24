<?php

namespace Tests\Feature;

use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $role, ?int $saccoId = null): User
    {
        $user = User::forceCreate(['name' => 'Chris Test', 'email' => uniqid() . '@example.test', 'password' => bcrypt('secret-123'),
            'status' => 'active', 'sacco_id' => $saccoId]);
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    private function saccoRequest(string $name, string $status): RequestSacco
    {
        return RequestSacco::forceCreate(['name' => $name, 'code' => strtoupper($name), 'status' => $status, 'applicant_name' => 'Amina',
            'phone_number' => '+243990000000', 'address' => 'Goma']);
    }

    public function test_it_shows_what_waits_for_a_decision(): void
    {
        $this->saccoRequest('Tujenge', 'pending');
        $this->saccoRequest('Ancienne', 'approved');
        $sacco = Sacco::default();
        $admin = $this->user('super_admin');

        $this->actingAs($admin)->get('/dashboard')->assertOk()
            ->assertSee('Bonjour, Chris')->assertSee('Tujenge')->assertDontSee('Ancienne')
            ->assertSee(route('super-admin.sacos.official-account', $sacco), false)
            ->assertDontSee('{{name}}')->assertDontSee('sd_');

        // Once the SACCO has an administrator, it is no longer in the list
        $this->user('admin', $sacco->id);
        $this->actingAs($admin)->get('/dashboard')->assertDontSee(route('super-admin.sacos.official-account', $sacco), false);
    }

    public function test_every_link_of_the_page_opens_for_the_super_admin(): void
    {
        $this->saccoRequest('Tujenge', 'pending');
        $html = $this->actingAs($this->user('super_admin'))->get('/dashboard')->getContent();
        preg_match_all('#<a\s[^>]*href="(' . preg_quote(url('/'), '#') . '[^"]*)"#', $html, $found);
        $links = array_filter(array_unique($found[1]), fn ($link) => ! str_contains($link, '/lang/'));

        $this->assertGreaterThan(6, count($links));
        foreach ($links as $link) {
            $this->assertSame(200, $this->get($link)->status(), $link);
        }
    }

    public function test_other_roles_keep_their_own_dashboard(): void
    {
        $this->actingAs($this->user('admin', Sacco::default()->id))->get('/dashboard')->assertRedirect(route('admin.dashboard'));
        $this->actingAs($this->user('member', Sacco::default()->id))->get('/dashboard')->assertRedirect(route('member.dashboard'));
        $this->get(route('member.dashboard'))->assertOk()->assertSee('Chris Test')->assertDontSee('{{name}}');
    }

    public function test_an_account_without_a_role_still_gets_a_page(): void
    {
        $user = User::forceCreate(['name' => 'Sans Role', 'email' => 'none@example.test', 'password' => bcrypt('secret-123'), 'status' => 'active', 'sacco_id' => Sacco::default()->id]);
        $this->actingAs($user)->get('/dashboard')->assertOk()->assertSee(__('no_role_assigned'))->assertSee('Bienvenue, Sans Role');
    }
}
