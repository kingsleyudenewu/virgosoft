<script setup lang="ts">
import { ref, onMounted, onUnmounted, watch, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import Orderbook from '@/components/trading/Orderbook.vue';
import OrderForm from '@/components/trading/OrderForm.vue';
import RecentTrades from '@/components/trading/RecentTrades.vue';
import WalletBalance from '@/components/trading/WalletBalance.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { useTrading } from '@/composables/useTrading';
import { useEcho } from '@/composables/useEcho';
import type { BreadcrumbItem } from '@/types';
import type { OrderSide, Order, Trade } from '@/types/trading';

const SYMBOLS = ['BTC', 'ETH'] as const;
type SymbolType = typeof SYMBOLS[number];

const currentSymbol = ref<SymbolType>('BTC');
const selectedPrice = ref<string>('');
const successMessage = ref<string>('');

const page = usePage();
const userId = computed(() => (page.props.auth as { user: { id: number } })?.user?.id);

const {
    profile,
    orderbook,
    userOrders,
    recentTrades,
    isLoading,
    error,
    fetchProfile,
    fetchOrderbook,
    fetchUserOrders,
    fetchRecentTrades,
    createOrder,
    cancelOrder,
    availableBalance,
    getAssetBalance,
    refreshAll,
    updateProfileFromEvent,
    updateOrderFromEvent,
    addTradeFromEvent,
} = useTrading(currentSymbol.value);

const { subscribeToOrderbook, subscribeToTrades, subscribeToUserChannel } = useEcho();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Trading', href: '/trading' },
];

let unsubscribeOrderbook: (() => void) | null = null;
let unsubscribeTrades: (() => void) | null = null;
let unsubscribeUser: (() => void) | null = null;

const handleSymbolChange = async (symbol: SymbolType) => {
    // Unsubscribe from old channels
    unsubscribeOrderbook?.();
    unsubscribeTrades?.();

    currentSymbol.value = symbol;
    selectedPrice.value = '';

    // Refresh data for new symbol
    await refreshAll(symbol);

    // Subscribe to new channels
    subscribeToChannels(symbol);
};

const handleOrderSubmit = async (side: OrderSide, price: string, amount: string) => {
    try {
        await createOrder(side, price, amount, currentSymbol.value);
        successMessage.value = `${side.toUpperCase()} order placed successfully!`;
        setTimeout(() => { successMessage.value = ''; }, 3000);
    } catch {
        // Error is handled in useTrading
    }
};

const handleCancelOrder = async (orderId: number) => {
    try {
        await cancelOrder(orderId);
        successMessage.value = 'Order cancelled successfully!';
        setTimeout(() => { successMessage.value = ''; }, 3000);
    } catch {
        // Error is handled in useTrading
    }
};

const handlePriceClick = (price: string) => {
    selectedPrice.value = price;
};

const refreshData = async () => {
    await Promise.all([
        fetchOrderbook(currentSymbol.value),
        fetchUserOrders(currentSymbol.value),
        fetchRecentTrades(currentSymbol.value),
    ]);
};

const subscribeToChannels = (symbol: string) => {
    // Subscribe to orderbook updates
    unsubscribeOrderbook = subscribeToOrderbook(symbol, {
        onOrderCreated: refreshData,
        onOrderUpdated: refreshData,
        onOrderCancelled: refreshData,
        onOrderMatched: (data: unknown) => {
            const matchData = data as { trade?: Trade };
            if (matchData.trade) {
                addTradeFromEvent(matchData.trade);
            }
            refreshData();
        },
    });

    // Subscribe to trades
    unsubscribeTrades = subscribeToTrades(symbol, (data: unknown) => {
        const tradeData = data as { trade?: Trade };
        if (tradeData.trade) {
            addTradeFromEvent(tradeData.trade);
        }
        fetchRecentTrades(currentSymbol.value);
    });
};

onMounted(async () => {
    await Promise.all([
        fetchProfile(),
        fetchOrderbook(currentSymbol.value),
        fetchUserOrders(currentSymbol.value),
        fetchRecentTrades(currentSymbol.value),
    ]);

    // Subscribe to symbol channels
    subscribeToChannels(currentSymbol.value);

    // Subscribe to user's private channel for real-time balance/order updates
    if (userId.value) {
        unsubscribeUser = subscribeToUserChannel(userId.value, {
            onOrderUpdated: (data: unknown) => {
                const orderData = data as { order?: Order };
                if (orderData.order) {
                    updateOrderFromEvent(orderData.order);
                }
            },
            onTradeExecuted: (data: unknown) => {
                const tradeData = data as { trade?: Trade };
                if (tradeData.trade) {
                    addTradeFromEvent(tradeData.trade);
                }
                // Refresh profile to get updated balances
                fetchProfile();
            },
        });
    }
});

onUnmounted(() => {
    unsubscribeOrderbook?.();
    unsubscribeTrades?.();
    unsubscribeUser?.();
});

// Watch for balance updates from private channel
watch(() => profile.value?.balance, () => {
    // Balance updated via real-time event
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <!-- Header with Symbol Selector -->
            <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
                <div>
                    <h1 class="text-2xl font-bold">{{ currentSymbol }}/USD Trading</h1>
                    <p class="text-muted-foreground">Place limit orders to buy or sell {{ currentSymbol }}</p>
                    <p class="text-xs text-muted-foreground mt-1">Commission: 1.5% per trade</p>
                </div>

                <!-- Symbol Selector -->
                <div class="flex gap-2">
                    <Button
                        v-for="sym in SYMBOLS"
                        :key="sym"
                        :variant="currentSymbol === sym ? 'default' : 'outline'"
                        @click="handleSymbolChange(sym)"
                    >
                        {{ sym }}/USD
                    </Button>
                </div>
            </div>

            <!-- Success Alert -->
            <Alert v-if="successMessage" class="mb-6 border-green-500 bg-green-50 dark:bg-green-950">
                <AlertDescription class="text-green-700 dark:text-green-300">{{ successMessage }}</AlertDescription>
            </Alert>

            <!-- Error Alert -->
            <Alert v-if="error" variant="destructive" class="mb-6">
                <AlertDescription>{{ error }}</AlertDescription>
            </Alert>

            <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
                <!-- Left Column: Wallet & Order Form -->
                <div class="lg:col-span-3 space-y-6">
                    <WalletBalance :profile="profile" />
                    <OrderForm
                        :symbol="currentSymbol"
                        :available-balance="availableBalance"
                        :available-asset="getAssetBalance(currentSymbol)"
                        :is-loading="isLoading"
                        :initial-price="selectedPrice"
                        @submit="handleOrderSubmit"
                    />
                </div>

                <!-- Middle Column: Orderbook -->
                <div class="lg:col-span-4">
                    <Orderbook
                        :orderbook="orderbook"
                        :on-price-click="handlePriceClick"
                    />
                </div>

                <!-- Right Column: Recent Trades -->
                <div class="lg:col-span-5">
                    <RecentTrades :trades="recentTrades" :symbol="currentSymbol" />
                </div>
            </div>

            <!-- Current Symbol Orders -->
            <div class="mt-6">
                <div class="bg-card rounded-lg border p-4">
                    <h3 class="text-lg font-semibold mb-4">My {{ currentSymbol }} Orders</h3>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-muted-foreground border-b">
                                    <th class="text-left py-2">Date</th>
                                    <th class="text-left py-2">Side</th>
                                    <th class="text-right py-2">Price</th>
                                    <th class="text-right py-2">Amount</th>
                                    <th class="text-right py-2">Filled</th>
                                    <th class="text-center py-2">Status</th>
                                    <th class="text-right py-2">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="order in userOrders.filter(o => o.symbol === currentSymbol)" :key="order.id" class="border-b last:border-0">
                                    <td class="py-2 text-xs text-muted-foreground">
                                        {{ new Date(order.created_at).toLocaleString() }}
                                    </td>
                                    <td class="py-2">
                                        <span :class="order.side === 'buy' ? 'text-green-500' : 'text-red-500'">
                                            {{ order.side.toUpperCase() }}
                                        </span>
                                    </td>
                                    <td class="text-right py-2">${{ parseFloat(order.price).toFixed(2) }}</td>
                                    <td class="text-right py-2">{{ parseFloat(order.amount).toFixed(4) }}</td>
                                    <td class="text-right py-2">{{ parseFloat(order.filled_amount).toFixed(4) }}</td>
                                    <td class="text-center py-2">
                                        <span :class="{
                                            'text-blue-500': order.status === 1,
                                            'text-green-500': order.status === 2,
                                            'text-muted-foreground': order.status === 3
                                        }">
                                            {{ order.status === 1 ? 'Open' : order.status === 2 ? 'Filled' : 'Cancelled' }}
                                        </span>
                                    </td>
                                    <td class="text-right py-2">
                                        <Button
                                            v-if="order.status === 1"
                                            variant="outline"
                                            size="sm"
                                            :disabled="isLoading"
                                            @click="handleCancelOrder(order.id)"
                                        >
                                            Cancel
                                        </Button>
                                    </td>
                                </tr>
                                <tr v-if="userOrders.filter(o => o.symbol === currentSymbol).length === 0">
                                    <td colspan="7" class="text-center py-8 text-muted-foreground">
                                        No {{ currentSymbol }} orders yet
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
