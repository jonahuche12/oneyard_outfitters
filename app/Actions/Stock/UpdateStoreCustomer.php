<?php

namespace App\Actions\Stock;

use App\Models\Customer;
use App\Models\Store;
use App\Models\StoreStaff;
use App\Models\User;
use App\Support\Rewards\CustomerWhatsAppConsent;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class UpdateStoreCustomer
{
    public function execute(User $actor, Store $store, Customer $customer, array $data): Customer
    {
        return DB::transaction(function () use ($actor, $store, $customer, $data): Customer {
            $actor = User::query()->lockForUpdate()->findOrFail($actor->id);
            $store = Store::query()->lockForUpdate()->findOrFail($store->id);
            $customer = Customer::query()->lockForUpdate()->findOrFail($customer->id);

            if (! $actor->is_active || ! $store->is_active) {
                throw new AuthorizationException('An active user and store are required.');
            }

            if ((int) $customer->store_id !== (int) $store->id) {
                throw new AuthorizationException('This customer belongs to another store.');
            }

            $assigned = StoreStaff::query()
                ->active()
                ->where('user_id', $actor->id)
                ->where('store_id', $store->id)
                ->whereIn('role', [StoreStaff::ROLE_COORDINATOR, StoreStaff::ROLE_ASSISTANT])
                ->exists();

            if (! $assigned) {
                throw new AuthorizationException(
                    'Only the assigned store coordinator or assistant can manage customers.'
                );
            }

            $validated = Validator::make($data, [
                'name' => ['required', 'string', 'max:200'],
                'phone' => ['required', 'string', 'max:50'],
                'alternate_phone' => ['nullable', 'string', 'max:50'],
                'email' => ['nullable', 'email', 'max:255'],
                'address' => ['nullable', 'string', 'max:10000'],
                'notes' => ['nullable', 'string', 'max:10000'],
            ] + CustomerWhatsAppConsent::rules())->validate();

            $customer->forceFill([
                'name' => $validated['name'],
                'phone' => $validated['phone'],
                'alternate_phone' => $validated['alternate_phone'] ?? null,
                'email' => $validated['email'] ?? null,
                'address' => $validated['address'] ?? null,
                'notes' => $validated['notes'] ?? null,
            ] + CustomerWhatsAppConsent::attributes($validated, $validated['phone'], $customer, $actor))->save();

            return $customer;
        });
    }
}
