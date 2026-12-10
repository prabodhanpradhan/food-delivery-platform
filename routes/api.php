<?php

use Illuminate\Support\Facades\Route;

/*
| Global API routes only.
| Feature routes live in each module: app/Modules/{Module}/Routes/api.php
*/

Route::prefix('v1')->group(function () {
    Route::get('/health', function () {
        return response()->json([
            'status' => 'ok',
            'service' => config('app.name'),
            'php' => PHP_VERSION,
        ]);
    })->name('api.v1.health');
});
