<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('orderbook.{symbol}', function () {
    return true;
});

Broadcast::channel('trades.{symbol}', function () {
    return true;
});

Broadcast::channel('user.{userId}', function (User $user, int $userId) {
    return $user->id === $userId;
});
