<?php

namespace Database\Factories;

use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        $side = $this->faker->randomElement([OrderSide::Buy, OrderSide::Sell]);
        $price = $this->faker->randomFloat(2, 40000, 50000);
        $amount = $this->faker->randomFloat(8, 0.001, 1);

        return [
            'user_id' => User::factory(),
            'symbol' => 'BTC',
            'side' => $side,
            'price' => $price,
            'amount' => $amount,
            'filled_amount' => '0',
            'locked_value' => $side === OrderSide::Buy ? bcmul($price, $amount, 8) : $amount,
            'status' => OrderStatus::Open,
        ];
    }

    public function buy(): static
    {
        return $this->state(fn (array $attributes) => [
            'side' => OrderSide::Buy,
        ]);
    }

    public function sell(): static
    {
        return $this->state(fn (array $attributes) => [
            'side' => OrderSide::Sell,
        ]);
    }

    public function open(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Open,
        ]);
    }

    public function filled(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => OrderStatus::Filled,
            'filled_amount' => $attributes['amount'],
        ]);
    }
}
