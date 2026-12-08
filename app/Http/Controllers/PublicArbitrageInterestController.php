<?php

namespace App\Http\Controllers;

use App\Actions\Arbitrage\SubmitArbitrageInterest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PublicArbitrageInterestController extends Controller
{
    public function store(Request $request, SubmitArbitrageInterest $action): JsonResponse
    {
        // Honeypot: real visitors never see or fill this field. Bots get a
        // normal-looking success and nothing is stored.
        if (trim((string) $request->input('website', '')) !== '') {
            return response()->json(['message' => 'Thank you. Your interest has been received.'], 201);
        }

        $action->execute($request->only(['full_name', 'email', 'whatsapp']), $request->ip());

        return response()->json(['message' => 'Thank you. Your interest has been received.'], 201);
    }
}
