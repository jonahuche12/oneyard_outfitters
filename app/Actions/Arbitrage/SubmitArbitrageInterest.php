<?php

namespace App\Actions\Arbitrage;

use App\Models\ArbitrageProspect;
use App\Models\User;
use App\Support\WhatsAppNumber;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class SubmitArbitrageInterest
{
    public const DUPLICATE_MESSAGE = 'These details are already registered. Please contact us if you think this is a mistake.';

    /**
     * Public interest submission. Name is not unique; email and WhatsApp are,
     * across existing users and every prospect (rejected ones included).
     *
     * @param array{full_name?:mixed,email?:mixed,whatsapp?:mixed} $input
     */
    public function execute(array $input, ?string $ip = null): ArbitrageProspect
    {
        $name = preg_replace('/\s+/u', ' ', trim((string) ($input['full_name'] ?? '')));
        $email = strtolower(trim((string) ($input['email'] ?? '')));
        $whatsapp = trim((string) ($input['whatsapp'] ?? ''));

        $key = WhatsAppNumber::normalize($whatsapp);

        Validator::make(
            ['full_name' => $name, 'email' => $email, 'whatsapp' => $whatsapp],
            [
                'full_name' => ['required', 'string', 'min:3', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'whatsapp' => ['required', 'string', 'max:50'],
            ],
            [
                'full_name.required' => 'Enter your full legal name.',
            ]
        )->after(function ($v) use ($whatsapp, $key) {
            if ($whatsapp !== '' && ($key === null || ! preg_match('/^[1-9]\d{7,14}$/', $key)) && ! $v->errors()->has('whatsapp')) {
                $v->errors()->add('whatsapp', 'Enter a valid WhatsApp number, for example 08012345678 or +2348012345678.');
            }
        })->validate();

        if ($this->taken($email, $key)) {
            $this->duplicate();
        }

        try {
            return ArbitrageProspect::create([
                'full_name' => $name,
                'email' => $email,
                'email_key' => $email,
                'whatsapp' => $whatsapp,
                'whatsapp_key' => $key,
                'status' => ArbitrageProspect::STATUS_NEW,
                'submitted_ip' => $ip,
            ]);
        } catch (QueryException $e) {
            // Two simultaneous submissions: the unique keys decide.
            if (in_array((string) $e->getCode(), ['23000', '23505'], true)) {
                $this->duplicate();
            }
            throw $e;
        }
    }

    /** Used again by Convert (Step 5), so the rule lives in one place. */
    public function taken(string $email, string $whatsappKey, ?int $exceptProspectId = null): bool
    {
        $prospect = ArbitrageProspect::query()
            ->when($exceptProspectId, fn ($q) => $q->where('id', '!=', $exceptProspectId))
            ->where(fn ($q) => $q->where('email_key', $email)->orWhere('whatsapp_key', $whatsappKey))
            ->exists();

        if ($prospect) {
            return true;
        }

        return User::query()
            ->where(fn ($q) => $q->where('email', $email)->orWhereIn('phone', [$whatsappKey, '+'.$whatsappKey]))
            ->exists();
    }

    private function duplicate(): never
    {
        throw ValidationException::withMessages(['email' => self::DUPLICATE_MESSAGE]);
    }
}
