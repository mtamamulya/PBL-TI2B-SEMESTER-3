<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel1\PenetapanPengajaran\PenetapanController;
use Illuminate\Support\Facades\Route;

Route::prefix('penetapan-pengajaran')->middleware('auth:sanctum')->controller(PenetapanController::class)->group(function () {
    Route::get('mahasiswa', 'mahasiswa')->middleware(PeranApi::class.':4');
    Route::middleware(PeranApi::class.':1,2')->group(function () {
        Route::get('opsi', 'opsi');
        Route::get('paket', 'index');
        Route::post('paket', 'store');
        Route::patch('paket/{id}', 'update')->whereNumber('id');
        Route::delete('paket/{id}', 'arsip')->whereNumber('id');
        Route::get('pengampu', 'pengampu');
        Route::post('pengampu', 'tambahPengampu');
        Route::patch('pengampu/{id}', 'ubahPengampu')->whereNumber('id');
        Route::delete('pengampu/{id}', 'lepasPengampu')->whereNumber('id');
    });
});
