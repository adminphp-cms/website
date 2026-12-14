<?php

use App\Http\Controllers\ArticleController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\PageController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('home');

Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/{locale}', [DocsController::class, 'index'])->where('locale', '[a-z]{2}')->name('docs.locale');
Route::get('/docs/{locale}/{page}', [DocsController::class, 'show'])->where(['locale' => '[a-z]{2}', 'page' => '[a-z0-9-]+'])->name('docs.show');

Route::get('/articles', [ArticleController::class, 'index'])->name('articles.index');
Route::get('/articles/{slug}', [ArticleController::class, 'show'])->name('articles.show');

// Last: any other one-segment address is a page, except the admin.
Route::get('/{slug}', [PageController::class, 'show'])
    ->where('slug', '(?!'.preg_quote(config('adminphp.path'), '/').'$)[a-z0-9-]+')
    ->name('pages.show');
