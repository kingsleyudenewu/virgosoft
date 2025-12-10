<?php

namespace App\DTOs;

use App\Models\Trade;

readonly class TradeDTO
{
    public function __construct(
        public int $id,
        public string $symbol,
        public int $buyOrderId,
        public int $sellOrderId,
        public int $buyerId,
        public int $sellerId,
        public string $price,
        public string $amount,
        public string $total,
        public string $commission,
        public string $createdAt,
    ) {}

    public static function fromModel(Trade $trade): self
    {
        return new self(
            id: $trade->id,
            symbol: $trade->symbol,
            buyOrderId: $trade->buy_order_id,
            sellOrderId: $trade->sell_order_id,
            buyerId: $trade->buyer_id,
            sellerId: $trade->seller_id,
            price: $trade->price,
            amount: $trade->amount,
            total: $trade->total,
            commission: $trade->commission ?? '0',
            createdAt: $trade->created_at->toIso8601String(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'symbol' => $this->symbol,
            'buy_order_id' => $this->buyOrderId,
            'sell_order_id' => $this->sellOrderId,
            'buyer_id' => $this->buyerId,
            'seller_id' => $this->sellerId,
            'price' => $this->price,
            'amount' => $this->amount,
            'total' => $this->total,
            'commission' => $this->commission,
            'created_at' => $this->createdAt,
        ];
    }
}
