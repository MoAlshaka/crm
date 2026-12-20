<?php

use App\Http\Controllers\Api\V1\ContactController;
use App\Http\Controllers\Api\V1\ConversationController;
use App\Http\Controllers\Api\V1\OrderController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\WhatsAppWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| WhatsApp webhook (public, signed by Meta)
|--------------------------------------------------------------------------
*/
Route::prefix('v1')->group(function () {
    Route::get('webhooks/whatsapp/{channel}', [WhatsAppWebhookController::class, 'verify'])
        ->middleware('throttle:whatsapp-webhook');
    Route::post('webhooks/whatsapp/{channel}', [WhatsAppWebhookController::class, 'handle'])
        ->middleware('throttle:whatsapp-webhook');

    /*
    |----------------------------------------------------------------------
    | Authenticated REST API (Sanctum personal access tokens)
    |----------------------------------------------------------------------
    */
    Route::middleware(['auth:sanctum', 'tenant.api', 'throttle:api'])->group(function () {
        Route::get('me', fn (Request $request) => response()->json([
            'user' => [
                'id' => $request->user()->id,
                'name' => $request->user()->name,
                'email' => $request->user()->email,
            ],
            'company' => [
                'id' => $request->user()->tenant_id,
                'name' => $request->user()->tenant?->name,
            ],
        ]));

        Route::get('contacts', [ContactController::class, 'index']);
        Route::post('contacts', [ContactController::class, 'store']);

        Route::get('products', [ProductController::class, 'index']);
        Route::post('products/{product}/stock', [ProductController::class, 'adjustStock']);

        Route::get('conversations', [ConversationController::class, 'index']);
        Route::get('conversations/{conversation}', [ConversationController::class, 'show']);
        Route::get('conversations/{conversation}/messages', [ConversationController::class, 'messages']);
        Route::post('conversations/{conversation}/messages', [ConversationController::class, 'storeMessage']);

        Route::get('orders', [OrderController::class, 'index']);
        Route::post('orders', [OrderController::class, 'store']);
        Route::get('orders/{order}', [OrderController::class, 'show']);
        Route::post('orders/{order}/status', [OrderController::class, 'changeStatus']);
        Route::post('orders/{order}/cancel', [OrderController::class, 'cancel']);
    });
});
