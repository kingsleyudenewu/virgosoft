<?php

namespace App\DTOs;

use App\Enums\OrderSide;

readonly class CreateOrderDTO
{
    public function __construct(
        public int $userId,
        public string $symbol,
        public OrderSide $side,
        public string $price,
        public string $amount,
    ) {}

    public static function fromArray(array $data): self
    {
        return new self(
            userId: $data['user_id'],
            symbol: strtoupper($data['symbol']),
            side: OrderSide::from($data['side']),
            price: $data['price'],
            amount: $data['amount'],
        );
    }

    public function totalValue(): string
    {
        return bcmul($this->price, $this->amount, 8);
    }
}
