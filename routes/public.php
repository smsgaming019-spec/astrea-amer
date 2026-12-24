<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\SiteController;
use App\Http\Controllers\SiteFileController;
use App\Http\Controllers\TrackController;
use App\Services\Tracking\CodeGenerator;
use Illuminate\Support\Facades\Route;

/*
| Public, sessionless routes (no cookies, no sign-in state): business pages, their images and the
| sandbox for custom HTML. Loaded after routes/web.php, so platform paths always win; business
| addresses can never use a reserved path anyway.
*/

// Marketing website (sessionless, cacheable, ?lang=ar for Arabic). Must come before /{slug}.
Route::get('/', [SiteController::class, 'home'])->name('site.home');
Route::get('/products', [SiteController::class, 'products'])->name('site.products');
Route::get('/how-it-works', [SiteController::class, 'how'])->name('site.how');
Route::get('/bundles', [SiteController::class, 'bundles'])->name('site.bundles');
Route::get('/about', [SiteController::class, 'about'])->name('site.about');
Route::get('/faq', [SiteController::class, 'faq'])->name('site.faq');
Route::get('/contact', [SiteController::class, 'contact'])->name('site.contact');
Route::get('/privacy', [SiteController::class, 'privacy'])->name('site.privacy');
Route::get('/terms', [SiteController::class, 'terms'])->name('site.terms');
Route::get('/nfc-technology', [SiteController::class, 'nfc'])->name('site.nfc');
Route::get('/features', [SiteController::class, 'features'])->name('site.features');
Route::get('/demos', [SiteController::class, 'demos'])->name('site.demos');
Route::get('/demos/{bundle}', [SiteController::class, 'demo'])->whereIn('bundle', ['essential', 'loyalty', 'marketing', 'engagement'])->name('site.demo');
Route::permanentRedirect('/pricing', '/bundles#pricing');

// Managed tracking addresses (cards, QR codes, page links). Must come before /{slug}.
Route::get('/t/{uid}', [TrackController::class, 'nfc'])->where('uid', CodeGenerator::PATTERN)->name('track.nfc');
// NTAG 424 DNA loyalty card: the chip adds a new signed ?d=…&m=… on every tap.
Route::get('/n/{code}', [TrackController::class, 'ntag424'])->where('code', CodeGenerator::PATTERN)->name('track.ntag424');
Route::get('/q/{code}', [TrackController::class, 'qr'])->where('code', CodeGenerator::PATTERN)->name('track.qr');
Route::get('/l/{link}', [TrackController::class, 'link'])->whereNumber('link')->name('track.link');
Route::post('/o/shown', [TrackController::class, 'offersShown'])->middleware('throttle:public')->name('track.offers-shown');
Route::get('/o/{offer}', [TrackController::class, 'offer'])->whereNumber('offer')->name('track.offer');

Route::get('/media/{uuid}', MediaController::class)->whereUuid('uuid')->name('media.show');

// Uploaded website designs: the entry page (with ASTREA blocks injected) and its static files, sandboxed.
Route::get('/_site/{slug}/{version}/{path}', [SiteFileController::class, 'published'])
    ->where(['slug' => PublicPageController::SLUG_PATTERN, 'version' => '[0-9]+', 'path' => '.+'])->name('site.file');
Route::get('/_sandbox/d/{version}/{expires}/{sig}/{path}', [SiteFileController::class, 'draft'])
    ->where(['version' => '[0-9]+', 'expires' => '[0-9]+', 'sig' => '[a-f0-9]{32}', 'path' => '.+'])->name('site.draft-file');

Route::get('/_sandbox/draft/{version}', [PublicPageController::class, 'draftEmbed'])
    ->whereNumber('version')->middleware('signed:relative')->name('page.sandbox.draft');

// Uploaded loyalty card design of a business (Admin → Websites → Loyalty card design), sandboxed.
Route::get('/_card/{business}/{key}/{path}', [SiteFileController::class, 'card'])
    ->where(['business' => '[0-9]+', 'key' => '[a-f0-9-]{36}', 'path' => '.+'])->name('card.file');

// Uploaded business card screen of a business (website editor, step 1), sandboxed.
Route::get('/_bcard/{business}/{key}/{path}', [SiteFileController::class, 'businessCard'])
    ->where(['business' => '[0-9]+', 'key' => '[a-f0-9-]{36}', 'path' => '.+'])->name('business-card.file');

// The full digital menu of a business.
Route::get('/menu/{slug}', [PublicPageController::class, 'menu'])
    ->where('slug', PublicPageController::SLUG_PATTERN)->name('menu.show');

Route::get('/{slug}/embed', [PublicPageController::class, 'embed'])
    ->where('slug', PublicPageController::SLUG_PATTERN)->name('page.embed');

Route::get('/{slug}/card', [PublicPageController::class, 'card'])
    ->where('slug', PublicPageController::SLUG_PATTERN)->name('page.card');

Route::get('/{slug}', [PublicPageController::class, 'show'])
    ->where('slug', PublicPageController::SLUG_PATTERN)->name('page.show');
