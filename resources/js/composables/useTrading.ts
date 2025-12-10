import axios from 'axios';
import { ref, computed } from 'vue';
import type { Profile, Orderbook, Order, Trade, ApiResponse, OrderSide } from '@/types/trading';

const profile = ref<Profile | null>(null);
const orderbook = ref<Orderbook | null>(null);
const userOrders = ref<Order[]>([]);
const recentTrades = ref<Trade[]>([]);
const isLoading = ref(false);
const error = ref<string | null>(null);

export const COMMISSION_RATE = 0.015; // 1.5%

export function useTrading(initialSymbol: string = 'BTC') {
    const currentSymbol = ref(initialSymbol.toUpperCase());

    const fetchProfile = async () => {
        try {
            const response = await axios.get<ApiResponse<Profile>>('/api/profile');
            profile.value = response.data.data;
            return profile.value;
        } catch (err: unknown) {
            error.value = err instanceof Error ? err.message : 'Failed to fetch profile';
            throw err;
        }
    };

    const fetchOrderbook = async (symbol?: string) => {
        try {
            const sym = symbol || currentSymbol.value;
            const response = await axios.get<ApiResponse<Orderbook>>('/api/orders', {
                params: { symbol: sym },
            });
            orderbook.value = response.data.data;
            return orderbook.value;
        } catch (err: unknown) {
            error.value = err instanceof Error ? err.message : 'Failed to fetch orderbook';
            throw err;
        }
    };

    const fetchUserOrders = async (symbol?: string) => {
        try {
            const params: Record<string, string> = {};
            if (symbol) params.symbol = symbol;

            const response = await axios.get<ApiResponse<Order[]>>('/api/user/orders', { params });
            userOrders.value = response.data.data;
            return userOrders.value;
        } catch (err: unknown) {
            error.value = err instanceof Error ? err.message : 'Failed to fetch user orders';
            throw err;
        }
    };

    const fetchAllUserOrders = async () => {
        try {
            const response = await axios.get<ApiResponse<Order[]>>('/api/user/orders');
            userOrders.value = response.data.data;
            return userOrders.value;
        } catch (err: unknown) {
            error.value = err instanceof Error ? err.message : 'Failed to fetch user orders';
            throw err;
        }
    };

    const fetchRecentTrades = async (symbol?: string, limit: number = 20) => {
        try {
            const response = await axios.get<ApiResponse<Trade[]>>('/api/trades', {
                params: { symbol: symbol || currentSymbol.value, limit },
            });
            recentTrades.value = response.data.data;
            return recentTrades.value;
        } catch (err: unknown) {
            error.value = err instanceof Error ? err.message : 'Failed to fetch trades';
            throw err;
        }
    };

    const createOrder = async (side: OrderSide, price: string, amount: string, symbol?: string) => {
        isLoading.value = true;
        error.value = null;

        try {
            const response = await axios.post<ApiResponse<Order>>('/api/orders', {
                symbol: symbol || currentSymbol.value,
                side,
                price,
                amount,
            });

            // Refresh data after order creation
            await Promise.all([
                fetchProfile(),
                fetchOrderbook(symbol || currentSymbol.value),
                fetchUserOrders(symbol || currentSymbol.value),
            ]);

            return response.data.data;
        } catch (err: unknown) {
            if (axios.isAxiosError(err) && err.response?.data?.message) {
                error.value = err.response.data.message;
            } else {
                error.value = err instanceof Error ? err.message : 'Failed to create order';
            }
            throw err;
        } finally {
            isLoading.value = false;
        }
    };

    const cancelOrder = async (orderId: number) => {
        isLoading.value = true;
        error.value = null;

        try {
            await axios.post<ApiResponse<Order>>(`/api/orders/${orderId}/cancel`);

            // Refresh data after cancellation
            await Promise.all([
                fetchProfile(),
                fetchOrderbook(),
                fetchUserOrders(),
            ]);
        } catch (err: unknown) {
            if (axios.isAxiosError(err) && err.response?.data?.message) {
                error.value = err.response.data.message;
            } else {
                error.value = err instanceof Error ? err.message : 'Failed to cancel order';
            }
            throw err;
        } finally {
            isLoading.value = false;
        }
    };

    const refreshAll = async (symbol?: string) => {
        isLoading.value = true;
        error.value = null;
        const sym = symbol || currentSymbol.value;

        try {
            await Promise.all([
                fetchProfile(),
                fetchOrderbook(sym),
                fetchUserOrders(sym),
                fetchRecentTrades(sym),
            ]);
        } finally {
            isLoading.value = false;
        }
    };

    const setSymbol = (symbol: string) => {
        currentSymbol.value = symbol.toUpperCase();
    };

    const availableBalance = computed(() => {
        return profile.value?.balance ?? '0';
    });

    const getAssetBalance = (sym: string) => {
        const asset = profile.value?.assets.find(a => a.symbol === sym.toUpperCase());
        return asset?.available ?? '0';
    };

    const getAsset = (sym: string) => {
        return profile.value?.assets.find(a => a.symbol === sym.toUpperCase()) ?? null;
    };

    // Calculate estimated commission
    const calculateCommission = (price: string, amount: string): string => {
        const total = parseFloat(price) * parseFloat(amount);
        return (total * COMMISSION_RATE).toFixed(8);
    };

    // Calculate total with commission preview
    const calculateTotalWithCommission = (price: string, amount: string): { total: string; commission: string; net: string } => {
        const total = parseFloat(price) * parseFloat(amount);
        const commission = total * COMMISSION_RATE;
        return {
            total: total.toFixed(8),
            commission: commission.toFixed(8),
            net: (total - commission).toFixed(8),
        };
    };

    // Update profile from real-time event
    const updateProfileFromEvent = (data: { balance: string; assets: Array<{ symbol: string; amount: string; locked_amount: string; available: string }> }) => {
        if (profile.value) {
            profile.value.balance = data.balance;
            profile.value.assets = data.assets;
        }
    };

    // Update order from real-time event
    const updateOrderFromEvent = (order: Order) => {
        const index = userOrders.value.findIndex(o => o.id === order.id);
        if (index !== -1) {
            userOrders.value[index] = order;
        } else {
            userOrders.value.unshift(order);
        }
    };

    // Add trade from real-time event
    const addTradeFromEvent = (trade: Trade) => {
        recentTrades.value.unshift(trade);
        // Keep only last 50 trades
        if (recentTrades.value.length > 50) {
            recentTrades.value = recentTrades.value.slice(0, 50);
        }
    };

    return {
        currentSymbol,
        profile,
        orderbook,
        userOrders,
        recentTrades,
        isLoading,
        error,
        fetchProfile,
        fetchOrderbook,
        fetchUserOrders,
        fetchAllUserOrders,
        fetchRecentTrades,
        createOrder,
        cancelOrder,
        refreshAll,
        setSymbol,
        availableBalance,
        getAssetBalance,
        getAsset,
        calculateCommission,
        calculateTotalWithCommission,
        updateProfileFromEvent,
        updateOrderFromEvent,
        addTradeFromEvent,
    };
}
