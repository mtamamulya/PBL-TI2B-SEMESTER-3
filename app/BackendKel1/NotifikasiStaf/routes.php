<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel1\NotifikasiStaf\NotifikasiStafController;
use Illuminate\Support\Facades\Route;

foreach (['admin' => 1, 'kaprodi' => 2] as $peran => $idPeran) {
    Route::middleware(['auth:sanctum', PeranApi::class.':'.$idPeran])
        ->prefix($peran.'/notifikasi')
        ->name('api.'.$peran.'.notifikasi.')
        ->group(function () {
            Route::get('/', [NotifikasiStafController::class, 'index'])->name('index');
            Route::get('/jumlah', [NotifikasiStafController::class, 'jumlah'])->name('jumlah');
            Route::post('/baca-semua', [NotifikasiStafController::class, 'bacaSemua'])->name('baca-semua');
            Route::post('/{id}/baca', [NotifikasiStafController::class, 'baca'])
                ->where('id', '[A-Za-z0-9_-]+')->name('baca');
        });
}
