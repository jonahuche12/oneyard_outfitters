<?php

namespace App\Support\Rewards\Vendor;

use Throwable;

class FakeAirtimeVendor implements AirtimeVendor
{
    public array $purchases = [];
    public array $queries = [];

    /** @param array<int, VendorResult|Throwable> $purchaseOutcomes */
    public function __construct(private array $purchaseOutcomes = [], private array $queryOutcomes = [])
    {
    }

    public function purchase(string $reference, string $network, string $phone, string $amount): VendorResult
    {
        $this->purchases[] = compact('reference', 'network', 'phone', 'amount');

        return $this->next($this->purchaseOutcomes);
    }

    public function query(string $reference): VendorResult
    {
        $this->queries[] = $reference;

        return $this->next($this->queryOutcomes);
    }

    private function next(array &$outcomes): VendorResult
    {
        $outcome = array_shift($outcomes) ?? VendorResult::delivered();

        if ($outcome instanceof Throwable) {
            throw $outcome;
        }

        return $outcome;
    }
}
