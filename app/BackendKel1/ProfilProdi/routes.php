<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel1\ProfilProdi\FasilitasProdiController;
use App\BackendKel1\ProfilProdi\ProfilProdiController;
use App\BackendKel1\ProfilProdi\SlideshowController;
use Illuminate\Support\Facades\Route;

// Baca publik untuk landing page. Perubahan hanya tersedia untuk admin.
Route::get('prodi/profil', [ProfilProdiController::class, 'show'])->name('api.prodi.profil.show');
Route::get('prodi/fasilitas', [FasilitasProdiController::class, 'index'])->name('api.prodi.fasilitas.index');

Route::get('prodi/profil/ketua', [ProfilProdiController::class, 'ketua'])
    ->middleware(['auth:sanctum', PeranApi::class.':1,2'])->name('api.prodi.profil.ketua');

Route::get('prodi/slideshow', [SlideshowController::class, 'index'])->name('api.slideshow.index');
Route::get('prodi/slideshow/{id}/foto', [SlideshowController::class, 'foto'])->whereNumber('id')->name('api.slideshow.foto');
Route::middleware(['auth:sanctum', PeranApi::class.':1,2'])->group(function () {
    Route::get('prodi/slideshow/staf', [SlideshowController::class, 'staf'])->name('api.slideshow.staf');
    Route::get('prodi/slideshow/staf/{id}/foto', [SlideshowController::class, 'fotoStaf'])->whereNumber('id')->name('api.slideshow.staf.foto');
});

Route::middleware(['auth:sanctum', PeranApi::class.':1'])->group(function () {
    Route::prefix('prodi/slideshow')->name('api.slideshow.')->controller(SlideshowController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::patch('/{id}/urutan', 'geser')->whereNumber('id')->name('geser');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
    Route::put('prodi/profil/ketua', [ProfilProdiController::class, 'simpanKetua'])->name('api.prodi.profil.ketua.update');
    Route::put('prodi/profil', [ProfilProdiController::class, 'update'])->name('api.prodi.profil.update');
    Route::post('prodi/profil/logo', [ProfilProdiController::class, 'unggahLogo'])->name('api.prodi.profil.logo.store');
    Route::delete('prodi/profil/logo/{jenis}', [ProfilProdiController::class, 'hapusLogo'])
        ->where('jenis', 'utama|footer')->name('api.prodi.profil.logo.destroy');

    Route::prefix('prodi/fasilitas')->name('api.prodi.fasilitas.')->controller(FasilitasProdiController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::put('/{fasilitas}', 'update')->whereNumber('fasilitas')->name('update');
        Route::delete('/{fasilitas}', 'destroy')->whereNumber('fasilitas')->name('destroy');
        Route::post('/{fasilitas}/foto', 'tambahFoto')->whereNumber('fasilitas')->name('foto.store');
        Route::patch('/{fasilitas}/foto/{foto}/utama', 'jadikanUtama')->whereNumber(['fasilitas', 'foto'])->name('foto.utama');
        Route::delete('/{fasilitas}/foto/{foto}', 'hapusFoto')->whereNumber(['fasilitas', 'foto'])->name('foto.destroy');
    });
});
