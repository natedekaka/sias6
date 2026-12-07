<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route(auth()->user()->dashboardRoute());
    }

    return redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth')
    ->name('logout');

Route::get('/admin', [DashboardController::class, 'admin'])
    ->middleware(['auth', 'role:admin'])
    ->name('admin.dashboard');

Route::get('/piket', [DashboardController::class, 'piket'])
    ->middleware(['auth', 'role:guru_piket'])
    ->name('piket.dashboard');

Route::get('/wali', [DashboardController::class, 'wali'])
    ->middleware(['auth', 'role:wali_kelas'])
    ->name('wali.dashboard');

Route::get('/kepala', [DashboardController::class, 'kepala'])
    ->middleware(['auth', 'role:kepala_sekolah'])
    ->name('kepala.dashboard');
