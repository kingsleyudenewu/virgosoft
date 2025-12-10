# VirgoSoft Trading Platform

A cryptocurrency trading platform built with Laravel 12 and Vue.js 3, featuring real-time order matching and WebSocket updates.

## Tech Stack

- **Backend**: Laravel 12 (Action/Service/DTO pattern)
- **Frontend**: Vue.js 3 (Composition API) + TypeScript + Tailwind CSS
- **Database**: MySQL/PostgreSQL
- **Real-time**: Pusher via Laravel Broadcasting
- **Authentication**: Laravel Sanctum + Fortify

## Features

- Limit order trading for BTC and ETH
- Real-time orderbook updates via WebSockets
- Order matching engine with price-time priority
- 1.5% commission on matched trades
- Wallet balance and asset management
- Order filtering by symbol, status, and side

## Requirements

- PHP 8.2+
- Node.js 18+
- Composer
- MySQL 8.0+ or PostgreSQL 14+
- Pusher account (for real-time features)

## Installation

### 1. Clone and Install Dependencies

```bash
git clone <repository-url>
cd virgosoft

composer install
npm install
```

### 2. Environment Configuration

```bash
cp .env.example .env
php artisan key:generate
```

### 3. Database Setup

Configure your database in `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=virgosoft
DB_USERNAME=root
DB_PASSWORD=
```

Run migrations and seed test data:

```bash
php artisan migrate
php artisan db:seed --class=TradingSeeder
```

### 4. Pusher Configuration (Real-time Updates)

Create a [Pusher](https://pusher.com) account and configure in `.env`:

```env
BROADCAST_CONNECTION=pusher

PUSHER_APP_ID=your-app-id
PUSHER_APP_KEY=your-app-key
PUSHER_APP_SECRET=your-app-secret
PUSHER_HOST=
PUSHER_PORT=443
PUSHER_SCHEME=https
PUSHER_APP_CLUSTER=mt1

VITE_PUSHER_APP_KEY="${PUSHER_APP_KEY}"
VITE_PUSHER_HOST="${PUSHER_HOST}"
VITE_PUSHER_PORT="${PUSHER_PORT}"
VITE_PUSHER_SCHEME="${PUSHER_SCHEME}"
VITE_PUSHER_APP_CLUSTER="${PUSHER_APP_CLUSTER}"
```

### 5. Build Assets

```bash
npm run build
```

### 6. Start Development Server

```bash
# Using Laravel Herd (recommended for macOS)
# Just visit https://virgosoft.test

# Or using the built-in server
composer dev
```

## Test Accounts

After running the TradingSeeder, you can login with:

| Email | Password | Balance | BTC | ETH |
|-------|----------|---------|-----|-----|
| alice@example.com | password | $100,000 | 5 | 50 |
| bob@example.com | password | $50,000 | 10 | 100 |
| charlie@example.com | password | $75,000 | 2.5 | 30 |

## Application Routes

| Route | Description |
|-------|-------------|
| `/trading` | Limit order form with BTC/ETH selector |
| `/orders` | Orders & Wallet overview with filtering |
| `/dashboard` | User dashboard |

## API Endpoints

All API endpoints require authentication via Laravel Sanctum.

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/profile` | Get user profile with balance and assets |
| GET | `/api/orders?symbol=BTC` | Get orderbook for a symbol |
| GET | `/api/user/orders` | Get current user's orders |
| POST | `/api/orders` | Create a new order |
| POST | `/api/orders/{id}/cancel` | Cancel an order |
| GET | `/api/trades?symbol=BTC` | Get recent trades |

### Create Order Request

```json
{
    "symbol": "BTC",
    "side": "buy",
    "price": "45000.00",
    "amount": "0.5"
}
```

## Architecture

### Backend Structure

```
app/
├── Actions/           # Single-purpose action classes
│   ├── CreateOrderAction.php
│   ├── CancelOrderAction.php
│   ├── GetProfileAction.php
│   └── GetOrderbookAction.php
├── DTOs/              # Data Transfer Objects
│   ├── CreateOrderDTO.php
│   ├── OrderDTO.php
│   ├── TradeDTO.php
│   ├── ProfileDTO.php
│   └── OrderbookDTO.php
├── Services/          # Business logic services
│   ├── WalletService.php
│   ├── OrderService.php
│   └── MatchingService.php
├── Events/            # Broadcasting events
│   ├── OrderCreated.php
│   ├── OrderUpdated.php
│   ├── OrderCancelled.php
│   ├── OrderMatched.php
│   └── TradeExecuted.php
└── Enums/             # PHP enums
    ├── OrderSide.php
    └── OrderStatus.php
```

### Frontend Structure

```
resources/js/
├── pages/
│   ├── Trading.vue       # Main trading interface
│   └── Orders.vue        # Orders & wallet overview
├── components/trading/
│   ├── OrderForm.vue     # Order creation form
│   ├── Orderbook.vue     # Live orderbook display
│   ├── UserOrders.vue    # User's order list
│   ├── RecentTrades.vue  # Recent trades list
│   └── WalletBalance.vue # Wallet display
├── composables/
│   ├── useTrading.ts     # Trading state management
│   └── useEcho.ts        # WebSocket subscriptions
└── types/
    └── trading.d.ts      # TypeScript definitions
```

## Trading Rules

- **Order Types**: Limit orders only
- **Commission**: 1.5% of matched USD value (deducted from seller)
- **Matching**: Full match only (no partial fills required)
- **Price Priority**: Best price first, then time priority
- **Balance Locking**:
  - Buy orders lock USD balance
  - Sell orders lock asset amount

## WebSocket Channels

| Channel | Events |
|---------|--------|
| `orderbook.{symbol}` | OrderCreated, OrderUpdated, OrderCancelled, OrderMatched |
| `trades.{symbol}` | TradeExecuted |
| `private-user.{userId}` | OrderUpdated, TradeExecuted, BalanceUpdated |

## Running Tests

```bash
php artisan test
```

## License

Proprietary - All rights reserved.
