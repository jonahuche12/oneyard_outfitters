<?php

namespace App\Http\Controllers;

use App\Support\Notifications\NotificationFeed;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class NotificationFeedController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $items = NotificationFeed::forUser($request->user());

        return response()->json(['count' => count($items), 'items' => $items])->header('Cache-Control', 'no-store, private');
    }
}
