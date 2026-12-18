<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DiscountController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\ProductController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')
    ->controller(AuthController::class)
    ->group(function () {
        Route::post('/login', 'login')->name('auth.login');

        Route::middleware('auth:api')->group(function () {
            Route::post('/logout', 'logout')->name('auth.logout');
            Route::post('/refresh', 'refresh')->name('auth.refresh');
            Route::get('/me', 'me')->name('auth.me');
        });
    });

Route::prefix('categories')
    ->controller(CategoryController::class)
    ->group(function () {
        Route::get('/', 'index')->name('categories.index');
        Route::post('/', 'store')
            ->middleware(['auth:api', 'admin'])
            ->name('categories.store');
    });

Route::prefix('products')
    ->controller(ProductController::class)
    ->group(function () {
        Route::get('/', 'index')->name('products.index');
        Route::get('/search', 'search')->name('products.search');
        Route::post('/update-stock', 'updateStock')
            ->middleware(['auth:api', 'admin'])
            ->name('products.update-stock');
        Route::post('/', 'store')
            ->middleware(['auth:api', 'admin'])
            ->name('products.store');
        Route::get('/{id}', 'show')->name('products.show');
        Route::put('/{id}', 'update')
            ->middleware(['auth:api', 'admin'])
            ->name('products.update');
        Route::delete('/{id}', 'destroy')
            ->middleware(['auth:api', 'admin'])
            ->name('products.destroy');
    });

Route::prefix('products/{id}/discounts')
    ->controller(DiscountController::class)
    ->middleware(['auth:api', 'admin'])
    ->group(function () {
        Route::get('/', 'index')->name('products.discounts.index');
        Route::post('/', 'store')->name('products.discounts.store');
    });

Route::prefix('discounts/{id}')
    ->controller(DiscountController::class)
    ->middleware(['auth:api', 'admin'])
    ->group(function () {
        Route::put('/', 'update')->name('discounts.update');
        Route::delete('/', 'destroy')->name('discounts.destroy');
    });

Route::prefix('inventory')
    ->controller(InventoryController::class)
    ->group(function () {
        Route::get('/value', 'value')->name('inventory.value');
    });
