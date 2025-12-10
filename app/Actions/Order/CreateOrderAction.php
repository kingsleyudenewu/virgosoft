<?php

namespace App\Actions\Order;

use App\DTOs\CreateOrderDTO;
use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Events\OrderCreated;
use App\Models\Order;
use App\Models\User;
use App\Services\MatchingService;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;

class CreateOrderAction
{
    public function __construct(
        private readonly WalletService $walletService,
        private readonly MatchingService $matchingService,
    ) {}

    public function execute(CreateOrderDTO $dto): Order
    {
        return DB::transaction(function () use ($dto) {
            $user = User::findOrFail($dto->userId);
            $totalValue = $dto->totalValue();

            if ($dto->side === OrderSide::Buy) {
                $this->walletService->lockBalance($user, $totalValue);
                $lockedValue = $totalValue;
            } else {
                $this->walletService->lockAsset($user, $dto->symbol, $dto->amount);
                $lockedValue = $dto->amount;
            }

            $order = Order::create([
                'user_id' => $dto->userId,
                'symbol' => $dto->symbol,
                'side' => $dto->side,
                'price' => $dto->price,
                'amount' => $dto->amount,
                'filled_amount' => '0',
                'locked_value' => $lockedValue,
                'status' => OrderStatus::Open,
            ]);

            broadcast(new OrderCreated($order))->toOthers();

            $this->matchingService->matchOrder($order);

            return $order->fresh();
        });
    }
}
