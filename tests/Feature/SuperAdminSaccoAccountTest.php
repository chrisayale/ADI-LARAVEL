<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SuperAdminSaccoAccountTest extends TestCase
{
    use RefreshDatabase;

    private const FORM = ['name' => 'Épargne Virunga', 'phone_number' => '+243970000001', 'province' => 'Mai-Ndombe', 'territory' => 'Inongo',
        'city_village' => 'Inongo', 'applicant_name' => 'Personne Contact', 'applicant_role' => 'Gestion', 'applicant_phone' => '+243970000002', 'services' => ['savings', 'credit']];

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->actingAs(User::forceCreate(['name' => 'Super', 'email' => 'super@example.test', 'password' => bcrypt('secret-123'), 'status' => 'active'])->assignRole('super_admin'));
    }

    public function test_a_new_sacco_has_an_administrator_who_can_log_in(): void
    {
        $this->get('/super-admin/sacos/create')->assertOk()->assertSee('Mai-Ndombe');
        $this->post('/super-admin/sacos', self::FORM)->assertSessionHasNoErrors();
        $sacco = Sacco::where('name', 'Épargne Virunga')->firstOrFail();
        $this->assertSame(['Mai-Ndombe', 'Inongo', 'Inongo', '+243970000001', 'active'],
            [$sacco->province, $sacco->territory, $sacco->city_quartier, $sacco->mobile_money, $sacco->status]);

        $credentials = session('official_credentials');
        $page = "/super-admin/sacos/{$sacco->id}/official-account";
        $html = $this->get($page)->assertOk()->assertSee($credentials['password'])->getContent();
        $this->assertDoesNotMatchRegularExpression('/\b(sc|oa|sr|sd)_[a-z]/', strip_tags($html));
        $this->get($page)->assertDontSee($credentials['password']);

        auth()->logout();
        $this->post('/login', $credentials)->assertRedirect(route('admin.dashboard'));
        $this->assertSame($sacco->id, auth()->user()->sacco_id);
    }

    public function test_a_wrong_form_creates_nothing_and_explains(): void
    {
        $saccos = Sacco::count();
        $users = User::count();
        $this->followingRedirects()->from('/super-admin/sacos/create')->post('/super-admin/sacos', ['phone_number' => 'abc', 'province' => 'Paris'] + self::FORM)
            ->assertOk()->assertSee('value="Épargne Virunga"', false)->assertSee('id="phone_number-error"', false)->assertSee('id="province-error"', false);
        $this->assertSame([$saccos, $users], [Sacco::count(), User::count()]);

        $this->post('/super-admin/sacos', self::FORM)->assertSessionHasNoErrors();
        $this->post('/super-admin/sacos', ['name' => ' Épargne Virunga '] + self::FORM)->assertSessionHasErrors('name');
        $this->assertSame($saccos + 1, Sacco::count());
    }

    public function test_the_account_can_be_blocked_and_survives_a_new_sacco_name(): void
    {
        $this->post('/super-admin/sacos', self::FORM);
        $credentials = session('official_credentials');
        $sacco = Sacco::where('name', 'Épargne Virunga')->firstOrFail();
        $sacco->update(['name' => 'Nouveau nom']);
        $page = "/super-admin/sacos/{$sacco->id}/official-account";
        $this->get($page)->assertSee('value="' . $credentials['email'] . '"', false);
        $users = User::count();

        $this->post($page, ['email' => 'Nouveau@ADI.com', 'status' => 'inactive'])->assertSessionHasNoErrors();
        $this->assertSame($users, User::count());
        $account = User::where('email', 'nouveau@adi.com')->firstOrFail();
        $this->assertSame('inactive', $account->status);
        $superAdmin = auth()->user();
        auth()->logout();
        $this->post('/login', ['email' => 'nouveau@adi.com', 'password' => $credentials['password']]);
        $this->assertGuest();

        $this->actingAs($superAdmin)->post($page, ['email' => 'nouveau@adi.com', 'status' => 'active', 'password' => 'autre-secret-9']);
        $this->assertSame('autre-secret-9', session('official_credentials')['password']);
        auth()->logout();
        $this->post('/login', ['email' => 'nouveau@adi.com', 'password' => 'autre-secret-9'])->assertRedirect(route('admin.dashboard'));
    }

    public function test_the_account_page_refuses_bad_addresses_and_short_passwords(): void
    {
        $sacco = Sacco::forceCreate(['name' => 'Kaz Essai', 'code' => 'KAZ9', 'status' => 'active']);
        $page = "/super-admin/sacos/{$sacco->id}/official-account";
        $this->get($page)->assertSee('value="kazessai@adi.com"', false);
        User::forceCreate(['name' => 'Autre', 'email' => 'pris@adi.com', 'password' => 'x', 'status' => 'active']);

        foreach ([['email' => 'x@gmail.com'], ['email' => 'pris@adi.com'], ['email' => 'ok@adi.com', 'password' => 'court']] as $input) {
            $this->post($page, $input)->assertSessionHasErrors();
        }
        $this->assertSame(0, User::where('sacco_id', $sacco->id)->count());
    }
}
