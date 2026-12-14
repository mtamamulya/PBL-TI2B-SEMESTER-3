<?php

use App\Http\Controllers\ApiDokumentasiController;
use Illuminate\Support\Facades\Route;

Route::get('/api/docs', [ApiDokumentasiController::class, 'ui'])->name('api.docs');
Route::get('/api/docs/openapi.yaml', [ApiDokumentasiController::class, 'spec'])->name('api.docs.spec');

Route::prefix('api/docs/kelompok-3')->name('api.docs.kel3.')->group(function () {
    Route::get('/', [ApiDokumentasiController::class, 'ui'])->name('ui');
    Route::get('/openapi.yaml', [ApiDokumentasiController::class, 'spec'])->name('spec');
    Route::get('/postman', [ApiDokumentasiController::class, 'postmanKel3'])->name('postman');
});
