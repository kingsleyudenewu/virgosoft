<?php

namespace App\Services;

use App\Exceptions\InsufficientAssetException;
use App\Exceptions\InsufficientBalanceException;
use App\Models\Asset;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function lockBalance(User $user, string $amount): void
    {
        DB::transaction(function () use ($user, $amount) {
            $user->refresh();

            if (!$user->hasBalance($amount)) {
                throw new InsufficientBalanceException();
            }

            $user->deductBalance($amount);
        });
    }

    public function unlockBalance(User $user, string $amount): void
    {
        $user->creditBalance($amount);
    }

    public function lockAsset(User $user, string $symbol, string $amount): void
    {
        DB::transaction(function () use ($user, $symbol, $amount) {
            $asset = $user->getAsset($symbol);

            if (!$asset || !$asset->hasAvailable($amount)) {
                throw new InsufficientAssetException($symbol);
            }

            $asset->lock($amount);
        });
    }

    public function unlockAsset(User $user, string $symbol, string $amount): void
    {
        $asset = $user->getAsset($symbol);
        if ($asset) {
            $asset->unlock($amount);
        }
    }

    public function transferAsset(User $from, User $to, string $symbol, string $amount): void
    {
        DB::transaction(function () use ($from, $to, $symbol, $amount) {
            $fromAsset = $from->getAsset($symbol);

            if ($fromAsset) {
                $fromAsset->deductLocked($amount);
            }

            $toAsset = $to->getOrCreateAsset($symbol);
            $toAsset->credit($amount);
        });
    }

    public function transferBalance(User $from, User $to, string $amount): void
    {
        DB::transaction(function () use ($from, $to, $amount) {
            $from->refresh();

            if (!$from->hasBalance($amount)) {
                throw new InsufficientBalanceException();
            }

            $from->deductBalance($amount);
            $to->creditBalance($amount);
        });
    }

    public function getAssetOrCreate(User $user, string $symbol): Asset
    {
        return $user->getOrCreateAsset($symbol);
    }
}
