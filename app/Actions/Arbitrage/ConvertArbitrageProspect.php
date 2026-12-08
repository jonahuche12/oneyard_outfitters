<?php

namespace App\Actions\Arbitrage;

use App\Jobs\SendStaffOnboardingWhatsApp;
use App\Mail\ArbitragePartnerWelcome;
use App\Models\ArbitrageProspect;
use App\Models\Role;
use App\Models\StaffOnboardingToken;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ConvertArbitrageProspect
{
    public function execute(User $actor, ArbitrageProspect $prospect): ArbitrageProspect
    {
        $rawToken = Str::random(64);

        [$user, $converted] = DB::transaction(function () use ($actor, $prospect, $rawToken) {
            $locked = ArbitrageProspect::query()->whereKey($prospect->id)->lockForUpdate()->firstOrFail();

            Gate::forUser($actor)->authorize('convert', $locked);

            if (app(SubmitArbitrageInterest::class)->taken($locked->email_key, $locked->whatsapp_key, $locked->id)) {
                throw ValidationException::withMessages([
                    'prospect' => 'These details are already used by another account or request.',
                ]);
            }

            $role = Role::query()->where('slug', SyncArbitragePartnerRole::ROLE_SLUG)->first();

            if (! $role) {
                throw ValidationException::withMessages(['prospect' => 'The arbitrage partner role is not set up.']);
            }

            $user = User::create([
                'name' => $locked->full_name,
                'email' => $locked->email_key,
                'phone' => '+'.$locked->whatsapp_key,
                'password' => Str::random(64),
                'password_set_at' => null,
                'email_verified_at' => null,
                'is_active' => false,
            ]);

            app(SyncArbitragePartnerRole::class)->execute($actor, $user, [$role->id]);

            StaffOnboardingToken::create([
                'user_id' => $user->id,
                'email' => $user->email,
                'token_hash' => hash('sha256', $rawToken),
                'expires_at' => now()->addHours(24),
            ]);

            $locked->update([
                'status' => ArbitrageProspect::STATUS_CONVERTED,
                'user_id' => $user->id,
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
            ]);

            return [$user, $locked];
        });

        $setupUrl = route('staff.onboarding.show', ['token' => $rawToken]);

        try {
            Mail::to($user->email)->queue(new ArbitragePartnerWelcome($user, $setupUrl));
        } catch (\Throwable $e) {
            Log::error('Could not queue arbitrage onboarding email.', ['user_id' => $user->id, 'exception' => $e->getMessage()]);
        }

        // The staff onboarding WhatsApp template says "staff". Off until a partner template is approved in Meta.
        if (config('arbitrage.prospects.whatsapp_onboarding', false)) {
            try {
                SendStaffOnboardingWhatsApp::dispatch($user->phone, $user->name, $setupUrl, $user->id)->afterCommit();
            } catch (\Throwable $e) {
                Log::error('Could not queue arbitrage onboarding WhatsApp.', ['user_id' => $user->id, 'exception' => $e->getMessage()]);
            }
        }

        return $converted->fresh();
    }
}
