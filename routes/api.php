<?php

use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\TradeController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', ProfileController::class)->name('api.profile');

    Route::get('/orders', [OrderController::class, 'index'])->name('api.orders.index');
    Route::post('/orders', [OrderController::class, 'store'])->name('api.orders.store');
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel'])->name('api.orders.cancel');
    Route::get('/user/orders', [OrderController::class, 'userOrders'])->name('api.user.orders');

    Route::get('/trades', [TradeController::class, 'index'])->name('api.trades.index');
    Route::get('/user/trades', [TradeController::class, 'userTrades'])->name('api.user.trades');
});
