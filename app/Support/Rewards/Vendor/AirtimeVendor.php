<?php

namespace App\Support\Rewards\Vendor;

interface AirtimeVendor
{
    /** Buys airtime. The same reference must never buy twice. */
    public function purchase(string $reference, string $network, string $phone, string $amount): VendorResult;

    /** Asks what happened to an earlier purchase. */
    public function query(string $reference): VendorResult;
}
