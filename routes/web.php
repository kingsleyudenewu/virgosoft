<?php

use Illuminate\Support\Facades\Route;
use Inertia\Inertia;
use Laravel\Fortify\Features;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canRegister' => Features::enabled(Features::registration()),
    ]);
})->name('home');

Route::get('dashboard', function () {
    return Inertia::render('Dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');

Route::get('trading', function () {
    return Inertia::render('Trading');
})->middleware(['auth', 'verified'])->name('trading');

Route::get('orders', function () {
    return Inertia::render('Orders');
})->middleware(['auth', 'verified'])->name('orders');

require __DIR__.'/settings.php';
