<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\ChartController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\MutasiStokController;
use App\Http\Controllers\RekapController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TrashController;
use App\Http\Controllers\UserController;
use App\Models\Barang;
use App\Models\MutasiStok;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:5,1')->name('login.store');

    Route::get('/lupa-kata-sandi', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/lupa-kata-sandi', [PasswordResetLinkController::class, 'store'])->middleware('throttle:5,1')->name('password.email');
    Route::get('/reset-kata-sandi/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-kata-sandi', [NewPasswordController::class, 'store'])->middleware('throttle:10,1')->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/', DashboardController::class)->name('home');
    Route::get('/rekap', [RekapController::class, 'index'])->name('rekap.index');
    Route::get('/grafik', [ChartController::class, 'index'])->name('chart.index');

    Route::middleware('can:export')->prefix('export')->name('export.')->controller(ExportController::class)->group(function () {
        Route::get('/rekap/csv', 'rekapCsv')->name('rekap.csv');
        Route::get('/rekap/pdf', 'rekapPdf')->name('rekap.pdf');
        Route::get('/riwayat/csv', 'riwayatCsv')->name('riwayat.csv');
        Route::get('/riwayat/pdf', 'riwayatPdf')->name('riwayat.pdf');
    });

    Route::prefix('pengaturan')->name('settings.')->controller(SettingsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/profil', 'updateProfile')->name('profile.update');
        Route::put('/email', 'updateEmail')->middleware('throttle:10,1')->name('email.update');
        Route::put('/kata-sandi', 'updatePassword')->middleware('throttle:10,1')->name('password.update');
        Route::delete('/foto', 'resetAvatar')->name('avatar.reset');
    });

    Route::prefix('barang')->name('barang.')->controller(BarangController::class)->group(function () {
        Route::get('/', 'index')->name('index');

        Route::middleware('can:create,'.Barang::class)->group(function () {
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::post('/import', 'import')->name('import');
            Route::get('/import/template', 'importTemplate')->name('import.template');
        });

        Route::middleware('can:update,barang')->group(function () {
            Route::get('/{barang}/edit', 'edit')->name('edit');
            Route::put('/{barang}', 'update')->name('update');
        });

        Route::delete('/{barang}', 'destroy')
            ->middleware('can:delete,barang')
            ->name('destroy');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show']);
        Route::patch('/users/{user}/avatar/reset', [UserController::class, 'resetAvatar'])->name('users.avatar.reset');

        Route::get('/trash/{type?}', [TrashController::class, 'index'])
            ->whereIn('type', ['barang', 'mutasi', 'users'])
            ->name('trash.index');

        Route::post('/trash/{type}/{id}/restore', [TrashController::class, 'restore'])
            ->whereIn('type', ['barang', 'mutasi', 'users'])
            ->whereNumber('id')
            ->name('trash.restore');

        Route::get('/log-aktivitas', [ActivityLogController::class, 'index'])
            ->name('activity-logs.index');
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
