<?php

namespace App\DTOs;

use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Models\Order;

readonly class OrderDTO
{
    public function __construct(
        public int $id,
        public int $userId,
        public string $symbol,
        public OrderSide $side,
        public string $price,
        public string $amount,
        public string $filledAmount,
        public string $remainingAmount,
        public OrderStatus $status,
        public string $createdAt,
    ) {}

    public static function fromModel(Order $order): self
    {
        return new self(
            id: $order->id,
            userId: $order->user_id,
            symbol: $order->symbol,
            side: $order->side,
            price: $order->price,
            amount: $order->amount,
            filledAmount: $order->filled_amount,
            remainingAmount: bcsub($order->amount, $order->filled_amount, 8),
            status: $order->status,
            createdAt: $order->created_at->toIso8601String(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'symbol' => $this->symbol,
            'side' => $this->side->value,
            'price' => $this->price,
            'amount' => $this->amount,
            'filled_amount' => $this->filledAmount,
            'remaining_amount' => $this->remainingAmount,
            'status' => $this->status->value,
            'created_at' => $this->createdAt,
        ];
    }
}
