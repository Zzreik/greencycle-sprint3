<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\InventoryController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\TreeController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);

    // Rutas de Árboles
    Route::apiResource('trees', TreeController::class)->only(['index', 'show', 'store']);
    Route::post('/trees/{tree}/care', [TreeController::class, 'care']);
    Route::post('/trees/{tree}/harvest', [TreeController::class, 'harvest']);

    // Rutas de la Tienda
    Route::get('/shop/items', [ShopController::class, 'index']);
    Route::post('/shop/buy', [ShopController::class, 'buy']);

    // Rutas de Inventario y Uso de Ítems
    Route::get('/inventory', [InventoryController::class, 'index']);
    Route::post('/inventory/{item}/use', [InventoryController::class, 'useItem']);
});
