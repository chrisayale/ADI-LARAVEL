<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginPageTest extends TestCase
{
    use RefreshDatabase;

    private function user(string $status = 'active'): User
    {
        return User::forceCreate(['name' => 'Test', 'email' => 'test@example.test', 'password' => bcrypt('secret-123'),
            'status' => $status, 'sacco_id' => Sacco::default()->id]);
    }

    public function test_the_page_shows_no_invented_claims(): void
    {
        $this->get('/login')->assertOk()->assertSee('Bon retour')
            ->assertSee('href="' . route('request-sacco.create') . '"', false)
            ->assertDontSee('250')->assertDontSee('256')->assertDontSee('lg_');
        $this->get('/lang/en');
        $this->get('/login')->assertSee('Welcome back')->assertDontSee('lg_');
    }

    public function test_a_wrong_password_gives_a_french_message_and_keeps_the_email(): void
    {
        $this->user();
        $this->from('/login')->followingRedirects()->post('/login', ['email' => 'test@example.test', 'password' => 'wrong'])
            ->assertSee('Adresse e-mail ou mot de passe incorrect.')->assertSee('value="test@example.test"', false);
        $this->assertGuest();
    }

    public function test_an_inactive_account_is_refused(): void
    {
        $this->user('inactive');
        $this->post('/login', ['email' => 'test@example.test', 'password' => 'secret-123'])->assertSessionHasErrors(['email' => __('lg_inactive')]);
        $this->assertGuest();
    }

    public function test_the_right_password_signs_in(): void
    {
        $user = $this->user();
        $this->post('/login', ['email' => 'test@example.test', 'password' => 'secret-123', 'remember' => '1'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }
}
