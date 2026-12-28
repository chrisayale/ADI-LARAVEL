<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesLoanWithUsers;
use Tests\TestCase;

/** The site can be installed on a phone or a computer. */
class InstallableAppTest extends TestCase
{
    use CreatesLoanWithUsers, RefreshDatabase;

    public function test_the_manifest_opens_a_real_page_with_real_icons(): void
    {
        $manifest = json_decode(file_get_contents(public_path('manifest.json')), true, flags: JSON_THROW_ON_ERROR);
        $this->assertSame(['standalone', '/'], [$manifest['display'], $manifest['scope']]);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            $this->assertSame($icon['sizes'], "{$width}x{$height}");
        }
        $this->get($manifest['start_url'])->assertRedirect('/login');
    }

    public function test_every_layout_offers_the_installation(): void
    {
        foreach (glob(resource_path('views/layouts/*.blade.php')) as $layout) {
            $this->assertStringContainsString("@include('partials.pwa')", file_get_contents($layout), $layout);
        }
        $this->get('/login')->assertOk()->assertSee('manifest.json')->assertSee('data-install>', false)->assertSee("Installer l'application")->assertDontSee('ap_');

        $this->createSaccoWithLoan();
        $this->actingAs($this->users['admin'])->get('/profile')->assertOk()->assertSee('data-install>', false)->assertDontSee('ap_install');
    }

    public function test_the_site_proposes_the_installation_as_soon_as_it_opens(): void
    {
        foreach (['/', '/login', '/services'] as $page) {
            $this->get($page)->assertOk()->assertSee('install-offer', false)->assertSee('Installer ADI-digital')->assertSee('Plus tard')->assertDontSee('ap_');
        }
        $this->get('/lang/en');
        $this->get('/')->assertSee('Install ADI-digital')->assertDontSee('ap_');
    }

    public function test_no_page_or_uploaded_file_is_kept_on_the_device(): void
    {
        $worker = file_get_contents(public_path('sw.js'));
        $this->assertSame(1, preg_match('#const KEPT = /(.+)/;#', $worker, $found));
        $kept = '#' . $found[1] . '#';
        foreach (['/dashboard', '/admin/users', '/storage/profile-photos/a.jpg', '/notifications/recent', '/js/card-scanner.js', '/admin/reports/loans?format=csv'] as $private) {
            $this->assertDoesNotMatchRegularExpression($kept, $private);
        }
        $this->assertMatchesRegularExpression($kept, '/vendor/bootstrap-5.3.0/bootstrap.min.css');
        $this->assertSame(1, substr_count($worker, 'cache.put('));
    }
}
