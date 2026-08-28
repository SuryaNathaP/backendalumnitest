<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

// Guest Routes (Login)
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

// Authenticated Routes (Dashboard, Live Search, Master Database, Logout)
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/live-search', [DashboardController::class, 'liveSearch'])->name('live.search');
    Route::post('/resolve-image', [DashboardController::class, 'resolveImage'])->name('image.resolve');
    Route::get('/table/{table}', [DashboardController::class, 'showTable'])->name('table.show');
    Route::post('/table/{table}', [DashboardController::class, 'store'])->name('table.store');
    Route::put('/table/{table}/{id}', [DashboardController::class, 'update'])->name('table.update');
    Route::delete('/table/{table}/{id}', [DashboardController::class, 'destroy'])->name('table.destroy');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
});
