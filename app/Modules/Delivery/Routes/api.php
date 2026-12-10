<?php

use App\Modules\Delivery\Http\Controllers\DeliveryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth:sanctum')->group(function () {
    Route::get('deliveries/{delivery}', [DeliveryController::class, 'show']);
    Route::get('orders/{order}/delivery', [DeliveryController::class, 'showByOrder']);
    Route::post('deliveries/{delivery}/assign', [DeliveryController::class, 'assignRider'])
        ->middleware('role:admin');
    Route::patch('deliveries/{delivery}/status', [DeliveryController::class, 'updateStatus']);
});
