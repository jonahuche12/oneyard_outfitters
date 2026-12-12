<?php

namespace Tests\Feature;

use App\Support\PdfBranding;
use Tests\TestCase;

class PdfLogoTest extends TestCase
{
    public function test_the_logo_is_a_small_embedded_png(): void
    {
        $uri = PdfBranding::logoDataUri();

        $this->assertNotNull($uri);
        $this->assertStringStartsWith('data:image/png;base64,', $uri);
        $this->assertLessThan(120000, strlen($uri));

        $info = getimagesizefromstring(base64_decode(substr($uri, strlen('data:image/png;base64,'))));
        $this->assertLessThanOrEqual(240, $info[0]);
    }

    public function test_a_missing_logo_returns_null_instead_of_failing(): void
    {
        $this->assertNull(PdfBranding::logoDataUri('/nonexistent/logo.png'));
    }

    public function test_every_pdf_view_includes_the_letterhead(): void
    {
        $views = array_merge(
            glob(resource_path('views/stores/sales/pdf/*.blade.php')),
            glob(resource_path('views/stores/pdf/*.blade.php')),
        );

        $this->assertGreaterThanOrEqual(4, count($views));

        foreach ($views as $view) {
            $this->assertStringContainsString("@include('pdf.partials.letterhead')", file_get_contents($view), basename($view));
        }
    }
}
