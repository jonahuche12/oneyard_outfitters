<?php

namespace Tests\Feature\Stores;

use App\Models\StockSale;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class SalePdfLockButtonTest extends TestCase
{
    use RefreshDatabase;

    public function test_each_sale_has_a_lock_dialog_and_no_plain_link(): void
    {
        $user = User::factory()->create(['is_active' => true]);
        $store = Store::query()->create(['name' => 'S '.Str::random(6), 'code' => strtoupper(Str::random(8)), 'type' => Store::TYPE_STORE, 'is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => StoreStaff::ROLE_COORDINATOR, 'starts_at' => now(), 'assigned_by' => $user->id]);
        $sale = StockSale::query()->create(['store_id' => $store->id, 'sale_number' => 'SALE-'.Str::upper(Str::random(8)), 'total_amount' => '100.00', 'sold_at' => now(), 'created_by' => $user->id]);

        $html = $this->actingAs($user)->get(route('stores.sales.index', $store))->assertOk()->getContent();

        $this->assertStringContainsString('id="pdf-lock-sale-'.$sale->id.'"', $html);
        $this->assertStringContainsString("getElementById('pdf-lock-sale-{$sale->id}')", $html);
        $this->assertStringNotContainsString('href="'.route('stores.sales.sale.pdf', [$store, $sale]).'"', $html);
    }
}
