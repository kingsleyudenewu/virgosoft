<?php

namespace App\Actions\Order;

use App\Enums\OrderSide;
use App\Events\OrderCancelled;
use App\Exceptions\OrderException;
use App\Models\Order;
use App\Models\User;
use App\Services\WalletService;
use Illuminate\Support\Facades\DB;

class CancelOrderAction
{
    public function __construct(
        private readonly WalletService $walletService,
    ) {}

    public function execute(Order $order, User $user): Order
    {
        if ($order->user_id !== $user->id) {
            throw OrderException::unauthorized();
        }

        if (!$order->isOpen()) {
            throw OrderException::cannotCancel();
        }

        return DB::transaction(function () use ($order, $user) {
            $order->refresh();

            if (!$order->isOpen()) {
                throw OrderException::cannotCancel();
            }

            $remainingAmount = $order->remaining_amount;

            if ($order->side === OrderSide::Buy) {
                $refundAmount = bcmul($order->price, $remainingAmount, 8);
                $this->walletService->unlockBalance($user, $refundAmount);
            } else {
                $this->walletService->unlockAsset($user, $order->symbol, $remainingAmount);
            }

            $order->cancel();

            broadcast(new OrderCancelled($order))->toOthers();

            return $order;
        });
    }
}
