<?php

namespace Tests\Feature;

use App\Models\MemberNotification;
use App\Models\RequestSacco;
use App\Models\Sacco;
use App\Models\User;
use App\Models\WhatsAppMessage;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** People without an account ask to join a SACCO, or to create one, on WhatsApp. */
class WhatsAppNewcomerTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const TOKEN = 'a-long-secret-shared-by-the-two-programs';

    private const PHONE = '+243970000050';

    private User $boss;

    private Sacco $sacco;

    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.url' => 'http://whatsapp.test', 'whatsapp.token' => self::TOKEN]);
        Http::preventStrayRequests();
        Http::fake(fn () => Http::response(['state' => 'connected']));
        $this->createSaccoWithLoan();
        $this->sacco = $this->users['member']->sacco;
        $this->users['member']->forceFill(['phone_number' => '+243970000001'])->save();
        $this->boss = User::forceCreate(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => bcrypt('x'), 'status' => 'active'])->assignRole('super_admin');
    }

    private function write(string $text, string $from = self::PHONE): string
    {
        auth()->logout();
        $reply = $this->withToken(self::TOKEN)->postJson('/internal/whatsapp', ['id' => uniqid('', true), 'from' => $from, 'text' => $text])->assertOk()->json('reply');
        $this->assertDoesNotMatchRegularExpression('/wa_|:[a-z]+\b/', $reply);

        return $reply;
    }

    private function say(array $texts, string $from = self::PHONE): string
    {
        foreach ($texts as $text) {
            $reply = $this->write($text, $from);
        }

        return $reply;
    }

    /** The number of the SACCO in the list of the bot. */
    private function choice(Sacco $sacco): string
    {
        return (string) (Sacco::where('status', 'active')->orderBy('name')->orderBy('id')->pluck('id')->search($sacco->id) + 1);
    }

    public function test_a_sacco_is_requested_then_completed_and_approved(): void
    {
        $this->assertStringContainsString('2️⃣ Créer une FC', $this->write('bonjour'));
        $this->assertStringContainsString('nom de votre FC', $this->write('2'));
        $this->assertStringContainsString('entre 3 et 100', $this->write('12'));
        $this->assertStringContainsString('Combien de membres', $this->write('Umoja  Kivu'));
        $this->assertStringContainsString('en chiffres', $this->write('beaucoup'));
        $this->assertStringContainsString('ville ou quel territoire', $this->write('1 200 membres'));
        $this->assertSame(0, RequestSacco::count());
        $this->assertStringContainsString('Que voulez-vous faire', $this->write('Bukavu'));
        $this->assertStringContainsString('de 1 à 3', $this->write('4'));
        $sent = $this->write('2, 3');

        $request = RequestSacco::sole();
        $this->assertStringContainsString($request->code, $sent);
        $this->assertSame(['Umoja Kivu', 1200, 'Bukavu', self::PHONE, self::PHONE, 'pending'], [$request->name, (int) $request->member_count, $request->city_village, $request->applicant_phone, $request->requested_from, $request->status]);
        $this->assertStringContainsString('Umoja Kivu, 1200 membres, Bukavu', MemberNotification::where('user_id', $this->boss->id)->sole()->message);
        $this->assertStringContainsString('déjà en attente', $this->write('créer une FC'));

        $url = "/admin/request-sacco/{$request->id}";
        $this->actingAs($this->boss)->get('/admin/request-sacco')->assertOk()->assertSee('Incomplète (WhatsApp)');
        $this->get($url)->assertOk()->assertSee('1200')->assertDontSee('rv_');
        $this->get("{$url}/approve")->assertOk()->assertSee('Compléter la demande')->assertSee('value="avec" checked', false)->assertSee('value="Umoja Kivu"', false)->assertSee('value="Bukavu"', false);

        $saccos = Sacco::count();
        $this->post("{$url}/approve", ['name' => 'Umoja Kivu'])->assertSessionHasErrors(['province', 'territory', 'applicant_name', 'phone_number']);
        $this->assertSame($saccos, Sacco::count());

        $this->post("{$url}/approve", ['name' => 'Umoja du Kivu', 'phone_number' => '+243990000000', 'province' => 'Sud-Kivu', 'territory' => 'Kabare', 'city_village' => 'Bukavu', 'services' => ['avec', 'credit'],
            'applicant_name' => 'Jean Bahati', 'applicant_role' => 'Président', 'applicant_phone' => self::PHONE])->assertSessionHasNoErrors()->assertRedirect($url);
        $this->assertSame(['avec', 'credit'], Sacco::latest('id')->first()->services());
        $password = session('official_credentials')['password'];
        $sacco = Sacco::latest('id')->first();
        $this->assertSame(['Umoja du Kivu', 'Sud-Kivu', 'Jean Bahati'], [$sacco->name, $sacco->province, $sacco->applicant_name]);

        $body = WhatsAppMessage::where('phone', self::PHONE)->sole()->body;
        $this->assertStringContainsString('Bonjour Jean', $body);
        $this->assertStringContainsString($sacco->code, $body);
        $this->assertStringNotContainsString($password, $body);
        $this->get($url)->assertOk()->assertSee('par WhatsApp');

        // STOP works for someone who has no account
        $this->assertStringContainsString('plus de notifications', $this->write('stop'));
    }

    public function test_a_refused_sacco_is_explained(): void
    {
        $this->say(['créer un sacco', 'Umoja', '30', 'Goma', '1']);
        $request = RequestSacco::sole();
        $this->actingAs($this->boss)->post("/admin/request-sacco/{$request->id}/reject", ['rejection_reason' => 'Doublon'])->assertSessionHasNoErrors();

        $body = WhatsAppMessage::where('phone', self::PHONE)->sole()->body;
        $this->assertStringContainsString('Motif : Doublon', $body);
        $this->assertStringStartsWith("Bonjour,\n", $body);
    }

    public function test_someone_asks_to_join_and_the_office_completes_the_account(): void
    {
        $closed = Sacco::forceCreate(['name' => 'Fermé', 'code' => 'CLOSED', 'status' => 'inactive']);
        $list = $this->say(['bonjour', '1']);
        $this->assertStringContainsString($this->sacco->name, $list);
        $this->assertStringNotContainsString($closed->name, $list);
        $this->assertStringContainsString('pas trouvé cette FC', $this->write('99'));
        $this->assertStringContainsString($this->sacco->name, $this->write($this->choice($this->sacco)));
        $this->assertStringContainsString('au moins deux noms', $this->write('Neema'));
        $this->assertStringContainsString('2️⃣ Femme', $this->write('Neema M\'Bahati'));
        $this->assertStringContainsString('1️⃣ Ce numéro WhatsApp', $this->write('2'));
        $this->assertStringContainsString('pas encore ouvert', $this->write('1'));

        $user = User::where('requested_from', self::PHONE)->sole();
        $this->assertSame(['Neema M\'Bahati', 'female', self::PHONE, 'pending', $this->sacco->id, null], [$user->name, $user->gender, $user->phone_number, $user->status, $user->sacco_id, $user->membership_number]);
        $this->assertFalse($user->hasRole('member'), 'not a member before the office accepts');
        $this->assertStringContainsString('Neema M\'Bahati', MemberNotification::where('user_id', $this->users['admin']->id)->sole()->message);
        $this->assertStringContainsString('déjà en attente', $this->say(['devenir membre', $this->choice($this->sacco), 'Neema Bahati', '2', '1']));
        $this->assertSame(1, User::where('requested_from', self::PHONE)->count());

        // The office: one click cannot open an incomplete account
        $this->actingAs($this->users['admin']);
        $this->get('/admin/users?status=pending')->assertOk()->assertSee('Neema')->assertSee('Incomplète (WhatsApp)');
        $this->get("/admin/users/{$user->id}")->assertOk();
        $this->post("/admin/users/{$user->id}/toggle-status")->assertRedirect("/admin/users/{$user->id}/edit");
        $this->assertSame('pending', $user->fresh()->status);
        $this->get("/admin/users/{$user->id}/edit")->assertOk()->assertSee('reçue par WhatsApp')->assertSee('name="membership_number"', false)
            ->assertSee('<option value="female" selected', false)->assertSee('<option value="active" selected', false)->assertDontSee('jr_');

        $form = ['name' => $user->name, 'email' => $user->email, 'phone_number' => self::PHONE, 'status' => 'active', 'auth_method' => 'pin', 'gender' => 'female', 'pin' => '4826', 'pin_confirmation' => '4826'];
        $this->put("/admin/users/{$user->id}", $form)->assertSessionHasErrors(['address', 'national_id', 'next_of_kin_name']);
        $this->assertFalse($user->fresh()->hasRole('member'));
        $this->assertSame(0, WhatsAppMessage::count());

        $this->put("/admin/users/{$user->id}", $form + ['activity' => 'Couture', 'address' => 'Ibanda', 'national_id' => 'ID-50', 'next_of_kin_name' => 'Paul', 'next_of_kin_phone' => '+243970000051', 'next_of_kin_relationship' => 'Frère'])
            ->assertSessionHasNoErrors()->assertRedirect('/admin/users');
        $user = $user->fresh();
        $this->assertTrue($user->hasRole('member'));
        $this->assertSame('active', $user->status);
        $this->assertNotNull($user->membership_number);
        $this->assertStringContainsString($user->membership_number, WhatsAppMessage::where('phone', self::PHONE)->sole()->body);
        $this->assertStringContainsString('Mon épargne', $this->write('menu'));
    }

    public function test_another_number_is_accepted_checked_and_reveals_nothing(): void
    {
        $this->say(['devenir membre', $this->sacco->name, 'Paul Bisimwa', 'homme']);
        $this->assertStringContainsString('autre numéro', $this->write('2'));
        $this->assertStringContainsString('pas valide', $this->write('12345'));
        // The number of a member: the person is not told, the office is
        $this->assertStringContainsString('pas encore ouvert', $this->write('0970 000 001'));

        $user = User::where('requested_from', self::PHONE)->sole();
        $this->assertSame('+243970000001', $user->phone_number);
        $notice = MemberNotification::where('user_id', $this->users['admin']->id)->sole()->message;
        $this->assertStringContainsString(self::PHONE, $notice);
        $this->assertStringContainsString('déjà un compte', $notice);

        // The member is not disturbed by the request made with their number
        $this->assertStringContainsString('Mon épargne', $this->write('menu', '+243970000001'));

        $this->actingAs($this->users['admin'])->delete("/admin/users/{$user->id}")->assertSessionHas('success');
        $this->assertStringContainsString('n\'a pas été acceptée', WhatsAppMessage::where('phone', self::PHONE)->sole()->body);
    }

    public function test_a_member_can_ask_too_but_not_twice_in_the_same_sacco(): void
    {
        $member = '+243970000001';
        $other = Sacco::forceCreate(['name' => 'Zawadi', 'code' => 'ZAWADI', 'status' => 'active']);
        $this->assertStringContainsString('8️⃣ Rejoindre', $this->write('menu', $member));
        $this->assertStringContainsString('déjà un compte', $this->say(['8', '1', $this->choice($this->sacco), 'Amina Kabuya', '2', '1'], $member));
        $this->assertStringContainsString('Mon épargne', $this->write('0', $member));
        $this->assertStringContainsString('envoyée à *Zawadi*', $this->say(['8', '1', 'zawa', 'Amina Kabuya', '2', '1'], $member));
        $this->assertSame($other->id, User::where('requested_from', $member)->sole()->sacco_id);
        $this->assertStringContainsString('Votre épargne', $this->write('1', $member));
    }

    public function test_a_long_list_is_searched_by_name(): void
    {
        foreach (range(1, 25) as $i) {
            Sacco::forceCreate(['name' => sprintf('AAA Groupe %02d', $i), 'code' => "G{$i}", 'status' => 'active', 'city_quartier' => $i === 25 ? 'Uvira' : 'Goma']);
        }
        $list = $this->write('devenir membre');
        $this->assertStringContainsString('2️⃣0️⃣ AAA Groupe 20', $list);
        $this->assertStringNotContainsString('Groupe 21', $list);
        $this->assertStringContainsString('autres : écrivez', $list);
        $this->assertStringContainsString('1️⃣ AAA Groupe 20', $this->write('groupe 2'));
        $this->assertStringContainsString('choisi *AAA Groupe 21*', $this->write('2'));
        $this->assertStringContainsString('choisi *AAA Groupe 25*', $this->say(['0', '1', 'uvira']));
    }

    public function test_cancelling_wrong_answers_and_the_daily_limit(): void
    {
        $this->assertStringContainsString('1️⃣ Devenir membre', $this->say(['bonjour', '2', '0']));
        $this->assertStringContainsString('annulée', $this->say(['2', 'Umoja', 'x', 'y', 'z']));
        $this->assertSame(0, RequestSacco::count());

        foreach (['Aa Un', 'Bb Deux', 'Cc Trois', 'Dd Quatre'] as $i => $name) {
            $last = $this->say(['devenir membre', $this->sacco->name, $name, '1', "097000006{$i}"]);
            $this->travel(11)->minutes();
        }
        $this->assertStringContainsString('demain', $last);
        $this->assertSame(3, User::where('requested_from', self::PHONE)->count());
    }
}
