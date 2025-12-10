<?php

namespace App\DTOs;

use App\Models\User;
use Illuminate\Support\Collection;

readonly class ProfileDTO
{
    public function __construct(
        public int $id,
        public string $name,
        public string $email,
        public string $balance,
        public array $assets,
    ) {}

    public static function fromUser(User $user, Collection $assets): self
    {
        return new self(
            id: $user->id,
            name: $user->name,
            email: $user->email,
            balance: $user->balance,
            assets: $assets->map(fn ($asset) => [
                'symbol' => $asset->symbol,
                'amount' => $asset->amount,
                'locked_amount' => $asset->locked_amount,
                'available' => bcsub($asset->amount, $asset->locked_amount, 8),
            ])->toArray(),
        );
    }

    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'balance' => $this->balance,
            'assets' => $this->assets,
        ];
    }
}
