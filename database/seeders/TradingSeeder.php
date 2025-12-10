<?php

namespace Database\Seeders;

use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Models\Asset;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class TradingSeeder extends Seeder
{
    public function run(): void
    {
        // Create test users with balance
        $alice = User::create([
            'name' => 'Alice Trader',
            'email' => 'alice@example.com',
            'password' => Hash::make('password'),
            'balance' => '100000.00000000',
        ]);

        $bob = User::create([
            'name' => 'Bob Trader',
            'email' => 'bob@example.com',
            'password' => Hash::make('password'),
            'balance' => '50000.00000000',
        ]);

        $charlie = User::create([
            'name' => 'Charlie Trader',
            'email' => 'charlie@example.com',
            'password' => Hash::make('password'),
            'balance' => '75000.00000000',
        ]);

        // Give users BTC
        Asset::create([
            'user_id' => $alice->id,
            'symbol' => 'BTC',
            'amount' => '5.00000000',
            'locked_amount' => '0.00000000',
        ]);

        Asset::create([
            'user_id' => $bob->id,
            'symbol' => 'BTC',
            'amount' => '10.00000000',
            'locked_amount' => '0.00000000',
        ]);

        Asset::create([
            'user_id' => $charlie->id,
            'symbol' => 'BTC',
            'amount' => '2.50000000',
            'locked_amount' => '0.00000000',
        ]);

        // Give users ETH
        Asset::create([
            'user_id' => $alice->id,
            'symbol' => 'ETH',
            'amount' => '50.00000000',
            'locked_amount' => '0.00000000',
        ]);

        Asset::create([
            'user_id' => $bob->id,
            'symbol' => 'ETH',
            'amount' => '100.00000000',
            'locked_amount' => '0.00000000',
        ]);

        Asset::create([
            'user_id' => $charlie->id,
            'symbol' => 'ETH',
            'amount' => '30.00000000',
            'locked_amount' => '0.00000000',
        ]);

        // Create BTC buy orders (bids)
        $btcBuyPrices = [44500, 44400, 44300, 44200, 44100];
        foreach ($btcBuyPrices as $price) {
            $amount = rand(10, 100) / 100;
            $total = bcmul((string)$price, (string)$amount, 8);

            Order::create([
                'user_id' => $alice->id,
                'symbol' => 'BTC',
                'side' => OrderSide::Buy,
                'price' => $price,
                'amount' => $amount,
                'filled_amount' => '0',
                'locked_value' => $total,
                'status' => OrderStatus::Open,
            ]);

            $alice->balance = bcsub($alice->balance, $total, 8);
            $alice->save();
        }

        // Create BTC sell orders (asks)
        $btcSellPrices = [45000, 45100, 45200, 45300, 45400];
        foreach ($btcSellPrices as $price) {
            $amount = rand(10, 100) / 100;
            $bobAsset = Asset::where('user_id', $bob->id)->where('symbol', 'BTC')->first();

            Order::create([
                'user_id' => $bob->id,
                'symbol' => 'BTC',
                'side' => OrderSide::Sell,
                'price' => $price,
                'amount' => $amount,
                'filled_amount' => '0',
                'locked_value' => $amount,
                'status' => OrderStatus::Open,
            ]);

            $bobAsset->locked_amount = bcadd($bobAsset->locked_amount, (string)$amount, 8);
            $bobAsset->save();
        }

        // Create ETH buy orders (bids)
        $ethBuyPrices = [2400, 2390, 2380, 2370, 2360];
        foreach ($ethBuyPrices as $price) {
            $amount = rand(100, 500) / 100;
            $total = bcmul((string)$price, (string)$amount, 8);

            Order::create([
                'user_id' => $charlie->id,
                'symbol' => 'ETH',
                'side' => OrderSide::Buy,
                'price' => $price,
                'amount' => $amount,
                'filled_amount' => '0',
                'locked_value' => $total,
                'status' => OrderStatus::Open,
            ]);

            $charlie->balance = bcsub($charlie->balance, $total, 8);
            $charlie->save();
        }

        // Create ETH sell orders (asks)
        $ethSellPrices = [2450, 2460, 2470, 2480, 2490];
        foreach ($ethSellPrices as $price) {
            $amount = rand(100, 500) / 100;
            $aliceEth = Asset::where('user_id', $alice->id)->where('symbol', 'ETH')->first();

            Order::create([
                'user_id' => $alice->id,
                'symbol' => 'ETH',
                'side' => OrderSide::Sell,
                'price' => $price,
                'amount' => $amount,
                'filled_amount' => '0',
                'locked_value' => $amount,
                'status' => OrderStatus::Open,
            ]);

            $aliceEth->locked_amount = bcadd($aliceEth->locked_amount, (string)$amount, 8);
            $aliceEth->save();
        }

        $this->command->info('Trading data seeded successfully!');
        $this->command->info('Test users created:');
        $this->command->info('  - alice@example.com (password: password) - $100K USD, 5 BTC, 50 ETH');
        $this->command->info('  - bob@example.com (password: password) - $50K USD, 10 BTC, 100 ETH');
        $this->command->info('  - charlie@example.com (password: password) - $75K USD, 2.5 BTC, 30 ETH');
    }
}
