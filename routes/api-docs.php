<?php

use App\Http\Controllers\ApiDokumentasiController;
use Illuminate\Support\Facades\Route;

Route::prefix('api/docs/kelompok-1')->group(function () {
    Route::get('/', [ApiDokumentasiController::class, 'ui'])->name('api.docs');
    Route::get('/openapi.yaml', [ApiDokumentasiController::class, 'spec'])->name('api.docs.spec');
});

Route::prefix('api/docs/kelompok-3')->name('api.docs.kel3.')->group(function () {
    Route::get('/', [ApiDokumentasiController::class, 'ui'])->name('ui');
    Route::get('/openapi.yaml', [ApiDokumentasiController::class, 'spec'])->name('spec');
    Route::get('/postman', [ApiDokumentasiController::class, 'postmanKel3'])->name('postman');
});
