<?php

namespace App\Support\Rewards\Vendor;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use LogicException;
use RuntimeException;
use Throwable;

/**
 * VTpass airtime client. Anything the vendor does not clearly confirm is
 * reported as unknown, so the purchase is requeried and never bought twice.
 */
class VtpassAirtimeVendor implements AirtimeVendor
{
    /** Failure texts. On a purchase every code here means nothing was bought. */
    private const MESSAGES = [
        '016' => 'The vendor reported the transaction as failed.',
        '091' => 'The vendor did not process the transaction.',
        '040' => 'The vendor reversed the transaction.',
        '010' => 'The vendor rejected the request details.',
        '011' => 'The vendor rejected the request details.',
        '012' => 'The vendor does not offer this product.',
        '013' => 'The amount is below the vendor minimum.',
        '017' => 'The amount is above the vendor maximum.',
        '018' => 'The vendor wallet balance is too low. Fund the VTpass wallet.',
        '019' => 'The vendor blocked this as a likely duplicate purchase.',
        '021' => 'The vendor account is locked.',
        '022' => 'The vendor account is suspended.',
        '023' => 'API access is not enabled on the vendor account.',
        '024' => 'The vendor account is inactive.',
        '027' => 'This server IP is not whitelisted at the vendor.',
        '028' => 'This product is not whitelisted on the vendor account.',
        '031' => 'The vendor rejected the quantity.',
        '032' => 'The vendor rejected the quantity.',
        '034' => 'The vendor service is suspended.',
        '035' => 'The vendor service is inactive.',
        '085' => 'The vendor rejected the request id.',
        '087' => 'The vendor credentials were rejected.',
    ];

    /** A requery may only call these definitive failures. */
    private const QUERY_FAILURES = ['016', '091', '040'];

    /** Minutes before "no record of this request" on a requery counts as failed. */
    private const NO_RECORD_MINUTES = 10;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private readonly array $config)
    {
    }

    public static function fromConfig(): self
    {
        $config = (array) config('rewards.vtpass', []);

        foreach (['base_url', 'api_key', 'secret_key'] as $key) {
            if (blank($config[$key] ?? null)) {
                throw new RuntimeException('VTpass is not configured.');
            }
        }

        return new self($config);
    }

    public function isSandbox(): bool
    {
        return str_contains((string) ($this->config['base_url'] ?? ''), 'sandbox.vtpass.com');
    }

    public function purchase(string $reference, string $network, string $phone, string $amount): VendorResult
    {
        $serviceId = $this->config['services'][$network] ?? null;

        if (blank($serviceId)) {
            return VendorResult::failed('This network is not supported for rewards.', 'local_network');
        }

        $local = self::localPhone($phone);

        if ($local === null) {
            return VendorResult::failed('Only Nigerian numbers can receive airtime rewards.', 'local_phone');
        }

        $whole = self::wholeAmount($amount);

        if ($whole === null) {
            return VendorResult::failed('The reward amount must be a whole number of naira.', 'local_amount');
        }

        return $this->pay($reference, (string) $serviceId, $local, $whole);
    }

    public function query(string $reference): VendorResult
    {
        return $this->send('/requery', ['request_id' => $reference], 'query', $reference);
    }

    /**
     * Sandbox only: sends the documented simulation numbers (for example
     * 201000000000) without the local phone checks.
     */
    public function sandboxPurchase(string $reference, string $serviceId, string $phone, int $amount): VendorResult
    {
        if (! $this->isSandbox()) {
            throw new LogicException('Sandbox purchases are only allowed against the VTpass sandbox.');
        }

        return $this->pay($reference, $serviceId, $phone, $amount);
    }

    private function pay(string $reference, string $serviceId, string $phone, int $amount): VendorResult
    {
        return $this->send('/pay', [
            'request_id' => $reference,
            'serviceID' => $serviceId,
            'amount' => $amount,
            'phone' => $phone,
        ], 'purchase', $reference);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(string $path, array $payload, string $context, string $reference): VendorResult
    {
        try {
            $response = Http::baseUrl(rtrim((string) $this->config['base_url'], '/'))
                ->withHeaders([
                    'api-key' => (string) $this->config['api_key'],
                    'secret-key' => (string) $this->config['secret_key'],
                ])
                ->acceptJson()
                ->asForm()
                ->timeout((int) ($this->config['timeout'] ?? 20))
                ->post($path, $payload);
        } catch (Throwable $e) {
            Log::warning('VTpass request did not complete.', [
                'context' => $context,
                'reference' => $reference,
                'error' => class_basename($e),
            ]);

            return VendorResult::unknown('The vendor did not respond.');
        }

        if ($response->serverError()) {
            return VendorResult::unknown('The vendor returned a server error.', (string) $response->status());
        }

        $body = $response->json();

        if (! is_array($body)) {
            return VendorResult::unknown('The vendor reply could not be read.');
        }

        return $this->interpret($body, $context, $reference);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function interpret(array $body, string $context, string $reference): VendorResult
    {
        $code = (string) ($body['code'] ?? '');
        $raw = data_get($body, 'content.transactions.status');
        $status = is_scalar($raw) ? Str::limit(strtolower(trim((string) $raw)), 30, '') : '';

        if (in_array($code, ['000', '001'], true) && $status !== '') {
            if ($status === 'delivered') {
                return VendorResult::delivered($this->details($body));
            }

            return VendorResult::unknown('The vendor reports the purchase as '.$status.'.', $code);
        }

        if ($context === 'query' && $code === '015') {
            return $this->oldEnough($reference)
                ? VendorResult::failed('The vendor has no record of this request.', $code)
                : VendorResult::unknown('The vendor has no record of this request yet.', $code);
        }

        $failures = $context === 'purchase' ? array_keys(self::MESSAGES) : self::QUERY_FAILURES;

        if (in_array($code, $failures, true)) {
            return VendorResult::failed(self::MESSAGES[$code], $code);
        }

        return VendorResult::unknown('The vendor has not confirmed the purchase.', $code !== '' ? $code : null);
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, scalar>
     */
    private function details(array $body): array
    {
        $transaction = (array) data_get($body, 'content.transactions', []);
        $picked = [];

        foreach ([
            'transactionId' => 'transaction_id',
            'total_amount' => 'vendor_cost',
            'commission' => 'commission',
            'amount' => 'amount',
        ] as $from => $to) {
            $value = $transaction[$from] ?? null;

            if (is_scalar($value)) {
                $picked[$to] = $value;
            }
        }

        return $picked;
    }

    private function oldEnough(string $reference): bool
    {
        $created = VendorReference::createdAt($reference);

        return $created !== null && $created->lte(now()->subMinutes(self::NO_RECORD_MINUTES));
    }

    /** International digits (234803...) to the local form VTpass documents (0803...). */
    private static function localPhone(string $phone): ?string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        if (preg_match('/^234(\d{10})$/', $digits, $m)) {
            return '0'.$m[1];
        }

        return preg_match('/^0\d{10}$/', $digits) ? $digits : null;
    }

    private static function wholeAmount(string $amount): ?int
    {
        if (! preg_match('/^(\d{1,7})(?:\.0{1,2})?$/', trim($amount), $m)) {
            return null;
        }

        $whole = (int) $m[1];

        return $whole > 0 ? $whole : null;
    }
}
