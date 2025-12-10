<?php

namespace App\Actions\Order;

use App\DTOs\OrderbookDTO;
use App\Services\OrderService;

class GetOrderbookAction
{
    public function __construct(
        private readonly OrderService $orderService,
    ) {}

    public function execute(string $symbol): OrderbookDTO
    {
        return $this->orderService->getOrderbook(strtoupper($symbol));
    }
}
