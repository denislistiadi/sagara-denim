<?php

use App\Http\Controllers\DesignSystemController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', fn () => Inertia::render('Home'))->name('home');

Route::get('/design-system', [DesignSystemController::class, 'index'])
    ->name('design-system.index');
Route::get('/design-system/fondasi', [DesignSystemController::class, 'fondasi'])
    ->name('design-system.fondasi');
Route::get('/design-system/komponen', [DesignSystemController::class, 'komponen'])
    ->name('design-system.komponen');
Route::get('/design-system/pola', [DesignSystemController::class, 'pola'])
    ->name('design-system.pola');
