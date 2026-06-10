<?php

use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => view('welcome'));

Route::get('/search', [ProductController::class, 'searchForm'])->name('products.search.form');
Route::post('/search', [ProductController::class, 'search'])->name('products.search');

Route::resource('products', ProductController::class);
Route::post('products/{product}/scrape', [ProductController::class, 'scrape'])
    ->name('products.scrape');
