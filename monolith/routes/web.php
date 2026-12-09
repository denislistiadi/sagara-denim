<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DesignSystemController;
use App\Http\Middleware\EnsureUserIsActive;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login']);
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

Route::middleware(['auth', EnsureUserIsActive::class])->group(function () {
    Route::get('/', fn () => Inertia::render('Home'))->name('home');

    Route::get('/design-system', [DesignSystemController::class, 'index'])
        ->name('design-system.index');
    Route::get('/design-system/fondasi', [DesignSystemController::class, 'fondasi'])
        ->name('design-system.fondasi');
    Route::get('/design-system/komponen', [DesignSystemController::class, 'komponen'])
        ->name('design-system.komponen');
    Route::get('/design-system/pola', [DesignSystemController::class, 'pola'])
        ->name('design-system.pola');
});
