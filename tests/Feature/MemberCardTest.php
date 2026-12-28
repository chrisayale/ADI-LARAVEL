<?php

namespace Tests\Feature;

use App\Models\PaymentTransaction;
use App\Support\CardText;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The membership card is made in the name of the FC of the member. */
class MemberCardTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();

        // The card of the member is paid (see CardManagementTest)
        $member = $this->users['member'];
        $payment = PaymentTransaction::forceCreate(['transaction_number' => 'TXN-1', 'receipt_number' => 'RCT-1', 'user_id' => $member->id, 'sacco_id' => $member->sacco_id, 'amount' => 5000,
            'payment_type' => 'card_fee', 'payment_method' => 'cash', 'payment_date' => today(), 'recorded_by' => $this->users['admin']->id, 'status' => 'completed']);
        $member->cards()->create(['sacco_id' => $member->sacco_id, 'payment_transaction_id' => $payment->id, 'reason' => 'new', 'price' => 5000, 'valid_from' => today(), 'expires_at' => today()->addYear()]);
    }

    public function test_the_card_shows_the_sacco_of_the_member(): void
    {
        $member = $this->users['member'];
        $member->sacco->update(['name' => "Épargne & Crédit d'Abc"]);

        $this->actingAs($this->users['admin'])->get(route('admin.users.pvc-card', $member))->assertOk()
            ->assertSeeInOrder(['class="fc-seal"', 'ÉC', 'class="fc-title"', 'ÉPARGNE', 'CRÉDIT', 'class="fc-holder"', 'class="fc-qr"', $member->membership_number], false)
            ->assertSee('cards/fc-front.svg')->assertSee(today()->addYear()->format('d/m/Y'))->assertDontSee('mc_')->assertDontSee('card-background.png');

        // The first model stays available
        $this->get(route('admin.users.pvc-card', ['user' => $member, 'model' => 'adi']))->assertOk()
            ->assertSeeInOrder(['class="member-name"', 'class="member-sacco"', "Épargne &amp; Crédit d&#039;Abc", 'class="member-code-value"'], false);
    }

    public function test_names_of_any_length_fit_on_the_card(): void
    {
        $short = CardText::fit('Kaz Finance', 47, 19.5, 9.4);
        $this->assertSame(['KAZ', 'FINANCE'], $short['lines']);
        $this->assertGreaterThan(9, $short['size']);

        $name = "Mutuelle d'épargne et de crédit des mamans commerçantes de Virunga";
        $long = CardText::fit($name, 47, 19.5, 9.4);
        $this->assertSame(mb_strtoupper($name), implode(' ', $long['lines']), 'No word may be lost.');
        $this->assertLessThanOrEqual(19.5, count($long['lines']) * $long['size'] * 1.04 + .05);
        $this->assertGreaterThan(3, $long['size']);
        $this->assertSame(['KF', 'MÉ', 'U'], array_map(CardText::initials(...), ['Kaz Finance', $name, 'Umoja']));
    }

    /** People read "FC" (finance communautaire): the former word must not come back in the texts. */
    public function test_no_text_says_sacco_anymore(): void
    {
        foreach (['fr', 'en'] as $language) {
            $texts = json_decode(file_get_contents(lang_path("{$language}.json")), true);
            $this->assertSame([], array_filter($texts, fn ($text) => preg_match('/(?<!:)\bsaccos?\b/i', $text)), $language);
        }
    }

    public function test_the_qr_code_carries_the_number_of_the_member(): void
    {
        $expected = (new \chillerlan\QRCode\QRCode(new \chillerlan\QRCode\QROptions(['version' => 5, 'eccLevel' => \chillerlan\QRCode\Common\EccLevel::H])))
            ->addByteSegment('TST-member')->getQRMatrix();
        $dark = [];
        for ($y = 0; $y < $expected->getSize(); $y++) {
            for ($x = 0; $x < $expected->getSize(); $x++) {
                if ($expected->check($x, $y)) {
                    $dark[] = 'M' . ($x + 2) . ',' . ($y + 2) . 'h1v1h-1z';
                }
            }
        }

        $html = $this->actingAs($this->users['admin'])->get(route('admin.users.pvc-card', $this->users['member']))->assertOk()->getContent();
        $this->assertSame(1, preg_match('/data:image\/svg\+xml;base64,([A-Za-z0-9+\/=]+)/', $html, $svg));
        $this->assertStringContainsString('d="' . implode(' ', $dark) . '"', base64_decode($svg[1]));
    }

    public function test_the_download_link_opens_the_card_and_starts_the_pdf(): void
    {
        $member = $this->users['member'];
        $card = route('admin.users.pvc-card', $member);
        $start = "getElementById('downloadPdf').click()";

        $this->actingAs($this->users['admin'])->get(route('admin.users.pvc-card.download', $member))->assertRedirect($card . '?download=1');
        $this->get($card . '?download=1')->assertOk()->assertSee($start, false);
        $this->get($card)->assertOk()->assertDontSee($start, false);
    }

    public function test_the_pdf_has_one_page_per_side_at_the_card_size(): void
    {
        $side = 'data:image/jpeg;base64,' . base64_encode(file_get_contents(__DIR__ . '/../fixtures/pixel.jpg'));
        $url = route('admin.users.download-pvc-card', $this->users['member']);

        $pdf = $this->actingAs($this->users['admin'])->post($url, ['card_image' => $side, 'card_image_back' => $side])->assertOk()->getContent();
        $this->assertStringStartsWith('%PDF', $pdf);
        $this->assertSame(2, preg_match_all('~/Type /Page\b(?!s)~', $pdf));
        $this->assertMatchesRegularExpression('~/MediaBox \[0\.000 0\.000 153\.100 242\.600\]~', $pdf);

        // Nothing but a picture may enter the page
        $this->post($url, ['card_image' => $side . '"><img src="http://example.test/x', 'card_image_back' => $side])->assertSessionHasErrors('card_image');
        $this->post($url, ['card_image' => $side])->assertSessionHasErrors('card_image_back');
    }
}
