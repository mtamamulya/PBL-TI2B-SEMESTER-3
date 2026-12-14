<?php

use App\BackendKel1\Autentikasi\PeranApi;
use App\BackendKel1\PenetapanPengajaran\PenetapanController;
use App\BackendKel1\PenetapanPengajaran\PenggantiPengajaranController;
use Illuminate\Support\Facades\Route;

Route::prefix('penetapan-pengajaran')->middleware('auth:sanctum')->group(function () {
    Route::get('mahasiswa', [PenetapanController::class, 'mahasiswa'])->middleware(PeranApi::class.':4');
    Route::get('dosen', [PenggantiPengajaranController::class, 'dosen'])->middleware(PeranApi::class.':3');

    Route::middleware(PeranApi::class.':1,2')->group(function () {
        // Route Penetapan Pengajaran
        Route::controller(PenetapanController::class)->group(function () {
            Route::get('opsi', 'opsi');
            Route::get('arsip', 'daftarArsip');
            Route::get('arsip/{id}', 'detailArsip')->whereNumber('id');
            Route::delete('arsip/{id}', 'hapusArsip')->whereNumber('id');
            Route::patch('arsip/{id}/pulihkan', 'pulihkan')->whereNumber('id');
            Route::get('paket', 'index');
            Route::post('paket', 'store');
            Route::patch('paket/{id}', 'update')->whereNumber('id');
            Route::patch('paket/{id}/pengampu', 'tetapkanPengampuPaket')->whereNumber('id');
            Route::delete('paket/{id}', 'arsip')->whereNumber('id');
            Route::get('pengampu', 'pengampu');
            Route::post('pengampu', 'tambahPengampu');
            Route::patch('pengampu/{id}', 'ubahPengampu')->whereNumber('id');
            Route::delete('pengampu/{id}', 'lepasPengampu')->whereNumber('id');
        });

        // Route Pengganti Pengajaran
        Route::controller(PenggantiPengajaranController::class)->group(function () {
            Route::get('pengampu/{id_penugasan}/pengganti', 'index')->whereNumber('id_penugasan');
            Route::post('pengampu/{id_penugasan}/pengganti', 'store')->whereNumber('id_penugasan');
            Route::patch('pengampu/{id_penugasan}/pengganti/{id_pengganti}', 'update')->whereNumber(['id_penugasan', 'id_pengganti']);
            Route::delete('pengampu/{id_penugasan}/pengganti/{id_pengganti}', 'destroy')->whereNumber(['id_penugasan', 'id_pengganti']);
        });
    });
});
