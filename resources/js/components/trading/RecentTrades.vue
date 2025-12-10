<script setup lang="ts">
import type { Trade } from '@/types/trading';

defineProps<{
    trades: Trade[];
    symbol: string;
}>();

const formatNumber = (value: string, decimals = 8) => {
    const num = parseFloat(value);
    return isNaN(num) ? '0' : num.toFixed(decimals);
};

const formatTime = (dateString: string) => {
    return new Date(dateString).toLocaleTimeString();
};
</script>

<template>
    <div class="bg-card rounded-lg border p-4">
        <h3 class="text-lg font-semibold mb-4">Recent Trades</h3>

        <div class="grid grid-cols-3 text-xs text-muted-foreground mb-2 px-2">
            <span>Price (USD)</span>
            <span class="text-right">Amount</span>
            <span class="text-right">Time</span>
        </div>

        <div class="space-y-0.5 max-h-80 overflow-y-auto">
            <div
                v-for="trade in trades"
                :key="trade.id"
                class="grid grid-cols-3 text-xs py-1 px-2"
            >
                <span class="text-green-500">{{ formatNumber(trade.price, 2) }}</span>
                <span class="text-right">{{ formatNumber(trade.amount, 4) }}</span>
                <span class="text-right text-muted-foreground">{{ formatTime(trade.created_at) }}</span>
            </div>
        </div>

        <div v-if="trades.length === 0" class="text-center text-muted-foreground py-8">
            No trades yet
        </div>
    </div>
</template>
