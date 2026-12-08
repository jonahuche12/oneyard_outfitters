<?php

namespace Tests\Feature\Arbitrage;

use Tests\TestCase;

class ArbitrageKycUploadPreviewTest extends TestCase
{
    public function test_relationship_is_a_select_driven_by_config(): void
    {
        $form = file_get_contents(resource_path('views/arbitrage/kyc/form.blade.php'));
        $this->assertStringContainsString('<select id="next_of_kin_relationship"', $form);
        $this->assertStringNotContainsString('<input id="next_of_kin_relationship"', $form);

        $list = config('arbitrage.kyc.relationships');
        foreach (['Father', 'Mother', 'Brother', 'Sister', 'Son', 'Daughter', 'Spouse', 'Other'] as $r) {
            $this->assertContains($r, $list);
        }
    }

    public function test_uploads_show_a_sample_and_a_local_preview(): void
    {
        $form = file_get_contents(resource_path('views/arbitrage/kyc/form.blade.php'));
        $this->assertStringContainsString("'field' => 'id_document'", $form);
        $this->assertStringContainsString("'field' => 'selfie'", $form);

        $partial = file_get_contents(resource_path('views/arbitrage/kyc/partials/upload.blade.php'));
        foreach (['data-kyc-sample', 'data-kyc-img', 'data-kyc-input', 'data-kyc-clear', '<svg'] as $hook) {
            $this->assertStringContainsString($hook, $partial, $hook);
        }
        $this->assertStringContainsString('required', $partial);

        $js = file_get_contents(resource_path('js/arbitrage/kyc-preview.js'));
        $this->assertStringContainsString('createObjectURL', $js);
        $this->assertStringContainsString('revokeObjectURL', $js);
        foreach (['localStorage', 'sessionStorage', 'fetch(', 'XMLHttpRequest'] as $f) {
            $this->assertStringNotContainsString($f, $js, $f);
        }
        $this->assertStringContainsString('kyc-preview.js', file_get_contents(resource_path('js/app.js')));
    }
}
