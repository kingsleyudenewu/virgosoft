<script setup lang="ts">
import type { Profile } from '@/types/trading';

defineProps<{
    profile: Profile | null;
}>();

const formatNumber = (value: string, decimals = 2) => {
    const num = parseFloat(value);
    return isNaN(num) ? '0.00' : num.toFixed(decimals);
};
</script>

<template>
    <div class="bg-card rounded-lg border p-4">
        <h3 class="text-lg font-semibold mb-4">Wallet</h3>

        <div v-if="profile" class="space-y-3">
            <!-- USD Balance -->
            <div class="flex justify-between items-center p-3 bg-muted rounded-lg">
                <div>
                    <div class="text-sm text-muted-foreground">USD Balance</div>
                    <div class="text-xl font-bold">${{ formatNumber(profile.balance) }}</div>
                </div>
                <div class="text-2xl">$</div>
            </div>

            <!-- Asset Balances -->
            <div
                v-for="asset in profile.assets"
                :key="asset.symbol"
                class="flex justify-between items-center p-3 bg-muted rounded-lg"
            >
                <div>
                    <div class="text-sm text-muted-foreground">{{ asset.symbol }}</div>
                    <div class="text-lg font-semibold">{{ formatNumber(asset.available, 8) }}</div>
                    <div v-if="parseFloat(asset.locked_amount) > 0" class="text-xs text-muted-foreground">
                        Locked: {{ formatNumber(asset.locked_amount, 8) }}
                    </div>
                </div>
                <div class="text-xl font-bold text-muted-foreground">{{ asset.symbol.charAt(0) }}</div>
            </div>

            <div v-if="profile.assets.length === 0" class="text-center text-muted-foreground py-4">
                No assets yet
            </div>
        </div>

        <div v-else class="text-center text-muted-foreground py-8">
            Loading...
        </div>
    </div>
</template>
