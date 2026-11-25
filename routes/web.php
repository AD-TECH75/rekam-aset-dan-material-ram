<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\MutasiStokController;
use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::view('/', 'home')->name('home');

    Route::prefix('barang')->name('barang.')->controller(BarangController::class)->group(function () {
        Route::get('/', 'index')->name('index');

        Route::middleware('can:create,'.Barang::class)->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
        });

        Route::middleware('can:update,barang')->group(function () {
            Route::get('/{barang}/edit', 'edit')->name('edit');
            Route::put('/{barang}', 'update')->name('update');
        });

        Route::delete('/{barang}', 'destroy')
            ->middleware('can:delete,barang')
            ->name('destroy');
    });

    Route::prefix('mutasi-stok')->name('mutasi.')->controller(MutasiStokController::class)->group(function () {
        Route::get('/', 'index')->name('index');

        Route::middleware('can:create,'.MutasiStok::class)->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
        });

        Route::middleware('can:update,mutasi')->group(function () {
            Route::get('/{mutasi}/edit', 'edit')->name('edit');
            Route::put('/{mutasi}', 'update')->name('update');
        });

        Route::delete('/{mutasi}', 'destroy')
            ->middleware('can:delete,mutasi')
            ->name('destroy');
    });
});
