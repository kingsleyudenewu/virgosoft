<script setup lang="ts">
import { ref, computed, watch } from 'vue';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { OrderSide } from '@/types/trading';

const COMMISSION_RATE = 0.015; // 1.5%

const props = defineProps<{
    symbol: string;
    availableBalance: string;
    availableAsset: string;
    isLoading: boolean;
    initialPrice?: string;
}>();

const emit = defineEmits<{
    submit: [side: OrderSide, price: string, amount: string];
}>();

const side = ref<OrderSide>('buy');
const price = ref('');
const amount = ref('');

watch(() => props.initialPrice, (newPrice) => {
    if (newPrice) {
        price.value = newPrice;
    }
});

const total = computed(() => {
    const p = parseFloat(price.value) || 0;
    const a = parseFloat(amount.value) || 0;
    return p * a;
});

const commission = computed(() => {
    return total.value * COMMISSION_RATE;
});

const netAmount = computed(() => {
    // For sellers: they receive total - commission
    // For buyers: they pay total (commission is deducted from seller)
    return side.value === 'sell' ? total.value - commission.value : total.value;
});

const maxBuyAmount = computed(() => {
    const p = parseFloat(price.value) || 0;
    if (p <= 0) return '0';
    const balance = parseFloat(props.availableBalance) || 0;
    return (balance / p).toFixed(8);
});

const maxSellAmount = computed(() => {
    return props.availableAsset;
});

const setMaxAmount = () => {
    if (side.value === 'buy') {
        amount.value = maxBuyAmount.value;
    } else {
        amount.value = maxSellAmount.value;
    }
};

const setPercentage = (percent: number) => {
    const max = side.value === 'buy' ? parseFloat(maxBuyAmount.value) : parseFloat(maxSellAmount.value);
    amount.value = (max * percent / 100).toFixed(8);
};

const handleSubmit = () => {
    if (!price.value || !amount.value) return;
    emit('submit', side.value, price.value, amount.value);
    amount.value = '';
};

const formatNumber = (value: number | string, decimals: number = 2) => {
    const num = typeof value === 'string' ? parseFloat(value) : value;
    return isNaN(num) ? '0.00' : num.toFixed(decimals);
};
</script>

<template>
    <div class="bg-card rounded-lg border p-4">
        <h3 class="text-lg font-semibold mb-4">Place Order</h3>

        <!-- Side Toggle -->
        <div class="grid grid-cols-2 gap-2 mb-4">
            <Button
                :variant="side === 'buy' ? 'default' : 'outline'"
                :class="side === 'buy' ? 'bg-green-600 hover:bg-green-700' : ''"
                @click="side = 'buy'"
            >
                Buy
            </Button>
            <Button
                :variant="side === 'sell' ? 'default' : 'outline'"
                :class="side === 'sell' ? 'bg-red-600 hover:bg-red-700' : ''"
                @click="side = 'sell'"
            >
                Sell
            </Button>
        </div>

        <!-- Available Balance -->
        <div class="text-sm text-muted-foreground mb-4">
            <span v-if="side === 'buy'">
                Available: {{ formatNumber(availableBalance) }} USD
            </span>
            <span v-else>
                Available: {{ formatNumber(availableAsset, 8) }} {{ symbol }}
            </span>
        </div>

        <!-- Price Input -->
        <div class="mb-4">
            <Label for="price">Price (USD)</Label>
            <Input
                id="price"
                v-model="price"
                type="number"
                step="0.01"
                min="0"
                placeholder="0.00"
                class="mt-1"
            />
        </div>

        <!-- Amount Input -->
        <div class="mb-4">
            <div class="flex justify-between items-center">
                <Label for="amount">Amount ({{ symbol }})</Label>
                <button
                    type="button"
                    class="text-xs text-primary hover:underline"
                    @click="setMaxAmount"
                >
                    Max
                </button>
            </div>
            <Input
                id="amount"
                v-model="amount"
                type="number"
                step="0.00000001"
                min="0"
                placeholder="0.00000000"
                class="mt-1"
            />
        </div>

        <!-- Percentage Buttons -->
        <div class="grid grid-cols-4 gap-2 mb-4">
            <Button variant="outline" size="sm" @click="setPercentage(25)">25%</Button>
            <Button variant="outline" size="sm" @click="setPercentage(50)">50%</Button>
            <Button variant="outline" size="sm" @click="setPercentage(75)">75%</Button>
            <Button variant="outline" size="sm" @click="setPercentage(100)">100%</Button>
        </div>

        <!-- Order Summary -->
        <div class="space-y-2 mb-4 p-3 bg-muted rounded-lg text-sm">
            <div class="flex justify-between">
                <span class="text-muted-foreground">Total</span>
                <span class="font-medium">${{ formatNumber(total) }}</span>
            </div>
            <div class="flex justify-between text-amber-600 dark:text-amber-400">
                <span>Commission (1.5%)</span>
                <span>-${{ formatNumber(commission) }}</span>
            </div>
            <div class="border-t pt-2 flex justify-between font-semibold">
                <span>{{ side === 'sell' ? 'You Receive' : 'You Pay' }}</span>
                <span :class="side === 'buy' ? 'text-green-600' : 'text-red-600'">
                    ${{ formatNumber(side === 'sell' ? netAmount : total) }}
                </span>
            </div>
            <p class="text-xs text-muted-foreground mt-2">
                {{ side === 'buy' ? 'Commission is deducted from seller' : 'Commission will be deducted from your proceeds' }}
            </p>
        </div>

        <!-- Submit Button -->
        <Button
            class="w-full"
            :class="side === 'buy' ? 'bg-green-600 hover:bg-green-700' : 'bg-red-600 hover:bg-red-700'"
            :disabled="isLoading || !price || !amount || total <= 0"
            @click="handleSubmit"
        >
            {{ isLoading ? 'Processing...' : `${side === 'buy' ? 'Buy' : 'Sell'} ${symbol}` }}
        </Button>
    </div>
</template>
