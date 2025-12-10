<script setup lang="ts">
import { Button } from '@/components/ui/button';
import type { Order } from '@/types/trading';

defineProps<{
    orders: Order[];
    isLoading: boolean;
}>();

const emit = defineEmits<{
    cancel: [orderId: number];
}>();

const formatNumber = (value: string, decimals = 8) => {
    const num = parseFloat(value);
    return isNaN(num) ? '0' : num.toFixed(decimals);
};

const formatDate = (dateString: string) => {
    return new Date(dateString).toLocaleString();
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
        case 1: return 'text-blue-500';
        case 2: return 'text-green-500';
        case 3: return 'text-muted-foreground';
        default: return '';
    }
};
</script>

<template>
    <div class="bg-card rounded-lg border p-4">
        <h3 class="text-lg font-semibold mb-4">My Orders</h3>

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
                    <tr v-for="order in orders" :key="order.id" class="border-b last:border-0">
                        <td class="py-2 text-xs text-muted-foreground">
                            {{ formatDate(order.created_at) }}
                        </td>
                        <td class="py-2">
                            <span :class="order.side === 'buy' ? 'text-green-500' : 'text-red-500'">
                                {{ order.side.toUpperCase() }}
                            </span>
                        </td>
                        <td class="text-right py-2">{{ formatNumber(order.price, 2) }}</td>
                        <td class="text-right py-2">{{ formatNumber(order.amount, 4) }}</td>
                        <td class="text-right py-2">{{ formatNumber(order.filled_amount, 4) }}</td>
                        <td class="text-center py-2">
                            <span :class="getStatusClass(order.status)">
                                {{ getStatusLabel(order.status) }}
                            </span>
                        </td>
                        <td class="text-right py-2">
                            <Button
                                v-if="order.status === 1"
                                variant="outline"
                                size="sm"
                                :disabled="isLoading"
                                @click="emit('cancel', order.id)"
                            >
                                Cancel
                            </Button>
                        </td>
                    </tr>
                    <tr v-if="orders.length === 0">
                        <td colspan="7" class="text-center py-8 text-muted-foreground">
                            No orders yet
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</template>
