<?php

namespace App\Http\Controllers\Api;

use App\DTOs\TradeDTO;
use App\Http\Controllers\Controller;
use App\Models\Trade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TradeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'symbol' => ['nullable', 'string', 'max:10'],
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = Trade::query()
            ->orderBy('created_at', 'desc')
            ->limit($request->input('limit', 50));

        if ($symbol = $request->input('symbol')) {
            $query->where('symbol', strtoupper($symbol));
        }

        $trades = $query->get();

        return response()->json([
            'success' => true,
            'data' => $trades->map(fn (Trade $trade) => TradeDTO::fromModel($trade)->toArray())->toArray(),
        ]);
    }

    public function userTrades(Request $request): JsonResponse
    {
        $user = $request->user();

        $trades = Trade::query()
            ->where(function ($query) use ($user) {
                $query->where('buyer_id', $user->id)
                    ->orWhere('seller_id', $user->id);
            })
            ->orderBy('created_at', 'desc')
            ->limit(100)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $trades->map(fn (Trade $trade) => TradeDTO::fromModel($trade)->toArray())->toArray(),
        ]);
    }
}
