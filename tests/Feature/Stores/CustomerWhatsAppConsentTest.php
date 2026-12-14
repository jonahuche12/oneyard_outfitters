<?php

namespace Tests\Feature\Stores;

use App\Models\Customer;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerWhatsAppConsentTest extends TestCase
{
    use RefreshDatabase;

    private function world(string $role = StoreStaff::ROLE_COORDINATOR): array
    {
        $store = Store::query()->create(['name' => 'S '.Str::random(6), 'code' => strtoupper(Str::random(8))]);
        $user = User::factory()->create(['is_active' => true]);
        StoreStaff::query()->create(['store_id' => $store->id, 'user_id' => $user->id, 'role' => $role, 'starts_at' => now()]);

        return [$store, $user];
    }

    private function base(array $extra = []): array
    {
        return array_merge(['name' => 'Ada', 'phone' => '08012345678'], $extra);
    }

    public function test_a_customer_is_registered_without_any_consent_step(): void
    {
        [$store, $user] = $this->world();
        $this->actingAs($user)->post(route('stores.customers.store', $store), $this->base())->assertRedirect();
        $c = Customer::query()->firstOrFail();
        $this->assertNull($c->whatsapp_number);
        $this->assertNull($c->whatsapp_consent_at);
    }

    public function test_the_optional_whatsapp_number_is_stored(): void
    {
        [$store, $user] = $this->world();
        $this->actingAs($user)->post(route('stores.customers.store', $store), $this->base(['whatsapp_number' => '08099999999']))->assertRedirect();
        $this->assertSame('08099999999', Customer::query()->firstOrFail()->whatsapp_number);
    }

    public function test_an_invalid_whatsapp_number_is_refused(): void
    {
        [$store, $user] = $this->world();
        $this->actingAs($user)->post(route('stores.customers.store', $store), $this->base(['whatsapp_number' => 'abc']))
            ->assertSessionHasErrors('whatsapp_number');
        $this->assertSame(0, Customer::query()->count());
    }

    public function test_edit_updates_and_clears_the_number(): void
    {
        [$store, $user] = $this->world(StoreStaff::ROLE_ASSISTANT);
        $this->actingAs($user)->post(route('stores.customers.store', $store), $this->base(['whatsapp_number' => '08099999999']));
        $c = Customer::query()->firstOrFail();

        $this->actingAs($user)->put(route('stores.customers.update', [$store, $c]), $this->base(['name' => 'Ada B']))->assertRedirect();
        $c->refresh();
        $this->assertSame('Ada B', $c->name);
        $this->assertNull($c->whatsapp_number);
    }

    public function test_other_store_staff_cannot_edit(): void
    {
        [$store, $user] = $this->world();
        [$otherStore, $other] = $this->world();
        $this->actingAs($user)->post(route('stores.customers.store', $store), $this->base());
        $c = Customer::query()->firstOrFail();

        $this->actingAs($other)->get(route('stores.customers.edit', [$store, $c]))->assertForbidden();
        $this->actingAs($other)->put(route('stores.customers.update', [$otherStore, $c]), $this->base())->assertNotFound();
        $this->actingAs($user)->get(route('stores.customers.edit', [$store, $c]))->assertOk()->assertSee('Edit customer')->assertDontSee('whatsapp_consent');
    }
}
