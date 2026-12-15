<?php

namespace App\Http\Controllers;

use App\Actions\Rewards\ClaimSaleReward;
use App\Models\CustomerReward;
use App\Support\Rewards\RewardStatusUrl;
use App\Support\Rewards\RewardsFeature;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class PublicRewardClaimController extends Controller
{
    /** Seconds after its last change during which an in-flight reward keeps refreshing. */
    private const REFRESH_WINDOW = 120;

    public function show(string $token): Response
    {
        if (! RewardsFeature::enabled()) {
            return $this->unavailable();
        }

        try {
            app(ClaimSaleReward::class)->recheck($token);
        } catch (Throwable $exception) {
            report($exception);

            return $this->invalid();
        }

        $reward = $this->find($token);

        if (! $reward || ! ClaimSaleReward::usable($reward)) {
            return $this->invalid();
        }

        return $this->protect(response()->view('rewards.claim.show', [
            'token' => $token,
            'amount' => $reward->reward_amount,
            'maskedPhone' => $this->mask($reward->phone),
            'networks' => config('rewards.networks'),
            'products' => config('rewards.products'),
        ]));
    }

    public function store(Request $request, string $token): Response
    {
        if (! RewardsFeature::enabled()) {
            return $this->unavailable();
        }

        $data = $request->validate([
            'network' => ['required', Rule::in(array_keys(config('rewards.networks')))],
            'product_type' => ['required', Rule::in(config('rewards.products'))],
        ]);

        $reward = app(ClaimSaleReward::class)->execute($token, $data['network'], $data['product_type']);

        if (! $reward) {
            return $this->invalid();
        }

        // Claiming is only a request. The customer is told the real outcome on the status page.
        return $this->protect(redirect()->to(RewardStatusUrl::for($reward)));
    }

    public function status(int $reward): Response
    {
        $row = CustomerReward::query()->find($reward);

        $visible = [
            CustomerReward::STATUS_CLAIMED,
            CustomerReward::STATUS_DELIVERING,
            CustomerReward::STATUS_DELIVERED,
            CustomerReward::STATUS_FAILED,
            CustomerReward::STATUS_UNKNOWN,
        ];

        if (! $row || ! in_array($row->status, $visible, true)) {
            return $this->invalid();
        }

        $inFlight = in_array($row->status, [CustomerReward::STATUS_CLAIMED, CustomerReward::STATUS_DELIVERING], true);
        $recent = $row->updated_at !== null && $row->updated_at->gt(now()->subSeconds(self::REFRESH_WINDOW));

        $state = match (true) {
            $row->status === CustomerReward::STATUS_DELIVERED => 'delivered',
            $row->status === CustomerReward::STATUS_FAILED => 'failed',
            $inFlight && $recent => 'sending',
            default => 'confirming',
        };

        return $this->protect(response()->view('rewards.claim.status', [
            'state' => $state,
            'amount' => $row->reward_amount,
            'maskedPhone' => $this->mask($row->phone),
            'network' => $row->network ? (config('rewards.networks')[$row->network] ?? strtoupper($row->network)) : null,
        ]));
    }

    private function find(string $token): ?CustomerReward
    {
        return CustomerReward::query()->where('claim_token_hash', hash('sha256', $token))->first();
    }

    private function mask(string $phone): string
    {
        return substr($phone, 0, 4).'****'.substr($phone, -3);
    }

    /** Rewards are switched off. Nothing is read or changed, so no link is used up. */
    private function unavailable(): Response
    {
        return $this->protect(response()->view('rewards.claim.unavailable', [], 503));
    }

    private function invalid(): Response
    {
        return $this->protect(response()->view('rewards.claim.invalid', [], 404));
    }

    private function protect(Response $response): Response
    {
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('Referrer-Policy', 'no-referrer');
        $response->headers->set('Cache-Control', 'no-store, private');

        return $response;
    }
}
