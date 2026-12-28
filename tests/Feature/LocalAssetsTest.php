<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/** Styles, scripts and fonts come from the site itself: other sites can refuse some connections. */
class LocalAssetsTest extends TestCase
{
    public function test_no_page_loads_a_file_from_another_site(): void
    {
        $outside = '#(?:<script[^>]*\ssrc|<link[^>]*\shref|\.src|@import)\s*[=(]?\s*(?:url\()?["\']?(?:https?:)?//|(?:jsdelivr|unpkg|cloudflare|jquery|googleapis|gstatic|bootstrapcdn)\.(?:net|com|org)#i';
        foreach (File::allFiles(resource_path('views')) as $view) {
            $this->assertDoesNotMatchRegularExpression($outside, $view->getContents(), $view->getRelativePathname());
        }
    }

    public function test_every_library_used_by_a_page_exists_with_its_fonts(): void
    {
        $used = collect(File::allFiles(resource_path('views')))
            ->flatMap(fn ($view) => preg_match_all("#asset\('(vendor/[^'?]+)'\)#", $view->getContents(), $found) ? $found[1] : [])->unique();
        $this->assertGreaterThan(12, $used->count());

        foreach ($used as $file) {
            $this->assertFileExists(public_path($file));
            if (str_ends_with($file, '.css')) {
                preg_match_all('#url\(["\']?(?!data:)([^)"\'?\#]+)#', File::get(public_path($file)), $links);
                foreach ($links[1] as $link) {
                    $this->assertFileExists(dirname(public_path($file)) . '/' . $link);
                }
            }
        }
    }
}
