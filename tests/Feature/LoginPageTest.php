<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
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
            ->assertSee('E-mail, téléphone, mot de passe ou code PIN incorrect.')->assertSee('value="test@example.test"', false);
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

    public function test_the_page_asked_for_before_is_only_opened_with_the_right_role(): void
    {
        $user = $this->user();
        $user->assignRole(Role::findOrCreate('collector', 'web'));
        foreach (['/admin/dashboard' => '/collector/dashboard', '/admin/zones/10' => '/collector/dashboard', '/collector/transactions?page=2' => '/collector/transactions?page=2', '/notifications' => '/notifications'] as $asked => $opened) {
            $this->get($asked)->assertRedirect('/login');
            $this->tryLogin('secret-123')->assertRedirect($opened);
            $this->get($opened)->assertOk();
            $this->post('/logout');
        }
        $this->withSession(['url.intended' => url('/no-such-page')])->tryLogin('secret-123')->assertRedirect('/no-such-page');
    }

    private function tryLogin(string $secret, string $email = 'test@example.test')
    {
        return $this->post('/login', ['email' => $email, 'password' => $secret]);
    }

    private function pinUser(string $role = 'member'): User
    {
        $user = $this->user();
        $user->forceFill(['pin_code' => bcrypt('4821')])->save();
        $user->assignRole(Role::findOrCreate($role, 'web'));

        return $user;
    }

    public function test_five_errors_block_the_account_for_a_minute_even_with_the_right_password(): void
    {
        $user = $this->user();
        foreach (range(1, 5) as $try) {
            $this->tryLogin('wrong', $try % 2 ? 'test@example.test' : 'TEST@example.test')->assertSessionHasErrors(['email' => __('lg_bad_credentials')]);
        }
        $this->tryLogin('secret-123')->assertSessionHasErrors(['email' => __('lg_too_many', ['minutes' => 1])]);
        $this->assertGuest();

        // Another account is not affected
        $this->tryLogin('wrong', 'other@example.test')->assertSessionHasErrors(['email' => __('lg_bad_credentials')]);

        $this->travel(61)->seconds();
        $this->tryLogin('secret-123');
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_success_resets_the_count(): void
    {
        $this->user();
        foreach (range(1, 3) as $round) {
            foreach (range(1, 4) as $try) {
                $this->tryLogin('wrong');
            }
            $this->tryLogin('secret-123');
            $this->assertAuthenticated();
            $this->post('/logout');
        }
    }

    public function test_a_pin_signs_in_to_the_right_dashboard(): void
    {
        $user = $this->pinUser('collector');
        $this->tryLogin('4822')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->tryLogin('4821')->assertRedirect(route('collector.dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_an_administrator_cannot_sign_in_with_a_pin(): void
    {
        $this->pinUser('admin');
        $this->tryLogin('4821')->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_an_inactive_account_is_refused_with_its_pin(): void
    {
        $this->pinUser()->forceFill(['status' => 'suspended'])->save();
        $this->tryLogin('4821')->assertSessionHasErrors(['email' => __('lg_inactive')]);
        $this->assertGuest();
    }

    public function test_ten_errors_in_an_hour_block_an_account_with_a_pin(): void
    {
        $user = $this->pinUser();
        foreach (range(1, 10) as $try) {
            $this->tryLogin('0000')->assertSessionHasErrors(['email' => __('lg_bad_credentials')]);
            if ($try === 5) {
                $this->travel(61)->seconds();
            }
        }
        $this->travel(5)->minutes();
        $this->tryLogin('4821')->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->travel(1)->hours();
        $this->tryLogin('4821');
        $this->assertAuthenticatedAs($user);
    }

    private function phoneUser(string $email, string $pin, string $phone = '+243970000001'): User
    {
        $user = User::forceCreate(['name' => $email, 'email' => $email, 'password' => bcrypt('secret-123'), 'pin_code' => bcrypt($pin),
            'phone_number' => $phone, 'status' => 'active', 'sacco_id' => Sacco::default()->id]);

        return $user->assignRole(Role::findOrCreate('member', 'web'));
    }

    public function test_a_phone_number_signs_in_however_it_is_written(): void
    {
        $user = $this->phoneUser('un@example.test', '4821');
        foreach (['+243970000001', '0970000001', '970 000 001', '00243 970-000-001', '243970000001'] as $phone) {
            $this->tryLogin('4821', $phone)->assertRedirect(route('member.dashboard'));
            $this->assertAuthenticatedAs($user);
            $this->post('/logout');
        }
        $this->tryLogin('secret-123', '0970000001');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');

        // Saved without the country code
        $old = $this->phoneUser('ancien@example.test', '4822', '0970000009');
        $this->tryLogin('4822', '+243970000009');
        $this->assertAuthenticatedAs($old);
    }

    public function test_an_unknown_or_empty_number_is_refused(): void
    {
        $this->user(); // has no phone number
        foreach (['0999999999', '+', 'bonjour', '0'] as $phone) {
            $this->tryLogin('secret-123', $phone)->assertSessionHasErrors(['email' => __('lg_bad_credentials')]);
        }
        $this->assertGuest();
    }

    public function test_a_shared_phone_opens_the_account_of_the_code(): void
    {
        $this->phoneUser('un@example.test', '4821');
        $second = $this->phoneUser('deux@example.test', '7310');
        $this->tryLogin('7310', '0970000001');
        $this->assertAuthenticatedAs($second);
        $this->post('/logout');

        // The password is the same for both: only the e-mail address can tell
        $this->tryLogin('secret-123', '0970000001')->assertSessionHasErrors(['email' => __('lg_shared_phone')]);
        $this->assertGuest();
    }

    public function test_errors_by_phone_and_by_email_are_counted_together(): void
    {
        $this->phoneUser('un@example.test', '4821');
        foreach (['0970000001', 'un@example.test', '+243970000001', 'UN@example.test', '970000001'] as $login) {
            $this->tryLogin('0000', $login)->assertSessionHasErrors(['email' => __('lg_bad_credentials')]);
        }
        foreach (['0970000001', 'un@example.test'] as $login) {
            $this->tryLogin('4821', $login)->assertSessionHasErrors(['email' => __('lg_too_many', ['minutes' => 1])]);
        }
        $this->assertGuest();
    }

    public function test_signing_in_does_not_reset_the_errors_of_someone_with_the_same_phone(): void
    {
        $this->phoneUser('victime@example.test', '4821');
        $this->phoneUser('autre@example.test', '7310');
        foreach (range(1, 5) as $try) {
            $this->tryLogin('0000', 'victime@example.test');
        }
        $this->tryLogin('7310', '0970000001');
        $this->assertAuthenticated();
        $this->post('/logout');

        $this->tryLogin('4821', '0970000001')->assertSessionHasErrors(['email' => __('lg_bad_credentials')]);
        $this->assertGuest();
    }

    public function test_ones_own_account_does_not_help_guess_the_pin_behind_the_same_phone(): void
    {
        $this->phoneUser('victime@example.test', '4821');
        $this->phoneUser('curieux@example.test', '7310');
        foreach (range(1, 5) as $try) {
            $this->tryLogin('7310', '0970000001');
            $this->assertAuthenticated();
            $this->post('/logout');
        }
        $this->tryLogin('4821', 'victime@example.test')->assertSessionHasErrors(['email' => __('lg_too_many', ['minutes' => 1])]);
        $this->assertGuest();
    }

    public function test_an_administrator_cannot_sign_in_with_a_phone_number_and_a_pin(): void
    {
        $this->phoneUser('un@example.test', '4821')->syncRoles([Role::findOrCreate('admin', 'web')]);
        $this->tryLogin('4821', '0970000001')->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->tryLogin('secret-123', '0970000001');
        $this->assertAuthenticated();
    }
}
