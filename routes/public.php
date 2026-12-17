<?php

use App\Http\Controllers\MediaController;
use App\Http\Controllers\PublicPageController;
use Illuminate\Support\Facades\Route;

/*
| Public, sessionless routes (no cookies, no sign-in state): business pages, their images and the
| sandbox for custom HTML. Loaded after routes/web.php, so platform paths always win; business
| addresses can never use a reserved path anyway.
*/

Route::get('/media/{uuid}', MediaController::class)->whereUuid('uuid')->name('media.show');

Route::get('/_sandbox/draft/{version}', [PublicPageController::class, 'draftEmbed'])
    ->whereNumber('version')->middleware('signed:relative')->name('page.sandbox.draft');

Route::get('/{slug}/embed', [PublicPageController::class, 'embed'])
    ->where('slug', PublicPageController::SLUG_PATTERN)->name('page.embed');

Route::get('/{slug}', [PublicPageController::class, 'show'])
    ->where('slug', PublicPageController::SLUG_PATTERN)->name('page.show');
