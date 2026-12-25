<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_pages_share_one_menu(): void
    {
        foreach (['/', '/services'] as $url) {
            $page = $this->get($url)->assertOk()->assertSee('href="' . route('login') . '"', false);
            $this->assertSame(1, substr_count($page->getContent(), 'aria-current="page"'), $url);
            $this->assertSame(1, substr_count($page->getContent(), 'class="site-nav"'), $url);
        }
    }

    public function test_the_home_page_leads_to_the_sacco_request_in_both_languages(): void
    {
        $this->get('/')->assertSee('href="' . route('request-sacco.create') . '"', false)
            ->assertSee('Créer mon SACCO')->assertSee('id="features"', false);

        $this->get('/lang/en');
        $this->get('/')->assertSee('Create my SACCO')->assertDontSee('hero_');
    }

    public function test_a_signed_in_user_gets_a_link_to_the_dashboard(): void
    {
        $user = User::forceCreate(['name' => 'Test', 'email' => 'test@example.test', 'password' => bcrypt('secret'), 'status' => 'active',
            'sacco_id' => \App\Models\Sacco::default()->id]);

        $this->actingAs($user)->get('/')->assertOk()->assertSee('href="' . url('/dashboard') . '"', false);
    }

    public function test_public_pages_show_the_real_contact_and_nothing_invented(): void
    {
        foreach (['/', '/services'] as $url) {
            $page = $this->get($url)->assertSee('Kaz Finance')->assertSee(config('contact.phone'))
                ->assertSee('href="tel:+243974645174"', false)->assertSee('mailto:' . config('contact.email'), false);
            foreach (['Kampala', '+256', 'capitalclub', 'data-count=', 'pub_'] as $text) {
                $page->assertDontSee($text, false);
            }
        }
        $this->get('/team')->assertRedirect('/');
        $this->get('/testimonials')->assertRedirect('/');
    }

    public function test_public_pages_stay_light_for_slow_connections(): void
    {
        foreach (['/', '/services', '/login'] as $page) {
            $this->get($page)->assertOk()->assertSee('logo-small.png')
                ->assertDontSee('logo.png')->assertDontSee('preloader')->assertDontSee('<script src=', false);
        }
        $this->assertLessThan(40000, filesize(public_path('logo-small.png')));
    }
}
