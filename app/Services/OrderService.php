<?php

namespace App\Services;

use App\DTOs\OrderbookDTO;
use App\DTOs\OrderDTO;
use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Support\Collection;

class OrderService
{
    public function getOpenOrders(string $symbol): Collection
    {
        return Order::query()
            ->forSymbol($symbol)
            ->open()
            ->orderBy('created_at', 'asc')
            ->get();
    }

    public function getOrderbook(string $symbol): OrderbookDTO
    {
        $buyOrders = Order::query()
            ->forSymbol($symbol)
            ->open()
            ->buyOrders()
            ->get();

        $sellOrders = Order::query()
            ->forSymbol($symbol)
            ->open()
            ->sellOrders()
            ->get();

        return OrderbookDTO::fromOrders($symbol, $buyOrders, $sellOrders);
    }

    public function getUserOrders(User $user, ?string $symbol = null, ?OrderStatus $status = null): Collection
    {
        $query = $user->orders();

        if ($symbol) {
            $query->forSymbol($symbol);
        }

        if ($status) {
            $query->where('status', $status);
        }

        return $query->orderBy('created_at', 'desc')->get();
    }

    public function findMatchingOrders(Order $order): Collection
    {
        $query = Order::query()
            ->forSymbol($order->symbol)
            ->open()
            ->where('user_id', '!=', $order->user_id);

        if ($order->isBuy()) {
            $query->sellOrders()
                ->where('price', '<=', $order->price)
                ->orderBy('price', 'asc')
                ->orderBy('created_at', 'asc');
        } else {
            $query->buyOrders()
                ->where('price', '>=', $order->price)
                ->orderBy('price', 'desc')
                ->orderBy('created_at', 'asc');
        }

        return $query->get();
    }

    public function toDTO(Order $order): OrderDTO
    {
        return OrderDTO::fromModel($order);
    }

    public function toDTOCollection(Collection $orders): array
    {
        return $orders->map(fn (Order $order) => $this->toDTO($order)->toArray())->toArray();
    }
}
