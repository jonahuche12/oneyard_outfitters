<?php

namespace Tests\Feature\Arbitrage;

use App\Actions\Arbitrage\SetAutoReinvestSetting;
use App\Models\ArbitragePartner;
use App\Models\ArbitrageReinvestSetting;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SetAutoReinvestSettingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['arbitrage.auto_reinvest_enabled' => true]);
        $this->seed(RbacSeeder::class);
    }

    private function partner(array $profile = [], array $roles = ['arbitrage-partner']): User
    {
        $user = User::factory()->create(['is_active' => true]);

        foreach ($roles as $slug) {
            $user->roles()->attach(Role::query()->where('slug', $slug)->firstOrFail());
        }

        ArbitragePartner::query()->create(array_merge([
            'user_id' => $user->id,
            'status' => ArbitragePartner::STATUS_ACTIVE,
            'terms_version' => config('arbitrage.terms_version'),
            'terms_accepted_at' => now(),
        ], $profile));

        return $user->fresh();
    }

    private function set(User $user, int $percent): ArbitragePartner
    {
        return (new SetAutoReinvestSetting())->execute($user, $percent);
    }

    private function refused(callable $call, string $field): void
    {
        try {
            $call();
            $this->fail('The change should have been refused.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
    }

    public function test_a_partner_turns_it_on_and_the_change_is_logged(): void
    {
        $user = $this->partner();

        $profile = $this->set($user, 50);

        $this->assertSame(50, $profile->auto_reinvest_percent);

        $log = ArbitrageReinvestSetting::query()->sole();
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame($user->id, $log->changed_by);
        $this->assertSame(0, $log->old_percent);
        $this->assertSame(50, $log->new_percent);
        $this->assertSame(config('arbitrage.terms_version'), $log->terms_version);
    }

    public function test_the_percentage_can_be_changed_and_turned_off(): void
    {
        $user = $this->partner();

        $this->set($user, 100);
        $this->set($user, 25);
        $profile = $this->set($user, 0);

        $this->assertSame(0, $profile->auto_reinvest_percent);
        $this->assertSame([[0, 100], [100, 25], [25, 0]],
            ArbitrageReinvestSetting::query()->orderBy('id')->get()->map(fn ($r) => [$r->old_percent, $r->new_percent])->all());
    }

    public function test_only_the_allowed_percentages_are_accepted(): void
    {
        $user = $this->partner();

        foreach ([10, 49, 101, -5] as $bad) {
            $this->refused(fn () => $this->set($user, $bad), 'percent');
        }

        $this->assertSame(0, ArbitragePartner::query()->firstOrFail()->auto_reinvest_percent);
        $this->assertSame(0, ArbitrageReinvestSetting::query()->count());
    }

    public function test_setting_the_same_value_is_refused_and_logs_nothing(): void
    {
        $user = $this->partner(['auto_reinvest_percent' => 75]);

        $this->refused(fn () => $this->set($user, 75), 'percent');
        $this->refused(fn () => $this->set($this->partner(), 0), 'percent');

        $this->assertSame(0, ArbitrageReinvestSetting::query()->count());
    }

    public function test_turning_it_on_needs_the_feature_flag(): void
    {
        config(['arbitrage.auto_reinvest_enabled' => false]);
        $user = $this->partner();

        $this->refused(fn () => $this->set($user, 50), 'percent');
        $this->assertSame(0, ArbitragePartner::query()->firstOrFail()->auto_reinvest_percent);
    }

    public function test_turning_it_on_needs_current_terms_and_an_active_profile(): void
    {
        $stale = $this->partner(['terms_version' => 'older-version']);
        $this->refused(fn () => $this->set($stale, 50), 'terms');

        $never = $this->partner(['terms_version' => null, 'terms_accepted_at' => null]);
        $this->refused(fn () => $this->set($never, 50), 'terms');

        $closed = $this->partner(['status' => ArbitragePartner::STATUS_CLOSED]);
        $this->refused(fn () => $this->set($closed, 50), 'partner');

        $this->assertSame(0, ArbitrageReinvestSetting::query()->count());
    }

    public function test_turning_it_off_is_always_allowed(): void
    {
        config(['arbitrage.auto_reinvest_enabled' => false]);

        $stale = $this->partner(['auto_reinvest_percent' => 50, 'terms_version' => 'older-version']);
        $this->assertSame(0, $this->set($stale, 0)->auto_reinvest_percent);

        $closed = $this->partner(['auto_reinvest_percent' => 100, 'status' => ArbitragePartner::STATUS_CLOSED]);
        $this->assertSame(0, $this->set($closed, 0)->auto_reinvest_percent);

        $this->assertSame(2, ArbitrageReinvestSetting::query()->count());
    }

    public function test_only_partner_accounts_can_use_it_and_each_changes_only_their_own(): void
    {
        $someoneElse = User::factory()->create(['is_active' => true]);
        $this->expectException(AuthorizationException::class);

        try {
            $this->set($someoneElse, 50);
        } finally {
            $this->assertSame(0, ArbitrageReinvestSetting::query()->count());
        }
    }

    public function test_one_partner_changing_theirs_leaves_another_untouched(): void
    {
        $a = $this->partner();
        $b = $this->partner(['auto_reinvest_percent' => 25]);

        $this->set($a, 100);

        $this->assertSame(100, ArbitragePartner::query()->where('user_id', $a->id)->firstOrFail()->auto_reinvest_percent);
        $this->assertSame(25, ArbitragePartner::query()->where('user_id', $b->id)->firstOrFail()->auto_reinvest_percent);
    }

    public function test_a_missing_profile_is_refused(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $user->roles()->attach(Role::query()->where('slug', 'arbitrage-partner')->firstOrFail());

        $this->refused(fn () => $this->set($user->fresh(), 50), 'partner');
    }
}
