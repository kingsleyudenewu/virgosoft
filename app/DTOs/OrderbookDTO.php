<?php

namespace App\DTOs;

use Illuminate\Support\Collection;

readonly class OrderbookDTO
{
    public function __construct(
        public string $symbol,
        public array $bids,
        public array $asks,
    ) {}

    public static function fromOrders(string $symbol, Collection $buyOrders, Collection $sellOrders): self
    {
        $bids = $buyOrders
            ->groupBy('price')
            ->map(fn ($orders, $price) => [
                'price' => $price,
                'amount' => $orders->sum(fn ($o) => bcsub($o->amount, $o->filled_amount, 8)),
                'count' => $orders->count(),
            ])
            ->sortByDesc('price')
            ->values()
            ->toArray();

        $asks = $sellOrders
            ->groupBy('price')
            ->map(fn ($orders, $price) => [
                'price' => $price,
                'amount' => $orders->sum(fn ($o) => bcsub($o->amount, $o->filled_amount, 8)),
                'count' => $orders->count(),
            ])
            ->sortBy('price')
            ->values()
            ->toArray();

        return new self(
            symbol: $symbol,
            bids: $bids,
            asks: $asks,
        );
    }

    public function toArray(): array
    {
        return [
            'symbol' => $this->symbol,
            'bids' => $this->bids,
            'asks' => $this->asks,
        ];
    }
}
