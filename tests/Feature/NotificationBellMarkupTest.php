<?php

namespace Tests\Feature;

use Tests\TestCase;

/**
 * Static guards for the bell markup and script. Browser behaviour is checked by hand.
 */
class NotificationBellMarkupTest extends TestCase
{
    private function partial(): string
    {
        return file_get_contents(resource_path('views/layouts/partials/notification-bell.blade.php'));
    }

    private function script(): string
    {
        return file_get_contents(resource_path('js/notification-bell.js'));
    }

    public function test_panel_is_a_labelled_region_not_a_menu(): void
    {
        $this->assertStringNotContainsString('role="menu"', $this->partial());
        $this->assertStringContainsString('id="notification-panel"', $this->partial());
        $this->assertStringContainsString('aria-controls="notification-panel"', $this->partial());
        $this->assertStringContainsString('role="region"', $this->partial());
    }

    public function test_panel_is_pinned_to_the_header_on_small_screens(): void
    {
        $this->assertStringContainsString('sm:relative', $this->partial());
        $this->assertStringContainsString('inset-x-3', $this->partial());
        $this->assertStringContainsString('sm:w-[22rem]', $this->partial());
    }

    public function test_failed_loads_show_a_message(): void
    {
        $this->assertStringContainsString('data-bell-error', $this->partial());
        $this->assertStringContainsString('.fail(', $this->script());
    }

    public function test_badge_refreshes_while_the_tab_is_visible(): void
    {
        $this->assertStringContainsString('setInterval', $this->script());
        $this->assertStringContainsString('visibilitychange', $this->script());
    }

    public function test_script_makes_one_request_and_never_injects_server_text_as_html(): void
    {
        $this->assertSame(1, substr_count($this->script(), '$.ajax('));
        $this->assertStringNotContainsString('.html(', $this->script());
        $this->assertStringNotContainsString('innerHTML', $this->script());
    }

    public function test_script_never_uses_browser_storage(): void
    {
        foreach (['localStorage', 'sessionStorage', 'indexedDB', 'document.cookie'] as $needle) {
            $this->assertStringNotContainsString($needle, $this->script(), $needle);
        }
    }
}
