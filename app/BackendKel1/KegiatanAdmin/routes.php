<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel1\KegiatanAdmin\DokumentasiKegiatanController;
use App\BackendKel1\KegiatanAdmin\KegiatanAdminController;
use Illuminate\Support\Facades\Route;

// Admin (role 1) dan kaprodi (role 2). Batas jenis kegiatan untuk hapus diperiksa di controller.
Route::middleware(['auth:sanctum', PeranApi::class.':1,2'])
    ->prefix('admin/kegiatan')
    ->name('api.admin.kegiatan.')
    ->group(function () {
        Route::prefix('{id}/dokumentasi')->whereNumber('id')->controller(DokumentasiKegiatanController::class)->group(function () {
            Route::get('/', 'index')->name('dokumentasi.index');
            Route::post('/', 'store')->name('dokumentasi.store');
            Route::get('/{file}', 'show')->whereNumber('file')->name('dokumentasi.show');
            Route::delete('/{file}', 'destroy')->whereNumber('file')->name('dokumentasi.destroy');
        });
        Route::get('/ringkasan', [KegiatanAdminController::class, 'ringkasan'])->name('ringkasan');
        Route::get('/', [KegiatanAdminController::class, 'index'])->name('index');
        Route::post('/', [KegiatanAdminController::class, 'store'])->name('store');
        Route::get('/{id}', [KegiatanAdminController::class, 'show'])->whereNumber('id')->name('show');
        Route::delete('/{id}', [KegiatanAdminController::class, 'destroy'])->whereNumber('id')->name('destroy');
    });
