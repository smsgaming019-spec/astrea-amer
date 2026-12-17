<?php

use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin;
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

    /*
    | Super Admin. Every route here: signed in, role super_admin, 2FA confirmed, platform mode.
    */
    Route::middleware(['role:super_admin', 'two_factor', 'throttle:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\HomeController::class)->name('home');
        Route::get('/search', Admin\SearchController::class)->name('search');

        Route::get('/businesses', [Admin\BusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/create', [Admin\BusinessController::class, 'create'])->name('businesses.create');
        Route::post('/businesses', [Admin\BusinessController::class, 'store'])->name('businesses.store');
        Route::get('/businesses/{business}', [Admin\BusinessController::class, 'show'])->name('businesses.show');
        Route::get('/businesses/{business}/edit', [Admin\BusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('/businesses/{business}', [Admin\BusinessController::class, 'update'])->name('businesses.update');
        Route::post('/businesses/{business}/suspend', [Admin\BusinessController::class, 'suspend'])->name('businesses.suspend');
        Route::post('/businesses/{business}/reactivate', [Admin\BusinessController::class, 'reactivate'])->name('businesses.reactivate');
        Route::post('/businesses/{business}/archive', [Admin\BusinessController::class, 'archive'])->name('businesses.archive');

        Route::get('/accounts', [Admin\AccountController::class, 'index'])->name('accounts.index');
        Route::get('/accounts/create', [Admin\AccountController::class, 'create'])->name('accounts.create');
        Route::post('/accounts', [Admin\AccountController::class, 'store'])->name('accounts.store');
        Route::get('/accounts/{user}/edit', [Admin\AccountController::class, 'edit'])->name('accounts.edit');
        Route::put('/accounts/{user}', [Admin\AccountController::class, 'update'])->name('accounts.update');
        Route::post('/accounts/{user}/suspend', [Admin\AccountController::class, 'suspend'])->name('accounts.suspend');
        Route::post('/accounts/{user}/reactivate', [Admin\AccountController::class, 'reactivate'])->name('accounts.reactivate');
        Route::post('/accounts/{user}/setup-link', [Admin\AccountController::class, 'setupLink'])->name('accounts.setup-link');

        Route::get('/bundles', [Admin\BundleController::class, 'index'])->name('bundles.index');
        Route::get('/bundles/{bundle}/edit', [Admin\BundleController::class, 'edit'])->name('bundles.edit');
        Route::put('/bundles/{bundle}', [Admin\BundleController::class, 'update'])->name('bundles.update');
        Route::get('/features/{feature}/edit', [Admin\BundleController::class, 'editFeature'])->name('features.edit');
        Route::put('/features/{feature}', [Admin\BundleController::class, 'updateFeature'])->name('features.update');

        Route::get('/prices', [Admin\PriceController::class, 'index'])->name('prices.index');
        Route::post('/prices', [Admin\PriceController::class, 'store'])->name('prices.store');
        Route::post('/prices/{price}/end', [Admin\PriceController::class, 'end'])->name('prices.end');

        Route::get('/requests', [Admin\ActivationRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{activationRequest}', [Admin\ActivationRequestController::class, 'show'])->name('requests.show');
        Route::post('/requests/{activationRequest}/approve', [Admin\ActivationRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{activationRequest}/reject', [Admin\ActivationRequestController::class, 'reject'])->name('requests.reject');

        Route::get('/subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::get('/subscriptions/create', [Admin\SubscriptionController::class, 'create'])->name('subscriptions.create');
        Route::post('/subscriptions', [Admin\SubscriptionController::class, 'store'])->name('subscriptions.store');
        Route::get('/subscriptions/{subscription}', [Admin\SubscriptionController::class, 'show'])->name('subscriptions.show');
        Route::post('/subscriptions/{subscription}/renew', [Admin\SubscriptionController::class, 'renew'])->name('subscriptions.renew');
        Route::post('/subscriptions/{subscription}/cancel', [Admin\SubscriptionController::class, 'cancel'])->name('subscriptions.cancel');

        Route::get('/invoices', [Admin\InvoiceController::class, 'index'])->name('invoices.index');
        Route::get('/invoices/create', [Admin\InvoiceController::class, 'create'])->name('invoices.create');
        Route::post('/invoices', [Admin\InvoiceController::class, 'store'])->name('invoices.store');
        Route::get('/invoices/{invoice}', [Admin\InvoiceController::class, 'show'])->name('invoices.show');
        Route::get('/invoices/{invoice}/edit', [Admin\InvoiceController::class, 'edit'])->name('invoices.edit');
        Route::put('/invoices/{invoice}', [Admin\InvoiceController::class, 'update'])->name('invoices.update');
        Route::post('/invoices/{invoice}/issue', [Admin\InvoiceController::class, 'issue'])->name('invoices.issue');
        Route::post('/invoices/{invoice}/pay', [Admin\InvoiceController::class, 'pay'])->name('invoices.pay');
        Route::post('/invoices/{invoice}/void', [Admin\InvoiceController::class, 'void'])->name('invoices.void');

        Route::get('/notifications', [Admin\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [Admin\NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [Admin\NotificationController::class, 'read'])->name('notifications.read');

        Route::get('/activity', [Admin\ActivityController::class, 'index'])->name('activity.index');
    });

    // Renewal-only page for an owner whose business was suspended because the base plan ended.
    Route::middleware(['role:owner'])->prefix('renewal')->name('renewal.')->group(function () {
        Route::get('/', [App\Http\Controllers\RenewalController::class, 'show'])->name('show');
        Route::post('/', [App\Http\Controllers\RenewalController::class, 'store'])->middleware('throttle:public')->name('request');
    });

    Route::middleware(['role:owner,staff'])->prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', DashboardHome::class)->name('home');
    });
});
