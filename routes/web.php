<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function (): void {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/readings', [DashboardController::class, 'data'])->name('readings.data');
    Route::post('/practice/activate', [DashboardController::class, 'activatePractice'])->name('practice.activate');
    Route::delete('/practice/activate', [DashboardController::class, 'deactivatePractice'])->name('practice.deactivate');
    Route::post('/manual-readings', [DashboardController::class, 'storeManual'])->name('manual-readings.store');
    Route::patch('/readings/{type}/{reading}', [DashboardController::class, 'updateReading'])->name('readings.update');
    Route::delete('/readings/{type}/{reading}', [DashboardController::class, 'destroyReading'])->name('readings.destroy');
    Route::delete('/readings', [DashboardController::class, 'destroyAll'])->name('readings.destroy-all');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
