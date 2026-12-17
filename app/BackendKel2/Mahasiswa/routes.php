<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel2\Mahasiswa\NotifikasiMahasiswaController;
use App\BackendKel2\Mahasiswa\ProfilMahasiswaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', PeranApi::class.':4'])->group(function () {
    Route::get('/mahasiswa/profil', [ProfilMahasiswaController::class, 'apiShow'])
        ->name('api.mahasiswa.profil');

    Route::get('/mahasiswa/notifikasi', [NotifikasiMahasiswaController::class, 'index'])
        ->name('api.mahasiswa.notifikasi');
    Route::get('/mahasiswa/notifikasi/ringkasan', [NotifikasiMahasiswaController::class, 'ringkasan'])
        ->name('api.mahasiswa.notifikasi.ringkasan');
    Route::post('/mahasiswa/notifikasi/baca-semua', [NotifikasiMahasiswaController::class, 'tandaiSemuaDibaca'])
        ->name('api.mahasiswa.notifikasi.baca-semua');
    Route::post('/mahasiswa/notifikasi/{kunci}/baca', [NotifikasiMahasiswaController::class, 'tandaiDibaca'])
        ->where('kunci', '[kbp]-[0-9]+')
        ->name('api.mahasiswa.notifikasi.baca');
});
