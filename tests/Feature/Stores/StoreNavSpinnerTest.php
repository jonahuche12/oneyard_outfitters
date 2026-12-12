<?php

namespace Tests\Feature\Stores;

use Tests\TestCase;

class StoreNavSpinnerTest extends TestCase
{
    public function test_every_route_link_on_the_store_page_carries_the_hook(): void
    {
        $view = file_get_contents(resource_path('views/stores/show.blade.php'));

        $this->assertSame(0, preg_match_all('/<a href="\{\{ route\(/', $view));
        $this->assertGreaterThan(10, substr_count($view, '<a data-nav-spinner href="{{ route('));
    }

    public function test_the_module_is_registered_and_skips_links_that_stay_on_the_page(): void
    {
        $app = file_get_contents(resource_path('js/app.js'));
        $js = file_get_contents(resource_path('js/link-spinner.js'));

        $this->assertStringContainsString("import './link-spinner';", $app);

        foreach (['ctrlKey', 'metaKey', 'shiftKey', '_self', '[download]', "charAt(0) === '#'", 'pageshow', 'aria-busy', 'prefers-reduced-motion'] as $needle) {
            $this->assertStringContainsString($needle, $js);
        }
    }
}
