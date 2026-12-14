<?php

namespace Tests\Feature\Rewards;

use App\Actions\Rewards\EvaluateSaleReward;
use App\Actions\Stock\RecordStockSalePayment;
use App\Models\CustomerReward;
use App\Models\StockSale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SaleRewardHookTest extends TestCase
{
    use BuildsRewardWorld;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'rewards.cap_per_day' => 1,
            'rewards.cap_per_30_days' => 5,
        ]);

        $this->artisan('rewards:seed-tiers')->assertSuccessful();
    }

    public function test_the_flag_is_off_by_default_so_nothing_is_created(): void
    {
        config(['rewards.enabled' => false]);

        [$store, $coord, $item] = $this->rewardStore();
        $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '25000');

        $this->assertSame(0, CustomerReward::query()->count());
    }

    public function test_recording_a_qualifying_sale_creates_the_reward_when_enabled(): void
    {
        config(['rewards.enabled' => true]);

        [$store, $coord, $item] = $this->rewardStore();
        $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '25000');

        $reward = CustomerReward::query()->first();

        $this->assertNotNull($reward);
        $this->assertSame('300.00', (string) $reward->reward_amount);
    }

    public function test_the_final_payment_creates_the_reward_when_enabled(): void
    {
        config(['rewards.enabled' => true]);

        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '20000', '1', '5000');

        $this->assertSame(0, CustomerReward::query()->count());

        app(RecordStockSalePayment::class)->execute($coord, $store, $sale, [
            'amount' => '15000',
            'payment_method' => 'cash',
        ]);

        $this->assertSame(1, CustomerReward::query()->count());
    }

    public function test_a_full_return_cancels_the_reward_when_enabled(): void
    {
        config(['rewards.enabled' => true]);

        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '12000');

        $this->assertSame('pending', CustomerReward::query()->first()->status);

        $this->rewardReturn($coord, $store, $sale, '1');

        $this->assertSame('cancelled', CustomerReward::query()->first()->status);
    }

    public function test_a_failing_evaluation_never_breaks_the_sale(): void
    {
        config(['rewards.enabled' => true]);

        $this->mock(EvaluateSaleReward::class, function (MockInterface $mock): void {
            $mock->shouldReceive('execute')->andThrow(new RuntimeException('boom'));
        });

        [$store, $coord, $item] = $this->rewardStore();
        $sale = $this->rewardSale($coord, $store, $item, $this->rewardCustomer($store), '25000');

        $this->assertNotNull($sale->id);
        $this->assertSame(1, StockSale::query()->count());
        $this->assertSame(0, CustomerReward::query()->count());
    }
}
