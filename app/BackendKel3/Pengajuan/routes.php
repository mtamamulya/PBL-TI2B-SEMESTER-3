<?php

use App\BackendKel3\Pengajuan\PengajuanController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum'])->prefix('pengajuan')->group(function () {
    Route::get('/', [PengajuanController::class, 'index'])->name('pengajuan.index');
    Route::get('/{id}/timeline', [PengajuanController::class, 'timeline'])->name('pengajuan.timeline');
    Route::post('/{id}/ajukan', [PengajuanController::class, 'ajukan'])->name('pengajuan.ajukan');
    Route::post('/{id}/ajukan-ulang', [PengajuanController::class, 'ajukanUlang'])->name('pengajuan.ajukan-ulang');
});
