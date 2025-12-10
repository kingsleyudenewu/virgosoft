<script setup lang="ts">
import { computed } from 'vue';
import type { Orderbook } from '@/types/trading';

const props = defineProps<{
    orderbook: Orderbook | null;
    onPriceClick?: (price: string) => void;
}>();

const formatNumber = (value: string | number, decimals = 8) => {
    const num = typeof value === 'string' ? parseFloat(value) : value;
    return num.toFixed(decimals);
};

const maxAskAmount = computed(() => {
    if (!props.orderbook?.asks.length) return 1;
    return Math.max(...props.orderbook.asks.map(a => parseFloat(String(a.amount))));
});

const maxBidAmount = computed(() => {
    if (!props.orderbook?.bids.length) return 1;
    return Math.max(...props.orderbook.bids.map(b => parseFloat(String(b.amount))));
});

const handlePriceClick = (price: string) => {
    props.onPriceClick?.(price);
};
</script>

<template>
    <div class="bg-card rounded-lg border p-4">
        <h3 class="text-lg font-semibold mb-4">Order Book</h3>

        <div class="grid grid-cols-3 text-xs text-muted-foreground mb-2 px-2">
            <span>Price (USD)</span>
            <span class="text-right">Amount</span>
            <span class="text-right">Total</span>
        </div>

        <!-- Asks (Sell orders) - sorted low to high, displayed high to low -->
        <div class="space-y-0.5 mb-2">
            <div
                v-for="ask in orderbook?.asks.slice().reverse().slice(0, 10)"
                :key="`ask-${ask.price}`"
                class="relative grid grid-cols-3 text-xs py-1 px-2 cursor-pointer hover:bg-muted/50 rounded"
                @click="handlePriceClick(ask.price)"
            >
                <div
                    class="absolute inset-0 bg-red-500/10 rounded"
                    :style="{ width: `${(parseFloat(String(ask.amount)) / maxAskAmount) * 100}%`, right: 0, left: 'auto' }"
                />
                <span class="text-red-500 relative z-10">{{ formatNumber(ask.price, 2) }}</span>
                <span class="text-right relative z-10">{{ formatNumber(ask.amount, 4) }}</span>
                <span class="text-right text-muted-foreground relative z-10">
                    {{ formatNumber(parseFloat(ask.price) * parseFloat(String(ask.amount)), 2) }}
                </span>
            </div>
        </div>

        <!-- Spread -->
        <div class="text-center py-2 border-y text-sm">
            <span v-if="orderbook?.asks[0] && orderbook?.bids[0]" class="text-muted-foreground">
                Spread: {{ formatNumber(parseFloat(orderbook.asks[0].price) - parseFloat(orderbook.bids[0].price), 2) }}
            </span>
        </div>

        <!-- Bids (Buy orders) - sorted high to low -->
        <div class="space-y-0.5 mt-2">
            <div
                v-for="bid in orderbook?.bids.slice(0, 10)"
                :key="`bid-${bid.price}`"
                class="relative grid grid-cols-3 text-xs py-1 px-2 cursor-pointer hover:bg-muted/50 rounded"
                @click="handlePriceClick(bid.price)"
            >
                <div
                    class="absolute inset-0 bg-green-500/10 rounded"
                    :style="{ width: `${(parseFloat(String(bid.amount)) / maxBidAmount) * 100}%`, right: 0, left: 'auto' }"
                />
                <span class="text-green-500 relative z-10">{{ formatNumber(bid.price, 2) }}</span>
                <span class="text-right relative z-10">{{ formatNumber(bid.amount, 4) }}</span>
                <span class="text-right text-muted-foreground relative z-10">
                    {{ formatNumber(parseFloat(bid.price) * parseFloat(String(bid.amount)), 2) }}
                </span>
            </div>
        </div>

        <div v-if="!orderbook?.asks.length && !orderbook?.bids.length" class="text-center text-muted-foreground py-8">
            No orders yet
        </div>
    </div>
</template>
