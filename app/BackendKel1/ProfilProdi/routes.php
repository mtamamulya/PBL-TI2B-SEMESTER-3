<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel1\ProfilProdi\FasilitasProdiController;
use App\BackendKel1\ProfilProdi\ProfilProdiController;
use Illuminate\Support\Facades\Route;

// Baca publik untuk landing page. Perubahan hanya tersedia untuk admin.
Route::get('prodi/profil', [ProfilProdiController::class, 'show'])->name('api.prodi.profil.show');
Route::get('prodi/fasilitas', [FasilitasProdiController::class, 'index'])->name('api.prodi.fasilitas.index');

Route::get('prodi/profil/ketua', [ProfilProdiController::class, 'ketua'])
    ->middleware(['auth:sanctum', PeranApi::class.':1,2'])->name('api.prodi.profil.ketua');

Route::middleware(['auth:sanctum', PeranApi::class.':1'])->group(function () {
    Route::put('prodi/profil/ketua', [ProfilProdiController::class, 'simpanKetua'])->name('api.prodi.profil.ketua.update');
    Route::put('prodi/profil', [ProfilProdiController::class, 'update'])->name('api.prodi.profil.update');
    Route::post('prodi/profil/logo', [ProfilProdiController::class, 'unggahLogo'])->name('api.prodi.profil.logo.store');
    Route::delete('prodi/profil/logo/{jenis}', [ProfilProdiController::class, 'hapusLogo'])
        ->where('jenis', 'utama|footer')->name('api.prodi.profil.logo.destroy');

    Route::prefix('prodi/fasilitas')->name('api.prodi.fasilitas.')->controller(FasilitasProdiController::class)->group(function () {
        Route::post('/', 'store')->name('store');
        Route::put('/{fasilitas}', 'update')->whereNumber('fasilitas')->name('update');
        Route::post('/{fasilitas}/foto', 'tambahFoto')->whereNumber('fasilitas')->name('foto.store');
        Route::patch('/{fasilitas}/foto/{foto}/utama', 'jadikanUtama')->whereNumber(['fasilitas', 'foto'])->name('foto.utama');
        Route::delete('/{fasilitas}/foto/{foto}', 'hapusFoto')->whereNumber(['fasilitas', 'foto'])->name('foto.destroy');
    });
});
