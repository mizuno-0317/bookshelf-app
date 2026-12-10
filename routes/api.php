<?php

use App\Http\Controllers\Api\v1\AuthController;
use App\Http\Controllers\Api\v1\BookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {

    // ログイン
    Route::post('/login', [AuthController::class, 'login']);

    // 認証が必要なAPI
    Route::middleware('auth:sanctum')->group(function () {

        // ログアウト
        Route::post('/logout', [AuthController::class, 'logout']);

        Route::apiResource('books', BookController::class)
            ->only(['store', 'update', 'destroy']);
    });

    // 認証不要のAPI
    Route::apiResource('books', BookController::class)
        ->only(['index', 'show']);

});

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});
