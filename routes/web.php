<?php

use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
Route::get('/readings', [DashboardController::class, 'data'])->name('readings.data');
Route::post('/manual-readings', [DashboardController::class, 'storeManual'])->name('manual-readings.store');
