<?php

use App\Http\Controllers\Account\SecurityController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\Dashboard;
use App\Http\Controllers\Auth\InitialPasswordController;
use App\Http\Controllers\Dashboard\HomeController as DashboardHome;
use App\Http\Controllers\HomeRedirectController;
use App\Http\Controllers\LocaleController;
use App\Http\Controllers\EngagementController;
use App\Http\Controllers\LoyaltyController;
use Illuminate\Support\Facades\Route;

Route::post('/locale/{locale}', LocaleController::class)->middleware('throttle:public')->name('locale');

/*
| Loyalty card, customer side (Bundle One). Needs the session: the tap token is bound to it.
| Reached from /t/{uid} or /q/{code} of a loyalty card; 404 unless the business has the feature.
*/
/*
| Reviews and engagement, customer side (Bundle Three). 404 unless the business has the feature.
| The draw and the review link are separate routes with nothing connecting them.
*/
Route::middleware('throttle:engagement')->name('engagement.')->group(function () {
    Route::get('/r/{slug}', [EngagementController::class, 'review'])->name('review');
    Route::get('/survey/{slug}', [EngagementController::class, 'survey'])->name('survey');
    Route::post('/survey/{slug}', [EngagementController::class, 'submitSurvey'])->middleware('throttle:engagement-post')->name('survey.submit');
    Route::get('/poll/{slug}', [EngagementController::class, 'poll'])->name('poll');
    Route::post('/poll/{slug}', [EngagementController::class, 'votePoll'])->middleware('throttle:engagement-post')->name('poll.vote');
    Route::get('/draw/{slug}', [EngagementController::class, 'draw'])->name('draw');
    Route::post('/draw/{slug}', [EngagementController::class, 'enterDraw'])->middleware('throttle:engagement-post')->name('draw.enter');
});

// Polled by the customer's waiting screen; its own limit so several customers on one shop Wi-Fi are not blocked.
Route::get('/loyalty/{slug}/claim', [LoyaltyController::class, 'claimState'])->middleware('throttle:loyalty-poll')->name('loyalty.claim');

Route::middleware('throttle:loyalty')->prefix('loyalty')->name('loyalty.')->group(function () {
    Route::get('/tap/{token}', [LoyaltyController::class, 'tap'])->where('token', '[A-Za-z0-9]{40}')->name('tap');
    Route::get('/{slug}', [LoyaltyController::class, 'show'])->name('show');
    Route::post('/{slug}/register', [LoyaltyController::class, 'register'])->name('register');
    Route::post('/{slug}/sign-in', [LoyaltyController::class, 'signIn'])->name('sign-in');
    Route::post('/{slug}/check-in', [LoyaltyController::class, 'checkIn'])->name('check-in');
    Route::post('/{slug}/pin', [LoyaltyController::class, 'changePin'])->name('pin');
    Route::get('/{slug}/reward', [LoyaltyController::class, 'reward'])->name('reward');
    Route::post('/{slug}/reward/play', [LoyaltyController::class, 'play'])->name('play');
    Route::post('/{slug}/forget', [LoyaltyController::class, 'forget'])->name('forget');
    // Offers on the phone (notifications): only for a signed-in customer who says yes.
    Route::post('/{slug}/push', [LoyaltyController::class, 'pushOn'])->name('push.on');
    Route::delete('/{slug}/push', [LoyaltyController::class, 'pushOff'])->name('push.off');
    Route::get('/{slug}/app.webmanifest', [LoyaltyController::class, 'manifest'])->name('manifest');
    Route::get('/{slug}/message/{token}', [LoyaltyController::class, 'message'])->where('token', '[A-Za-z0-9]{32}')->name('message');
});

Route::middleware(['guest', 'throttle:public'])->group(function () {
    Route::get('/setup-password/{token}', [InitialPasswordController::class, 'show'])->name('password.setup');
    Route::post('/setup-password/{token}', [InitialPasswordController::class, 'store'])->name('password.setup.store');
});

Route::get('/staff/app.webmanifest', [App\Http\Controllers\StaffAppController::class, 'manifest'])->name('staff.manifest');

Route::middleware(['auth'])->group(function () {
    Route::get('/home', HomeRedirectController::class)->name('home');
    Route::get('/account/security', SecurityController::class)->middleware('password.confirm')->name('account.security');

    /*
    | Super Admin. Every route here: signed in, role super_admin, 2FA confirmed, platform mode.
    */
    Route::middleware(['role:super_admin', 'two_factor', 'throttle:admin'])->prefix('admin')->name('admin.')->group(function () {
        Route::get('/', Admin\HomeController::class)->name('home');
        Route::get('/search', Admin\SearchController::class)->name('search');

        Route::get('/websites', [Admin\WebsiteController::class, 'index'])->name('websites.index');
        Route::get('/websites/create', [Admin\WebsiteController::class, 'create'])->name('websites.create');
        Route::post('/websites', [Admin\WebsiteController::class, 'store'])->name('websites.store');
        Route::post('/websites/{business}/ntag424', [App\Http\Controllers\Website\EditorController::class, 'ntag424'])->whereNumber('business')->name('websites.ntag424');
        // The loyalty card's look is set by the Super Admin only (owner 2026-12-23).
        Route::prefix('/websites/{business}/card')->whereNumber('business')->name('websites.card.')->controller(Admin\LoyaltyCardController::class)->group(function () {
            Route::get('/', 'edit')->name('edit');
            Route::post('/', 'update')->middleware('throttle:uploads')->name('update');
            Route::post('/upload', 'upload')->middleware('throttle:uploads')->name('upload');
            Route::get('/file', 'download')->name('download');
        });
        Route::prefix('/websites/{business}')->whereNumber('business')->name('websites.')->group(base_path('routes/website-editor.php'));

        Route::get('/businesses', [Admin\BusinessController::class, 'index'])->name('businesses.index');
        Route::get('/businesses/create', [Admin\BusinessController::class, 'create'])->name('businesses.create');
        Route::post('/businesses', [Admin\BusinessController::class, 'store'])->name('businesses.store');
        Route::get('/businesses/{business}', [Admin\BusinessController::class, 'show'])->name('businesses.show');
        Route::get('/businesses/{business}/edit', [Admin\BusinessController::class, 'edit'])->name('businesses.edit');
        Route::put('/businesses/{business}', [Admin\BusinessController::class, 'update'])->name('businesses.update');
        Route::post('/businesses/{business}/suspend', [Admin\BusinessController::class, 'suspend'])->name('businesses.suspend');
        Route::post('/businesses/{business}/reactivate', [Admin\BusinessController::class, 'reactivate'])->name('businesses.reactivate');
        Route::post('/businesses/{business}/archive', [Admin\BusinessController::class, 'archive'])->name('businesses.archive');
        Route::get('/nfc', [Admin\NfcController::class, 'index'])->name('nfc.index');
        Route::get('/nfc/cards/create', [Admin\NfcController::class, 'create'])->name('nfc.create');
        Route::post('/nfc/cards', [Admin\NfcController::class, 'store'])->name('nfc.store');
        Route::get('/nfc/cards/export', [Admin\NfcController::class, 'export'])->name('nfc.export');
        Route::get('/nfc/cards/{card}', [Admin\NfcController::class, 'show'])->name('nfc.show');
        Route::put('/nfc/cards/{card}', [Admin\NfcController::class, 'update'])->name('nfc.update');
        Route::post('/nfc/cards/{card}/assign', [Admin\NfcController::class, 'assign'])->name('nfc.assign');
        Route::post('/nfc/cards/{card}/unassign', [Admin\NfcController::class, 'unassign'])->name('nfc.unassign');
        Route::post('/nfc/cards/{card}/status', [Admin\NfcController::class, 'status'])->name('nfc.status');
        Route::get('/nfc/cards/{card}/qr/{format}', [Admin\NfcController::class, 'cardQr'])->name('nfc.card-qr');
        Route::post('/nfc/qr', [Admin\NfcController::class, 'storeQr'])->name('nfc.qr.store');
        Route::put('/nfc/qr/{qr}', [Admin\NfcController::class, 'updateQr'])->name('nfc.qr.update');
        Route::get('/nfc/qr/{qr}/image/{format}', [Admin\NfcController::class, 'qrImage'])->name('nfc.qr.image');
        Route::get('/businesses/{business}/analytics', [Admin\BusinessAnalyticsController::class, 'show'])->name('businesses.analytics');
        Route::get('/businesses/{business}/analytics.csv', [Admin\BusinessAnalyticsController::class, 'csv'])->name('businesses.analytics.csv');
        Route::get('/businesses/{business}/page', [Admin\BusinessPageController::class, 'show'])->name('businesses.page');
        Route::post('/businesses/{business}/page/html', [Admin\BusinessPageController::class, 'customHtml'])->name('businesses.page.html');
        Route::post('/businesses/{business}/page/builder', [Admin\BusinessPageController::class, 'useBuilder'])->name('businesses.page.builder');
        Route::post('/businesses/{business}/page/publish', [Admin\BusinessPageController::class, 'publish'])->name('businesses.page.publish');
        Route::post('/businesses/{business}/page/preview', [Admin\BusinessPageController::class, 'startPreview'])->name('businesses.page.preview.start');
        Route::get('/businesses/{business}/page/preview/{preview}', [Admin\BusinessPageController::class, 'preview'])->name('businesses.page.preview');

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

        Route::get('/guide', [Admin\GuideController::class, 'index'])->name('guide.index');
        Route::get('/guide/{guide}', [Admin\GuideController::class, 'show'])->name('guide.show');
        Route::get('/contact', [Admin\ContactController::class, 'edit'])->name('contact.edit');
        Route::put('/contact', [Admin\ContactController::class, 'update'])->name('contact.update');
        Route::get('/prices', [Admin\PriceController::class, 'index'])->name('prices.index');
        Route::post('/prices', [Admin\PriceController::class, 'store'])->name('prices.store');
        Route::post('/prices/payment', [Admin\PriceController::class, 'payment'])->name('prices.payment');
        Route::post('/prices/{price}/end', [Admin\PriceController::class, 'end'])->name('prices.end');
        Route::get('/themes', [Admin\ThemeController::class, 'index'])->name('themes.index');
        Route::get('/themes/new', [Admin\ThemeController::class, 'form'])->name('themes.create');
        Route::post('/themes', [Admin\ThemeController::class, 'save'])->name('themes.store');
        Route::get('/themes/{theme}', [Admin\ThemeController::class, 'form'])->whereNumber('theme')->name('themes.edit');
        Route::put('/themes/{theme}', [Admin\ThemeController::class, 'save'])->whereNumber('theme')->name('themes.update');

        Route::get('/requests', [Admin\ActivationRequestController::class, 'index'])->name('requests.index');
        Route::get('/requests/{activationRequest}', [Admin\ActivationRequestController::class, 'show'])->name('requests.show');
        Route::post('/requests/{activationRequest}/approve', [Admin\ActivationRequestController::class, 'approve'])->name('requests.approve');
        Route::post('/requests/{activationRequest}/verify-payment', [Admin\ActivationRequestController::class, 'verifyPayment'])->name('requests.verify-payment');
        Route::get('/requests/{activationRequest}/receipt', [Admin\ActivationRequestController::class, 'receipt'])->name('requests.receipt');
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
        Route::post('/businesses/{business}/dashboard-preview', [Admin\DashboardPreviewController::class, 'start'])->name('businesses.dashboard-preview');
        Route::post('/dashboard-preview/end', [Admin\DashboardPreviewController::class, 'end'])->name('dashboard-preview.end');
        Route::get('/system/health', [Admin\SystemController::class, 'health'])->name('system.health');
        Route::get('/system/backups', [Admin\SystemController::class, 'backups'])->name('system.backups');
        Route::post('/system/backups', [Admin\SystemController::class, 'runBackup'])->middleware('throttle:6,1')->name('system.backups.run');
        Route::get('/system/backups/{backup}/download', [Admin\SystemController::class, 'download'])->middleware('throttle:10,1')->name('system.backups.download');
    });

    // Renewal-only page for an owner whose business was suspended because the base plan ended.
    Route::middleware(['role:owner'])->prefix('renewal')->name('renewal.')->group(function () {
        Route::get('/', [App\Http\Controllers\RenewalController::class, 'show'])->name('show');
        Route::post('/', [App\Http\Controllers\RenewalController::class, 'store'])->middleware('throttle:public')->name('request');
    });

    /*
    | Business dashboard (owner and staff). Tenant scope is set to the user's business before any
    | binding. Staff reach only what their permissions allow; some screens are owner-only.
    */
    // ASTREA Staff: the counter screen on the employee's phone.
    Route::middleware(['role:owner,staff', 'throttle:admin', 'feature:loyalty_card', 'permission:redemptions.redeem'])->prefix('staff')->name('staff.')->group(function () {
        Route::get('/', [App\Http\Controllers\StaffAppController::class, 'show'])->name('home');
        Route::get('/claims', [App\Http\Controllers\StaffAppController::class, 'claims'])->name('claims');
    });

    Route::middleware(['role:owner,staff', 'throttle:admin'])->prefix('dashboard')->name('dashboard.')->group(function () {
        Route::get('/', DashboardHome::class)->name('home');

        Route::get('/notifications', [Dashboard\NotificationController::class, 'index'])->name('notifications.index');
        Route::post('/notifications/read-all', [Dashboard\NotificationController::class, 'readAll'])->name('notifications.read-all');
        Route::post('/notifications/{id}/read', [Dashboard\NotificationController::class, 'read'])->name('notifications.read');

        // Plans & Features (owner decision 2026-12-20). /dashboard/bundles stays as an old link.
        Route::get('/plans', [Dashboard\PlanController::class, 'index'])->name('plans.index');
        Route::get('/plans/status', [Dashboard\PlanController::class, 'status'])->name('plans.status');
        Route::post('/plans/{bundle}/request', [Dashboard\PlanController::class, 'request'])->middleware(['permission:owner', 'throttle:uploads'])->name('plans.request');
        Route::redirect('/bundles', '/dashboard/plans')->name('bundles.index');

        Route::get('/billing', Dashboard\BillingController::class)->middleware('permission:billing.view')->name('billing');

        Route::middleware('permission:owner')->group(function () {
            Route::get('/profile', [Dashboard\ProfileController::class, 'edit'])->name('profile.edit');
            Route::put('/profile', [Dashboard\ProfileController::class, 'update'])->name('profile.update');

            Route::get('/staff', [Dashboard\StaffController::class, 'index'])->name('staff.index');
            Route::get('/staff/create', [Dashboard\StaffController::class, 'create'])->name('staff.create');
            Route::post('/staff', [Dashboard\StaffController::class, 'store'])->name('staff.store');
            Route::get('/staff/{member}/edit', [Dashboard\StaffController::class, 'edit'])->name('staff.edit');
            Route::put('/staff/{member}', [Dashboard\StaffController::class, 'update'])->name('staff.update');
            Route::post('/staff/{member}/suspend', [Dashboard\StaffController::class, 'suspend'])->name('staff.suspend');
            Route::post('/staff/{member}/reactivate', [Dashboard\StaffController::class, 'reactivate'])->name('staff.reactivate');
            Route::post('/staff/{member}/setup-link', [Dashboard\StaffController::class, 'setupLink'])->name('staff.setup-link');
        });

        Route::middleware('permission:page.edit')->group(function () {
            Route::get('/cards', [Dashboard\CardsController::class, 'index'])->name('cards.index');
            Route::get('/cards/{card}/qr/{format}', [Dashboard\CardsController::class, 'cardQr'])->name('cards.card-qr');
            Route::get('/cards/qr/{qr}/{format}', [Dashboard\CardsController::class, 'qrImage'])->name('cards.qr-image');
        });
        // Bundle One — loyalty. Feature must be unlocked (server-side); each screen checks its own permission.
        Route::middleware('feature:loyalty_card')->prefix('loyalty')->name('loyalty.')->group(function () {
            Route::get('/', [Dashboard\LoyaltyController::class, 'index'])->name('index');
            Route::middleware('permission:customers.view')->group(function () {
                Route::get('/customers', [Dashboard\LoyaltyController::class, 'customers'])->name('customers');
                Route::get('/customers.xlsx', [Dashboard\LoyaltyController::class, 'customersFile'])->name('customers.file');
                Route::get('/customers/{customer}', [Dashboard\LoyaltyController::class, 'customer'])->whereNumber('customer')->name('customer');
            });
            Route::post('/customers/{customer}/reset-pin', [Dashboard\LoyaltyController::class, 'resetPin'])->whereNumber('customer')->middleware('permission:customers.reset_pin')->name('reset-pin');
            Route::post('/customers/{customer}/block', [Dashboard\LoyaltyController::class, 'block'])->whereNumber('customer')->middleware('permission:fraud.review')->name('block');
            Route::middleware('permission:prizes.manage')->group(function () {
                Route::get('/prizes', [Dashboard\LoyaltyController::class, 'prizes'])->name('prizes');
                Route::put('/prizes', [Dashboard\LoyaltyController::class, 'savePrizes'])->name('prizes.save');
            });
            Route::middleware('permission:redemptions.redeem')->group(function () {
                Route::get('/redeem', [Dashboard\LoyaltyController::class, 'redeemForm'])->name('redeem');
                Route::post('/redeem', [Dashboard\LoyaltyController::class, 'redeem'])->name('redeem.store');
                Route::get('/cashier/claims', [Dashboard\LoyaltyController::class, 'claims'])->name('claims');
                Route::post('/cashier/claims/{claim}/confirm', [Dashboard\LoyaltyController::class, 'confirmClaim'])->whereNumber('claim')->name('claims.confirm');
                Route::post('/cashier/claims/{claim}/reject', [Dashboard\LoyaltyController::class, 'rejectClaim'])->whereNumber('claim')->name('claims.reject');
            });
            Route::middleware('permission:fraud.review')->group(function () {
                Route::get('/review', [Dashboard\LoyaltyController::class, 'review'])->name('review');
                Route::post('/review/{flag}', [Dashboard\LoyaltyController::class, 'decideFlag'])->whereNumber('flag')->name('review.decide');
            });
            // Notifications to customers' phones: written, designed and timed by the owner.
            Route::middleware('permission:owner')->prefix('notifications')->name('push.')->controller(Dashboard\PushController::class)->group(function () {
                Route::get('/', 'index')->name('index');
                Route::post('/', 'store')->middleware('throttle:uploads')->name('store');
                Route::post('/{message}/cancel', 'cancel')->whereNumber('message')->name('cancel');
            });
            Route::middleware('permission:owner')->group(function () {
                Route::get('/settings', [Dashboard\LoyaltyController::class, 'settings'])->name('settings');
                Route::put('/settings', [Dashboard\LoyaltyController::class, 'saveSettings'])->name('settings.save');
                Route::get('/qr/{format}', [Dashboard\LoyaltyController::class, 'qr'])->name('qr');
            });
        });

        // Bundle Two — offers, events, campaigns. Each part needs its own unlocked feature and permission.
        Route::prefix('marketing')->name('marketing.')->group(function () {
            Route::middleware(['feature:offers', 'permission:offers.manage'])->group(function () {
                Route::get('/offers', [Dashboard\MarketingController::class, 'offers'])->name('offers');
                Route::get('/offers/new', [Dashboard\MarketingController::class, 'offerForm'])->name('offers.create');
                Route::post('/offers', [Dashboard\MarketingController::class, 'saveOffer'])->middleware('throttle:uploads')->name('offers.store');
                Route::get('/offers/{offer}', [Dashboard\MarketingController::class, 'offerForm'])->whereNumber('offer')->name('offers.edit');
                Route::post('/offers/{offer}', [Dashboard\MarketingController::class, 'saveOffer'])->whereNumber('offer')->middleware('throttle:uploads')->name('offers.update');
                Route::delete('/offers/{offer}', [Dashboard\MarketingController::class, 'deleteOffer'])->whereNumber('offer')->name('offers.destroy');
                Route::post('/offers/{offer}/state/{action}', [Dashboard\MarketingController::class, 'offerAction'])->whereNumber('offer')->whereIn('action', ['publish', 'pause', 'resume'])->name('offers.action');
                Route::post('/offers/{offer}/move/{direction}', [Dashboard\MarketingController::class, 'moveOffer'])->whereNumber('offer')->whereIn('direction', ['up', 'down'])->name('offers.move');
            });
            Route::middleware(['feature:events', 'permission:offers.manage'])->group(function () {
                Route::get('/events', [Dashboard\MarketingController::class, 'events'])->name('events');
                Route::get('/events/new', [Dashboard\MarketingController::class, 'eventForm'])->name('events.create');
                Route::post('/events', [Dashboard\MarketingController::class, 'saveEvent'])->name('events.store');
                Route::get('/events/{event}', [Dashboard\MarketingController::class, 'eventForm'])->whereNumber('event')->name('events.edit');
                Route::put('/events/{event}', [Dashboard\MarketingController::class, 'saveEvent'])->whereNumber('event')->name('events.update');
                Route::delete('/events/{event}', [Dashboard\MarketingController::class, 'deleteEvent'])->whereNumber('event')->name('events.destroy');
            });
            Route::middleware(['feature:polls', 'permission:offers.manage'])->group(function () {
                Route::get('/polls', [Dashboard\PollController::class, 'index'])->name('polls');
                Route::get('/polls/new', [Dashboard\PollController::class, 'form'])->name('polls.create');
                Route::post('/polls', [Dashboard\PollController::class, 'save'])->name('polls.store');
                Route::get('/polls/{poll}', [Dashboard\PollController::class, 'form'])->whereNumber('poll')->name('polls.edit');
                Route::put('/polls/{poll}', [Dashboard\PollController::class, 'save'])->whereNumber('poll')->name('polls.update');
                Route::delete('/polls/{poll}', [Dashboard\PollController::class, 'destroy'])->whereNumber('poll')->name('polls.destroy');
                Route::post('/polls/{poll}/{action}', [Dashboard\PollController::class, 'action'])->whereNumber('poll')->whereIn('action', ['open', 'close'])->name('polls.action');
            });
            Route::middleware(['feature:campaigns', 'permission:campaigns.manage'])->group(function () {
                Route::get('/campaigns', [Dashboard\MarketingController::class, 'campaigns'])->name('campaigns');
                Route::get('/campaigns/new', [Dashboard\MarketingController::class, 'campaignForm'])->name('campaigns.create');
                Route::post('/campaigns', [Dashboard\MarketingController::class, 'saveCampaign'])->name('campaigns.store');
                Route::get('/campaigns/{campaign}', [Dashboard\MarketingController::class, 'campaignForm'])->whereNumber('campaign')->name('campaigns.edit');
                Route::put('/campaigns/{campaign}', [Dashboard\MarketingController::class, 'saveCampaign'])->whereNumber('campaign')->name('campaigns.update');
                Route::delete('/campaigns/{campaign}', [Dashboard\MarketingController::class, 'deleteCampaign'])->whereNumber('campaign')->name('campaigns.destroy');
                Route::post('/campaigns/{campaign}/{action}', [Dashboard\MarketingController::class, 'campaignAction'])->whereNumber('campaign')->whereIn('action', ['activate', 'pause', 'resume', 'cancel'])->name('campaigns.action');
                Route::get('/campaigns/{campaign}/preview', [Dashboard\MarketingController::class, 'preview'])->whereNumber('campaign')->name('campaigns.preview');
            });
        });
        // Bundle Three — reviews and engagement. Each part needs its own unlocked feature and permission.
        Route::prefix('engagement')->name('engagement.')->group(function () {
            Route::middleware(['feature:google_review', 'permission:page.edit'])->group(function () {
                Route::get('/reviews', [Dashboard\EngagementController::class, 'reviews'])->name('reviews');
                Route::put('/reviews', [Dashboard\EngagementController::class, 'saveReviews'])->name('reviews.update');
            });
            Route::middleware('feature:survey')->group(function () {
                Route::get('/survey', [Dashboard\EngagementController::class, 'survey'])->middleware('permission:survey.view')->name('survey');
                Route::get('/survey/questions', [Dashboard\EngagementController::class, 'surveyForm'])->middleware('permission:owner')->name('survey.edit');
                Route::put('/survey/questions', [Dashboard\EngagementController::class, 'saveSurvey'])->middleware('permission:owner')->name('survey.update');
            });
            Route::middleware(['feature:monthly_draw', 'permission:draw.manage'])->group(function () {
                Route::get('/draw', [Dashboard\EngagementController::class, 'draw'])->name('draw');
                Route::get('/draw/{draw}', [Dashboard\EngagementController::class, 'drawMonth'])->whereNumber('draw')->name('draw.month');
                Route::put('/draw/{draw}', [Dashboard\EngagementController::class, 'saveDrawSettings'])->whereNumber('draw')->name('draw.update');
                Route::post('/draw/{draw}/{action}', [Dashboard\EngagementController::class, 'drawAction'])->whereNumber('draw')->whereIn('action', ['pick', 'again', 'confirm'])->name('draw.action');
            });
        });
        Route::middleware(['feature:analytics', 'permission:analytics.view'])->group(function () {
            Route::get('/analytics', [Dashboard\AnalyticsController::class, 'show'])->name('analytics');
            Route::get('/analytics.csv', [Dashboard\AnalyticsController::class, 'csv'])->name('analytics.csv');
        });
        Route::middleware('permission:page.edit')->prefix('website')->name('website.')->group(base_path('routes/website-editor.php'));
        Route::middleware('permission:page.edit')->prefix('page')->name('page.')->group(function () {
            Route::get('/', [Dashboard\PageController::class, 'edit'])->name('edit');
            Route::get('/preview', [Dashboard\PageController::class, 'preview'])->name('preview');
            Route::put('/look', [Dashboard\PageController::class, 'updateLook'])->name('look');
            Route::put('/theme', [Dashboard\PageController::class, 'applyTheme'])->middleware('feature:themes')->name('theme');
            Route::post('/images', [Dashboard\PageController::class, 'upload'])->middleware('throttle:uploads')->name('upload');
            Route::delete('/images', [Dashboard\PageController::class, 'removeImage'])->name('image.remove');
            Route::put('/links', [Dashboard\PageController::class, 'updateLinks'])->name('links');
            Route::post('/publish', [Dashboard\PageController::class, 'publish'])->name('publish');
            Route::post('/versions/{version}/restore', [Dashboard\PageController::class, 'restore'])->whereNumber('version')->name('restore');
        });
    });
});
