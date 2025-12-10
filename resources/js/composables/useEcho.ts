import { onMounted, onUnmounted } from 'vue';
import Echo from '@/echo';

export function useEcho() {
    const subscribeToOrderbook = (symbol: string, callbacks: {
        onOrderCreated?: (data: unknown) => void;
        onOrderUpdated?: (data: unknown) => void;
        onOrderCancelled?: (data: unknown) => void;
        onOrderMatched?: (data: unknown) => void;
    }) => {
        const channel = Echo.channel(`orderbook.${symbol.toUpperCase()}`);

        if (callbacks.onOrderCreated) {
            channel.listen('.order.created', callbacks.onOrderCreated);
        }
        if (callbacks.onOrderUpdated) {
            channel.listen('.order.updated', callbacks.onOrderUpdated);
        }
        if (callbacks.onOrderCancelled) {
            channel.listen('.order.cancelled', callbacks.onOrderCancelled);
        }
        if (callbacks.onOrderMatched) {
            channel.listen('.order.matched', callbacks.onOrderMatched);
        }

        return () => {
            Echo.leave(`orderbook.${symbol.toUpperCase()}`);
        };
    };

    const subscribeToTrades = (symbol: string, callback: (data: unknown) => void) => {
        Echo.channel(`trades.${symbol.toUpperCase()}`)
            .listen('.trade.executed', callback);

        return () => {
            Echo.leave(`trades.${symbol.toUpperCase()}`);
        };
    };

    const subscribeToUserChannel = (userId: number, callbacks: {
        onOrderUpdated?: (data: unknown) => void;
        onTradeExecuted?: (data: unknown) => void;
        onBalanceUpdated?: (data: unknown) => void;
        onOrderMatched?: (data: unknown) => void;
    }) => {
        const channel = Echo.private(`user.${userId}`);

        if (callbacks.onOrderUpdated) {
            channel.listen('.order.updated', callbacks.onOrderUpdated);
        }
        if (callbacks.onTradeExecuted) {
            channel.listen('.trade.executed', callbacks.onTradeExecuted);
        }
        if (callbacks.onBalanceUpdated) {
            channel.listen('.balance.updated', callbacks.onBalanceUpdated);
        }
        if (callbacks.onOrderMatched) {
            channel.listen('.order.matched', callbacks.onOrderMatched);
        }

        return () => {
            Echo.leave(`user.${userId}`);
        };
    };

    return {
        subscribeToOrderbook,
        subscribeToTrades,
        subscribeToUserChannel,
    };
}

export function useOrderbookSubscription(symbol: string, onUpdate: () => void) {
    let unsubscribe: (() => void) | null = null;
    const { subscribeToOrderbook } = useEcho();

    onMounted(() => {
        unsubscribe = subscribeToOrderbook(symbol, {
            onOrderCreated: onUpdate,
            onOrderUpdated: onUpdate,
            onOrderCancelled: onUpdate,
            onOrderMatched: onUpdate,
        });
    });

    onUnmounted(() => {
        unsubscribe?.();
    });
}
