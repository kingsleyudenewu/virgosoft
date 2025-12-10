<?php

namespace App\Http\Controllers\Api;

use App\Actions\Order\CancelOrderAction;
use App\Actions\Order\CreateOrderAction;
use App\Actions\Order\GetOrderbookAction;
use App\DTOs\OrderDTO;
use App\Exceptions\InsufficientAssetException;
use App\Exceptions\InsufficientBalanceException;
use App\Exceptions\OrderException;
use App\Http\Controllers\Controller;
use App\Http\Requests\CreateOrderRequest;
use App\Models\Order;
use App\Services\OrderService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    public function __construct(
        private readonly OrderService $orderService,
        private readonly GetOrderbookAction $getOrderbookAction,
        private readonly CreateOrderAction $createOrderAction,
        private readonly CancelOrderAction $cancelOrderAction,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'symbol' => ['required', 'string', 'max:10'],
        ]);

        $orderbook = $this->getOrderbookAction->execute($request->input('symbol'));

        return response()->json([
            'success' => true,
            'data' => $orderbook->toArray(),
        ]);
    }

    public function store(CreateOrderRequest $request): JsonResponse
    {
        try {
            $order = $this->createOrderAction->execute($request->toDTO());

            return response()->json([
                'success' => true,
                'message' => 'Order created successfully',
                'data' => OrderDTO::fromModel($order)->toArray(),
            ], 201);
        } catch (InsufficientBalanceException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        } catch (InsufficientAssetException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function cancel(Request $request, Order $order): JsonResponse
    {
        try {
            $order = $this->cancelOrderAction->execute($order, $request->user());

            return response()->json([
                'success' => true,
                'message' => 'Order cancelled successfully',
                'data' => OrderDTO::fromModel($order)->toArray(),
            ]);
        } catch (OrderException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function userOrders(Request $request): JsonResponse
    {
        $orders = $this->orderService->getUserOrders(
            $request->user(),
            $request->input('symbol'),
        );

        return response()->json([
            'success' => true,
            'data' => $this->orderService->toDTOCollection($orders),
        ]);
    }
}
