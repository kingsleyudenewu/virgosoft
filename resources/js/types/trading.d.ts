export interface Asset {
    symbol: string;
    amount: string;
    locked_amount: string;
    available: string;
}

export interface Profile {
    id: number;
    name: string;
    email: string;
    balance: string;
    assets: Asset[];
}

export interface Order {
    id: number;
    user_id: number;
    symbol: string;
    side: 'buy' | 'sell';
    price: string;
    amount: string;
    filled_amount: string;
    remaining_amount: string;
    status: number;
    created_at: string;
}

export interface OrderbookLevel {
    price: string;
    amount: string | number;
    count: number;
}

export interface Orderbook {
    symbol: string;
    bids: OrderbookLevel[];
    asks: OrderbookLevel[];
}

export interface Trade {
    id: number;
    symbol: string;
    buy_order_id: number;
    sell_order_id: number;
    buyer_id: number;
    seller_id: number;
    price: string;
    amount: string;
    total: string;
    commission: string;
    created_at: string;
}

export interface ApiResponse<T> {
    success: boolean;
    message?: string;
    data: T;
}

export type OrderSide = 'buy' | 'sell';

export type Symbol = 'BTC' | 'ETH';

export const SYMBOLS: Symbol[] = ['BTC', 'ETH'];

export const COMMISSION_RATE = 0.015; // 1.5%
