<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The membership card names the SACCO of the member. */
class MemberCardTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->createSaccoWithLoan();
    }

    public function test_the_card_shows_the_sacco_of_the_member(): void
    {
        $member = $this->users['member'];
        $member->sacco->update(['name' => "Épargne & Crédit d'Abc"]);

        $this->actingAs($this->users['admin'])->get(route('admin.users.pvc-card', $member))->assertOk()
            ->assertSeeInOrder(['class="member-name"', 'class="member-sacco"', "Épargne &amp; Crédit d&#039;Abc", 'class="member-code-value"'], false);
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
