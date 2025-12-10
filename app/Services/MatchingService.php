<?php

namespace App\Services;

use App\Events\OrderMatched;
use App\Events\OrderUpdated;
use App\Events\TradeExecuted;
use App\Events\BalanceUpdated;
use App\Models\Order;
use App\Models\Trade;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class MatchingService
{
    public const COMMISSION_RATE = '0.015'; // 1.5%

    public function __construct(
        private readonly OrderService $orderService,
        private readonly WalletService $walletService,
    ) {}

    public function matchOrder(Order $order): Collection
    {
        $trades = collect();

        if (!$order->isOpen()) {
            return $trades;
        }

        $matchingOrders = $this->orderService->findMatchingOrders($order);

        foreach ($matchingOrders as $counterOrder) {
            if (!$order->isOpen()) {
                break;
            }

            $trade = $this->executeTrade($order, $counterOrder);

            if ($trade) {
                $trades->push($trade);
            }
        }

        return $trades;
    }

    private function executeTrade(Order $takerOrder, Order $makerOrder): ?Trade
    {
        return DB::transaction(function () use ($takerOrder, $makerOrder) {
            // Lock rows for update to prevent race conditions
            $takerOrder = Order::lockForUpdate()->find($takerOrder->id);
            $makerOrder = Order::lockForUpdate()->find($makerOrder->id);

            if (!$takerOrder || !$makerOrder) {
                return null;
            }

            if (!$takerOrder->isOpen() || !$makerOrder->isOpen()) {
                return null;
            }

            $takerRemaining = $takerOrder->remaining_amount;
            $makerRemaining = $makerOrder->remaining_amount;

            // Determine trade amount (minimum of both remaining amounts)
            $tradeAmount = bccomp($takerRemaining, $makerRemaining, 8) <= 0
                ? $takerRemaining
                : $makerRemaining;

            if (bccomp($tradeAmount, '0', 8) <= 0) {
                return null;
            }

            // Use maker's price (price-time priority)
            $tradePrice = $makerOrder->price;
            $tradeTotal = bcmul($tradePrice, $tradeAmount, 8);

            // Calculate commission (1.5% of USD value)
            $commission = bcmul($tradeTotal, self::COMMISSION_RATE, 8);

            // Identify buyer and seller
            $buyOrder = $takerOrder->isBuy() ? $takerOrder : $makerOrder;
            $sellOrder = $takerOrder->isSell() ? $takerOrder : $makerOrder;

            // Lock users for update
            $buyer = User::lockForUpdate()->find($buyOrder->user_id);
            $seller = User::lockForUpdate()->find($sellOrder->user_id);

            if (!$buyer || !$seller) {
                return null;
            }

            // Transfer asset from seller to buyer
            $this->walletService->transferAsset($seller, $buyer, $takerOrder->symbol, $tradeAmount);

            // Settle USD balances with commission
            $this->settleBalancesWithCommission(
                $buyOrder,
                $sellOrder,
                $buyer,
                $seller,
                $tradeTotal,
                $tradePrice,
                $tradeAmount,
                $commission
            );

            // Update order fill amounts
            $takerOrder->fillOrder($tradeAmount);
            $makerOrder->fillOrder($tradeAmount);

            // Create trade record
            $trade = Trade::create([
                'symbol' => $takerOrder->symbol,
                'buy_order_id' => $buyOrder->id,
                'sell_order_id' => $sellOrder->id,
                'buyer_id' => $buyer->id,
                'seller_id' => $seller->id,
                'price' => $tradePrice,
                'amount' => $tradeAmount,
                'total' => $tradeTotal,
                'commission' => $commission,
            ]);

            // Log the trade for auditing
            Log::info('Trade executed', [
                'trade_id' => $trade->id,
                'symbol' => $trade->symbol,
                'price' => $tradePrice,
                'amount' => $tradeAmount,
                'total' => $tradeTotal,
                'commission' => $commission,
                'buyer_id' => $buyer->id,
                'seller_id' => $seller->id,
            ]);

            // Broadcast events to private channels
            $this->broadcastEvents($trade, $takerOrder, $makerOrder, $buyer, $seller);

            return $trade;
        });
    }

    private function settleBalancesWithCommission(
        Order $buyOrder,
        Order $sellOrder,
        User $buyer,
        User $seller,
        string $tradeTotal,
        string $tradePrice,
        string $tradeAmount,
        string $commission
    ): void {
        // Seller receives: trade total minus commission
        $sellerReceives = bcsub($tradeTotal, $commission, 8);
        $seller->creditBalance($sellerReceives);

        // Handle price difference refund for buyer
        // If buyer's limit price > execution price, refund the difference
        if (bccomp($buyOrder->price, $tradePrice, 8) > 0) {
            $expectedTotal = bcmul($buyOrder->price, $tradeAmount, 8);
            $actualTotal = $tradeTotal;
            $refund = bcsub($expectedTotal, $actualTotal, 8);

            if (bccomp($refund, '0', 8) > 0) {
                $buyer->creditBalance($refund);

                // Update locked value on buy order
                $buyOrder->locked_value = bcsub($buyOrder->locked_value, $refund, 8);
                $buyOrder->save();
            }
        }

        // Note: Commission is already accounted for because:
        // - Buyer locked: price * amount (at their limit price)
        // - Actual cost: tradePrice * amount
        // - Commission is deducted from seller's proceeds
    }

    private function broadcastEvents(
        Trade $trade,
        Order $takerOrder,
        Order $makerOrder,
        User $buyer,
        User $seller
    ): void {
        // Broadcast trade to public channel
        broadcast(new TradeExecuted($trade));

        // Broadcast order updates to both users via private channels
        broadcast(new OrderUpdated($takerOrder));
        broadcast(new OrderUpdated($makerOrder));

        // Broadcast balance updates to both users
        broadcast(new BalanceUpdated($buyer));
        broadcast(new BalanceUpdated($seller));

        // Broadcast orderbook update
        broadcast(new OrderMatched($takerOrder->symbol, $trade));
    }
}
