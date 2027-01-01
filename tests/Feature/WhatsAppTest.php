<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanGuarantor;
use App\Models\MemberNotification;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\Zone;
use App\Services\WhatsApp\LoanRequest;
use App\Services\WhatsApp\MorningReports;
use App\Services\WhatsApp\Notifier;
use App\Services\WhatsApp\Outbox;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

class WhatsAppTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const TOKEN = 'a-long-secret-shared-by-the-two-programs';

    private const PHONE = '+243970000001';

    private array $gateway = ['state' => 'connected', 'send' => 200];

    private array $sent = [];

    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.url' => 'http://whatsapp.test', 'whatsapp.token' => self::TOKEN]);
        $this->createSaccoWithLoan();
        $this->users['member']->forceFill(['name' => 'Amina Kabuya', 'phone_number' => '0970000001', 'pin_code' => Hash::make('1111')])->save();

        // These people already wrote to ADI (see WhatsAppContactsTest)
        foreach ([self::PHONE] as $phone) {
            \App\Services\WhatsApp\Contacts::remember($phone);
        }

        Http::preventStrayRequests();
        Http::fake(function ($request) {
            if (! $request->hasHeader('Authorization', 'Bearer ' . self::TOKEN)) {
                return Http::response([], 401);
            }
            if (str_ends_with($request->url(), '/send')) {
                if ($this->gateway['send'] === 200) {
                    // Like the real program: the same id is sent once (tests replay what runs after an answer)
                    $this->sent[$request['id']] ??= $request->data();
                }

                return Http::response([], $this->gateway['send']);
            }

            return Http::response(['state' => $this->gateway['state'], ...($this->gateway['more'] ?? [])]);
        });
    }

    private function write(string $text, string $from = self::PHONE, ?string $id = null): string
    {
        auth()->logout();

        return $this->withToken(self::TOKEN)->postJson('/internal/whatsapp', ['id' => $id ?? uniqid('', true), 'from' => $from, 'text' => $text])->assertOk()->json('reply');
    }

    private function saving(User $user, float $amount, string $type = 'deposit', string $status = 'approved'): SavingsTransaction
    {
        return SavingsTransaction::forceCreate(['transaction_number' => uniqid('SAV-'), 'user_id' => $user->id, 'sacco_id' => $user->sacco_id, 'amount' => $amount,
            'transaction_type' => $type, 'status' => $status, 'transaction_date' => today(), 'recorded_by' => $this->users['admin']->id, 'balance_after' => 0]);
    }

    private function member(string $name, string $phone, ?Sacco $sacco = null): User
    {
        $user = User::forceCreate(['name' => $name, 'email' => uniqid() . '@example.test', 'password' => bcrypt('secret'), 'phone_number' => $phone, 'status' => 'active',
            'sacco_id' => $sacco?->id ?? $this->users['member']->sacco_id, 'membership_number' => uniqid('M-')]);

        return $user->assignRole('member');
    }

    // ---------- notifications

    public function test_a_payment_is_announced_once_with_what_is_left(): void
    {
        $this->pay('treasurer', '/treasurer/repayments/process', 3700, [1])->assertSessionMissing('error');

        $message = WhatsAppMessage::sole();
        $this->assertSame(self::PHONE, $message->phone);
        foreach (['Bonjour Amina', '3 700 CDF', 'Reste à payer : *7 400 CDF*', 'SACCO A', 'STOP'] as $text) {
            $this->assertStringContainsString($text, $message->body);
        }
        $this->assertSame([], $this->sent, 'the payment itself never waits for WhatsApp');

        $this->assertSame(1, app(Outbox::class)->deliver(5));
        $this->assertSame(0, app(Outbox::class)->deliver(5));
        $this->assertCount(1, $this->sent);
        $this->assertSame('sent', $message->fresh()->status);
    }

    public function test_savings_loans_and_site_notifications_are_announced(): void
    {
        $member = $this->users['member'];
        $this->saving($member, 5000);
        $pending = $this->saving($member, 2000, 'withdrawal', 'pending');
        $this->assertSame(2, WhatsAppMessage::count());
        $this->assertStringContainsString('retrait de *2 000 CDF* attend la validation', WhatsAppMessage::latest('id')->first()->body);

        $pending->forceFill(['status' => 'approved'])->save();
        $pending->forceFill(['notes' => 'x'])->save();
        $this->assertStringContainsString('Votre épargne : *3 000 CDF*', WhatsAppMessage::latest('id')->first()->body);

        $loan = $this->createLoan();
        $loan->update(['status' => 'rejected']);
        MemberNotification::create(['user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'title' => 'Réunion', 'message' => 'Samedi à 9 h', 'type' => 'meeting', 'data' => []]);

        $this->assertSame(5, WhatsAppMessage::count());
        $this->assertStringContainsString('Samedi à 9 h', WhatsAppMessage::latest('id')->first()->body);
    }

    public function test_nothing_is_written_when_off_without_number_or_after_stop(): void
    {
        $member = $this->users['member'];
        $member->forceFill(['phone_number' => '12'])->save();
        $this->saving($member, 100);

        $member->forceFill(['phone_number' => self::PHONE])->save();
        $this->write('Stop');
        $this->saving($member->fresh(), 100);
        $this->write('reprendre');

        config(['whatsapp.url' => null]);
        $this->saving($member->fresh(), 100);
        $this->assertSame(0, WhatsAppMessage::count());

        config(['whatsapp.url' => 'http://whatsapp.test']);
        $this->saving($member->fresh(), 100);
        $this->assertSame(1, WhatsAppMessage::count());
    }

    public function test_the_outbox_waits_offline_gives_up_and_drops_old_news(): void
    {
        foreach ([1, 2, 3] as $amount) {
            $this->saving($this->users['member'], $amount);
        }
        [$first, $second, $third] = WhatsAppMessage::orderBy('id')->get()->all();
        $first->forceFill(['created_at' => now()->subDays(2)])->save();

        $this->gateway['state'] = 'unlinked';
        $this->assertSame(0, app(Outbox::class)->deliver(5));
        $this->assertSame(['expired', 'pending', 'pending'], WhatsAppMessage::orderBy('id')->pluck('status')->all());

        $this->gateway = ['state' => 'connected', 'send' => 502];
        app(Outbox::class)->deliver(5);
        $this->assertSame([1, 1], [$second->fresh()->attempts, $third->fresh()->attempts]);
        foreach (range(1, 4) as $try) {
            $this->travel(1)->hours();
            app(Outbox::class)->deliver(5);
        }
        $this->assertSame('failed', $second->fresh()->status);

        $this->saving($this->users['member'], 9);
        $this->gateway['send'] = 404;
        app(Outbox::class)->deliver(5);
        $this->assertSame('no_whatsapp', WhatsAppMessage::latest('id')->first()->status);
    }

    public function test_reminders_the_day_before_and_the_day_after_only_once(): void
    {
        $this->artisan('whatsapp:reminders')->assertSuccessful();
        $this->artisan('whatsapp:reminders')->assertSuccessful();
        $this->assertStringContainsString('à payer demain', WhatsAppMessage::sole()->body); // installment 1 is due tomorrow

        $this->travel(2)->days(); // 1 is one day late, 2 is due today: one message for both
        $this->artisan('whatsapp:reminders');
        $this->assertSame(2, WhatsAppMessage::count());
        $body = WhatsAppMessage::latest('id')->first()->body;
        foreach (['Retard de paiement', 'non payées : 1', '*3 700 CDF*', 'à payer aujourd\'hui'] as $text) {
            $this->assertStringContainsString($text, $body);
        }

        $this->loan->update(['status' => 'completed']);
        $this->travel(2)->days();
        $this->artisan('whatsapp:reminders');
        $this->assertSame(2, WhatsAppMessage::count());
    }

    public function test_late_loans_are_followed_without_flooding_the_member(): void
    {
        $this->loan->repayments()->where('installment_number', '>', 1)->delete();
        $this->loan->repayments()->update(['due_date' => today()->addDays(4)->toDateString()]);

        $days = [];
        for ($day = -4; $day <= 80; $day++) {
            $before = WhatsAppMessage::count();
            app(Notifier::class)->reminders();
            if (WhatsAppMessage::count() > $before) {
                $days[] = $day;
            }
            $this->travel(1)->days();
        }
        $this->assertSame([-3, -1, 0, 1, 3, 7, 14, 21, 28, 35, 42, 49, 56, 63], $days);
    }

    public function test_late_penalties_are_in_the_reminder(): void
    {
        $this->loan->forceFill(['apply_late_penalty' => true])->save();
        $this->travel(2)->days();
        $penalties = $this->loan->fresh('repayments')->collectionSummary()['penalties'];
        $this->assertGreaterThan(0, $penalties);

        app(Notifier::class)->reminders();
        $this->assertStringContainsString('Pénalités de retard : *' . Notifier::money($penalties) . '*', WhatsAppMessage::sole()->body);
    }

    public function test_a_new_member_is_welcomed_once_without_the_pin(): void
    {
        $form = ['activity' => 'Couture', 'name' => 'Grace Mbuyi', 'phone_number' => '+243970000077', 'address' => 'Goma', 'national_id' => 'N-77', 'next_of_kin_name' => 'Paul', 'next_of_kin_phone' => '+243970000078',
            'next_of_kin_relationship' => 'frère', 'role' => 'member', 'status' => 'active', 'auth_method' => 'pin', 'pin' => '7391', 'pin_confirmation' => '7391'];
        $this->actingAs($this->users['admin'])->post('/admin/users', $form)->assertSessionHasNoErrors()->assertSessionHas('success');

        $grace = User::where('national_id', 'N-77')->sole();
        $message = WhatsAppMessage::sole();
        $this->assertSame('+243970000077', $message->phone);
        foreach (['Bonjour Grace', 'Bienvenue chez *SACCO A*', $grace->membership_number, '/login'] as $text) {
            $this->assertStringContainsString($text, $message->body);
        }
        $this->assertStringNotContainsString('7391', $message->body);

        $grace->update(['status' => 'inactive']);
        $grace->update(['status' => 'active']);
        $this->assertSame(1, WhatsAppMessage::count());

        // The staff gets its access, and a member created by a collector is welcomed too
        $this->post('/admin/users', ['role' => 'treasurer', 'phone_number' => '+243970000079', 'national_id' => 'N-79', 'name' => 'Tresor'] + $form)->assertSessionHas('success');
        $this->assertSame(2, WhatsAppMessage::count());
        // Without the link, whose signature may hold any digits
        $body = WhatsAppMessage::where('phone', '+243970000079')->sole()->body;
        $this->assertStringNotContainsString('7391', preg_replace('~https?://\S+~', '', $body), $body);
        $this->actingAs($this->users['collector'])->post('/collector/members', ['activity' => 'Couture', 'name' => 'Jeanne', 'phone_number' => '+243970000080', 'zone_id' => $this->users['collector']->zone_id,
            'auth_method' => 'pin', 'pin' => '7391', 'pin_confirmation' => '7391'])->assertSessionHas('success');
        $this->assertSame('+243970000080', WhatsAppMessage::latest('id')->first()->phone);
    }

    public function test_the_monthly_statement_is_sent_once_to_members_with_an_account_in_use(): void
    {
        $this->member('Sans Rien', '+243970000088');
        $this->saving($this->users['member'], 5000);
        WhatsAppMessage::query()->delete();

        $this->artisan('whatsapp:statements')->assertSuccessful();
        $this->artisan('whatsapp:statements')->assertSuccessful();
        $body = WhatsAppMessage::sole()->body;
        foreach (['Votre situation au', 'Épargne : *5 000 CDF*', 'Reste à payer : *11 100 CDF*', 'Prochaine échéance'] as $text) {
            $this->assertStringContainsString($text, $body);
        }

        $this->travel(1)->months();
        $this->artisan('whatsapp:statements');
        $this->assertSame(2, WhatsAppMessage::count());
    }

    private function guarantor(LoanApplication $loan, string $name, string $phone, string $status = 'approved'): LoanGuarantor
    {
        return $loan->guarantors()->create(['sacco_id' => $loan->sacco_id, 'name' => $name, 'phone' => $phone, 'id_number' => uniqid(), 'status' => $status]);
    }

    private function guarantorMessages(): array
    {
        return WhatsAppMessage::whereNotNull('loan_guarantor_id')->orderBy('id')->pluck('body')->all();
    }

    public function test_guarantors_follow_the_loan_from_the_request_to_the_delays(): void
    {
        $member = $this->users['member'];
        $loan = DB::transaction(function () use ($member) {
            $loan = LoanApplication::forceCreate(['user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount_applied' => 20000, 'status' => 'pending']);
            $this->guarantor($loan, 'Paul Garant', '0970 000 055', 'pending');
            $this->guarantor($loan, 'Paul Bis', '+243970000055', 'pending');       // same phone: told once
            $this->guarantor($loan, 'Amina', '0970000001', 'pending');             // the borrower
            $this->guarantor($loan, 'Mauvais', '12', 'pending');

            return $loan;
        });
        $this->assertCount(1, $this->guarantorMessages());
        foreach (['Bonjour Paul', 'garant', 'Amina Kabuya', '20 000 CDF', 'pas d\'accord', 'STOP'] as $text) {
            $this->assertStringContainsString($text, $this->guarantorMessages()[0]);
        }

        // Not checked by the SACCO: nothing more about the loan of someone else
        $loan->update(['status' => 'approved']);
        $this->assertCount(1, $this->guarantorMessages());

        $loan->guarantors()->update(['status' => 'approved']);
        $loan->update(['status' => 'disbursed']);
        $this->assertStringContainsString('a été remis à *Amina Kabuya*', $this->guarantorMessages()[1]);

        $boss = User::forceCreate(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => bcrypt('x'), 'status' => 'active'])->assignRole('super_admin');
        $this->actingAs($boss)->get('/super-admin/whatsapp')->assertOk()->assertSee('Paul Garant')->assertSee('(Garant)');
    }

    public function test_guarantors_hear_about_payments_and_delays_only(): void
    {
        $this->guarantor($this->loan, 'Paul Garant', '+243970000055');
        $this->guarantor($this->loan, 'Refus', '+243970000056', 'rejected');

        app(Notifier::class)->reminders(); // due tomorrow: for the borrower only
        $this->assertSame([], $this->guarantorMessages());

        $this->pay('treasurer', '/treasurer/repayments/process', 3700, [1])->assertSessionMissing('error');
        $this->assertCount(1, $this->guarantorMessages());
        foreach (['*Amina Kabuya* a remboursé *3 700 CDF*', 'Reste à payer : *7 400 CDF*'] as $text) {
            $this->assertStringContainsString($text, $this->guarantorMessages()[0]);
        }

        $this->travel(3)->days(); // installment 2 is one day late
        app(Notifier::class)->reminders();
        app(Notifier::class)->reminders();
        $this->assertCount(2, $this->guarantorMessages());
        foreach (['est en retard', 'non payées : 1', '3 700 CDF'] as $text) {
            $this->assertStringContainsString($text, $this->guarantorMessages()[1]);
        }

        $this->pay('treasurer', '/treasurer/repayments/process', 7400, [2, 3])->assertSessionMissing('error');
        $this->assertStringContainsString('votre garantie est terminée', implode($this->guarantorMessages()));
    }

    public function test_a_guarantor_without_account_can_ask_and_stop(): void
    {
        $phone = '+243970000055';
        $this->guarantor($this->loan, 'Paul Garant', $phone);
        $this->guarantor($this->loan, 'Pas verifie', '+243970000057', 'pending');

        $answer = $this->write('bonjour', $phone);
        $this->assertStringContainsString('Amina Kabuya', $answer);
        $this->assertStringContainsString('11 100 CDF', $answer);
        $this->assertStringNotContainsString('Amina', $this->write('bonjour', '+243970000057'));

        $this->assertStringContainsString('ne recevrez plus', $this->write('STOP', $phone));
        $this->travel(2)->days();
        app(Notifier::class)->reminders();
        $this->assertSame([], $this->guarantorMessages());

        $this->write('reprendre', $phone);
        $this->travel(2)->days(); // three days late
        app(Notifier::class)->reminders();
        $this->assertCount(1, $this->guarantorMessages());
    }

    private function reportsOf(string $role): string
    {
        return WhatsAppMessage::where('user_id', $this->users[$role]->id)->where('event_key', 'like', 'morning:%')->orderBy('id')->pluck('body')->implode("\n");
    }

    /** The loan has a penalty of 500 a day, and two installments late in two days. */
    private function staffWithPhones(): void
    {
        $this->users['collector']->forceFill(['phone_number' => '+243970000061'])->save();
        $this->users['treasurer']->forceFill(['phone_number' => '+243970000062'])->save();
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 500, 'repayment_frequency' => 'daily'])->save();
        $this->saving($this->users['member'], 5000);
    }

    public function test_collectors_and_treasurers_get_the_work_of_the_day(): void
    {
        $this->staffWithPhones();
        $sacco = $this->users['member']->sacco;
        $other = Zone::forceCreate(['sacco_id' => $sacco->id, 'name' => 'Zone B', 'code' => 'ZB']);
        $stranger = $this->member('Voisin Ailleurs', '+243970000063');
        $stranger->forceFill(['zone_id' => $other->id])->save();
        $loan = $this->createLoan();
        $loan->forceFill(['user_id' => $stranger->id])->save();
        $this->member('Autre Sacco', '+243970000064', Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active']));

        $this->travel(3)->days(); // installments of 1 and 2 days ago are late, the third is due today
        $this->artisan('whatsapp:morning')->assertSuccessful();
        $this->artisan('whatsapp:morning')->assertSuccessful();

        $collector = $this->reportsOf('collector');
        $penalties = $this->loan->fresh('repayments')->collectionSummary()['penalties'];
        $this->assertEquals(1000, $penalties);
        foreach (['Zone A', 'Membres à voir : *1*', 'Amina Kabuya', '0970000001', 'Échéances dues : 11 100 CDF', 'Retard : 2 jour(s)', 'Amende totale : 1 000 CDF',
            '*À recouvrer : 12 100 CDF*', 'Épargne disponible : 5 000 CDF'] as $text) {
            $this->assertStringContainsString($text, $collector);
        }
        $this->assertStringNotContainsString('Voisin', $collector);
        $this->assertStringNotContainsString('Zone B', $collector);
        $this->assertSame(1, substr_count($collector, 'Recouvrement du'));

        $treasurer = $this->reportsOf('treasurer');
        foreach (['toutes les zones', 'Zone A', 'Zone B', 'Test collector', 'Amina Kabuya', 'Voisin Ailleurs', 'Reste du crédit : 12 100 CDF', 'À recouvrer : *23 200 CDF*'] as $text) {
            $this->assertStringContainsString($text, $treasurer);
        }
        $this->assertStringNotContainsString('Autre Sacco', $treasurer);
        $this->assertStringNotContainsString('wa_', $collector . $treasurer);
    }

    public function test_a_collector_with_nothing_to_collect_or_without_zone_is_told_so(): void
    {
        $this->staffWithPhones();
        app(MorningReports::class)->write(); // the first installment is due tomorrow
        $this->assertStringContainsString('Aucun montant à recouvrer', $this->reportsOf('collector'));

        $this->users['collector']->zones()->detach();
        $this->travel(3)->days();
        app(MorningReports::class)->write();
        $this->assertStringContainsString('Aucune zone ne vous est confiée', $this->reportsOf('collector'));
        $this->assertStringNotContainsString('Amina', $this->reportsOf('collector'));
    }

    public function test_a_long_report_is_sent_in_several_messages_without_losing_anyone(): void
    {
        $this->staffWithPhones();
        foreach (range(1, 60) as $i) {
            $this->member(sprintf('Membre-%03d', $i), '+2439711' . sprintf('%05d', $i))->forceFill(['zone_id' => $this->users['collector']->zone_id])->save();
        }
        app(MorningReports::class)->write();

        $parts = WhatsAppMessage::where('event_key', 'like', 'morning:treasurer:%')->pluck('body');
        $this->assertGreaterThan(1, $parts->count());
        $this->assertStringContainsString("(1/{$parts->count()})", $parts->first());
        foreach (range(1, 60) as $i) {
            $this->assertStringContainsString(sprintf('*Membre-%03d*', $i), $parts->implode("\n"));
        }
        $this->assertStringNotContainsString('…', $parts->implode("\n"));
    }

    public function test_the_staff_can_stop_the_reports(): void
    {
        $this->staffWithPhones();
        $this->assertStringContainsString('Votre compte *', $this->write('bonjour', '+243970000061'));
        $this->assertStringContainsString('ne recevrez plus', $this->write('stop', '+243970000061'));
        app(MorningReports::class)->write();
        $this->assertSame('', $this->reportsOf('collector'));
        $this->assertNotSame('', $this->reportsOf('treasurer'));
    }

    public function test_a_loan_request_is_acknowledged(): void
    {
        LoanApplication::forceCreate(['user_id' => $this->users['member']->id, 'sacco_id' => $this->users['member']->sacco_id, 'amount_applied' => 20000, 'status' => 'pending']);
        $this->assertStringContainsString('*20 000 CDF* est bien reçue', WhatsAppMessage::sole()->body);
    }

    // ---------- chatbot

    public function test_the_borrower_hears_about_every_step_of_the_loan(): void
    {
        $loan = LoanApplication::allSaccos()->where('user_id', $this->users['member']->id)->sole();
        $last = fn () => WhatsAppMessage::where('user_id', $loan->user_id)->latest('id')->first();
        DB::table('loan_applications')->where('id', $loan->id)->update(['status' => 'pending', 'incomplete' => false]);

        // Several requests given at once to a treasurer
        $this->actingAs($this->users['admin'])->postJson(route('admin.loans.bulk-assign-treasurer'), ['loan_ids' => [$loan->id], 'treasurer_id' => $this->users['treasurer']->id])->assertOk();
        $this->assertSame('under_verification', $loan->fresh()->status);
        $this->assertStringContainsString('en cours de vérification', $last()->body);

        foreach (['verified' => 'a été vérifiée', 'approved' => 'est approuvée'] as $status => $text) {
            $loan->fresh()->update(['status' => $status]);
            $this->assertStringContainsString($text, $last()->body);
        }

        DB::table('loan_applications')->where('id', $loan->id)->update(['status' => 'disbursed']);
        // Every installment is paid, but not the penalty of the first one
        $loan->repayments()->update(['amount_paid' => 3700, 'total_paid' => 3700, 'status' => 'paid']);
        $loan->repayments()->where('installment_number', 1)->update(['penalty_amount' => 500]);
        $loan->fresh()->update(['status' => 'completed']);
        $this->assertStringContainsString('Il reste des pénalités', $last()->body);
        $this->assertSame("loan:{$loan->id}:completed", $last()->event_key);
    }

    public function test_the_treasurer_is_told_about_each_request_to_check(): void
    {
        $first = $this->users['treasurer'];
        $first->forceFill(['phone_number' => '+243970000061'])->save();
        $second = User::forceCreate(['name' => 'Second', 'email' => 'second@example.test', 'password' => bcrypt('x'), 'phone_number' => '+243970000062', 'status' => 'active', 'sacco_id' => $first->sacco_id])->assignRole('treasurer');
        $loan = LoanApplication::allSaccos()->sole();
        DB::table('loan_applications')->where('id', $loan->id)->update(['status' => 'pending', 'treasurer_id' => null, 'incomplete' => false]);
        $told = fn (User $user) => MemberNotification::where('user_id', $user->id)->count();
        $assign = fn (User $user) => $this->actingAs($this->users['admin'])->post("/admin/loans/{$loan->id}/assign-treasurer", ['treasurer_id' => $user->id])->assertSessionHas('success');

        $assign($first);
        $assign($first); // nothing new
        $this->assertSame([1, 0], [$told($first), $told($second)]);
        $body = WhatsAppMessage::where('phone', '+243970000061')->sole()->body;
        foreach (['Nouvelle demande de crédit à vérifier', $loan->application_number, 'Amina Kabuya', '10 000 CDF', "/treasurer/verifications/{$loan->id}"] as $text) {
            $this->assertStringContainsString($text, $body);
        }
        $this->assertStringNotContainsString('wa_', $body);
        preg_match('~https?://\S+~', $body, $link);
        $this->actingAs($first)->get($link[0])->assertOk();

        $assign($second);
        $this->actingAs($second)->post("/treasurer/verifications/{$loan->id}/reject", ['rejection_reason' => 'Dossier incomplet']);
        $this->assertSame('pending', $loan->fresh()->status);
        $this->assertSame([1, 1], [$told($first), $told($second)], 'sending it back tells no treasurer');
        // Given again, several at once
        $this->actingAs($this->users['admin'])->postJson(route('admin.loans.bulk-assign-treasurer'), ['loan_ids' => [$loan->id], 'treasurer_id' => $second->id])->assertOk();
        $this->assertSame(2, $told($second));
    }

    public function test_a_treasurer_who_writes_situation_gets_the_loans_of_the_fc(): void
    {
        $this->staffWithPhones();
        $treasurer = $this->users['treasurer'];
        $phone = $treasurer->phone_number;
        $this->loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->subDays(2)->toDateString()]);
        $asked = $this->createLoan();
        DB::table('loan_applications')->where('id', $asked->id)->update(['status' => 'under_verification']);
        $far = Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active']);
        DB::table('loan_applications')->where('id', $this->createLoan()->id)->update(['sacco_id' => $far->id, 'user_id' => $this->member('Voisin Ailleurs', '+243970000064', $far)->id]);

        $this->assertStringContainsString('Écrivez *SITUATION*', $this->write('Bonjour', $phone));
        $answer = $this->write('Situation de crédit !', $phone);
        foreach (['SACCO A', 'Crédits en cours : *1*', 'Reste à payer : *12 100 CDF*', 'Pénalités : 1 000 CDF', 'Demandes à vérifier : 1', $asked->application_number, 'Amina Kabuya',
            'En retard : 1 échéance(s), 3 700 CDF, depuis le ' . today()->subDays(2)->format('d/m/Y'), 'Prochaine échéance : le ' . today()->addDays(2)->format('d/m/Y')] as $text) {
            $this->assertStringContainsString($text, $answer);
        }
        $this->assertStringNotContainsString('Voisin', $answer);
        $this->assertStringNotContainsString('wa_', $answer);

        // Nobody else gets it, nor a treasurer whose account is closed
        $this->assertStringNotContainsString('Crédits en cours', $this->write('situation') . $this->write('situation', $this->users['collector']->phone_number) . $this->write('situation', '+243970000099'));
        $treasurer->forceFill(['status' => 'inactive'])->save();
        $this->assertStringNotContainsString('Crédits en cours', $this->write('situation', $phone));
    }

    public function test_a_long_situation_counts_the_loans_that_do_not_fit(): void
    {
        $this->staffWithPhones();
        foreach (range(1, 70) as $i) {
            $this->createLoan();
        }
        $answer = $this->write('SITUATION', $this->users['treasurer']->phone_number);
        $this->assertLessThan(7300, mb_strlen($answer));
        $this->assertStringContainsString('Crédits en cours : *71*', $answer);
        preg_match('/et (\d+) autres crédits/', $answer, $more);
        $this->assertSame(71, (int) $more[1] + preg_match_all('/^\*\d+\. /m', $answer));
    }

    /** @return string[] what this person was told about the money, oldest first */
    private function movements(User $user): array
    {
        return WhatsAppMessage::where('user_id', $user->id)->where('event_key', 'like', 'movement:%')->orderBy('id')->pluck('body')->all();
    }

    public function test_the_treasurer_and_the_administrator_hear_about_each_movement_of_money(): void
    {
        $member = $this->users['member'];
        $this->users['treasurer']->forceFill(['phone_number' => '+243970000062'])->save();
        $this->users['admin']->forceFill(['phone_number' => '+243970000063'])->save();
        $this->users['collector']->forceFill(['phone_number' => '+243970000061'])->save();
        $other = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);
        $stranger = User::forceCreate(['name' => 'Autre', 'email' => 'b@example.test', 'password' => 'x', 'phone_number' => '+243970000064', 'status' => 'active', 'sacco_id' => $other->id])->assignRole('treasurer');

        // A repayment by the collector, then savings approved at once, waiting, and refused
        $this->pay('collector', '/collector/payments/process', 3700, [1])->assertSessionMissing('error');
        $this->saving($member, 5000);
        $pending = $this->saving($member, 2000, 'withdrawal', 'pending');
        $pending->forceFill(['status' => 'rejected'])->save();
        $pending->forceFill(['notes' => 'x'])->save();

        foreach (['treasurer', 'admin'] as $role) {
            $told = $this->movements($this->users[$role]);
            $this->assertCount(4, $told);
            foreach (['*Remboursement reçu : 3 700 CDF*', 'Membre : Amina Kabuya (TST-member)', 'Reste à payer : 7 400 CDF', 'Reçu : RCT-', 'Enregistré par : Test collector'] as $text) {
                $this->assertStringContainsString($text, $told[0]);
            }
            $this->assertStringContainsString("*Dépôt d'épargne : 5 000 CDF*", $told[1]);
            $this->assertStringContainsString('Épargne du membre : 5 000 CDF', $told[1]);
            $this->assertStringContainsString("*Retrait d'épargne à valider : 2 000 CDF*", $told[2]);
            $this->assertStringContainsString("*Retrait d'épargne refusé : 2 000 CDF*", $told[3]);
            $this->assertStringNotContainsString('wa_move', implode($told));
        }
        $this->assertSame([], $this->movements($stranger), 'never the money of another FC');
        $this->assertSame([], $this->movements($this->users['collector']));
        $this->assertSame(1, WhatsAppMessage::where('event_key', 'like', 'payment:%')->where('user_id', $member->id)->count(), 'the member still hears once');
    }

    public function test_money_going_out_and_cancelled_cards_are_movements_too(): void
    {
        $member = $this->users['member'];
        $this->users['treasurer']->forceFill(['phone_number' => '+243970000062'])->save();
        $pay = fn (string $type) => \App\Models\PaymentTransaction::forceCreate(['transaction_number' => uniqid('TXN-'), 'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => 9000, 'payment_type' => $type,
            'payment_method' => 'cash', 'payment_date' => today(), 'receipt_number' => uniqid('RCT-'), 'recorded_by' => $this->users['admin']->id, 'status' => 'completed']);

        $pay('loan_disbursement');
        $this->actingAs($this->users['admin'])->put(route('admin.cards.settings'), ['card_price' => 5000, 'card_months' => 12, 'card_warn' => 30]);
        auth()->user()->unsetRelation('sacco');
        $this->post(route('admin.cards.store'), ['user_id' => $member->id, 'price' => 5000, 'payment_method' => 'cash']);
        $this->delete(route('admin.cards.cancel', $member->fresh()->card))->assertSessionHas('success');
        $this->loan->update(['surplus_refunded' => 1000, 'surplus_settled_at' => now(), 'surplus_settled_by' => $this->users['admin']->id]);
        $this->loan->update(['surplus_refunded' => 1000, 'purpose' => 'x']);

        $told = $this->movements($this->users['treasurer']);
        $this->assertCount(4, $told);
        foreach (['*Crédit décaissé : 9 000 CDF*', '*Carte de membre payée : 5 000 CDF*', '*Paiement annulé : 5 000 CDF*', '*Surplus de crédit rendu au membre : 1 000 CDF*'] as $i => $text) {
            $this->assertStringContainsString($text, $told[$i]);
            $this->assertStringContainsString('Enregistré par : Test admin', $told[$i]);
        }
    }

    public function test_movements_stay_silent_for_those_who_stopped_or_left_and_share_a_number_once(): void
    {
        $this->users['treasurer']->forceFill(['phone_number' => '+243970000062', 'whatsapp_notifications' => false])->save();
        $this->users['admin']->forceFill(['phone_number' => '+243970000063', 'status' => 'inactive'])->save();
        $this->saving($this->users['member'], 100);
        $this->assertSame(0, WhatsAppMessage::where('event_key', 'like', 'movement:%')->count());

        $this->users['treasurer']->forceFill(['whatsapp_notifications' => true])->save();
        $this->users['admin']->forceFill(['phone_number' => '0970000062', 'status' => 'active'])->save();
        $this->saving($this->users['member'], 100);
        $this->assertSame(1, WhatsAppMessage::where('event_key', 'like', 'movement:%')->count());
    }

    public function test_the_last_payment_announces_the_end_of_the_loan(): void
    {
        $this->pay('treasurer', '/treasurer/repayments/process', 11100, [1, 2, 3])->assertSessionMissing('error');
        $loan = LoanApplication::allSaccos()->where('user_id', $this->users['member']->id)->sole();
        $this->assertSame('completed', $loan->status);
        $body = WhatsAppMessage::where('event_key', "loan:{$loan->id}:completed")->sole()->body;
        $this->assertStringContainsString('Vous ne devez plus rien', $body);
    }

    public function test_the_webhook_needs_the_secret(): void
    {
        $body = ['id' => '1', 'from' => self::PHONE, 'text' => '1'];
        $this->postJson('/internal/whatsapp', $body)->assertNotFound();
        $this->withToken('wrong')->postJson('/internal/whatsapp', $body)->assertNotFound();
        config(['whatsapp.token' => null]);
        $this->withToken('')->postJson('/internal/whatsapp', $body)->assertNotFound();
    }

    public function test_the_menu_answers_with_the_numbers_of_the_member(): void
    {
        $this->saving($this->users['member'], 5000);
        $this->loan->forceFill(['apply_late_penalty' => true, 'late_penalty_amount' => 2000, 'repayment_frequency' => 'daily'])->save();
        $this->loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->subDays(2)->toDateString()]);

        $menu = $this->write('Bonjour !');
        $this->assertStringContainsString('Bonjour Amina, bienvenue chez *SACCO A*', $menu);
        $this->assertStringNotContainsString('Changer de compte', $menu);

        $this->assertStringContainsString('Votre épargne : *5 000 CDF*', $this->write('1'));
        $loan = $this->write('Mon crédit');
        foreach ([$this->loan->application_number, 'Reste à payer : *11 100 CDF*', 'Pénalités de retard : 4 000 CDF', 'Total à payer : *15 100 CDF*'] as $text) {
            $this->assertStringContainsString($text, $loan);
        }
        $next = $this->write('3');
        $this->assertStringContainsString('En retard : 1 échéance(s), *3 700 CDF*', $next);
        $this->assertStringContainsString(today()->addDays(2)->format('d/m/Y'), $next);
        $this->assertStringContainsString('dépôt de 5 000 CDF', $this->write('4'));

        $this->assertStringContainsString("Je n'ai pas compris", $this->write('blabla'));
        $this->assertStringContainsString('messages écrits', $this->write(''));
        foreach (['0', '1', '2', '3', '4', '5'] as $choice) {
            $this->assertStringNotContainsString('wa_', $this->write($choice));
        }
    }

    public function test_a_member_never_sees_someone_else(): void
    {
        $other = $this->member('Jean Autre', '+243970000002');
        $this->saving($other, 777);

        $this->assertStringContainsString('*0 CDF*', $this->write('1'));
        $this->assertStringContainsString('*777 CDF*', $this->write('1', '+243970000002'));
        $this->assertStringContainsString('aucun crédit', $this->write('2', '+243970000002'));

        // Unknown, inactive and staff numbers open nothing, whatever they write
        $this->users['treasurer']->forceFill(['phone_number' => '+243970000003'])->save();
        $other->forceFill(['status' => 'inactive'])->save();
        foreach (['+243970000002' => 'n\'appartient à aucune FC', '+243970000003' => 'Votre compte *', '+243970000009' => 'n\'appartient à aucune FC'] as $number => $answer) {
            $this->assertStringContainsString($answer, $this->write('1', $number));
            $again = $this->write('solde', $number);
            $this->assertStringContainsString($answer, $again);
            $this->assertStringNotContainsString('777', $again);
        }
    }

    public function test_a_shared_number_chooses_the_account(): void
    {
        $child = $this->member('Benoit Kabuya', '243970000001');
        $this->saving($child, 250);

        $this->assertStringContainsString('2️⃣ Benoit Kabuya (SACCO A)', $this->write('1'));
        $this->assertStringContainsString('2️⃣ Benoit', $this->write('7'));
        $this->assertStringContainsString('Bonjour Benoit', $this->write('2'));
        $this->assertStringContainsString('*250 CDF*', $this->write('1'));
        $this->assertStringContainsString('1️⃣ Amina', $this->write('7'));
        $this->write('1');
        $this->assertStringContainsString('*0 CDF*', $this->write('1'));
    }

    public function test_a_message_reaches_the_administrators_of_the_right_sacco(): void
    {
        $sacco = Sacco::forceCreate(['name' => 'SACCO B', 'code' => 'TB0001', 'status' => 'active']);
        User::forceCreate(['name' => 'Admin B', 'email' => 'b@example.test', 'password' => bcrypt('x'), 'status' => 'active', 'sacco_id' => $sacco->id])->assignRole('admin');

        $this->assertStringContainsString('SACCO A', $this->write('5'));
        $this->assertStringContainsString('transmis à votre FC', $this->write('Je passe demain <b>1</b>'));
        $note = MemberNotification::sole();
        $this->assertSame($this->users['admin']->id, $note->user_id);
        $this->assertSame('Message WhatsApp de Amina Kabuya', $note->title);
        $this->actingAs($this->users['admin'])->get("/notifications/{$note->id}")->assertOk()->assertSee('Je passe demain <b>1</b>');

        $this->write('5');
        $this->assertStringContainsString('bienvenue', $this->write('0'));
        $this->assertSame(1, MemberNotification::count());
    }

    public function test_repeated_messages_and_robots_get_no_endless_answers(): void
    {
        $this->assertNotSame('', $this->write('0', id: 'same'));
        $this->assertSame('', $this->write('0', id: 'same'));

        for ($i = 0; $i < 40; $i++) {
            $last = $this->write('0');
        }
        $this->assertSame('', $last);
    }

    public function test_amounts_and_durations_are_read_as_people_write_them(): void
    {
        foreach (['100000' => 100000, '100 000' => 100000, '100.000 FC' => 100000, '1,500,000' => 1500000, '50k' => 50000, '50 mille' => 50000, '2 millions' => 2000000, "100\u{202F}000 cdf" => 100000,
            '100' => null, '20000000' => null, '100 $' => null, '50000 usd' => null, '100000.50' => null, '-50000' => null, 'beaucoup' => null, '' => null] as $text => $amount) {
            $this->assertSame($amount, LoanRequest::amount((string) $text), "amount: {$text}");
        }
        foreach (['30' => 30, '30 jours' => 30, '45j' => 45, '2 semaines' => 14, '3 mois' => 90, '0' => null, '366' => null, '13 mois' => null, 'longtemps' => null] as $text => $days) {
            $this->assertSame($days, LoanRequest::days((string) $text), "days: {$text}");
        }
    }

    public function test_a_member_asks_for_a_loan_and_the_office_completes_it(): void
    {
        $member = $this->users['member'];
        $this->assertStringContainsString('6️⃣ Demander un crédit', $this->write('menu'));
        $this->assertStringContainsString('Quel montant', $this->write('6'));
        $this->assertStringContainsString('pas compris ce montant', $this->write('5'));
        $this->assertStringContainsString('combien de *jours*', $this->write('100 000'));
        $offer = $this->write('30');
        foreach (['100 000 CDF', '30 jours', ': 10 000 CDF', 'chaque jour : *3 666,67 CDF*', 'Total à payer : 110 000 CDF', 'Serez-vous capable de payer 3 666,67 CDF chaque jour'] as $text) {
            $this->assertStringContainsString($text, $offer);
        }
        $this->assertStringNotContainsString('arrondi', $offer);
        $this->assertStringContainsString('Répondez 1️⃣ pour oui', $this->write('peut-être'));
        $this->assertSame(1, LoanApplication::count(), 'nothing is sent before the member agrees');

        WhatsAppMessage::query()->delete();
        $sent = $this->write('oui');
        $loan = LoanApplication::latest('id')->first();
        $this->assertStringContainsString($loan->application_number, $sent);
        $this->assertStringContainsString('pas encore complète', $sent);
        $this->assertStringNotContainsString('wa_bot', $offer . $sent);
        $this->assertTrue($loan->incomplete);
        $this->assertSame(['pending', 'daily', 'pato_ndogo', 30], [$loan->status, $loan->repayment_frequency, $loan->amortization_method, (int) $loan->duration_value]);
        $this->assertEquals([100000, 10, null, 3666.67, 0, $member->sacco_id], [$loan->amount_applied, $loan->interest_rate, $loan->adjusted_daily_amount, $loan->theoretical_daily_amount, $loan->total_surplus_amount, $loan->sacco_id]);
        $this->assertSame(0, WhatsAppMessage::count(), 'the answer is enough');
        $notice = MemberNotification::where('user_id', $this->users['admin']->id)->sole();
        $this->assertStringContainsString('3 666,67 CDF par jour', $notice->message);

        // Another amount before the visit replaces the request
        foreach (['6', '200000', '60', '1'] as $text) {
            $this->write($text);
        }
        $this->assertSame(2, LoanApplication::count());
        $this->assertEquals(200000, $loan->fresh()->amount_applied);
        $this->assertStringContainsString('passez au bureau', $this->write('2'));

        // It cannot move forward as it is
        $this->actingAs($this->users['admin']);
        $this->post("/admin/loans/{$loan->id}/assign-treasurer", ['treasurer_id' => $this->users['treasurer']->id])->assertSessionHas('error');
        $this->post("/admin/loans/{$loan->id}/verify", ['verification_notes' => 'x', 'guarantors_verified' => 1, 'collateral_verified' => 1])->assertSessionHas('error');
        $this->assertSame('pending', $loan->fresh()->status);
        foreach (['/admin/loans/pending', '/admin/loans/applications', "/admin/loans/{$loan->id}"] as $page) {
            $this->get($page)->assertOk()->assertSee('Compléter')->assertSee("/admin/loans/{$loan->id}/complete")->assertDontSee('lr_');
        }

        $this->followingRedirects()->get("/admin/loans/{$loan->id}/complete")->assertOk()->assertSee('name="user_id" value="' . $member->id . '"', false)->assertSee('value="200000"', false)->assertSee('value="60"', false)
            ->assertSee('name="adjusted_daily_amount" value="4000"', false)->assertSee('name="keep_exact"', false);
        $form = ['user_id' => $member->id, 'amount_applied' => 200000, 'purpose' => 'Commerce', 'amortization_method' => 'pato_ndogo', 'repayment_frequency' => 'daily', 'duration_value' => 60];
        $this->post('/admin/loans', $form)->assertSessionHasErrors('guarantors');
        $this->assertTrue($loan->fresh()->incomplete);
        $this->post('/admin/loans', $form + ['guarantors' => [['name' => 'Paul Garant', 'phone' => '0970000055', 'id_number' => 'G1']]])->assertSessionHasNoErrors()->assertSessionHas('success');

        $done = $loan->fresh();
        $this->assertSame(2, LoanApplication::count());
        $this->assertSame([false, 'Commerce', $loan->application_number, 1], [$done->incomplete, $done->purpose, $done->application_number, $done->guarantors()->count()]);
        $this->assertStringContainsString('est bien reçue', WhatsAppMessage::where('user_id', $member->id)->latest('id')->first()->body);
        $this->assertStringContainsString('désigné comme *garant*', $this->guarantorMessages()[0]);
        $this->assertStringContainsString('déjà en cours d\'étude', $this->write('6'));

        $this->actingAs($this->users['admin'])->post("/admin/loans/{$loan->id}/assign-treasurer", ['treasurer_id' => $this->users['treasurer']->id])->assertSessionHas('success');
        $this->actingAs($this->users['admin'])->get("/admin/loans/{$loan->id}")->assertOk()->assertSee('4 000 CDF par jour')->assertSee('verify-modal');
        $this->actingAs($this->users['admin'])->get("/admin/loans/{$loan->id}/complete")->assertRedirect("/admin/loans/{$loan->id}")->assertSessionHas('error');
    }

    public function test_the_office_keeps_the_exact_amount_or_rounds_it_by_hand(): void
    {
        $member = $this->users['member'];
        foreach ([[3666.67, 0.0, 'none'], [3700, 1000.0, 'surplus']] as [$daily, $surplus, $type]) {
            foreach (['6', '100000', '30', '1'] as $text) {
                $this->write($text);
            }
            $loan = LoanApplication::incompleteFor($member->id);
            $this->actingAs($this->users['admin'])->followingRedirects()->get("/admin/loans/{$loan->id}/complete")->assertSee('name="adjusted_daily_amount" value="3666.67"', false);
            $this->post('/admin/loans', ['user_id' => $member->id, 'amount_applied' => 100000, 'purpose' => 'Commerce', 'amortization_method' => 'pato_ndogo', 'repayment_frequency' => 'daily', 'duration_value' => 30,
                'adjusted_daily_amount' => $daily, 'keep_exact' => 1, 'guarantors' => [['name' => 'Paul', 'phone' => '0970000055', 'id_number' => 'G1']]])->assertSessionHasNoErrors();
            $loan->refresh();
            $this->assertEquals([$daily, $surplus, $type, false], [(float) $loan->adjusted_daily_amount, (float) $loan->total_surplus_amount, $loan->surplus_type, $loan->incomplete]);

            // The amount chosen at the office is the one approved and scheduled
            $loan->forceFill(['status' => 'verified'])->save();
            $this->post("/admin/loans/{$loan->id}/approve", ['amount_approved' => 100000, 'interest_rate' => 10, 'duration_value' => 30, 'repayment_frequency' => 'daily', 'amortization_method' => 'pato_ndogo',
                'adjusted_daily_amount' => $daily, 'apply_late_penalty' => 1, 'late_penalty_amount' => 2000])->assertSessionMissing('error')->assertSessionHasNoErrors();
            $this->assertSame('approved', $loan->fresh()->status);
            $this->assertEquals($daily, (float) $loan->repayments()->orderBy('installment_number')->first()->effective_amount_due);
            $loan->fresh()->update(['status' => 'disbursed']); // so that the member may ask again
        }
    }

    public function test_an_emoji_number_is_understood_as_an_answer(): void
    {
        $this->assertStringContainsString('Votre épargne', $this->write('1️⃣'));
        $this->assertStringContainsString('6️⃣ Demander un crédit', $this->write('0️⃣'));
        $this->assertStringContainsString('Devenir membre', $this->write('1️⃣', '+243970000098'));
        $this->assertStringContainsString('nom de votre FC', $this->write('2️⃣', '+243970000098'));
    }

    public function test_a_loan_request_can_be_changed_or_left(): void
    {
        foreach (['6', '100000', '30'] as $text) {
            $this->write($text);
        }
        $this->assertStringContainsString('Quel montant', $this->write('non'));
        $this->assertStringContainsString('Mon épargne', $this->write('0'));
        $this->write('6');
        $this->assertStringContainsString('Votre épargne', $this->write('solde'));
        $this->assertStringContainsString('Votre épargne', $this->write('1'));
        $this->assertSame(1, LoanApplication::count());
    }

    // ---------- forgotten PIN

    private function askCode(string $phone = '0970 000 001'): ?string
    {
        $this->post('/forgot', ['phone' => $phone])->assertRedirect('/forgot')->assertSessionHasNoErrors();
        preg_match('/\*(\d{6})\*/', end($this->sent)['text'] ?? '', $found);

        return $found[1] ?? null;
    }

    public function test_a_member_chooses_a_new_pin(): void
    {
        $member = $this->users['member'];
        $this->get('/login')->assertSee(route('forgot.show'));
        $this->get('/forgot')->assertOk()->assertSee('Code PIN oublié');
        $code = $this->askCode();
        $this->assertSame(self::PHONE, reset($this->sent)['to']);
        $this->assertSame(0, WhatsAppMessage::count(), 'a code is never stored');

        $this->get('/forgot')->assertSee('Regardez votre WhatsApp')->assertDontSee('fp_');
        $this->post('/forgot/code', ['code' => $code])->assertRedirect('/forgot');
        $this->get('/forgot')->assertSee('Nouveau code PIN')->assertSee('Amina Kabuya')->assertDontSee('fp_');

        $this->post('/forgot/secret', ['account' => $member->id, 'secret' => '12', 'secret_confirmation' => '12'])->assertSessionHasErrors('secret');
        $this->post('/forgot/secret', ['account' => $member->id, 'secret' => '4826', 'secret_confirmation' => '4826'])->assertRedirect('/login');
        $this->assertStringContainsString("vient d'être changé", end($this->sent)['text']);

        foreach (['1111', 'secret'] as $old) {
            $this->post('/login', ['email' => '0970000001', 'password' => $old])->assertSessionHasErrors('email');
        }
        $this->post('/login', ['email' => '0970000001', 'password' => '4826'])->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($member->fresh());
    }

    public function test_a_code_works_once_and_five_wrong_ones_close_it(): void
    {
        $code = $this->askCode();
        $wrong = $code === '000000' ? '000001' : '000000';
        for ($i = 0; $i < 5; $i++) {
            $this->post('/forgot/code', ['code' => $wrong])->assertSessionHasErrors('code');
        }
        $this->post('/forgot/code', ['code' => $code])->assertSessionHasErrors('code');

        $this->travel(2)->minutes();
        $code = $this->askCode();
        $this->travel(11)->minutes();
        $this->post('/forgot/code', ['code' => $code])->assertSessionHasErrors('code');
    }

    public function test_an_unknown_or_staff_number_looks_the_same_and_opens_nothing(): void
    {
        $this->users['admin']->forceFill(['phone_number' => '+243970000005'])->save();
        foreach (['0970000099', '0970000005'] as $phone) {
            $this->assertNull($this->askCode($phone));
            $this->get('/forgot')->assertSee('Regardez votre WhatsApp');
            $this->post('/forgot/code', ['code' => '000000'])->assertSessionHasErrors('code');
        }
        $this->assertSame([], $this->sent);
    }

    public function test_codes_are_limited_and_need_whatsapp(): void
    {
        $this->askCode();
        $this->post('/forgot', ['phone' => self::PHONE])->assertSessionHasErrors('phone');
        foreach ([1, 2] as $again) {
            $this->travel(2)->minutes();
            $this->askCode();
        }
        $this->travel(2)->minutes();
        $this->post('/forgot', ['phone' => self::PHONE])->assertSessionHasErrors('phone');
        $this->assertCount(3, $this->sent);

        $this->gateway['state'] = 'connecting';
        $this->post('/forgot', ['phone' => '0970000050'])->assertSessionHasErrors(['phone' => __('fp_offline')]);
        config(['whatsapp.url' => null]);
        $this->get('/forgot')->assertNotFound();
        $this->get('/login')->assertDontSee('/forgot')->assertSee(__('lg_forgot'));
    }

    public function test_only_the_accounts_of_the_checked_phone_can_change(): void
    {
        $other = $this->member('Jean Autre', '+243970000002');
        $child = $this->member('Benoit Kabuya', self::PHONE);
        $new = ['secret' => 'new-secret-1', 'secret_confirmation' => 'new-secret-1'];

        $this->post('/forgot/secret', ['account' => $child->id] + $new)->assertRedirect('/forgot')->assertSessionHas('error');
        $this->post('/forgot/code', ['code' => $this->askCode()]);
        $this->get('/forgot')->assertSee('Quel compte')->assertSee('Benoit Kabuya')->assertDontSee('Jean Autre');
        $this->post('/forgot/secret', ['account' => $other->id] + $new)->assertSessionHas('error');
        $this->assertTrue(Hash::check('secret', $other->fresh()->password));

        $this->get("/forgot?account={$child->id}")->assertSee('Nouveau mot de passe');
        $this->post('/forgot/secret', ['account' => $child->id] + $new)->assertRedirect('/login');
        $this->assertTrue(Hash::check('new-secret-1', $child->fresh()->password));
        $this->assertTrue(Hash::check('1111', $this->users['member']->fresh()->pin_code));
    }

    // ---------- super admin

    public function test_an_unknown_number_always_gets_a_clear_answer_and_the_menu(): void
    {
        $unknown = '+243970000098';
        foreach (['Bonjour', 'bonjour', 'je veux un crédit', 'solde', '9', ''] as $text) {
            $answer = $this->write($text, $unknown);
            foreach (['n\'appartient à aucune FC', 'Menu principal', '1️⃣ Devenir membre', '2️⃣ Créer une FC'] as $part) {
                $this->assertStringContainsString($part, $answer, "message: {$text}");
            }
        }

        // Two robots would talk forever: silence after ten menus, then again later
        for ($i = 0; $i < 5; $i++) {
            $last = $this->write('je suis un robot', $unknown);
        }
        $this->assertSame('', $last);
        $this->travel(11)->minutes();
        $this->assertStringContainsString('Menu principal', $this->write('bonjour', $unknown));
    }

    public function test_the_super_admin_turns_the_bot_off_and_on(): void
    {
        $member = $this->users['member'];
        $boss = User::forceCreate(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => bcrypt('x'), 'status' => 'active'])->assignRole('super_admin');
        $page = '/super-admin/whatsapp';

        $this->actingAs($this->users['admin'])->post("{$page}/bot", ['enabled' => 0])->assertForbidden();
        $this->assertStringContainsString('Amina', $this->write('menu'));

        $this->actingAs($boss)->get($page)->assertSee('Désactiver le chatbot');
        $this->post("{$page}/bot", [])->assertSessionHasErrors('enabled');
        $this->post("{$page}/bot", ['enabled' => 0])->assertRedirect($page)->assertSessionHas('success');
        $this->get($page)->assertSee('Activer le chatbot')->assertDontSee('wp_bot');

        foreach (['menu', '1', 'devenir membre', 'n\'importe quoi'] as $text) {
            $this->assertSame('', $this->write($text));
        }
        $this->assertSame('', $this->write('stop', '+243970000099'));

        // Notifications still go out, without offering the menu, and can still be stopped
        $this->saving($member, 5000);
        $body = WhatsAppMessage::sole()->body;
        $this->assertStringContainsString('STOP', $body);
        $this->assertStringNotContainsString('MENU', $body);
        $this->assertNotSame('', $this->write('STOP'));
        $this->assertFalse((bool) $member->fresh()->whatsapp_notifications);
        $this->assertNotSame('', $this->write('reprendre'));
        $this->assertTrue((bool) $member->fresh()->whatsapp_notifications);

        $this->actingAs($boss)->post("{$page}/bot", ['enabled' => 1])->assertSessionHas('success');
        $this->assertStringContainsString('Amina', $this->write('menu'));
    }

    public function test_only_the_super_admin_manages_the_number(): void
    {
        foreach (['admin', 'treasurer', 'collector', 'member'] as $role) {
            $this->actingAs($this->users[$role])->get('/super-admin/whatsapp')->assertForbidden();
            $this->actingAs($this->users[$role])->get('/super-admin/whatsapp/status')->assertForbidden();
        }

        $this->saving($this->users['member'], 5000);
        $boss = User::forceCreate(['name' => 'Boss', 'email' => 'boss@example.test', 'password' => bcrypt('x'), 'status' => 'active'])->assignRole('super_admin');
        $this->actingAs($boss);
        $this->get('/super-admin/whatsapp')->assertOk()->assertSee('Connecté')->assertSee('Amina Kabuya')->assertDontSee('5 000')->assertDontSee('wp_');
        $this->post('/super-admin/whatsapp/test', ['phone' => '0970000001'])->assertSessionHas('success');
        $this->assertCount(1, $this->sent);

        foreach (['unlinked', 'connecting', 'banned'] as $state) {
            $this->gateway['state'] = $state;
            $this->get('/super-admin/whatsapp')->assertOk()->assertDontSee('wp_state');
        }
        $this->gateway = ['state' => 'qr', 'send' => 200, 'more' => ['qr' => '2@abc,def,ghi']];
        $this->get('/super-admin/whatsapp')->assertSee('data:image/svg+xml;base64,', false)->assertSee('Appareils connectés');
        $this->assertStringStartsWith('data:image/svg+xml;base64,', $this->get('/super-admin/whatsapp/status')->json('qr'));
        $this->post('/super-admin/whatsapp/link')->assertRedirect('/super-admin/whatsapp');
    }

    public function test_the_menu_follows_the_services_of_the_fc(): void
    {
        $sacco = $this->users['member']->sacco;
        $this->assertStringNotContainsString('9️⃣', $this->write('menu'));

        $sacco->update(['settings' => ['services' => ['avec', 'tontine']]]);
        $menu = $this->write('menu');
        $this->assertStringContainsString('9️⃣ Mon AVEC et mes tontines', $menu);
        foreach (['1️⃣', '2️⃣', '3️⃣', '6️⃣'] as $closed) {
            $this->assertStringNotContainsString($closed, $menu);
        }
        $this->assertStringContainsString('9️⃣', $this->write('1')); // closed: the menu again
        $this->assertStringContainsString('aucune AVEC', $this->write('9'));

        $this->actingAs($this->users['admin']);
        $people = [$this->users['member']->id, $this->users['admin']->id];
        \App\Support\TenantContext::set($sacco);
        $book = new \App\Services\AvecBook($this->users['admin']->id);
        $cycle = $book->open(['sacco_id' => $sacco->id, 'name' => 'Tujenge', 'currency' => 'CDF', 'starts_on' => today(), 'ends_on' => today()->addYear(), 'meeting_days' => 7, 'share_price' => 1000, 'max_shares' => 5, 'social_contribution' => 0,
            'loan_multiple' => 3, 'max_loan_months' => 3, 'first_loan_meeting' => 1, 'monthly_fee' => 5, 'late_fee' => 5], $people);
        $meeting = $book->startMeeting($cycle, today());
        $place = $cycle->members()->where('user_id', $people[0])->first();
        $book->saveSheet($meeting, [$place->id => ['presence' => 'present', 'social' => 0, 'shares' => 4]]);
        $book->lend($meeting, $place, 2000, 1, null);
        $tontines = new \App\Services\TontineBook($this->users['admin']->id);
        $tontine = $tontines->create(['sacco_id' => $sacco->id, 'name' => 'Likelemba', 'currency' => 'CDF', 'amount' => 500, 'late_fine' => 0, 'frequency' => 'weekly', 'starts_on' => today()], [...$people, $people[0]]);
        $tontines->prepare($tontine, $tontine->members()->get()->mapWithKeys(fn ($member) => [$member->id => ['position' => $member->position]])->all(), 'agreement', 'start');

        $answer = $this->write('mon avec');
        foreach (['Tujenge', '4 (4 000 CDF)', '2 100 CDF', 'Likelemba (main 1)', 'Likelemba (main 2)', '500 CDF'] as $text) {
            $this->assertStringContainsString($text, $answer);
        }
        $this->assertDoesNotMatchRegularExpression('/wa_|:[a-z]+\b/', $answer);
    }
}
