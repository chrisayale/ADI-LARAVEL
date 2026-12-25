<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminSaccoListTest extends TestCase
{
    use RefreshDatabase;

    private const PAGE = '/super-admin/sacos';

    private User $superAdmin;
    private Sacco $sacco;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->superAdmin = $this->user('super_admin', null);
        $this->sacco = $this->sacco('Umoja Goma', 'UMO1');
    }

    private function sacco(string $name, string $code, string $status = 'active'): Sacco
    {
        return Sacco::forceCreate(compact('name', 'code', 'status'));
    }

    private function user(string $role, ?Sacco $sacco): User
    {
        $user = User::forceCreate(['name' => "Compte {$role}", 'email' => $role . $sacco?->id . '@example.test', 'password' => bcrypt('secret-123'),
            'status' => 'active', 'sacco_id' => $sacco?->id]);

        return $user->assignRole($role);
    }

    public function test_the_list_filters_searches_and_shows_real_figures(): void
    {
        $this->user('admin', $this->sacco);
        $this->user('member', $this->sacco);
        $this->sacco('Faida', 'FAI1', 'inactive');

        $page = $this->actingAs($this->superAdmin)->get(self::PAGE)->assertOk()
            ->assertSee('Umoja Goma')->assertSee('Faida')->assertSee("admin{$this->sacco->id}@example.test")->assertSee('À créer')
            ->assertDontSee('DEBUG')->assertDontSee('Suspendus');
        $this->assertSame(1, $page->viewData('saccos')->firstWhere('id', $this->sacco->id)->members_count);
        $this->assertDoesNotMatchRegularExpression('/\b(sl|rq|sd)_[a-z]/', strip_tags($page->getContent()));

        $this->get(self::PAGE . '?status=inactive')->assertSee('Faida')->assertDontSee('Umoja Goma');
        $this->get(self::PAGE . '?q=UMOJA')->assertSee('Umoja Goma')->assertDontSee('Faida');
        $this->get(self::PAGE . '?q=fai1')->assertSee('Faida')->assertDontSee('Umoja Goma');
        $this->get(self::PAGE . '?q=introuvable')->assertSee('Aucun résultat pour « introuvable »');
        $this->get(self::PAGE . '?status[]=x&q[]=y')->assertOk()->assertSee('Umoja Goma');
        $this->actingAs($this->user('admin', $this->sacco('Autre', 'AUT1')))->get(self::PAGE)->assertForbidden();
    }

    public function test_a_deactivated_sacco_is_closed_to_its_users_until_it_is_active_again(): void
    {
        $users = array_map(fn ($role) => $this->user($role, $this->sacco), ['admin', 'treasurer', 'collector', 'member']);
        $toggle = self::PAGE . "/{$this->sacco->id}/toggle-status";

        $this->actingAs($this->superAdmin)->from(self::PAGE . '?q=umoja')->post($toggle)->assertRedirect(self::PAGE . '?q=umoja');
        $this->assertSame('inactive', $this->sacco->fresh()->status);
        // The message must be written in the page and shown by the layout
        $this->get(self::PAGE)->assertOk()->assertSee('est désactivé')->assertSee('new bootstrap.Toast(', false);

        foreach ($users as $user) {
            $this->actingAs($user->fresh())->get('/profile')->assertRedirect(route('login'))->assertSessionHas('error');
            $this->assertGuest();
        }
        $this->followingRedirects()->post('/login', ['email' => $users[0]->email, 'password' => 'secret-123'])
            ->assertOk()->assertSee('fermé pour le moment');
        $this->assertGuest();
        $this->actingAs($users[0]->fresh())->getJson('/profile')->assertForbidden();

        $this->actingAs($this->superAdmin)->post($toggle);
        $this->actingAs($users[0]->fresh())->get('/admin/dashboard')->assertOk();
    }

    public function test_only_an_empty_sacco_that_is_not_the_default_can_be_deleted(): void
    {
        $this->actingAs($this->superAdmin);
        $default = Sacco::default();
        $this->delete(self::PAGE . "/{$default->id}")->assertSessionHas('error');
        $this->assertModelExists($default);

        $used = $this->sacco('Avec membre', 'AVM1');
        $this->user('member', $used);
        $zoned = $this->sacco('Avec zone', 'AVZ1');
        Zone::forceCreate(['name' => 'Virunga', 'code' => 'VIR', 'sacco_id' => $zoned->id]);
        foreach ([$used, $zoned] as $sacco) {
            $this->delete(self::PAGE . "/{$sacco->id}")->assertSessionHas('error');
            $this->assertModelExists($sacco);
        }
        $this->assertDatabaseHas('zones', ['code' => 'VIR']);

        $empty = $this->sacco('Vide', 'VID1');
        $this->delete(self::PAGE . "/{$empty->id}")->assertSessionHas('success');
        $this->assertModelMissing($empty);
    }
}
