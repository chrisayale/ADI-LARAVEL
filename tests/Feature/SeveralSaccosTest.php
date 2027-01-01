<?php

namespace Tests\Feature;

use App\Models\Sacco;
use App\Models\User;
use App\Models\Zone;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

/** A person may be a member of one or several SACCOs, with one account in each. */
class SeveralSaccosTest extends TestCase
{
    use RefreshDatabase;

    private Sacco $first;

    private Sacco $second;

    protected function setUp(): void
    {
        parent::setUp();
        $this->first = Sacco::default();
        $this->second = Sacco::forceCreate(['name' => 'FC Deux', 'code' => 'FC2', 'status' => 'active']);
    }

    private function account(Sacco $sacco, string $pin = '4821', array $more = [], string $role = 'member'): User
    {
        static $number = 0;
        $number++;
        $user = User::forceCreate($more + ['name' => 'Aline Test', 'email' => "compte{$number}@example.test", 'password' => bcrypt("secret-{$number}"),
            'pin_code' => $pin ? bcrypt($pin) : null, 'phone_number' => '+243970000001', 'status' => 'active', 'sacco_id' => $sacco->id]);

        return $user->assignRole(Role::findOrCreate($role, 'web'));
    }

    private function signIn(string $secret = '4821', string $login = '0970000001')
    {
        return $this->post('/login', ['email' => $login, 'password' => $secret]);
    }

    private function form(array $more = []): array
    {
        return $more + ['activity' => 'Couture', 'name' => 'Aline Test', 'phone_number' => '0970 000 001', 'address' => 'Goma', 'national_id' => 'ID-1', 'status' => 'active', 'next_of_kin_name' => 'Paul',
            'next_of_kin_phone' => '0970000099', 'next_of_kin_relationship' => 'Frère', 'auth_method' => 'pin', 'pin' => '4821', 'pin_confirmation' => '4821', 'role' => 'member'];
    }

    public function test_the_office_registers_someone_who_is_already_in_another_sacco(): void
    {
        $this->account($this->first, more: ['national_id' => 'ID-1']);
        Role::findOrCreate('member', 'web');
        $this->actingAs($this->account($this->second, '', ['phone_number' => '+243970000050'], 'admin'));

        $this->post('/admin/users', $this->form())->assertSessionHasNoErrors();
        $this->assertEqualsCanonicalizing([$this->first->id, $this->second->id], User::where('national_id', 'ID-1')->pluck('sacco_id')->all());

        // Twice in the same SACCO is still refused
        $this->post('/admin/users', $this->form())->assertSessionHasErrors('national_id');
        $this->assertSame(2, User::where('national_id', 'ID-1')->count());
    }

    public function test_a_collector_registers_someone_who_is_already_in_another_sacco(): void
    {
        $this->account($this->first, more: ['id_document_number' => 'DOC-1']);
        $collector = $this->account($this->second, '7310', ['phone_number' => '+243970000051'], 'collector');
        $zone = Zone::forceCreate(['name' => 'Zone B', 'code' => 'ZB', 'sacco_id' => $this->second->id]);
        $collector->zones()->attach($zone);
        $form = ['activity' => 'Couture', 'name' => 'Aline Test', 'phone_number' => '0970000001', 'zone_id' => $zone->id, 'auth_method' => 'pin', 'pin' => '4821', 'pin_confirmation' => '4821', 'id_document_number' => 'DOC-1'];

        $this->actingAs($collector)->post(route('collector.members.store'), $form)->assertSessionHasNoErrors();
        $this->assertSame(1, User::where('sacco_id', $this->second->id)->where('id_document_number', 'DOC-1')->count());
        $this->post(route('collector.members.store'), $form)->assertSessionHasErrors(['phone_number', 'id_document_number']);
    }

    public function test_the_database_keeps_an_identity_document_unique_within_a_sacco(): void
    {
        $this->account($this->first, more: ['national_id' => 'ID-1']);
        $this->account($this->second, more: ['national_id' => 'ID-1']);
        $this->expectException(UniqueConstraintViolationException::class);
        $this->account($this->second, more: ['national_id' => 'ID-1']);
    }

    public function test_the_same_code_lets_the_person_choose_and_change_sacco(): void
    {
        $one = $this->account($this->first);
        $two = $this->account($this->second);

        $this->signIn()->assertRedirect(route('accounts.index'));
        $this->get('/my-accounts')->assertOk()->assertSee($this->first->name)->assertSee('FC Deux')->assertDontSee('ma_');
        $this->post("/my-accounts/{$two->id}")->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($two);
        $this->get('/member/dashboard')->assertOk()->assertSee('Changer de FC')->assertSee('FC Deux');

        $this->post("/my-accounts/{$one->id}");
        $this->assertAuthenticatedAs($one);
        $this->get('/member/dashboard')->assertOk();
    }

    public function test_different_codes_open_each_sacco_directly(): void
    {
        $one = $this->account($this->first, '4821');
        $two = $this->account($this->second, '7310');
        $this->signIn('7310')->assertRedirect(route('member.dashboard'));
        $this->assertAuthenticatedAs($two);
        $this->get('/member/dashboard')->assertDontSee('Changer de FC');

        // The same number is no proof: the code of the other account was never given
        $this->post("/my-accounts/{$one->id}")->assertSessionHas('error', __('ma_sign_in_again'));
        $this->assertAuthenticatedAs($two);
    }

    public function test_typing_someones_number_in_a_profile_opens_nothing(): void
    {
        $victim = $this->account($this->first);
        $curious = $this->account($this->second, '7310', ['phone_number' => '+243970000002']);
        $this->signIn('7310', '0970000002');
        $curious->forceFill(['phone_number' => $victim->phone_number])->save();

        $this->get('/my-accounts')->assertRedirect(route('dashboard'));
        $this->post("/my-accounts/{$victim->id}")->assertSessionHas('error');
        $this->assertAuthenticatedAs($curious);
    }

    public function test_a_changed_code_or_a_closed_account_must_sign_in_again(): void
    {
        foreach ([['pin_code' => bcrypt('1111')], ['status' => 'suspended']] as $change) {
            $this->account($this->first, more: ['phone_number' => '+243970000003']);
            $two = $this->account($this->second, more: ['phone_number' => '+243970000003']);
            $this->signIn('4821', '0970000003');
            $two->forceFill($change)->save();
            $this->post("/my-accounts/{$two->id}")->assertSessionHas('error');
            $this->assertNotSame($two->id, auth()->id());
            $this->post('/logout');
            User::query()->update(['phone_number' => null]);
        }
    }

    public function test_a_closed_sacco_does_not_stop_the_other_one(): void
    {
        $this->account($this->first);
        $two = $this->account($this->second);
        $this->first->forceFill(['status' => 'inactive'])->save();
        $this->signIn()->assertRedirect(route('member.dashboard'));
        $this->assertAuthenticatedAs($two);
        $this->get('/member/dashboard')->assertOk();
    }

    public function test_the_number_is_not_a_way_around_the_count_of_errors(): void
    {
        $this->account($this->first);
        $this->account($this->second);
        foreach (range(1, 5) as $try) {
            $this->signIn('0000')->assertSessionHasErrors('email');
        }
        $this->signIn()->assertSessionHasErrors(['email' => __('lg_too_many', ['minutes' => 1])]);
        $this->assertGuest();
    }
}
