<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CarrierController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExceptionController;
use App\Http\Controllers\LiveController;
use App\Http\Controllers\LocationController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OngkirController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShipmentController;
use App\Http\Controllers\TrackingController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('dashboard'));

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'show'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1')->name('login.post');
    Route::get('/daftar', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/daftar', [AuthController::class, 'register'])->middleware('throttle:10,1')->name('register.post');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/data', [DashboardController::class, 'data'])->name('dashboard.data');

    Route::get('/shipments', [ShipmentController::class, 'index'])->name('shipments.index');
    Route::get('/shipments/export', [ShipmentController::class, 'export'])->name('shipments.export');
    Route::middleware('role:admin,operator')->group(function () {
        Route::get('/shipments/create', [ShipmentController::class, 'create'])->name('shipments.create');
        Route::post('/shipments', [ShipmentController::class, 'store'])->name('shipments.store');
        Route::post('/shipments/{shipment}/tracking', [ShipmentController::class, 'addTracking'])->name('shipments.tracking');
        Route::post('/shipments/{shipment}/exceptions', [ShipmentController::class, 'addException'])->name('shipments.exceptions');
        Route::patch('/exceptions/{exception}', [ExceptionController::class, 'update'])->name('exceptions.update');
        Route::get('/carriers', [CarrierController::class, 'index'])->name('carriers.index');
        Route::get('/laporan', [ReportController::class, 'index'])->name('reports');
        Route::get('/shipments/{shipment}/edit', [ShipmentController::class, 'edit'])->name('shipments.edit');
        Route::put('/shipments/{shipment}', [ShipmentController::class, 'update'])->name('shipments.update');
        Route::get('/lokasi', [LocationController::class, 'index'])->name('locations.index');
    });
    Route::middleware('role:admin')->group(function () {
        Route::post('/carriers', [CarrierController::class, 'store'])->name('carriers.store');
        Route::post('/lokasi', [LocationController::class, 'store'])->name('locations.store');
        Route::get('/pengguna', [UserController::class, 'index'])->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])->name('users.store');
        Route::patch('/pengguna/{user}', [UserController::class, 'update'])->name('users.update');
        Route::get('/audit', [AuditController::class, 'index'])->name('audit');
    });
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');
    Route::post('/notifikasi-baca-semua', [NotificationController::class, 'readAll'])->name('notifications.readall');
    Route::get('/shipments/{shipment}', [ShipmentController::class, 'show'])->name('shipments.show');

    Route::get('/pelacakan', [TrackingController::class, 'index'])->name('tracking');
    Route::get('/pelacakan/data', [TrackingController::class, 'data'])->name('tracking.data');

    Route::get('/berita', [NewsController::class, 'index'])->name('news');

    Route::get('/exceptions', [ExceptionController::class, 'index'])->name('exceptions.index');

    Route::get('/ongkir', [OngkirController::class, 'index'])->name('ongkir');
    Route::prefix('live')->name('live.')->group(function () {
        Route::get('/kurs', [LiveController::class, 'kurs'])->name('kurs');
        Route::get('/ongkir', [LiveController::class, 'ongkir'])->name('ongkir');
        Route::get('/ongkir-semua', [LiveController::class, 'ongkirAll'])->name('ongkir.all');
    });
});
