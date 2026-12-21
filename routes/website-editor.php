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
Route::put('/look', [EditorController::class, 'look'])->name('look');
Route::post('/generate', [EditorController::class, 'generate'])->name('generate');
Route::post('/upload', [EditorController::class, 'upload'])->middleware('throttle:uploads')->name('upload');
Route::put('/links', [EditorController::class, 'links'])->name('links');
Route::put('/features', [EditorController::class, 'widgets'])->name('widgets');
Route::post('/offers', [EditorController::class, 'offer'])->middleware('throttle:uploads')->name('offer');
Route::post('/publish', [EditorController::class, 'publish'])->name('publish');
Route::get('/test/{kind}', [EditorController::class, 'test'])->name('test');
Route::get('/qr/{format}', [EditorController::class, 'qr'])->name('qr');
