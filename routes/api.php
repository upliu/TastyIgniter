<?php

use App\Http\Controllers\Api\DineinController;
use App\Http\Controllers\Api\LoyaltyController;
use App\Http\Controllers\Api\WechatAuthController;
use Illuminate\Support\Facades\Route;

Route::post('/wechat/login', [WechatAuthController::class, 'login']);
Route::post('/wechat/pay/notify', [DineinController::class, 'payNotify']);

Route::get('/dinein/bootstrap', [DineinController::class, 'bootstrap']);
Route::get('/dinein/locations', [DineinController::class, 'locations']);
Route::get('/dinein/menus', [DineinController::class, 'menus']);

Route::middleware('wechat.optional')->group(function () {
    Route::post('/dinein/quote', [DineinController::class, 'quote']);
    Route::post('/dinein/session', [DineinController::class, 'openSession']);
});

Route::middleware('wechat')->group(function () {
    Route::post('/dinein/checkout', [DineinController::class, 'checkout']);
    Route::get('/dinein/orders', [DineinController::class, 'orders']);
    Route::get('/dinein/orders/{id}', [DineinController::class, 'showOrder']);
    Route::get('/dinein/addresses', [DineinController::class, 'addresses']);
    Route::post('/dinein/addresses', [DineinController::class, 'storeAddress']);
    Route::get('/loyalty/balance', [LoyaltyController::class, 'balance']);
    Route::get('/loyalty/ledger', [LoyaltyController::class, 'ledger']);
});
