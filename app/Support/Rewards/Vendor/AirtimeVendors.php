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
            'flutterwave' => self::flutterwave(),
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

    private static function flutterwave(): AirtimeVendor
    {
        $vendor = FlutterwaveAirtimeVendor::fromConfig();

        if (app()->isProduction() && $vendor->isTestKey()) {
            throw new RuntimeException('A Flutterwave test key cannot be used in production.');
        }

        return $vendor;
    }

    /** The vendor new purchases use right now. */
    public static function activeName(): string
    {
        return (string) config('rewards.vendor', 'fake');
    }

    /**
     * The vendor that made a given purchase. A reward with a reference but no
     * recorded vendor is a legacy VTpass purchase. Throws when that vendor is
     * not configured; callers treat that as an unknown result, never a failure.
     */
    public static function for(?string $vendor): AirtimeVendor
    {
        if (app()->bound(AirtimeVendor::class)) {
            return app(AirtimeVendor::class);
        }

        return match (filled($vendor) ? $vendor : 'vtpass') {
            'fake' => self::fake(),
            'vtpass' => self::vtpass(),
            'flutterwave' => self::flutterwave(),
            default => throw new RuntimeException('Airtime vendor is not configured.'),
        };
    }
}
