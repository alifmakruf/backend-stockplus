<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\StockPlusController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('token.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/role-mode', [AuthController::class, 'switchRole']);

    Route::get('/bootstrap', [StockPlusController::class, 'bootstrap']);
    Route::post('/items', [StockPlusController::class, 'storeItem']);
    Route::post('/items/import', [StockPlusController::class, 'importItems']);
    Route::post('/history', [StockPlusController::class, 'storeHistory']);
    Route::patch('/history/{id}/imported', [StockPlusController::class, 'markImported']);
    Route::post('/exports', [StockPlusController::class, 'storeExport']);
    Route::put('/settings', [StockPlusController::class, 'updateSettings']);
    Route::post('/reset-demo', [StockPlusController::class, 'resetDemo']);

    Route::get('/users', [UserController::class, 'index']);
    Route::post('/users', [UserController::class, 'store']);
    Route::put('/users/{id}', [UserController::class, 'update']);
    Route::delete('/users/{id}', [UserController::class, 'destroy']);
});
