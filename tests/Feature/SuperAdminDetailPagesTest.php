<?php

namespace Tests\Feature;

use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** The SACCO page and its form, and the pages where a request is reviewed. */
class SuperAdminDetailPagesTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $sacco;

    protected function setUp(): void
    {
        parent::setUp();
        foreach (['super_admin', 'admin', 'treasurer', 'collector', 'member'] as $role) {
            Role::findOrCreate($role, 'web');
        }
        $this->actingAs(User::forceCreate(['name' => 'Super', 'email' => 'super@example.test', 'password' => bcrypt('secret-123'), 'status' => 'active'])->assignRole('super_admin'));
        $this->sacco = Sacco::create(['name' => 'Umoja Goma', 'code' => '091111', 'status' => 'active', 'official_email' => 'umoja@adi.com',
            'settings' => ['contact_email' => 'contact@example.test', 'province' => 'Nord-Kivu', 'city_village' => 'Virunga', 'autre' => 5]]);
    }

    private function request(array $changes = []): RequestSacco
    {
        return RequestSacco::create($changes + ['name' => 'Faida', 'code' => 'ABCD1234', 'status' => 'pending', 'phone_number' => '+243970000001', 'email' => 'faida@example.test',
            'province' => 'Ituri', 'territory' => 'Bunia', 'city_village' => 'Bunia', 'applicant_name' => 'Personne Contact', 'applicant_role' => 'Gestion', 'applicant_phone' => '+243970000002']);
    }

    private function assertTranslated($page): void
    {
        $this->assertDoesNotMatchRegularExpression('/\b(sv|rv|sc|oa|sr|sd|sl|rq)_[a-z]/', strip_tags($page->getContent()));
    }

    public function test_the_sacco_page_shows_its_details_and_real_figures(): void
    {
        foreach (['member', 'member', 'collector'] as $number => $role) {
            User::forceCreate(['name' => "P{$number}", 'email' => "p{$number}@example.test", 'password' => 'x', 'status' => 'active', 'sacco_id' => $this->sacco->id])->assignRole($role);
        }
        $page = $this->get("/super-admin/sacos/{$this->sacco->id}")->assertOk()
            ->assertSee('contact@example.test')->assertSee('Nord-Kivu')->assertSee('Virunga')->assertDontSee('contact_email');
        $this->assertSame([2, 1, 0], [$page->viewData('members'), $page->viewData('staff'), $page->viewData('zones')]);
        $this->assertTranslated($page);
    }

    public function test_every_field_of_the_form_is_saved_and_the_rest_is_kept(): void
    {
        $url = "/super-admin/sacos/{$this->sacco->id}";
        $this->assertTranslated($this->get("{$url}/edit")->assertOk()->assertSee('value="contact@example.test"', false));

        $new = ['name' => 'Umoja Virunga', 'mobile_money' => '+243970000009', 'registration_number' => 'RC-77', 'description' => 'Texte', 'province' => 'Ituri',
            'territory' => 'Bunia', 'city_quartier' => 'Centre', 'physical_address' => 'Avenue 4', 'applicant_name' => 'Nom', 'applicant_role' => 'Gestion',
            'applicant_email' => 'nom@example.test', 'applicant_phone' => '+243970000008', 'primary_currency' => 'USD', 'secondary_currency' => 'CDF', 'status' => 'suspended'];
        $this->put($url, $new + ['services' => ['savings', 'credit'], 'contact_email' => 'neuf@example.test', 'code' => 'PIRATE', 'official_email' => 'x@example.test'])
            ->assertSessionHasNoErrors()->assertRedirect($url);

        $sacco = $this->sacco->fresh();
        $this->assertEquals($new, $sacco->only(array_keys($new)));
        $this->assertSame(['091111', 'umoja@adi.com'], [$sacco->code, $sacco->official_email]);
        $this->assertEquals(['autre' => 5, 'contact_email' => 'neuf@example.test', 'services' => ['savings', 'credit']], $sacco->settings);

        // A cleared value stays cleared
        $this->put($url, ['province' => '', 'contact_email' => '', 'services' => ['savings', 'credit']] + $new)->assertSessionHasNoErrors();
        $this->get($url)->assertOk()->assertDontSee('Ituri')->assertDontSee('Nord-Kivu')->assertDontSee('neuf@example.test');
    }

    public function test_the_form_explains_what_is_wrong(): void
    {
        Sacco::create(['name' => 'Faida', 'code' => '092222', 'status' => 'active', 'registration_number' => 'RC-1']);
        $url = "/super-admin/sacos/{$this->sacco->id}";
        $good = ['name' => 'Umoja Goma', 'primary_currency' => 'CDF', 'secondary_currency' => 'CDF', 'status' => 'active', 'services' => ['savings', 'credit']];

        $this->put($url, $good)->assertSessionHasNoErrors();
        $this->put($url, ['name' => 'FAIDA', 'mobile_money' => 'abc', 'registration_number' => 'RC-1', 'primary_currency' => 'ZZZ', 'province' => 'Paris'] + $good)
            ->assertSessionHasErrors(['name', 'mobile_money', 'registration_number', 'primary_currency', 'province']);
        $this->followingRedirects()->from("{$url}/edit")->put($url, ['name' => 'Faida'] + $good)->assertSee('id="name-error"', false);
        $this->assertSame('Umoja Goma', $this->sacco->fresh()->name);
    }

    public function test_the_review_pages_warn_and_lead_to_the_new_sacco(): void
    {
        $request = $this->request(['name' => 'umoja goma']);
        $url = "/admin/request-sacco/{$request->id}";
        foreach ([$url, "{$url}/approve"] as $address) {
            $this->assertTranslated($this->get($address)->assertOk()->assertSee('091111'));
        }
        $this->post("{$url}/approve", ['latitude' => '-1.65'])->assertSessionHasErrors('longitude');
        $this->assertSame('pending', $request->fresh()->status);

        $this->post("{$url}/approve", ['latitude' => '-1.65', 'longitude' => '29.22'])->assertSessionHasNoErrors();
        $sacco = $request->fresh()->sacco;
        $this->assertSame('faida@example.test', $sacco->settings['contact_email']);
        $page = $this->get($url)->assertOk()->assertSee("/super-admin/sacos/{$sacco->id}\"", false)->assertSee('-1.65, 29.22')->assertDontSee('091111');
        $this->assertTranslated($page);
        $this->get("/super-admin/sacos/{$sacco->id}")->assertSee($url . '"', false);
        $this->get("/super-admin/sacos/{$sacco->id}/edit")->assertOk();
    }

    public function test_a_rejection_needs_a_reason_and_says_who_to_call(): void
    {
        $request = $this->request();
        $url = "/admin/request-sacco/{$request->id}";
        $this->assertTranslated($this->get("{$url}/reject")->assertOk()->assertSee('+243970000002'));
        $this->post("{$url}/reject", ['rejection_reason' => ' '])->assertSessionHasErrors('rejection_reason');
        $this->assertSame('pending', $request->fresh()->status);

        $page = $this->followingRedirects()->post("{$url}/reject", ['rejection_reason' => 'Dossier <b>incomplet</b>'])->assertOk()
            ->assertSee('Dossier <b>incomplet</b>')->assertSee('prévenez-le au +243970000002')->assertDontSee("{$url}/approve");
        $this->assertTranslated($page);
    }
}
