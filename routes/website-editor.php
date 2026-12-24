<?php

use App\Http\Controllers\Website\EditorController;
use Illuminate\Support\Facades\Route;

/*
| The website editor. Loaded twice with the same controller: for the Super Admin under
| /admin/websites/{business} and for the owner/staff under /dashboard/website (their own business).
*/

Route::get('/', [EditorController::class, 'edit'])->name('edit');
Route::get('/preview', [EditorController::class, 'preview'])->name('preview');
Route::put('/info', [EditorController::class, 'info'])->name('info');
Route::post('/logo', [EditorController::class, 'logo'])->middleware('throttle:uploads')->name('logo');
Route::put('/hours', [EditorController::class, 'hours'])->name('hours');
Route::prefix('menu')->name('menu.')->controller(\App\Http\Controllers\Website\MenuController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('/categories', 'saveCategory')->name('category.store');
    Route::put('/categories/{category}', 'saveCategory')->whereNumber('category')->name('category.update');
    Route::delete('/categories/{category}', 'deleteCategory')->whereNumber('category')->name('category.destroy');
    Route::post('/categories/{category}/move/{direction}', 'moveCategory')->whereNumber('category')->name('category.move');
    Route::get('/items/new', 'itemForm')->name('item.create');
    Route::post('/items', 'saveItem')->middleware('throttle:uploads')->name('item.store');
    Route::get('/items/{item}', 'itemForm')->whereNumber('item')->name('item.edit');
    Route::post('/items/{item}', 'saveItem')->whereNumber('item')->middleware('throttle:uploads')->name('item.update');
    Route::post('/items/{item}/available', 'toggleItem')->whereNumber('item')->name('item.toggle');
    Route::delete('/items/{item}', 'deleteItem')->whereNumber('item')->name('item.destroy');
    Route::post('/items/{item}/move/{direction}', 'moveItem')->whereNumber('item')->name('item.move');
});
Route::put('/look', [EditorController::class, 'look'])->name('look');
Route::post('/generate', [EditorController::class, 'generate'])->name('generate');
Route::post('/upload', [EditorController::class, 'upload'])->middleware('throttle:uploads')->name('upload');
Route::put('/links', [EditorController::class, 'links'])->name('links');
Route::put('/features', [EditorController::class, 'widgets'])->name('widgets');
Route::post('/offers', [EditorController::class, 'offer'])->middleware('throttle:uploads')->name('offer');
Route::post('/publish', [EditorController::class, 'publish'])->name('publish');
Route::get('/test/{kind}', [EditorController::class, 'test'])->name('test');
Route::get('/qr/{format}', [EditorController::class, 'qr'])->name('qr');
Route::prefix('business-card')->name('bcard.')->controller(\App\Http\Controllers\Website\BusinessCardController::class)->group(function () {
    Route::post('/', 'upload')->middleware('throttle:uploads')->name('upload');
    Route::delete('/', 'remove')->name('remove');
    Route::get('/test', 'test')->name('test');
    Route::get('/qr/{format}', 'qr')->name('qr');
});
