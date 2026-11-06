<?php

use App\Http\Controllers\PaymentController;
use Illuminate\Support\Facades\Route;
use App\Models\Order;

Route::get('/order/{order}/status', function (Order $order) {
    return response()->json([
        'status' => $order->status
    ]);
});
// Stripe webhook (no CSRF)
Route::post('/webhooks/stripe', [PaymentController::class, 'stripeWebhook']);
