<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ExceptionController;
use App\Http\Controllers\Api\MasterController;
use App\Http\Controllers\Api\ShipmentController;
use Illuminate\Support\Facades\Route;

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');

Route::middleware('auth:sanctum')->name('api.')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'user']);

    Route::apiResource('shipments', ShipmentController::class);
    Route::get('/shipments/{shipment}/tracking', [ShipmentController::class, 'tracking']);
    Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking']);
    Route::get('/shipments/{shipment}/exceptions', [ShipmentController::class, 'exceptions']);
    Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'addException']);
    Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update']);

    Route::get('/carriers', [MasterController::class, 'carriers']);
    Route::get('/locations', [MasterController::class, 'locations']);
    Route::middleware('role:admin,operator')->group(function () {
        Route::post('/carriers', [MasterController::class, 'storeCarrier']);
        Route::post('/locations', [MasterController::class, 'storeLocation']);
    });
});
