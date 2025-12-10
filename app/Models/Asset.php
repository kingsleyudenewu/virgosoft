<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'symbol',
        'amount',
        'locked_amount',
    ];

    protected $casts = [
        'amount' => 'decimal:8',
        'locked_amount' => 'decimal:8',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function getAvailableAmountAttribute(): string
    {
        return bcsub($this->amount, $this->locked_amount, 8);
    }

    public function hasAvailable(string $amount): bool
    {
        return bccomp($this->available_amount, $amount, 8) >= 0;
    }

    public function lock(string $amount): void
    {
        $this->locked_amount = bcadd($this->locked_amount, $amount, 8);
        $this->save();
    }

    public function unlock(string $amount): void
    {
        $this->locked_amount = bcsub($this->locked_amount, $amount, 8);
        $this->save();
    }

    public function deductLocked(string $amount): void
    {
        $this->locked_amount = bcsub($this->locked_amount, $amount, 8);
        $this->amount = bcsub($this->amount, $amount, 8);
        $this->save();
    }

    public function credit(string $amount): void
    {
        $this->amount = bcadd($this->amount, $amount, 8);
        $this->save();
    }
}
