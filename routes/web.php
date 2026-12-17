<?php

use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin\HomeController as AdminHome;
use App\Http\Controllers\Auth\InitialPasswordController;
use App\Http\Controllers\Dashboard\HomeController as DashboardHome;
use App\Http\Controllers\HomeRedirectController;
use App\Http\Controllers\LocaleController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => redirect()->route('login'));

Route::post('/locale/{locale}', LocaleController::class)->middleware('throttle:public')->name('locale');

Route::middleware(['guest', 'throttle:public'])->group(function () {
    Route::get('/setup-password/{token}', [InitialPasswordController::class, 'show'])->name('password.setup');
    Route::post('/setup-password/{token}', [InitialPasswordController::class, 'store'])->name('password.setup.store');
});

Route::middleware(['auth'])->group(function () {
    Route::get('/home', HomeRedirectController::class)->name('home');
    Route::get('/account/security', SecurityController::class)->middleware('password.confirm')->name('account.security');

    Route::middleware(['role:super_admin', 'two_factor'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', AdminHome::class)->name('home');
    });

    Route::middleware(['role:owner,staff'])->prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', DashboardHome::class)->name('home');
    });
});
