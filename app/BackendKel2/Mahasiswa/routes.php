<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel2\Mahasiswa\ProfilMahasiswaController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', PeranApi::class.':4'])->group(function () {
    Route::get('/mahasiswa/profil', [ProfilMahasiswaController::class, 'apiShow'])
        ->name('api.mahasiswa.profil');
});
