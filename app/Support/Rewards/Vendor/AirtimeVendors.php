<?php

namespace App\Support\Rewards\Vendor;

use RuntimeException;

class AirtimeVendors
{
    public static function make(): AirtimeVendor
    {
        if (app()->bound(AirtimeVendor::class)) {
            return app(AirtimeVendor::class);
        }

        return match ((string) config('rewards.vendor', 'fake')) {
            'fake' => self::fake(),
            'vtpass' => self::vtpass(),
            default => throw new RuntimeException('Airtime vendor is not configured.'),
        };
    }

    private static function fake(): AirtimeVendor
    {
        if (app()->isProduction()) {
            throw new RuntimeException('The fake airtime vendor cannot be used in production.');
        }

        return new FakeAirtimeVendor();
    }

    private static function vtpass(): AirtimeVendor
    {
        $vendor = VtpassAirtimeVendor::fromConfig();

        if (app()->isProduction() && $vendor->isSandbox()) {
            throw new RuntimeException('The VTpass sandbox cannot be used in production.');
        }

        return $vendor;
    }
}
