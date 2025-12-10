<script setup lang="ts">
import { ref, onMounted, onUnmounted, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/layouts/AppLayout.vue';
import WalletBalance from '@/components/trading/WalletBalance.vue';
import Orderbook from '@/components/trading/Orderbook.vue';
import { Alert, AlertDescription } from '@/components/ui/alert';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { useTrading } from '@/composables/useTrading';
import { useEcho } from '@/composables/useEcho';
import type { BreadcrumbItem } from '@/types';
import type { Order, Trade } from '@/types/trading';

const SYMBOLS = ['BTC', 'ETH', 'ALL'] as const;
type SymbolFilter = typeof SYMBOLS[number];

const STATUSES = [
    { value: 'all', label: 'All' },
    { value: '1', label: 'Open' },
    { value: '2', label: 'Filled' },
    { value: '3', label: 'Cancelled' },
] as const;

const SIDES = [
    { value: 'all', label: 'All' },
    { value: 'buy', label: 'Buy' },
    { value: 'sell', label: 'Sell' },
] as const;

const symbolFilter = ref<SymbolFilter>('ALL');
const statusFilter = ref<string>('all');
const sideFilter = ref<string>('all');
const successMessage = ref<string>('');
const orderbookSymbol = ref<'BTC' | 'ETH'>('BTC');

const page = usePage();
const userId = computed(() => (page.props.auth as { user: { id: number } })?.user?.id);

const {
    profile,
    orderbook,
    userOrders,
    isLoading,
    error,
    fetchProfile,
    fetchOrderbook,
    fetchAllUserOrders,
    cancelOrder,
    updateProfileFromEvent,
    updateOrderFromEvent,
    addTradeFromEvent,
} = useTrading('BTC');

const { subscribeToOrderbook, subscribeToUserChannel } = useEcho();

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Orders', href: '/orders' },
];

let unsubscribeOrderbook: (() => void) | null = null;
let unsubscribeUser: (() => void) | null = null;

// Filtered orders based on selected filters
const filteredOrders = computed(() => {
    return userOrders.value.filter(order => {
        // Symbol filter
        if (symbolFilter.value !== 'ALL' && order.symbol !== symbolFilter.value) {
            return false;
        }

        // Status filter
        if (statusFilter.value !== 'all' && order.status !== parseInt(statusFilter.value)) {
            return false;
        }

        // Side filter
        if (sideFilter.value !== 'all' && order.side !== sideFilter.value) {
            return false;
        }

        return true;
    });
});

// Order statistics
const orderStats = computed(() => {
    const orders = userOrders.value;
    return {
        total: orders.length,
        open: orders.filter(o => o.status === 1).length,
        filled: orders.filter(o => o.status === 2).length,
        cancelled: orders.filter(o => o.status === 3).length,
    };
});

const handleCancelOrder = async (orderId: number) => {
    try {
        await cancelOrder(orderId);
        successMessage.value = 'Order cancelled successfully!';
        setTimeout(() => { successMessage.value = ''; }, 3000);
        await fetchAllUserOrders();
    } catch {
        // Error is handled in useTrading
    }
};

const handleOrderbookSymbolChange = async (symbol: 'BTC' | 'ETH') => {
    orderbookSymbol.value = symbol;
    await fetchOrderbook(symbol);

    // Resubscribe to new symbol's orderbook
    unsubscribeOrderbook?.();
    unsubscribeOrderbook = subscribeToOrderbook(symbol, {
        onOrderCreated: () => fetchOrderbook(orderbookSymbol.value),
        onOrderUpdated: () => fetchOrderbook(orderbookSymbol.value),
        onOrderCancelled: () => fetchOrderbook(orderbookSymbol.value),
        onOrderMatched: () => fetchOrderbook(orderbookSymbol.value),
    });
};

const getStatusLabel = (status: number) => {
    switch (status) {
        case 1: return 'Open';
        case 2: return 'Filled';
        case 3: return 'Cancelled';
        default: return 'Unknown';
    }
};

const getStatusClass = (status: number) => {
    switch (status) {
        case 1: return 'bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200';
        case 2: return 'bg-green-100 text-green-800 dark:bg-green-900 dark:text-green-200';
        case 3: return 'bg-gray-100 text-gray-800 dark:bg-gray-800 dark:text-gray-200';
        default: return '';
    }
};

onMounted(async () => {
    await Promise.all([
        fetchProfile(),
        fetchAllUserOrders(),
        fetchOrderbook(orderbookSymbol.value),
    ]);

    // Subscribe to orderbook
    unsubscribeOrderbook = subscribeToOrderbook(orderbookSymbol.value, {
        onOrderCreated: () => fetchOrderbook(orderbookSymbol.value),
        onOrderUpdated: () => fetchOrderbook(orderbookSymbol.value),
        onOrderCancelled: () => fetchOrderbook(orderbookSymbol.value),
        onOrderMatched: () => fetchOrderbook(orderbookSymbol.value),
    });

    // Subscribe to user's private channel
    if (userId.value) {
        unsubscribeUser = subscribeToUserChannel(userId.value, {
            onOrderUpdated: (data: unknown) => {
                const orderData = data as { order?: Order };
                if (orderData.order) {
                    updateOrderFromEvent(orderData.order);
                }
                fetchAllUserOrders();
            },
            onTradeExecuted: (data: unknown) => {
                const tradeData = data as { trade?: Trade };
                if (tradeData.trade) {
                    addTradeFromEvent(tradeData.trade);
                }
                fetchProfile();
                fetchAllUserOrders();
            },
        });
    }
});

onUnmounted(() => {
    unsubscribeOrderbook?.();
    unsubscribeUser?.();
});
</script>

<template>
    <AppLayout :breadcrumbs="breadcrumbs">
        <div class="p-6">
            <div class="mb-6">
                <h1 class="text-2xl font-bold">Orders & Wallet Overview</h1>
                <p class="text-muted-foreground">View your wallet balances and order history</p>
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
                <!-- Left Column: Wallet -->
                <div class="lg:col-span-4 space-y-6">
                    <WalletBalance :profile="profile" />

                    <!-- Order Statistics -->
                    <div class="bg-card rounded-lg border p-4">
                        <h3 class="text-lg font-semibold mb-4">Order Statistics</h3>
                        <div class="grid grid-cols-2 gap-4">
                            <div class="text-center p-3 bg-muted rounded-lg">
                                <div class="text-2xl font-bold">{{ orderStats.total }}</div>
                                <div class="text-sm text-muted-foreground">Total Orders</div>
                            </div>
                            <div class="text-center p-3 bg-blue-50 dark:bg-blue-950 rounded-lg">
                                <div class="text-2xl font-bold text-blue-600">{{ orderStats.open }}</div>
                                <div class="text-sm text-muted-foreground">Open</div>
                            </div>
                            <div class="text-center p-3 bg-green-50 dark:bg-green-950 rounded-lg">
                                <div class="text-2xl font-bold text-green-600">{{ orderStats.filled }}</div>
                                <div class="text-sm text-muted-foreground">Filled</div>
                            </div>
                            <div class="text-center p-3 bg-gray-50 dark:bg-gray-900 rounded-lg">
                                <div class="text-2xl font-bold text-gray-600">{{ orderStats.cancelled }}</div>
                                <div class="text-sm text-muted-foreground">Cancelled</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Orderbook -->
                <div class="lg:col-span-8">
                    <div class="bg-card rounded-lg border p-4">
                        <div class="flex items-center justify-between mb-4">
                            <h3 class="text-lg font-semibold">Live Orderbook</h3>
                            <div class="flex gap-2">
                                <Button
                                    v-for="sym in ['BTC', 'ETH'] as const"
                                    :key="sym"
                                    :variant="orderbookSymbol === sym ? 'default' : 'outline'"
                                    size="sm"
                                    @click="handleOrderbookSymbolChange(sym)"
                                >
                                    {{ sym }}
                                </Button>
                            </div>
                        </div>
                        <Orderbook :orderbook="orderbook" />
                    </div>
                </div>
            </div>

            <!-- Orders Table with Filters -->
            <div class="mt-6">
                <div class="bg-card rounded-lg border p-4">
                    <h3 class="text-lg font-semibold mb-4">All Orders</h3>

                    <!-- Filters -->
                    <div class="flex flex-wrap gap-4 mb-4 p-4 bg-muted rounded-lg">
                        <div>
                            <label class="text-sm text-muted-foreground mb-1 block">Symbol</label>
                            <div class="flex gap-1">
                                <Button
                                    v-for="sym in SYMBOLS"
                                    :key="sym"
                                    :variant="symbolFilter === sym ? 'default' : 'outline'"
                                    size="sm"
                                    @click="symbolFilter = sym"
                                >
                                    {{ sym }}
                                </Button>
                            </div>
                        </div>

                        <div>
                            <label class="text-sm text-muted-foreground mb-1 block">Status</label>
                            <div class="flex gap-1">
                                <Button
                                    v-for="status in STATUSES"
                                    :key="status.value"
                                    :variant="statusFilter === status.value ? 'default' : 'outline'"
                                    size="sm"
                                    @click="statusFilter = status.value"
                                >
                                    {{ status.label }}
                                </Button>
                            </div>
                        </div>

                        <div>
                            <label class="text-sm text-muted-foreground mb-1 block">Side</label>
                            <div class="flex gap-1">
                                <Button
                                    v-for="side in SIDES"
                                    :key="side.value"
                                    :variant="sideFilter === side.value ? 'default' : 'outline'"
                                    size="sm"
                                    @click="sideFilter = side.value"
                                >
                                    {{ side.label }}
                                </Button>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-muted-foreground border-b">
                                    <th class="text-left py-3 px-2">Date</th>
                                    <th class="text-left py-3 px-2">Symbol</th>
                                    <th class="text-left py-3 px-2">Side</th>
                                    <th class="text-right py-3 px-2">Price</th>
                                    <th class="text-right py-3 px-2">Amount</th>
                                    <th class="text-right py-3 px-2">Filled</th>
                                    <th class="text-right py-3 px-2">Total (USD)</th>
                                    <th class="text-center py-3 px-2">Status</th>
                                    <th class="text-right py-3 px-2">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr v-for="order in filteredOrders" :key="order.id" class="border-b last:border-0 hover:bg-muted/50">
                                    <td class="py-3 px-2 text-xs text-muted-foreground">
                                        {{ new Date(order.created_at).toLocaleString() }}
                                    </td>
                                    <td class="py-3 px-2 font-medium">{{ order.symbol }}</td>
                                    <td class="py-3 px-2">
                                        <span :class="order.side === 'buy' ? 'text-green-500 font-medium' : 'text-red-500 font-medium'">
                                            {{ order.side.toUpperCase() }}
                                        </span>
                                    </td>
                                    <td class="text-right py-3 px-2">${{ parseFloat(order.price).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</td>
                                    <td class="text-right py-3 px-2">{{ parseFloat(order.amount).toFixed(6) }}</td>
                                    <td class="text-right py-3 px-2">{{ parseFloat(order.filled_amount).toFixed(6) }}</td>
                                    <td class="text-right py-3 px-2">${{ (parseFloat(order.price) * parseFloat(order.amount)).toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) }}</td>
                                    <td class="text-center py-3 px-2">
                                        <span :class="['px-2 py-1 rounded-full text-xs font-medium', getStatusClass(order.status)]">
                                            {{ getStatusLabel(order.status) }}
                                        </span>
                                    </td>
                                    <td class="text-right py-3 px-2">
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
                                <tr v-if="filteredOrders.length === 0">
                                    <td colspan="9" class="text-center py-8 text-muted-foreground">
                                        No orders found matching the selected filters
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4 text-sm text-muted-foreground">
                        Showing {{ filteredOrders.length }} of {{ userOrders.length }} orders
                    </div>
                </div>
            </div>
        </div>
    </AppLayout>
</template>
