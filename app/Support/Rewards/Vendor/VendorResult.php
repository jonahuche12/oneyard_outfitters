<?php

namespace App\Support\Rewards\Vendor;

final class VendorResult
{
    public const DELIVERED = 'delivered';
    public const FAILED = 'failed';
    public const UNKNOWN = 'unknown';

    /**
     * @param  array<string, scalar>  $details
     */
    private function __construct(
        public readonly string $status,
        public readonly ?string $message = null,
        public readonly ?string $code = null,
        public readonly array $details = [],
    ) {
    }

    /** @param array<string, scalar> $details */
    public static function delivered(array $details = []): self
    {
        return new self(self::DELIVERED, null, null, $details);
    }

    /** @param array<string, scalar> $details */
    public static function failed(string $message, ?string $code = null, array $details = []): self
    {
        return new self(self::FAILED, $message, $code, $details);
    }

    /** @param array<string, scalar> $details */
    public static function unknown(?string $message = null, ?string $code = null, array $details = []): self
    {
        return new self(self::UNKNOWN, $message, $code, $details);
    }
}
