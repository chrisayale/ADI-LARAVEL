<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\Zone;
use App\Services\WhatsApp\Contacts;
use App\Services\WhatsApp\Gateway;
use App\Services\WhatsApp\Outbox;
use App\Services\WhatsApp\SendResult;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** ADI never writes first, and stops as soon as WhatsApp refuses a message. */
class WhatsAppContactsTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const TOKEN = 'a-long-secret-shared-by-the-two-programs';

    private const NEW = '+243970000071';

    private array $status = ['state' => 'connected', 'phone' => '+243970000100'];

    private int $answer = 200;

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.url' => 'http://whatsapp.test', 'whatsapp.token' => self::TOKEN]);
        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (! str_ends_with($request->url(), '/send')) {
                return Http::response($this->status);
            }
            $this->sent[] = $request->data();

            return Http::response([], $this->answer);
        });
        $this->createSaccoWithLoan();
        app(Gateway::class)->status(); // the number of ADI is known from now on
    }

    private function hire(array $more = []): User
    {
        $zone = Zone::allSaccos()->where('name', 'Zone A')->sole();
        $this->actingAs($this->users['admin'])->post('/admin/collectors', $more + ['name' => 'Jean Agent', 'phone_number' => self::NEW, 'address' => 'Goma', 'national_id' => 'ID1', 'status' => 'active',
            'next_of_kin_name' => 'Paul', 'next_of_kin_phone' => '+243970000099', 'next_of_kin_relationship' => 'Frère', 'auth_method' => 'pin', 'pin' => '7391', 'pin_confirmation' => '7391',
            'zones' => [$zone->id]])->assertSessionHasNoErrors()->assertRedirect(route('admin.collectors.index'));

        return User::where('national_id', 'ID1')->sole();
    }

    private function bonjour(string $phone = self::NEW): void
    {
        $this->withToken(self::TOKEN)->postJson('/internal/whatsapp', ['id' => uniqid('', true), 'from' => $phone, 'text' => 'Bonjour'])->assertOk();
    }

    private function deliver(): int
    {
        return app(Outbox::class)->deliver(5);
    }

    public function test_the_access_waits_for_the_first_message_of_the_person(): void
    {
        $collector = $this->hire();
        $this->assertSame(0, $this->deliver());
        $this->travel(2)->days();
        $this->assertSame(0, $this->deliver());
        $this->assertSame([], $this->sent);

        $this->bonjour();
        $this->assertSame(1, $this->deliver());
        $this->assertSame(0, $this->deliver());
        $this->assertSame(self::NEW, $this->sent[0]['to']);
        preg_match('~https?://\S+/access\?\S+~', $this->sent[0]['text'], $link);
        auth()->logout();
        $this->get($link[0])->assertOk()->assertSee($collector->name);
    }

    public function test_an_access_whose_link_is_dead_is_never_sent(): void
    {
        $this->hire();
        $this->travel(73)->hours();
        $this->bonjour();
        $this->assertSame(0, $this->deliver());
        $this->assertSame('expired', WhatsAppMessage::sole()->status);
    }

    public function test_a_corrected_number_takes_the_access_with_it(): void
    {
        $this->hire()->update(['phone_number' => '+243970000072']);
        $this->bonjour(); // the wrong number
        $this->assertSame(0, $this->deliver());
        $this->bonjour('+243970000072');
        $this->assertSame(1, $this->deliver());
        $this->assertStringContainsString('+243970000072', $this->sent[0]['text']);
    }

    public function test_the_admin_gets_an_invitation_until_the_person_writes(): void
    {
        $collector = $this->hire();
        $page = $this->get(route('admin.collectors.index'))->assertOk()->assertSee('https://wa.me/243970000100?text=Bonjour', false)->assertSee('permanent-note');
        $page->assertSee('https://wa.me/243970000071?text=Bonjour%20Jean%20Agent', false);
        $this->get(route('admin.collectors.index'))->assertDontSee('wa.me');
        $this->get(route('admin.collectors.show', $collector))->assertOk()->assertSee('wa.me/243970000100');
        $this->get(route('admin.users.show', $collector))->assertOk()->assertSee('wa.me/243970000100')->assertDontSee('wa_invite');

        $this->bonjour();
        $this->actingAs($this->users['admin'])->get(route('admin.users.show', $collector))->assertOk()->assertDontSee('wa.me');
    }

    public function test_nothing_can_write_first(): void
    {
        $this->assertSame(SendResult::NeverWrote, app(Gateway::class)->send(self::NEW, 'x', '1'));
        $boss = User::forceCreate(['name' => 'Chef', 'email' => 'chef@example.test', 'password' => bcrypt('x'), 'status' => 'active'])->assignRole('super_admin');
        $this->actingAs($boss)->post(route('super-admin.whatsapp.test'), ['phone' => self::NEW])->assertSessionHasErrors(['phone' => __('wp_never_wrote')]);
        auth()->logout();
        $this->get(route('forgot.show'))->assertOk()->assertSee('wa.me/243970000100')->assertDontSee('fp_first');
        $this->assertSame([], $this->sent);
    }

    public function test_the_first_refusal_stops_everything_until_the_super_admin_resumes(): void
    {
        $member = $this->users['member'];
        $member->forceFill(['phone_number' => '+243970000001'])->save();
        Contacts::remember('+243970000001');
        foreach ([1, 2, 3] as $n) {
            WhatsAppMessage::create(['user_id' => $member->id, 'phone' => '+243970000001', 'body' => "n{$n}", 'event_key' => "x:{$n}", 'available_at' => now()]);
        }

        $this->answer = 423;
        $this->assertSame(0, $this->deliver());
        $this->assertSame(0, $this->deliver());
        $this->assertCount(1, $this->sent, 'one refusal, and no other try');
        $this->assertSame(['failed', 'pending', 'pending'], WhatsAppMessage::orderBy('id')->pluck('status')->all());

        $boss = User::forceCreate(['name' => 'Chef', 'email' => 'chef@example.test', 'password' => bcrypt('x'), 'status' => 'active'])->assignRole('super_admin');
        $this->status = ['state' => 'unlinked', 'reason' => '401: logged out from another device', 'since' => '2026-12-26T05:49:20Z'];
        $this->actingAs($boss)->get('/dashboard')->assertOk()->assertSee('Envois WhatsApp arrêtés');
        $this->get(route('super-admin.whatsapp.index'))->assertOk()->assertSee('Envois WhatsApp arrêtés')->assertSee(\Illuminate\Support\Carbon::parse('2026-12-26T05:49:20Z')->timezone(config('app.timezone'))->format('d/m/Y H:i'))->assertSee('logged out from another device')
            ->assertDontSee('wp_');
        $this->actingAs($this->users['admin'])->post(route('super-admin.whatsapp.resume'))->assertForbidden();

        $this->actingAs($boss)->post(route('super-admin.whatsapp.resume'))->assertSessionHas('success');
        [$this->answer, $this->status['state']] = [200, 'connected'];
        $this->assertSame(2, $this->deliver());
        $this->get('/dashboard')->assertDontSee('Envois WhatsApp arrêtés');
        $this->assertSame('+243970000100', Contacts::ours());
    }

    public function test_the_migration_cancels_the_refused_welcomes_and_keeps_known_people(): void
    {
        $member = $this->users['member'];
        foreach (['welcome:1' => 'pending', 'welcome:2' => 'sent', 'payment:3' => 'pending'] as $key => $status) {
            WhatsAppMessage::create(['user_id' => $member->id, 'phone' => self::NEW, 'body' => 'x', 'event_key' => $key, 'status' => $status, 'available_at' => now()]);
        }
        $member->forceFill(['requested_from' => '+243970000001'])->save();
        DB::table('whatsapp_stops')->insert(['phone' => '+243970000002', 'created_at' => now()]);

        $migration = require database_path('migrations/2026_12_26_230000_only_write_to_people_who_wrote_first.php');
        $migration->down();
        $migration->up();
        $this->assertSame(['cancelled', 'sent', 'pending'], WhatsAppMessage::orderBy('id')->pluck('status')->all());
        $this->assertSame(['+243970000001', '+243970000002'], DB::table('whatsapp_contacts')->orderBy('phone')->pluck('phone')->all());
    }
}
