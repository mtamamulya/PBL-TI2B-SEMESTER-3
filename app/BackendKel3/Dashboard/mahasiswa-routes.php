<?php

use App\BackendKel3\Dashboard\NotifikasiController;
use Illuminate\Support\Facades\Route;

Route::get('/notifikasi', [NotifikasiController::class, 'daftarMahasiswaApi'])
    ->name('notifikasi');
Route::get('/notifikasi/ringkasan', [NotifikasiController::class, 'ringkasanMahasiswaApi'])
    ->name('notifikasi.ringkasan');
Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'tandaiSemuaMahasiswaDibacaApi'])
    ->name('notifikasi.baca-semua');
Route::post('/notifikasi/{kunci}/baca', [NotifikasiController::class, 'tandaiMahasiswaDibacaApi'])
    ->where('kunci', '[kbp]-[0-9]+')
    ->name('notifikasi.baca');
