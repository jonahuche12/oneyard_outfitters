<?php

namespace Tests\Feature\Stock;

use App\Models\StockItem;
use App\Models\StockLevel;
use App\Models\Store;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Feature\Rewards\Concerns\BuildsRewardWorld;
use Tests\TestCase;

class SaleFormStockOrderTest extends TestCase
{
    use RefreshDatabase;
    use BuildsRewardWorld;

    private function level(Store $store, User $coordinator, string $description, $updatedAt): StockLevel
    {
        $item = StockItem::query()->create([
            'store_id' => $store->id,
            'description' => $description,
            'category' => 'fabric',
            'unit' => StockItem::UNIT_YARD,
            'is_raw' => false,
            'approval_status' => StockItem::APPROVAL_APPROVED,
            'processing_status' => StockItem::PROCESSING_PENDING,
            'created_by' => $coordinator->id,
        ]);

        $level = StockLevel::query()->create([
            'store_id' => $store->id,
            'stock_item_id' => $item->id,
            'quantity' => '10.000',
            'quantity_quarantined' => '0.000',
            'average_unit_cost' => '10.000000',
            'inventory_value' => '100.00',
            'quarantine_value' => '0.00',
        ]);

        DB::table('stock_levels')->where('id', $level->id)->update(['updated_at' => $updatedAt]);

        return $level;
    }

    /** @return array{0: Store, 1: User} */
    private function world(): array
    {
        [$store, $coordinator, $item] = $this->rewardStore();

        // The store's own item ("Reward item") was last updated two days ago.
        DB::table('stock_levels')->where('stock_item_id', $item->id)->update(['updated_at' => now()->subDays(2)]);

        return [$store, $coordinator];
    }

    public function test_the_sale_form_lists_stock_by_most_recently_updated(): void
    {
        [$store, $coordinator] = $this->world();
        $this->level($store, $coordinator, 'Older stock item', now()->subDays(3));
        $this->level($store, $coordinator, 'Newer stock item', now()->subHour());

        $this->actingAs($coordinator)
            ->get(route('stores.sales.create', $store))
            ->assertOk()
            ->assertSeeInOrder(['Newer stock item', 'Reward item', 'Older stock item']);
    }

    public function test_an_item_that_is_updated_moves_to_the_top(): void
    {
        [$store, $coordinator] = $this->world();
        $older = $this->level($store, $coordinator, 'Older stock item', now()->subDays(3));
        $this->level($store, $coordinator, 'Newer stock item', now()->subHour());

        DB::table('stock_levels')->where('id', $older->id)->update(['updated_at' => now()]);

        $this->actingAs($coordinator)
            ->get(route('stores.sales.create', $store))
            ->assertOk()
            ->assertSeeInOrder(['Older stock item', 'Newer stock item', 'Reward item']);
    }

    public function test_items_updated_at_the_same_moment_list_the_newest_record_first(): void
    {
        [$store, $coordinator] = $this->world();
        $moment = now()->subHour();
        $this->level($store, $coordinator, 'Tie first item', $moment);
        $this->level($store, $coordinator, 'Tie second item', $moment);

        $this->actingAs($coordinator)
            ->get(route('stores.sales.create', $store))
            ->assertOk()
            ->assertSeeInOrder(['Tie second item', 'Tie first item', 'Reward item']);
    }
}
