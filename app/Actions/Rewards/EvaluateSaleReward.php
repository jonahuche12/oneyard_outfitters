<?php

namespace App\Actions\Rewards;

use App\Models\Customer;
use App\Models\CustomerReward;
use App\Models\CustomerRewardEvent;
use App\Models\StockSale;
use App\Models\StockSalePayment;
use App\Models\StockSaleReturn;
use App\Models\User;
use App\Support\Rewards\RewardTierResolver;
use App\Support\WhatsAppNumber;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use App\Jobs\SendSaleRewardWhatsApp;
use App\Jobs\SendSaleRewardEmail;

/**
 * Decides what the reward for one sale should be. Safe to call repeatedly:
 * it creates, lowers, cancels or flags, and never raises a reward.
 */
class EvaluateSaleReward
{
    public function __construct(private readonly RewardTierResolver $tiers)
    {
    }

    public function execute(int $saleId): ?CustomerReward
    {
        return DB::transaction(function () use ($saleId): ?CustomerReward {
            $sale = StockSale::query()->lockForUpdate()->find($saleId);

            if (! $sale) {
                return null;
            }

            $existing = CustomerReward::query()
                ->where('stock_sale_id', $sale->id)
                ->lockForUpdate()
                ->first();

            $money = $this->money($sale);
            $due = $this->tiers->resolve($money['net']);

            return $existing
                ? $this->revisit($existing, $money, $due)
                : $this->create($sale, $money, $due);
        });
    }

    /**
     * @return array{net: string, fully_paid: bool}
     */
    private function money(StockSale $sale): array
    {
        $paid = '0.00';
        foreach (StockSalePayment::query()->where('stock_sale_id', $sale->id)->pluck('amount') as $amount) {
            $paid = bcadd($paid, (string) $amount, 2);
        }

        $returned = '0.00';
        $applied = '0.00';
        foreach (StockSaleReturn::query()->where('stock_sale_id', $sale->id)->get(['return_value', 'balance_applied']) as $return) {
            $returned = bcadd($returned, (string) $return->return_value, 2);
            $applied = bcadd($applied, (string) $return->balance_applied, 2);
        }

        $total = (string) $sale->total_amount;

        $net = bcsub($total, $returned, 2);
        if (bccomp($net, '0', 2) < 0) {
            $net = '0.00';
        }

        $unpaid = bcsub(bcsub($total, $paid, 2), $applied, 2);

        return [
            'net' => $net,
            'fully_paid' => bccomp($unpaid, '0', 2) <= 0,
        ];
    }

    /**
     * @param  array{net: string, fully_paid: bool}  $money
     * @param  array{reward_amount: string, tier_min_amount: string}|null  $due
     */
    private function create(StockSale $sale, array $money, ?array $due): ?CustomerReward
    {
        if (! $sale->customer_id || $due === null || ! $money['fully_paid']) {
            return null;
        }

        $customer = Customer::query()->find($sale->customer_id);

        if (
            ! $customer
            || ! $customer->is_active
            || (int) $customer->store_id !== (int) $sale->store_id
        ) {
            return null;
        }

        $raw = filled($customer->whatsapp_number) ? $customer->whatsapp_number : $customer->phone;
        $phone = WhatsAppNumber::normalize($raw);

        if ($phone === null || ! preg_match('/^\d{10,15}$/', $phone)) {
            return null;
        }

        if ($this->staffOwnsPhone($sale, $phone)) {
            Log::info('Reward skipped: customer phone matches staff on the sale.', ['sale_id' => $sale->id]);

            return null;
        }

        if ($this->overCap($phone)) {
            Log::info('Reward skipped: phone cap reached.', ['sale_id' => $sale->id]);

            return null;
        }

        $reward = CustomerReward::query()->create([
            'stock_sale_id' => $sale->id,
            'store_id' => $sale->store_id,
            'customer_id' => $customer->id,
            'recorded_by' => $sale->created_by,
            'phone' => $phone,
            'sale_amount' => $money['net'],
            'reward_amount' => $due['reward_amount'],
            'tier_min_amount' => $due['tier_min_amount'],
            'status' => CustomerReward::STATUS_PENDING,
        ]);

        $this->record($reward, 'created', [
            'sale_number' => $sale->sale_number,
            'sale_amount' => $money['net'],
            'reward_amount' => $due['reward_amount'],
            'tier_min_amount' => $due['tier_min_amount'],
        ]);

        if (\App\Support\Rewards\RewardsFeature::enabled()) {
            $this->issueClaim($reward);
        }

        return $reward;
    }

    /**
     * @param  array{net: string, fully_paid: bool}  $money
     * @param  array{reward_amount: string, tier_min_amount: string}|null  $due
     */
    private function revisit(CustomerReward $reward, array $money, ?array $due): CustomerReward
    {
        if (in_array($reward->status, [CustomerReward::STATUS_CANCELLED, CustomerReward::STATUS_EXPIRED], true)) {
            return $reward;
        }

        // Only act when the net amount has fallen below the tier the reward was
        // granted under. A tier edit alone never changes an existing reward.
        if (bccomp($money['net'], (string) $reward->tier_min_amount, 2) >= 0) {
            return $reward;
        }

        $unclaimed = in_array($reward->status, [CustomerReward::STATUS_PENDING, CustomerReward::STATUS_SENT], true);

        if (! $unclaimed) {
            if ($reward->needs_review_at === null) {
                $reward->update([
                    'needs_review_at' => now(),
                    'review_reason' => 'Sale amount fell to '.$money['net'].' after a return; the reward was already claimed.',
                ]);

                $this->record($reward, 'flagged_for_review', ['net_amount' => $money['net']]);
            }

            return $reward;
        }

        if ($due === null) {
            $reward->update([
                'status' => CustomerReward::STATUS_CANCELLED,
                'cancel_reason' => 'Sale amount fell below the reward threshold after a return.',
                'claim_token_hash' => null,
                'claim_expires_at' => null,
            ]);

            $this->record($reward, 'cancelled', ['net_amount' => $money['net']]);

            return $reward;
        }

        if (bccomp($due['reward_amount'], (string) $reward->reward_amount, 2) < 0) {
            $old = (string) $reward->reward_amount;

            $reward->update([
                'reward_amount' => $due['reward_amount'],
                'tier_min_amount' => $due['tier_min_amount'],
                'sale_amount' => $money['net'],
            ]);

            $this->record($reward, 'lowered', [
                'old_reward_amount' => $old,
                'new_reward_amount' => $due['reward_amount'],
                'net_amount' => $money['net'],
            ]);
        }

        return $reward;
    }

    /**
     * Stores only the hash of a one-time claim token and queues the WhatsApp
     * message that carries the raw token. Runs once, when a reward is created.
     */
    private function issueClaim(CustomerReward $reward): void
    {
        $token = Str::random(40);

        $reward->forceFill([
            'claim_token_hash' => hash('sha256', $token),
            'claim_expires_at' => now()->addDays((int) config('rewards.claim_days', 7)),
        ])->save();

        $rewardId = (int) $reward->id;

        DB::afterCommit(fn () => SendSaleRewardWhatsApp::dispatch($rewardId, $token));
        DB::afterCommit(fn () => SendSaleRewardEmail::dispatch($rewardId, $token));
    }

    private function staffOwnsPhone(StockSale $sale, string $phone): bool
    {
        $ids = collect([$sale->created_by])
            ->merge(StockSalePayment::query()->where('stock_sale_id', $sale->id)->pluck('received_by'))
            ->filter()
            ->unique()
            ->values();

        foreach (User::query()->whereIn('id', $ids)->pluck('phone') as $staffPhone) {
            if (filled($staffPhone) && WhatsAppNumber::normalize((string) $staffPhone) === $phone) {
                return true;
            }
        }

        return false;
    }

    private function overCap(string $phone): bool
    {
        $timezone = (string) config('stores.timezone', 'Africa/Lagos');
        $dayStart = Carbon::now($timezone)->startOfDay()->setTimezone((string) config('app.timezone'));

        $live = fn () => CustomerReward::query()
            ->where('phone', $phone)
            ->whereNotIn('status', [CustomerReward::STATUS_CANCELLED, CustomerReward::STATUS_EXPIRED]);

        if ($live()->where('created_at', '>=', $dayStart)->count() >= (int) config('rewards.cap_per_day', 1)) {
            return true;
        }

        return $live()->where('created_at', '>=', now()->subDays(30))->count()
            >= (int) config('rewards.cap_per_30_days', 5);
    }

    /**
     * @param  array<string, mixed>  $details
     */
    private function record(CustomerReward $reward, string $type, array $details): void
    {
        CustomerRewardEvent::query()->create([
            'customer_reward_id' => $reward->id,
            'actor_id' => null,
            'event_type' => $type,
            'details' => $details,
        ]);
    }
}
