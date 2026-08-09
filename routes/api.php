<?php

use App\Http\Controllers\Webhooks\ShopifyWebhookController;
use Illuminate\Support\Facades\Route;

Route::prefix('shopify')->name('shopify.')->group(function () {
    Route::post('order-created', [ShopifyWebhookController::class, 'orderCreated'])
        ->name('order-created');
});
