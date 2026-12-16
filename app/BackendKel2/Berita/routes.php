<?php

use App\BackendKel2\Berita\AdminBeritaController;
use App\BackendKel2\Berita\BeritaController;
use Illuminate\Support\Facades\Route;

Route::prefix('mahasiswa/berita')->middleware('auth:sanctum')->name('api.mahasiswa.berita.')->group(function () {
    Route::get('/', [BeritaController::class, 'index'])->name('index');
    Route::post('/', [BeritaController::class, 'store'])->name('store');
    Route::get('/{berita}', [BeritaController::class, 'show'])->whereNumber('berita')->name('show');
    Route::put('/{berita}', [BeritaController::class, 'update'])->whereNumber('berita')->name('update');
    Route::post('/{berita}', [BeritaController::class, 'update'])->whereNumber('berita')->name('update.upload');
    Route::delete('/{berita}', [BeritaController::class, 'destroy'])->whereNumber('berita')->name('destroy');
});

Route::middleware('auth:sanctum')->name('api.backendkel2.')->group(function () {
    Route::get('/berita/kategori', [BeritaController::class, 'categories'])->name('berita.kategori.index');

    // API /dosen/berita dimiliki BackendKel3/PrestasiBerita/routes.php.
    // Jangan daftarkan ulang di sini karena akan menimpa validasi dan middleware dosen.

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/berita', [AdminBeritaController::class, 'index'])->name('berita.index');
        Route::patch('/berita/{berita}/review', [AdminBeritaController::class, 'review'])->whereNumber('berita')->name('berita.review');
    });
});
