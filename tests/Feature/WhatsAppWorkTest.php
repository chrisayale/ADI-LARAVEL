<?php

namespace Tests\Feature;

use App\Models\LoanApplication;
use App\Models\LoanBooklet;
use App\Models\MemberNotification;
use App\Models\PaymentTransaction;
use App\Models\Sacco;
use App\Models\SavingsTransaction;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\Zone;
use App\Services\WhatsApp\Sentence;
use App\Support\TenantContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Spatie\Permission\Models\Role;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The people of the FC work by writing to ADI. */
class WhatsAppWorkTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    private const TOKEN = 'a-long-secret-shared-by-the-two-programs';

    private const PHONES = ['collector' => '+243970000061', 'treasurer' => '+243970000062', 'admin' => '+243970000063', 'boss' => '+243970000064'];

    protected function setUp(): void
    {
        parent::setUp();
        config(['whatsapp.url' => 'http://whatsapp.test', 'whatsapp.token' => self::TOKEN]);
        Http::preventStrayRequests();
        Http::fake(['*' => Http::response(['state' => 'connected'])]);
        $this->createSaccoWithLoan();
        $this->users['member']->forceFill(['name' => 'KAVIRA HADIDJA', 'phone_number' => '+243970000001', 'membership_number' => 'MEM-2026-00012'])->save();
        Role::findOrCreate('boss', 'web');
        $this->users['boss'] = User::forceCreate(['name' => 'Le Boss', 'email' => 'boss@example.test', 'password' => bcrypt('secret'), 'sacco_id' => $this->users['admin']->sacco_id, 'status' => 'active'])->assignRole('boss');
        foreach (self::PHONES as $role => $phone) {
            $this->users[$role]->forceFill(['phone_number' => $phone, 'whatsapp_work_phone' => $phone])->save();
        }
    }

    private function write(string $text, string $role = 'collector'): string
    {
        auth()->logout();
        TenantContext::clear();
        $answer = $this->withToken(self::TOKEN)->postJson('/internal/whatsapp', ['id' => uniqid('', true), 'from' => self::PHONES[$role] ?? $role, 'text' => $text])->assertOk()->json('reply');
        $this->assertDoesNotMatchRegularExpression('/\b(wk|wa|msg|lr)_[a-z]|(?<![\w\/]):[a-z]{3,}/', $answer, "{$text}: every text is translated and filled");
        $this->assertFalse(auth()->check(), 'nobody stays signed in');
        $this->assertFalse(TenantContext::has());

        return $answer;
    }

    private function says(string $answer, string ...$texts): void
    {
        foreach ($texts as $text) {
            $this->assertStringContainsString($text, $answer);
        }
    }

    private function member(string $name, array $more = []): User
    {
        return User::forceCreate($more + ['name' => $name, 'email' => uniqid() . '@example.test', 'password' => bcrypt('secret'), 'status' => 'active', 'phone_number' => null,
            'sacco_id' => $this->users['member']->sacco_id, 'zone_id' => $this->users['member']->zone_id, 'membership_number' => uniqid('M-')])->assignRole('member');
    }

    // ---------- opening it

    public function test_working_needs_the_password_and_the_number_of_the_profile(): void
    {
        $admin = $this->users['admin'];
        $admin->forceFill(['whatsapp_work_phone' => null])->save();
        $this->says($this->write('Kavira 3700', 'admin'), 'Travailler par WhatsApp', '/profile#whatsapp');
        $this->assertSame(0, PaymentTransaction::count());

        $this->actingAs($admin)->get('/profile')->assertOk()->assertSee('Travailler par WhatsApp')->assertSee('name="secret"', false);
        $this->actingAs($admin)->post('/profile/whatsapp', ['secret' => 'wrong'])->assertSessionHas('error');
        $this->assertNull($admin->fresh()->whatsapp_work_phone);
        $this->actingAs($admin)->post('/profile/whatsapp', ['secret' => 'secret'])->assertSessionHas('success');
        $this->assertSame(self::PHONES['admin'], $admin->fresh()->whatsapp_work_phone);
        $this->says(WhatsAppMessage::where('user_id', $admin->id)->latest('id')->first()->body, 'Si ce n\'est pas vous');
        $this->actingAs($admin)->get('/profile')->assertOk()->assertSee('Ouvert pour le');
        $this->says($this->write('menu', 'admin'), 'Administrateur', 'Kavira 9500');

        // Another number in the profile closes it, and so does a closed account
        $admin->forceFill(['phone_number' => '+243970000069'])->save();
        $this->assertStringNotContainsString('Kavira 9500', $this->write('menu', '+243970000069'));
        $admin->forceFill(['phone_number' => self::PHONES['admin'], 'status' => 'suspended'])->save();
        $this->assertStringNotContainsString('REMBOURSEMENT', $this->write('Kavira 3700', 'admin'));

        // A member never has it
        $this->actingAs($this->users['member'])->get('/profile')->assertOk()->assertDontSee('Travailler par WhatsApp');
        $this->actingAs($this->users['member'])->post('/profile/whatsapp', ['secret' => 'secret'])->assertForbidden();

        $this->says($this->write('Désactiver'), 'fermé');
        $this->assertNull($this->users['collector']->fresh()->whatsapp_work_phone);
        $this->actingAs($this->users['treasurer'])->delete('/profile/whatsapp');
        $this->assertNull($this->users['treasurer']->fresh()->whatsapp_work_phone);
    }

    public function test_the_password_cannot_be_guessed(): void
    {
        foreach (range(1, 5) as $try) {
            $this->actingAs($this->users['admin'])->post('/profile/whatsapp', ['secret' => 'wrong']);
        }
        $this->actingAs($this->users['admin'])->post('/profile/whatsapp', ['secret' => 'secret'])->assertSessionHas('error', __('wk_page_wait'));
    }

    // ---------- reading sentences

    public function test_sentences_are_read_as_people_write_them(): void
    {
        foreach (['9500' => 9500, 'Kavira 9 500 fc' => 9500, '9.500 CDF' => 9500, '9,500fc' => 9500, '9500fc' => 9500, 'kavira a payé 10k' => 10000, '20 mille' => 20000, '1,5 million' => 1500000,
            '1 250 000' => 1250000, "9 500 j'ai reçu" => 9500, 'Kavira 0970 000 001 : 9500' => 9500, 'LN-2026-00002 9500' => 9500] as $text => $amount) {
            $this->assertEquals($amount, (new Sentence($text))->amount, $text);
        }
        $said = new Sentence('Bonjour, mama Kavira Hadidja vient de rembourser 9 500 francs aujourd\'hui svp');
        $this->assertSame([['kavira', 'hadidja'], true, false], [$said->names, $said->says('repay'), $said->otherDay]);
        foreach (['hier Kavira 9500', 'Kavira 9500 le 31 décembre', 'Kavira 9500 du 2/3/2020', 'Kavira lundi 9500'] as $text) {
            $this->assertTrue((new Sentence($text))->otherDay, $text);
            $this->assertEquals(9500, (new Sentence($text))->amount, $text);
        }
        $this->assertFalse((new Sentence('Kavira 9500 le ' . now()->format('d/m/Y')))->otherDay);
        $this->assertTrue((new Sentence('Kavira 50$'))->foreign);
        $this->assertTrue((new Sentence('Kavira 9500 Zawadi 7500'))->severalAmounts);
        $this->assertTrue((new Sentence('rembourssement Kavira'))->says('repay'));
        $this->assertSame(['LN-2026-00002', '-00002'], [(new Sentence('ln 2026 2'))->loan, (new Sentence('LN 2'))->loan]);
        $this->assertSame(['mem-2026-00012', '+243970000001'], [(new Sentence('MEM-2026-00012'))->code, User::normalizePhone((new Sentence('0970 000 001'))->phone)]);
    }

    // ---------- money

    public function test_a_repayment_is_saved_once_after_a_yes(): void
    {
        $question = $this->write('Kavira a payé 3 700 fc');
        $this->says($question, 'REMBOURSEMENT', 'KAVIRA HADIDJA', '3 700 CDF', $this->loan->application_number, 'Reste après ce versement : 7 400 CDF');
        $this->assertSame(0, PaymentTransaction::count());

        $this->says($this->write('oui'), 'Reçu', 'Reste à payer : 7 400 CDF');
        $payment = PaymentTransaction::sole();
        $this->assertEquals([3700, $this->users['collector']->id, $this->users['member']->id], [$payment->amount, $payment->recorded_by, $payment->user_id]);
        $this->assertStringContainsString('WhatsApp', $payment->notes);
        $this->assertPaid([3700, 0, 0]);
        $this->assertTrue(WhatsAppMessage::where('user_id', $this->users['member']->id)->where('body', 'like', '%3 700 CDF%')->exists(), 'the member is told like for any payment');

        $this->write('oui');
        $this->assertSame(1, PaymentTransaction::count());

        // The same money twice is pointed out; only the amount is enough for the same person
        $this->says($this->write('3700'), 'KAVIRA', 'Attention', '3 700 CDF déjà enregistré');
        $this->says($this->write('non'), 'Annulé');
        $this->assertSame(1, PaymentTransaction::count());
    }

    public function test_each_role_records_a_repayment_with_its_own_rules(): void
    {
        foreach (['collector', 'treasurer', 'admin'] as $i => $role) {
            $this->says($this->write('versement Kavira 3700', $role), 'REMBOURSEMENT');
            $this->says($this->write('1', $role), '✅');
            $this->assertSame($i + 1, PaymentTransaction::count());
            $this->assertSame($this->users[$role]->id, PaymentTransaction::latest('id')->first()->recorded_by);
        }
        $this->assertPaid([3700, 3700, 3700]);
        $this->assertSame('completed', $this->loan->fresh()->status);
        $this->says($this->write('Kavira 3700'), 'aucun crédit');

        $this->says($this->write('Kavira 3700', 'boss'), 'Votre rôle');
        $this->loan->forceFill(['status' => 'disbursed', 'treasurer_id' => null])->save();
        $this->loan->repayments()->update(['status' => 'pending', 'amount_paid' => 0, 'total_paid' => 0]);
        $this->says($this->write('Kavira 3700', 'treasurer'), 'confié');
        $this->assertSame(3, PaymentTransaction::count());
    }

    public function test_what_is_not_clear_is_never_saved(): void
    {
        foreach (['hier Kavira a payé 3700' => 'aujourd\'hui', 'Kavira 5$' => 'francs congolais', 'Kavira 3700 et 5000' => 'plusieurs montants', 'annule Kavira 3700' => 'annuler',
            'Inconnu 3700' => 'Je ne trouve aucun membre', 'Kavira 99000' => 'maximum', 'crédit Kavira 100000' => 'nouvelle demande'] as $text => $expected) {
            $this->says($this->write($text), $expected);
            $this->assertStringNotContainsString('✅', $this->write('oui'), $text);
        }
        $this->assertStringNotContainsString('REMBOURSEMENT DE', $this->write("Kavira n'a pas payé 3700"));

        // Too late to say yes
        $this->write('Kavira 3700');
        $this->travel(11)->minutes();
        $this->says($this->write('oui'), 'plus de 10 minutes');

        // The member changed zone between the question and the yes
        $this->write('Kavira 3700');
        $this->users['member']->forceFill(['zone_id' => Zone::forceCreate(['sacco_id' => $this->users['member']->sacco_id, 'name' => 'Zone B', 'code' => 'ZB'])->id])->save();
        $this->says($this->write('oui'), 'Rien n\'est enregistré');
        $this->says($this->write('Kavira 3700'), 'dans vos zones');
        $this->assertSame([0, 0], [PaymentTransaction::count(), SavingsTransaction::count()]);
    }

    public function test_the_same_name_or_a_wrong_letter_is_asked_first(): void
    {
        $other = $this->member('KAVIRA MASIKA');
        $this->says($this->write('Kavira 3700'), 'Lequel', 'KAVIRA HADIDJA', 'KAVIRA MASIKA');
        $this->says($this->write('7'), 'chiffre');
        $this->says($this->write('1'), 'REMBOURSEMENT', 'KAVIRA HADIDJA', '3 700 CDF');
        $this->write('non');

        $this->says($this->write('Hadija 3700'), 'Est-ce', 'KAVIRA HADIDJA');
        $this->says($this->write('1'), 'REMBOURSEMENT');
        $this->write('non');
        $this->says($this->write('Kavira Mbuyi 3700'), 'Est-ce', 'HADIDJA', 'MASIKA');
        $this->write('0');

        // By code, phone or loan
        foreach (['MEM-2026-00012 3700', '0970000001 3700', "{$this->loan->application_number} 3700"] as $text) {
            $this->says($this->write($text), 'REMBOURSEMENT', 'KAVIRA HADIDJA', '3 700 CDF');
        }
        // Another person while a question waits: the first one is dropped
        $this->says($this->write('épargne Masika 2000'), 'DÉPÔT', 'KAVIRA MASIKA');
        $this->write('oui');
        $this->assertSame([0, $other->id], [PaymentTransaction::count(), SavingsTransaction::sole()->user_id]);
    }

    public function test_savings_and_the_mistake_between_savings_and_repayment(): void
    {
        $this->says($this->write('Kavira épargne 5000'), 'DÉPÔT', 'il reste 11 100 CDF');
        $this->says($this->write('remboursement'), 'REMBOURSEMENT', '5 000 CDF');
        $this->says($this->write('épargne'), 'DÉPÔT', '5 000 CDF');
        $this->says($this->write('oui'), '✅', 'Épargne : 5 000 CDF');
        $this->assertSame([1, 0], [SavingsTransaction::count(), PaymentTransaction::count()]);

        $this->says($this->write('retrait Kavira 9000', 'treasurer'), 'pas possible');
        $this->says($this->write('retrait Kavira', 'treasurer'), 'Quel montant');
        $this->says($this->write('2000', 'treasurer'), 'RETRAIT', '3 000 CDF');
        $this->says($this->write('oui', 'treasurer'), '✅', 'Épargne : 3 000 CDF');
        $this->says($this->write('caisse'), 'MA CAISSE', 'Épargne déposée : 5 000 CDF');
        $this->says($this->write("combien j'ai encaissé aujourd'hui ?", 'admin'), 'CAISSE DE LA FC', 'Retraits : 2 000 CDF');

        $this->users['admin']->sacco->forceFill(['settings' => ['services' => ['avec']]])->save();
        $this->says($this->write('Kavira épargne 5000'), "n'utilise pas ce service");
        $this->says($this->write('Kavira 3700'), "n'utilise pas ce service");
    }

    // ---------- requests

    public function test_a_request_goes_from_the_office_to_the_cash(): void
    {
        $loan = LoanApplication::forceCreate(LoanApplication::patoNdogoTerms(100000, 'daily', 30) + ['user_id' => $this->member('ZAWADI MUKESHIMANA')->id, 'sacco_id' => $this->users['admin']->sacco_id,
            'amount_applied' => 100000, 'status' => 'pending', 'amortization_method' => 'pato_ndogo', 'repayment_frequency' => 'daily', 'duration_value' => 30, 'apply_late_penalty' => true, 'late_penalty_amount' => 2000]);
        $this->says($this->write('dossiers', 'admin'), 'confier', 'ZAWADI', '100 000 CDF');

        $this->says($this->write('approuver Zawadi', 'admin'), 'aucun dossier');
        $this->says($this->write('confier Zawadi', 'admin'), 'CONFIER', 'Test treasurer');
        $this->says($this->write('oui', 'admin'), '✅');
        $this->assertSame(['under_verification', $this->users['treasurer']->id], [$loan->fresh()->status, $loan->fresh()->treasurer_id]);

        $this->says($this->write('demandes', 'treasurer'), 'ZAWADI', 'vérifier');
        $this->says($this->write('vérifier Zawadi', 'treasurer'), 'votre note');
        $this->says($this->write('Garant connu, commerce visité', 'treasurer'), 'contrôlé vous-même', 'commerce visité');
        $this->says($this->write('oui', 'treasurer'), '✅');
        $this->assertSame('verified', $loan->fresh()->status);

        // The conditions read are the conditions approved
        $this->says($this->write('approuver Zawadi', 'admin'), 'APPROUVER', '30 x 3 700 CDF', '111 000 CDF');
        $loan->fresh()->forceFill(['amount_applied' => 90000])->save();
        $this->says($this->write('oui', 'admin'), 'a changé');
        $this->assertSame('verified', $loan->fresh()->status);
        $loan->fresh()->forceFill(['amount_applied' => 100000])->save();
        $this->write('approuver Zawadi', 'admin');
        $this->says($this->write('oui', 'admin'), '✅', 'décaisser');
        $this->assertEquals(['approved', 111000, 30], [$loan->fresh()->status, $loan->fresh()->total_repayable, $loan->repayments()->count()]);

        $this->says($this->write('décaisser Zawadi', 'admin'), 'DÉCAISSER', '100 000 CDF');
        $this->says($this->write('oui', 'admin'), '✅');
        $this->assertSame('disbursed', $loan->fresh()->status);
        $this->assertEquals(100000, PaymentTransaction::where('payment_type', 'loan_disbursement')->sole()->amount);

        $this->says($this->write('carnet Zawadi', 'admin'), 'CARNET', '10 000 CDF');
        $this->says($this->write('oui', 'admin'), '✅');
        $this->assertSame($loan->id, LoanBooklet::sole()->loan_application_id);
    }

    public function test_refusing_needs_a_reason_and_the_right_role(): void
    {
        DB::table('loan_applications')->where('id', $this->loan->id)->update(['status' => 'under_verification']);
        foreach (['approuver Kavira' => 'collector', 'refuser Kavira' => 'treasurer', 'décaisser Kavira' => 'boss', 'message à Kavira : bonjour' => 'collector'] as $text => $role) {
            $this->says($this->write($text, $role), 'Votre rôle');
        }
        $this->says($this->write('renvoyer Kavira', 'treasurer'), 'raison');
        $this->says($this->write('Il manque la carte du garant', 'treasurer'), 'RENVOYER');
        $this->says($this->write('oui', 'treasurer'), '✅');
        $this->assertSame('pending', $this->loan->fresh()->status);

        // Without a name, the requests are listed: none is taken by itself
        $this->says($this->write('refuser', 'admin'), 'Quelle demande', 'KAVIRA');
        $this->says($this->write('1', 'admin'), 'raison');
        $this->says($this->write('Dossier incomplet', 'admin'), 'REFUSER', 'Dossier incomplet');
        $this->says($this->write('oui', 'admin'), '✅');
        $this->assertSame(['rejected', 'Dossier incomplet'], [$this->loan->fresh()->status, $this->loan->fresh()->rejection_reason]);
    }

    public function test_the_administrator_validates_savings_sells_cards_and_writes_to_a_member(): void
    {
        $saving = SavingsTransaction::forceCreate(['transaction_number' => 'S1', 'user_id' => $this->users['member']->id, 'sacco_id' => $this->users['member']->sacco_id, 'amount' => 4000,
            'transaction_type' => 'deposit', 'status' => 'pending', 'transaction_date' => today(), 'recorded_by' => $this->users['collector']->id, 'balance_after' => 0]);
        $this->says($this->write('valider épargne', 'admin'), 'Quelle opération', '4 000 CDF', 'Test collector');
        $this->says($this->write('1', 'admin'), 'VALIDER');
        $this->says($this->write('oui', 'admin'), '✅');
        $this->assertSame('approved', $saving->fresh()->status);

        $this->says($this->write('carte Kavira', 'admin'), 'prix');
        $this->users['admin']->sacco->forceFill(['settings' => ['card_price' => 10000, 'card_months' => 12]])->save();
        $this->says($this->write('carte Kavira', 'admin'), 'CARTE', '10 000 CDF');
        $this->says($this->write('oui', 'admin'), '✅');
        $this->assertNotNull($this->users['member']->fresh()->card);
        $this->says($this->write('carte Kavira', 'admin'), 'déjà une carte');

        $this->says($this->write('message à Kavira : Réunion samedi à 9 h', 'admin'), 'MESSAGE', 'Réunion samedi à 9 h');
        $this->write('oui', 'admin');
        $this->assertSame('Réunion samedi à 9 h', MemberNotification::where('user_id', $this->users['member']->id)->latest('id')->first()->message);
    }

    // ---------- reading

    public function test_members_and_lists(): void
    {
        $this->loan->repayments()->where('installment_number', 1)->update(['due_date' => today()->subDays(4)->toDateString()]);
        foreach (['collector', 'treasurer', 'admin', 'boss'] as $role) {
            $this->says($this->write('Kavira', $role), 'MEM-2026-00012', 'Reste à payer : *11 100 CDF*', 'En retard de 4 jour(s)');
            $this->says($this->write('combien Kavira doit encore ?', $role), 'KAVIRA HADIDJA', '11 100 CDF');
            $this->says($this->write('Qui est en retard ?', $role), 'RETARDS', 'KAVIRA HADIDJA', '4 jour(s)');
            $this->says($this->write('1', $role), 'MEM-2026-00012');
            $this->says($this->write('à collecter', $role), 'À COLLECTER', '3 700 CDF');
            $this->write('0', $role);
            $this->assertNotSame('', $this->write('caisse', $role));
        }
        $this->says($this->write('rapport', 'admin'), 'SACCO A');
        $this->says($this->write('situation', 'boss'), 'Crédits en cours : *1*');
        $this->says($this->write('situation', 'treasurer'), 'Crédits en cours : *1*');
        $this->assertStringNotContainsString('Crédits en cours', $this->write('situation'));
        $this->says($this->write('rapport'), 'Votre rôle');
        $this->says($this->write('blabla ???'), 'Je ne trouve aucun membre');
        $this->says($this->write('???'), 'Je n\'ai pas compris');
    }

    public function test_another_fc_is_never_reached(): void
    {
        $far = Sacco::forceCreate(['name' => 'SACCO Z', 'code' => 'TZ0001', 'status' => 'active']);
        $stranger = $this->member('VOISIN AILLEURS', ['sacco_id' => $far->id, 'phone_number' => '+243970000099', 'membership_number' => 'MEM-2026-00099']);
        $loan = $this->createLoan();
        DB::table('loan_applications')->where('id', $loan->id)->update(['sacco_id' => $far->id, 'user_id' => $stranger->id]);
        foreach (['Voisin', 'Voisin 3700', 'MEM-2026-00099', '0970000099 3700', "{$loan->application_number} 3700"] as $text) {
            $this->assertStringNotContainsString('AILLEURS', $this->write($text, 'admin'), $text);
        }

        $this->travel(31)->minutes(); // a conversation is over by then
        // Two accounts on one number: the FC is chosen, and the work stays in it
        User::forceCreate(['name' => 'Agent Double', 'email' => 'double@example.test', 'password' => bcrypt('secret'), 'sacco_id' => $far->id, 'status' => 'active',
            'phone_number' => self::PHONES['admin'], 'whatsapp_work_phone' => self::PHONES['admin']])->assignRole('admin');
        $this->says($this->write('Voisin', 'admin'), 'SACCO A', 'SACCO Z');
        $this->says($this->write('2', 'admin'), 'SACCO Z');
        $this->says($this->write('Voisin', 'admin'), 'VOISIN AILLEURS');
        $this->says($this->write('Kavira', 'admin'), 'Je ne trouve aucun membre');
        $this->says($this->write('changer de FC', 'admin'), 'SACCO A');
        $this->write('1', 'admin');
        $this->says($this->write('Kavira', 'admin'), 'KAVIRA HADIDJA');
    }

    public function test_someone_who_works_and_is_a_member_keeps_both(): void
    {
        $this->member('Moi Membre', ['phone_number' => self::PHONES['admin']]);
        $this->says($this->write('bonjour', 'admin'), 'MON COMPTE', 'Administrateur');
        $this->says($this->write('mon compte', 'admin'), 'Bonjour Moi');
        $this->says($this->write('1', 'admin'), 'Votre épargne');
        $this->says($this->write('travail', 'admin'), 'Administrateur');
        $this->says($this->write('Kavira', 'admin'), 'KAVIRA HADIDJA');
    }

    // ---------- members

    public function test_a_member_may_write_sentences(): void
    {
        $me = '+243970000001';
        foreach (["Combien il me reste à payer ?" => 'Reste à payer', "C'est quand ma prochaine échéance svp ?" => 'Prochaine échéance', "Je voudrais connaître mon épargne" => 'Votre épargne',
            "J'ai un problème avec mon compte" => 'Écrivez maintenant votre message'] as $text => $expected) {
            $this->says($this->write($text, $me), $expected);
            $this->write('0', $me);
        }
        $this->says($this->write('Merci beaucoup', $me), 'Avec plaisir');
        $this->says($this->write('Je veux un crédit de 100 000 fc pour 30 jours', $me), '100 000 CDF', '30 jours', 'Serez-vous capable');
        $this->assertSame(1, LoanApplication::count());
        $this->write('0', $me);

        // A member has no way to the work of the office
        $this->assertDoesNotMatchRegularExpression('/REMBOURSEMENT|✅/', $this->write('Kavira 3700', $me) . $this->write('oui', $me) . $this->write('approuver Kavira', $me));
        $this->assertSame(0, PaymentTransaction::count());
    }
}
