<?php

namespace App\Http\Controllers;

use App\Actions\Rewards\ClaimSaleReward;
use App\Models\CustomerReward;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class PublicRewardClaimController extends Controller
{
    public function show(string $token): Response
    {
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
        $data = $request->validate([
            'network' => ['required', Rule::in(array_keys(config('rewards.networks')))],
            'product_type' => ['required', Rule::in(config('rewards.products'))],
        ]);

        $reward = app(ClaimSaleReward::class)->execute($token, $data['network'], $data['product_type']);

        if (! $reward) {
            return $this->invalid();
        }

        return $this->protect(response()->view('rewards.claim.done', [
            'amount' => $reward->reward_amount,
            'maskedPhone' => $this->mask($reward->phone),
            'network' => config('rewards.networks')[$data['network']],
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

    private function invalid(): Response
    {
        return $this->protect(response()->view('rewards.claim.invalid', [], 404));
    }

    private function protect(Response $response): Response
    {
        return $response
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('Cache-Control', 'no-store, private');
    }
}
