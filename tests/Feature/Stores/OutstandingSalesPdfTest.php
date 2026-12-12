<?php

namespace Tests\Feature\Stores;

use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Stores\StoreOutstandingSalesReport;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class OutstandingSalesPdfTest extends TestCase
{
    use RefreshDatabase;

    private function store(): Store
    {
        return Store::query()->create([
            'name' => 'Store '.Str::random(8), 'code' => strtoupper(Str::random(8)),
            'type' => Store::TYPE_STORE, 'is_active' => true,
        ]);
    }

    public function test_the_condition_matches_the_screen_query(): void
    {
        $src = file_get_contents(app_path('Http/Controllers/StoreSalesController.php'));
        $needle = 'stock_sales.total_amount > (';
        $this->assertStringContainsString($needle, $src);
        $this->assertStringContainsString($needle, StoreOutstandingSalesReport::OUTSTANDING_SQL);
    }

    public function test_an_outsider_cannot_download_it(): void
    {
        $store = $this->store();
        $outsider = User::factory()->create(['is_active' => true]);

        $this->actingAs($outsider)->post(route('stores.sales.outstanding.pdf', $store), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12'])->assertForbidden();
    }

    public function test_an_operator_downloads_a_pdf_and_an_empty_store_has_no_rows(): void
    {
        $store = $this->store();
        $u = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create([
            'store_id' => $store->id, 'user_id' => $u->id, 'role' => StoreStaff::ROLE_COORDINATOR,
            'starts_at' => now(), 'assigned_by' => $u->id,
        ]);

        $res = $this->actingAs($u)->post(route('stores.sales.outstanding.pdf', $store), ['pdf_password' => 'secret12', 'pdf_password_confirmation' => 'secret12']);
        $res->assertOk();
        $res->assertHeader('content-disposition');
        $this->assertStringContainsString('application/pdf', (string) $res->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF', $res->getContent());
        $this->assertSame(0, StoreOutstandingSalesReport::forStore($store)['count']);
    }
}
