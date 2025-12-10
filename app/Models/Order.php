<?php

namespace App\Models;

use App\Enums\OrderSide;
use App\Enums\OrderStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'symbol',
        'side',
        'price',
        'amount',
        'filled_amount',
        'locked_value',
        'status',
    ];

    protected $casts = [
        'side' => OrderSide::class,
        'status' => OrderStatus::class,
        'price' => 'decimal:8',
        'amount' => 'decimal:8',
        'filled_amount' => 'decimal:8',
        'locked_value' => 'decimal:8',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function buyTrades(): HasMany
    {
        return $this->hasMany(Trade::class, 'buy_order_id');
    }

    public function sellTrades(): HasMany
    {
        return $this->hasMany(Trade::class, 'sell_order_id');
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', OrderStatus::Open);
    }

    public function scopeForSymbol(Builder $query, string $symbol): Builder
    {
        return $query->where('symbol', strtoupper($symbol));
    }

    public function scopeBuyOrders(Builder $query): Builder
    {
        return $query->where('side', OrderSide::Buy);
    }

    public function scopeSellOrders(Builder $query): Builder
    {
        return $query->where('side', OrderSide::Sell);
    }

    public function getRemainingAmountAttribute(): string
    {
        return bcsub($this->amount, $this->filled_amount, 8);
    }

    public function getTotalValueAttribute(): string
    {
        return bcmul($this->price, $this->amount, 8);
    }

    public function isOpen(): bool
    {
        return $this->status === OrderStatus::Open;
    }

    public function isBuy(): bool
    {
        return $this->side === OrderSide::Buy;
    }

    public function isSell(): bool
    {
        return $this->side === OrderSide::Sell;
    }

    public function canMatch(self $counterOrder): bool
    {
        if ($this->symbol !== $counterOrder->symbol) {
            return false;
        }

        if ($this->side === $counterOrder->side) {
            return false;
        }

        if ($this->user_id === $counterOrder->user_id) {
            return false;
        }

        if ($this->isBuy()) {
            return bccomp($this->price, $counterOrder->price, 8) >= 0;
        }

        return bccomp($this->price, $counterOrder->price, 8) <= 0;
    }

    public function fillOrder(string $amount): void
    {
        $this->filled_amount = bcadd($this->filled_amount, $amount, 8);

        if (bccomp($this->filled_amount, $this->amount, 8) >= 0) {
            $this->status = OrderStatus::Filled;
        }

        $this->save();
    }

    public function cancel(): void
    {
        $this->status = OrderStatus::Cancelled;
        $this->save();
    }
}
