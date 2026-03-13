<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\API\V1\PostController;


Route::middleware(['auth:sanctum', 'throttle:api'])->group(function() {

    Route::prefix('v1')->group(function() {
        Route::apiResource('posts', PostController::class);
    }); 

    Route::get('/user', function (Request $request) {
        return $request->user();
    });

});

require __DIR__.'/auth.php';
