<?php

namespace Tests\Feature\Arbitrage;

use Tests\TestCase;

/**
 * Static guards for the stepped KYC form. Browser behaviour is checked by hand.
 */
class ArbitrageKycWizardRenderTest extends TestCase
{
    private function form(): string
    {
        return file_get_contents(resource_path('views/arbitrage/kyc/form.blade.php'));
    }

    private function script(): string
    {
        return file_get_contents(resource_path('js/arbitrage/kyc-wizard.js'));
    }

    public function test_form_has_five_ordered_steps(): void
    {
        preg_match_all('/data-kyc-step="(\d)"/', $this->form(), $m);

        $this->assertSame(['1', '2', '3', '4', '5'], $m[1]);
    }

    public function test_each_field_sits_in_its_step(): void
    {
        $chunks = preg_split('/data-kyc-step="\d"/', $this->form());
        array_shift($chunks);

        $expected = [
            1 => ['legal_name', 'date_of_birth', 'phone', 'address'],
            2 => ['bvn', 'nin'],
            3 => ['id_document', 'selfie'],
            4 => ['source_of_funds', 'next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship'],
            5 => ['consent'],
        ];

        foreach ($expected as $step => $names) {
            foreach ($names as $name) {
                $needle = in_array($name, ['id_document', 'selfie'], true) ? "'field' => '".$name."'" : 'name="'.$name.'"';
                $this->assertStringContainsString($needle, $chunks[$step - 1], $name.' should be in step '.$step);
            }
        }
    }

    public function test_form_does_not_collect_a_payout_account(): void
    {
        $this->assertStringNotContainsString('payout', $this->form());
    }

    public function test_sensitive_inputs_are_never_filled_in_again(): void
    {
        foreach (['bvn', 'nin'] as $id) {
            $this->assertSame(1, preg_match('/<input id="'.$id.'"[^>]*>/', $this->form(), $tag), $id);
            $this->assertStringNotContainsString('value=', $tag[0], $id.' must not echo a value');
        }
    }

    public function test_wizard_script_never_stores_and_sends_only_to_the_draft_route(): void
    {
        foreach (['localStorage', 'sessionStorage', 'indexedDB', 'document.cookie', 'fetch(', 'new XMLHttpRequest', 'sendBeacon', 'WebSocket'] as $needle) {
            $this->assertStringNotContainsString($needle, $this->script(), $needle);
        }
    }

    public function test_wizard_makes_exactly_one_request_and_only_to_the_draft_route(): void
    {
        $js = $this->script();

        $this->assertSame(1, substr_count($js, '$.ajax('));
        $this->assertStringContainsString('form.dataset.kycDraftUrl', $js);
    }

    public function test_only_the_approved_fields_are_ever_sent_as_progress(): void
    {
        preg_match("/const DRAFT_FIELDS = \[(.*?)\];/s", $this->script(), $m);
        preg_match_all("/'([a-z_]+)'/", $m[1] ?? '', $names);

        $this->assertEqualsCanonicalizing([
            'legal_name', 'date_of_birth', 'phone', 'address', 'source_of_funds',
            'next_of_kin_name', 'next_of_kin_phone', 'next_of_kin_relationship',
        ], $names[1]);

        foreach (['bvn', 'nin', 'id_document', 'selfie', 'consent'] as $secret) {
            $this->assertNotContains($secret, $names[1]);
        }
    }

    public function test_wizard_is_loaded_by_the_bundle(): void
    {
        $this->assertStringContainsString("import './arbitrage/kyc-wizard.js';", file_get_contents(resource_path('js/app.js')));
    }
}
