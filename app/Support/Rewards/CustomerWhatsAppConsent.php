<?php

namespace App\Support\Rewards;

use App\Models\Customer;
use App\Models\User;
use App\Support\WhatsAppNumber;
use Illuminate\Validation\ValidationException;

/** Validates the optional WhatsApp number. There is no separate consent step. */
class CustomerWhatsAppConsent
{
    public static function rules(): array
    {
        return ['whatsapp_number' => ['nullable', 'string', 'max:50']];
    }

    /** Returns the customer columns to write for the WhatsApp number. */
    public static function attributes(array $validated, string $phone, ?Customer $existing, User $actor): array
    {
        $number = trim((string) ($validated['whatsapp_number'] ?? ''));

        if ($number !== '' && WhatsAppNumber::normalize($number) === null) {
            throw ValidationException::withMessages([
                'whatsapp_number' => 'Enter a valid WhatsApp number.',
            ]);
        }

        return ['whatsapp_number' => $number !== '' ? $number : null];
    }
}
