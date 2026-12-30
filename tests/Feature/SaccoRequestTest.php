<?php

namespace Tests\Feature;

use App\Models\MemberNotification;
use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** A SACCO requested by a visitor exists only once the super admin approved it. */
class SaccoRequestTest extends TestCase
{
    use CreatesLoanWithUsers;
    use RefreshDatabase;

    private const FORM = [
        'name' => 'Épargne Solidarité',
        'phone_number' => '+243990000000',
        'province' => 'Sud-Kivu',
        'territory' => 'Kabare',
        'city_village' => 'Bukavu',
        'applicant_name' => 'Demandeur Test',
        'applicant_role' => 'Président',
        'applicant_phone' => '+243990000001',
        'services' => ['avec', 'credit'],
        'description' => "Ligne une\nLigne <b>deux</b>",
    ];

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
        $this->superAdmin = User::forceCreate([
            'name' => 'Super Admin', 'email' => 'super@example.test',
            'password' => bcrypt('secret'), 'status' => 'active',
        ]);
        $this->superAdmin->assignRole('super_admin');
    }

    private function submitRequest(array $changes = []): RequestSacco
    {
        $this->post('/request-sacco', $changes + self::FORM)->assertSessionHasNoErrors();

        return RequestSacco::latest('id')->firstOrFail();
    }

    public function test_a_visitor_request_waits_and_creates_no_sacco(): void
    {
        $saccos = Sacco::count();

        $this->followingRedirects()->post('/request-sacco', self::FORM)
            ->assertOk()->assertSee('+243990000001')->assertSee(RequestSacco::first()->code);

        $this->assertSame('pending', RequestSacco::first()->status);
        $this->assertSame($saccos, Sacco::count());
        $this->assertSame(1, MemberNotification::where('user_id', $this->superAdmin->id)->count());
    }

    public function test_the_same_pending_request_is_not_stored_twice(): void
    {
        $this->submitRequest();
        $this->post('/request-sacco', self::FORM)->assertSessionHasErrors('name');

        $this->assertSame(1, RequestSacco::count());
    }

    public function test_only_the_super_admin_can_review(): void
    {
        $request = $this->submitRequest();
        $saccos = Sacco::count();

        foreach (['admin', 'super-admin'] as $prefix) {
            $url = "/{$prefix}/request-sacco/{$request->id}";
            auth()->logout();
            $this->post("{$url}/approve")->assertRedirect('/login');
            foreach ($this->users as $user) {
                $this->actingAs($user);
                $this->get($url)->assertForbidden();
                $this->post("{$url}/approve")->assertForbidden();
                $this->post("{$url}/reject", ['rejection_reason' => 'non'])->assertForbidden();
            }
        }

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame($saccos, Sacco::count());
    }

    public function test_users_see_only_their_own_requests(): void
    {
        $this->submitRequest();
        $this->flushSession();
        $this->actingAs($this->users['member'])->get('/request-sacco')->assertOk()->assertDontSee('Solidarité');

        $this->submitRequest(['name' => 'Ma SACCO']);
        $this->flushSession();
        $this->actingAs($this->users['member'])->get('/request-sacco')->assertOk()->assertSee('Ma SACCO')->assertDontSee('Solidarité');
    }

    public function test_approval_creates_a_usable_sacco_with_its_administrator(): void
    {
        $request = $this->submitRequest();
        $url = "/admin/request-sacco/{$request->id}";
        $this->actingAs($this->superAdmin)->get("{$url}/approve")->assertOk();

        $this->post("{$url}/approve")->assertRedirect($url);
        $credentials = session('official_credentials');
        $this->get($url)->assertOk()->assertSee($credentials['password'])
            ->assertSee("Ligne une<br />\nLigne &lt;b&gt;deux&lt;/b&gt;", false);
        $this->get($url)->assertOk()->assertDontSee($credentials['password']);

        $sacco = Sacco::where('code', $request->fresh()->code)->firstOrFail();
        $this->assertSame('approved', $request->fresh()->status);
        $this->assertSame(
            ['Sud-Kivu', 'Kabare', 'Bukavu', 'Demandeur Test', '+243990000001', 'epargnesolidarite@adi.com'],
            [$sacco->province, $sacco->territory, $sacco->city_quartier, $sacco->applicant_name, $sacco->applicant_phone, $sacco->official_email],
        );

        auth()->logout();
        $this->post('/login', $credentials)->assertRedirect(route('admin.dashboard'));
        $this->assertSame($sacco->id, auth()->user()->sacco_id);
        $this->get('/admin/dashboard')->assertOk();
        $this->get('/admin/users')->assertOk()->assertDontSee('member@example.test');
        $this->get('/admin/request-sacco')->assertForbidden();
    }

    public function test_two_saccos_with_the_same_name_get_their_own_accounts(): void
    {
        $this->actingAs($this->superAdmin);
        $passwords = [];
        foreach (['+243990000001', '+243990000002'] as $phone) {
            $request = $this->submitRequest(['applicant_phone' => $phone]);
            $this->post("/admin/request-sacco/{$request->id}/approve");
            $passwords[] = session('official_credentials')['password'];
        }

        $this->assertNotSame($passwords[0], $passwords[1]);
        $this->assertTrue(User::where('email', 'epargnesolidarite1@adi.com')->exists());
    }

    public function test_a_reviewed_request_cannot_be_reviewed_again(): void
    {
        $approved = $this->submitRequest();
        $rejected = $this->submitRequest(['name' => 'Autre SACCO']);
        $this->actingAs($this->superAdmin);
        $this->post("/admin/request-sacco/{$approved->id}/approve");
        $this->post("/admin/request-sacco/{$rejected->id}/reject", ['rejection_reason' => 'Dossier incomplet']);
        $saccos = Sacco::count();

        foreach ([$approved, $rejected] as $request) {
            $url = "/admin/request-sacco/{$request->id}";
            $this->get("{$url}/approve")->assertRedirect($url);
            $this->post("{$url}/approve")->assertRedirect($url)->assertSessionHas('error');
            $this->post("{$url}/reject", ['rejection_reason' => 'non'])->assertSessionHas('error');
        }

        $this->assertSame($saccos, Sacco::count());
        $this->assertSame('approved', $approved->fresh()->status);
        $this->assertSame('rejected', $rejected->fresh()->status);
        $this->get("/admin/request-sacco/{$rejected->id}")->assertOk()->assertSee('Dossier incomplet');
    }

    public function test_the_requester_with_an_account_is_notified_in_their_own_sacco(): void
    {
        $request = $this->actingAs($this->users['member'])->submitRequest();
        $this->actingAs($this->superAdmin)
            ->post("/admin/request-sacco/{$request->id}/reject", ['rejection_reason' => 'Dossier incomplet']);

        $notification = MemberNotification::withoutGlobalScopes()->where('user_id', $this->users['member']->id)->latest('id')->firstOrFail();
        $this->assertSame($this->users['member']->sacco_id, $notification->sacco_id);
        $this->actingAs($this->users['member'])->get('/request-sacco')->assertSee('Dossier incomplet');
    }

    public function test_the_official_account_page_never_changes_another_user(): void
    {
        $this->actingAs($this->superAdmin);
        $sacco = $this->users['member']->sacco;
        $users = User::count();

        foreach (['admin', 'super-admin'] as $prefix) {
            $this->get("/{$prefix}/sacos/{$sacco->id}/official-account")->assertOk()->assertDontSee('member@example.test');
        }
        $this->assertSame($users, User::count());

        $this->post("/super-admin/sacos/{$sacco->id}/official-account", ['email' => 'saccoa@adi.com', 'status' => 'active'])
            ->assertSessionHasNoErrors();
        $account = User::where('email', 'saccoa@adi.com')->firstOrFail();
        $this->assertTrue($account->hasRole('admin'));
        $this->assertTrue(Hash::check(session('official_credentials')['password'], $account->password));
    }

    public function test_the_page_sends_every_field_and_no_script_blocks_it(): void
    {
        $page = $this->get('/request-sacco/create')->assertOk()
            // The layout's demo script cancels the forms it matches
            ->assertDontSee("$('form').on('submit'", false)
            ->assertSee('action="' . route('request-sacco.store') . '"', false);

        foreach ([...array_keys(self::FORM), 'email', 'address', 'applicant_email'] as $field) {
            $page->assertSee($field === 'services' ? 'name="services[]"' : "name=\"{$field}\"", false);
        }
    }

    public function test_a_refused_request_keeps_the_input_and_shows_the_error(): void
    {
        $this->followingRedirects()->from('/request-sacco/create')
            ->post('/request-sacco', ['address' => str_repeat('a', 256), 'applicant_email' => 'faux'] + self::FORM)
            ->assertOk()->assertSee('value="Épargne Solidarité"', false)->assertSee('aria-invalid="true"', false);

        $this->assertSame(0, RequestSacco::count());
    }

    public function test_the_requests_page_filters_and_searches(): void
    {
        $this->submitRequest(['name' => 'Umoja Goma']);
        $this->submitRequest(['name' => 'Tujenge', 'applicant_phone' => '+243970000009'])->update(['status' => 'approved']);
        $this->submitRequest(['name' => 'Faida'])->update(['status' => 'rejected']);
        $page = '/admin/request-sacco';

        $this->actingAs($this->superAdmin)->get($page)->assertOk()
            ->assertViewHas('counts', ['pending' => 1, 'approved' => 1, 'rejected' => 1, 'all' => 3])
            ->assertSee('Une demande attend votre décision.')->assertSee('Umoja Goma')->assertDontSee('Tujenge')
            ->assertSee('aria-current="page" >En attente', false);
        $this->get("{$page}?status=all")->assertSee('Umoja Goma')->assertSee('Tujenge')->assertSee('Faida');
        $this->get("{$page}?status=all&q=UMOJA")->assertSee('Umoja Goma')->assertDontSee('Tujenge');
        $this->get("{$page}?status=all&q=970000009")->assertSee('Tujenge')->assertDontSee('Faida');
        $this->get("{$page}?q=introuvable")->assertSee('Aucun résultat pour « introuvable »')
            ->assertSee('Une demande attend votre décision.');
        $this->get("{$page}?status[]=x&q[]=y")->assertOk()->assertSee('Umoja Goma');
    }

    public function test_the_requests_page_is_clear_when_empty_and_when_long(): void
    {
        $this->actingAs($this->superAdmin);
        foreach (['pending', 'approved', 'rejected', 'all'] as $status) {
            $html = $this->get("/admin/request-sacco?status={$status}")->assertOk()->getContent();
            $this->assertDoesNotMatchRegularExpression('/\brq_[a-z]|showing_entries/', strip_tags($html));
        }

        foreach (range(1, 16) as $n) {
            RequestSacco::create(['code' => "REQ-T{$n}", 'status' => 'pending'] + array_merge(self::FORM, ['name' => "Groupe {$n}."]));
        }
        $this->get('/admin/request-sacco')->assertSee('1 à 15 sur 16')->assertSee('Groupe 16.')->assertDontSee('Groupe 1.');
        $this->get('/admin/request-sacco?page=2')->assertSee('Groupe 1.')->assertSee('16 demandes attendent votre décision.');
    }
}
