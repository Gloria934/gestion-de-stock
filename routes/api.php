<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\StockOperationController;
use App\Http\Controllers\StockController;
use App\Http\Controllers\LowStockController;
use App\Http\Controllers\StockMovementController;
use App\Http\Controllers\StockThresholdController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();
});

Route::prefix('v1')->group(function () {
    Route::post('/stock-operations/supply', [StockOperationController::class, 'supply']);
    Route::post('/stock-operations/sale', [StockOperationController::class, 'sale']);
    Route::post('/stock-operations/transfer', [StockOperationController::class, 'transfer']);
    Route::get('/stocks/low', [LowStockController::class, 'index']);
    Route::get('/stocks', [StockController::class, 'index']);
    Route::get('/stock-movements', [StockMovementController::class, 'index']);
    Route::put('/stock-thresholds', [StockThresholdController::class, 'update']);
});
