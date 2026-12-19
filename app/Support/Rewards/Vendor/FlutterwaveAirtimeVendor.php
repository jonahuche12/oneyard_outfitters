<?php

namespace App\Support\Rewards\Vendor;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * Flutterwave bill-payment airtime client. Anything the vendor does not
 * clearly confirm is reported as unknown, so the purchase is requeried and
 * never bought twice.
 */
class FlutterwaveAirtimeVendor implements AirtimeVendor
{
    /** Bill statuses (lowercase) that mean the airtime arrived. */
    private const DELIVERED_STATUSES = ['successful', 'delivered'];

    /** Bill statuses (lowercase) that mean the airtime did not arrive. */
    private const FAILED_STATUSES = ['failed', 'reversed'];

    /** Minutes before "no record of this reference" on a query counts as failed. */
    private const NO_RECORD_MINUTES = 10;

    /**
     * @param  array<string, mixed>  $config
     */
    public function __construct(private readonly array $config)
    {
    }

    public static function fromConfig(): self
    {
        $config = (array) config('rewards.flutterwave', []);

        foreach (['base_url', 'secret_key', 'billers'] as $key) {
            if (blank($config[$key] ?? null)) {
                throw new RuntimeException('Flutterwave is not configured.');
            }
        }

        return new self($config);
    }

    public function isTestKey(): bool
    {
        return str_contains(strtoupper((string) ($this->config['secret_key'] ?? '')), '_TEST');
    }

    public function purchase(string $reference, string $network, string $phone, string $amount): VendorResult
    {
        $biller = $this->config['billers'][$network]['biller'] ?? null;
        $item = $this->config['billers'][$network]['item'] ?? null;

        if (blank($biller) || blank($item)) {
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

        $path = '/v3/billers/'.rawurlencode((string) $biller).'/items/'.rawurlencode((string) $item).'/payment';

        return $this->send('post', $path, [
            'country' => 'NG',
            'customer_id' => $local,
            'amount' => $whole,
            'reference' => $reference,
        ], 'purchase', $reference);
    }

    public function query(string $reference): VendorResult
    {
        return $this->send('get', '/v3/bills/'.rawurlencode($reference), ['verbose' => 1], 'query', $reference);
    }

    /**
     * @param  array<string, mixed>  $payload
     */
    private function send(string $method, string $path, array $payload, string $context, string $reference): VendorResult
    {
        try {
            $pending = Http::baseUrl(self::root((string) $this->config['base_url']))
                ->withToken((string) $this->config['secret_key'])
                ->acceptJson()
                ->timeout((int) ($this->config['timeout'] ?? 20));

            $response = $method === 'post'
                ? $pending->asJson()->post($path, $payload)
                : $pending->get($path, $payload);
        } catch (Throwable $e) {
            Log::warning('Flutterwave request did not complete.', [
                'context' => $context,
                'reference' => $reference,
                'error' => class_basename($e),
            ]);

            return VendorResult::unknown('The vendor did not respond.');
        }

        $http = $response->status();

        if ($response->serverError()) {
            return VendorResult::unknown('The vendor returned a server error.', (string) $http);
        }

        if (in_array($http, [401, 403], true)) {
            return VendorResult::failed('The vendor credentials were rejected.', 'http_'.$http);
        }

        $body = $response->json();

        if (! is_array($body)) {
            return VendorResult::unknown('The vendor reply could not be read.');
        }

        return $this->interpret($body, $http, $context, $reference);
    }

    /**
     * @param  array<string, mixed>  $body
     */
    private function interpret(array $body, int $http, string $context, string $reference): VendorResult
    {
        $rawMessage = $body['message'] ?? '';
        $message = is_scalar($rawMessage) ? strtolower(trim((string) $rawMessage)) : '';

        if ($context === 'purchase' && $http === 400) {
            if (str_contains($message, 'whitelist')) {
                return VendorResult::failed('This server IP is not whitelisted at the vendor.', 'ip_not_whitelisted');
            }

            if (str_contains($message, 'insufficient')) {
                return VendorResult::failed('The vendor wallet balance is too low. Fund the Flutterwave wallet.', 'insufficient_funds');
            }
        }

        if ($context === 'query' && $http >= 400 && $this->noRecord($message)) {
            return $this->oldEnough($reference)
                ? VendorResult::failed('The vendor has no record of this request.', 'no_record')
                : VendorResult::unknown('The vendor has no record of this request yet.', 'no_record');
        }

        if ($http >= 200 && $http < 300 && ($body['status'] ?? null) === 'success') {
            $raw = data_get($body, 'data.status');
            $status = is_scalar($raw) ? strtolower(trim((string) $raw)) : '';

            if (in_array($status, self::DELIVERED_STATUSES, true)) {
                return VendorResult::delivered($this->details($body));
            }

            if (in_array($status, self::FAILED_STATUSES, true)) {
                return VendorResult::failed('The vendor reports the purchase as '.$status.'.', $status, $this->details($body));
            }

            return VendorResult::unknown(
                $status !== '' ? 'The vendor reports the purchase as '.substr($status, 0, 30).'.' : 'The vendor has not confirmed the purchase.',
                $status !== '' ? substr($status, 0, 30) : null,
            );
        }

        return VendorResult::unknown('The vendor has not confirmed the purchase.', (string) $http);
    }

    /** The host without a trailing slash or /v3, because every path here starts with /v3. */
    private static function root(string $url): string
    {
        return preg_replace('#/v3$#', '', rtrim(trim($url), '/')) ?? $url;
    }

    private function noRecord(string $message): bool
    {
        foreach (['not found', 'no transaction', 'does not exist', 'no record'] as $needle) {
            if (str_contains($message, $needle)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $body
     * @return array<string, scalar>
     */
    private function details(array $body): array
    {
        $data = (array) data_get($body, 'data', []);
        $picked = [];

        foreach (['flw_ref', 'tx_ref', 'reference', 'amount', 'fee'] as $key) {
            $value = $data[$key] ?? null;

            if (is_scalar($value)) {
                $picked[$key] = $value;
            }
        }

        return $picked;
    }

    private function oldEnough(string $reference): bool
    {
        $created = VendorReference::createdAt($reference);

        return $created !== null && $created->lte(now()->subMinutes(self::NO_RECORD_MINUTES));
    }

    /** International digits (234803...) to the local form (0803...). */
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
