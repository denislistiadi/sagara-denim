<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DesignSystemController;
use App\Http\Controllers\MaterialController;
use App\Http\Controllers\OptionController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductionOrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\UserController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/laporan', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/laporan/export', [ReportController::class, 'export'])->name('reports.export');

    Route::get('/design-system', [DesignSystemController::class, 'index'])
        ->name('design-system.index');
    Route::get('/design-system/fondasi', [DesignSystemController::class, 'fondasi'])
        ->name('design-system.fondasi');
    Route::get('/design-system/komponen', [DesignSystemController::class, 'komponen'])
        ->name('design-system.komponen');
    Route::get('/design-system/pola', [DesignSystemController::class, 'pola'])
        ->name('design-system.pola');

    Route::get('/pelanggan', [CustomerController::class, 'index'])
        ->name('customers.index');
    Route::get('/produk', [ProductController::class, 'index'])
        ->name('products.index');
    Route::get('/bahan', [MaterialController::class, 'index'])
        ->name('materials.index');
    Route::get('/bahan/{material}', [MaterialController::class, 'show'])
        ->name('materials.show');

    Route::get('/perintah-produksi', [ProductionOrderController::class, 'index'])
        ->name('orders.index');
    Route::get('/perintah-produksi/{order}', [ProductionOrderController::class, 'show'])
        ->name('orders.show');
    Route::get('/antrean-produksi', [ProductionOrderController::class, 'queue'])
        ->name('orders.queue');

    Route::patch('/perintah-produksi/{order}/status', [ProductionOrderController::class, 'updateStatus'])
        ->name('orders.status');
    Route::post('/perintah-produksi/{order}/logs', [ProductionOrderController::class, 'storeLog'])
        ->name('orders.logs');

    Route::get('/options/users', [OptionController::class, 'users'])
        ->name('options.users');
    Route::get('/options/customers', [OptionController::class, 'customers'])
        ->name('options.customers');
    Route::get('/options/products', [OptionController::class, 'products'])
        ->name('options.products');
    Route::get('/options/production-orders', [OptionController::class, 'productionOrders'])
        ->name('options.production-orders');

    Route::middleware('role:admin,operator')->group(function () {
        Route::post('/bahan/{material}/movements', [MaterialController::class, 'storeMovement'])
            ->name('materials.movements.store');

        Route::post('/perintah-produksi', [ProductionOrderController::class, 'store'])
            ->name('orders.store');
        Route::patch('/perintah-produksi/{order}', [ProductionOrderController::class, 'update'])
            ->name('orders.update');
    });

    Route::middleware('role:admin')->group(function () {
        Route::get('/pengguna', [UserController::class, 'index'])
            ->name('users.index');
        Route::post('/pengguna', [UserController::class, 'store'])
            ->name('users.store');
        Route::patch('/pengguna/{user}', [UserController::class, 'update'])
            ->name('users.update');
        Route::delete('/pengguna/{user}', [UserController::class, 'destroy'])
            ->name('users.destroy');
        Route::post('/pengguna/{user}/reset-password', [UserController::class, 'resetPassword'])
            ->name('users.reset-password');

        Route::post('/pelanggan', [CustomerController::class, 'store'])
            ->name('customers.store');
        Route::patch('/pelanggan/{customer}', [CustomerController::class, 'update'])
            ->name('customers.update');
        Route::delete('/pelanggan/{customer}', [CustomerController::class, 'destroy'])
            ->name('customers.destroy');

        Route::post('/produk', [ProductController::class, 'store'])
            ->name('products.store');
        Route::patch('/produk/{product}', [ProductController::class, 'update'])
            ->name('products.update');
        Route::delete('/produk/{product}', [ProductController::class, 'destroy'])
            ->name('products.destroy');

        Route::post('/bahan', [MaterialController::class, 'store'])
            ->name('materials.store');
        Route::patch('/bahan/{material}', [MaterialController::class, 'update'])
            ->name('materials.update');

        Route::delete('/perintah-produksi/{order}', [ProductionOrderController::class, 'destroy'])
            ->name('orders.destroy');
    });
});
