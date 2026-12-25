<?php

namespace Tests\Feature;

use App\Models\MemberNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** Messages and screens follow the chosen language, French by default. */
class FrenchMessagesTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
    }

    private function text(string $role, string $url): string
    {
        $html = $this->actingAs($this->users[$role])->get($url)->assertOk()->getContent();
        $this->assertStringNotContainsString('msg_', strip_tags($html));

        return html_entity_decode($html, ENT_QUOTES);
    }

    public function test_the_treasurer_payment_screen_is_in_french(): void
    {
        $page = $this->text('treasurer', '/treasurer/repayments/collect?search=' . $this->users['member']->membership_number);
        foreach (['Encaisser un remboursement', 'Mode de paiement *', 'Montant de la pénalité', 'Enregistrer le paiement', 'Échéances choisies'] as $text) {
            $this->assertStringContainsString($text, $page);
        }
        $this->assertDoesNotMatchRegularExpression('/Payment Method|Penalty Amount|Process Payment|Due Date|Please |Select Method/', $page);

        $empty = $this->text('treasurer', '/treasurer/repayments/collect?search=' . urlencode('<b>zz'));
        $this->assertStringContainsString('Aucun membre trouvé pour « <b>zz »', $empty);
    }

    public function test_the_english_version_stays_in_english(): void
    {
        $page = $this->withSession(['locale' => 'en'])->text('treasurer', '/treasurer/repayments/collect?search=' . $this->users['member']->membership_number);
        $this->assertStringContainsString('Payment Method *', $page);
        $this->assertStringNotContainsString('Mode de paiement *', $page);
    }

    public function test_a_payment_is_confirmed_in_french(): void
    {
        $this->pay('treasurer', '/treasurer/repayments/process', 1000, [1])->assertSessionMissing('error');
        $this->assertStringStartsWith('Paiement enregistré. Reçu n° ', session('success'));
        $this->assertStringContainsString('Historique des paiements', $this->text('treasurer', '/treasurer/repayments'));
    }

    public function test_the_other_screens_and_a_refused_page_are_in_french(): void
    {
        $note = MemberNotification::create(['user_id' => $this->users['admin']->id, 'sacco_id' => $this->users['admin']->sacco_id,
            'title' => 'Essai', 'message' => 'Bonjour', 'type' => 'loan_update', 'data' => []]);

        $this->assertStringContainsString('Tableau de bord des prêts', $this->text('admin', '/admin/loans/dashboard'));
        $this->assertStringContainsString('Tout marquer comme lu', $this->text('admin', '/notifications'));
        $this->assertStringContainsString('Détail de la notification', $this->text('admin', "/notifications/{$note->id}"));
        $this->assertStringContainsString('Nouvelle notification', $this->text('admin', '/notifications/create'));

        // The month follows the language too
        $this->loan->forceFill(['created_at' => '2026-02-10 09:00:00'])->save();
        $this->assertStringContainsString('10 févr. 2026', $this->text('admin', '/admin/loans/dashboard'));

        $this->get('/page-qui-n-existe-pas')->assertNotFound()->assertSee('Page introuvable');
    }

    public function test_every_message_exists_in_both_languages(): void
    {
        $fr = json_decode(file_get_contents(lang_path('fr.json')), true);
        $en = json_decode(file_get_contents(lang_path('en.json')), true);
        $used = [];
        foreach ([app_path(), resource_path('views')] as $folder) {
            foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($folder, \FilesystemIterator::SKIP_DOTS)) as $file) {
                preg_match_all("/__\('(msg_\w+)'/", file_get_contents($file), $found);
                $used = array_merge($used, $found[1]);
            }
        }
        $this->assertNotEmpty($used);
        $this->assertSame([], array_values(array_diff($used, array_keys($fr))));
        $this->assertSame([], array_values(array_diff($used, array_keys($en))));

        // Same :placeholders on both sides
        foreach (array_unique($used) as $key) {
            preg_match_all('/:[a-z]+/', $fr[$key], $a);
            preg_match_all('/:[a-z]+/', $en[$key], $b);
            sort($a[0]);
            sort($b[0]);
            $this->assertSame($b[0], $a[0], $key);
        }
    }
}
