<?php

use Illuminate\Support\Facades\Route;

// Alias lama untuk klien yang masih memakai /api/v1/api/v2.
Route::prefix('api/v2')->middleware(['web', 'auth'])->group(__DIR__.'/routes-v2.php');

require __DIR__.'/Berita/routes.php';
require __DIR__.'/Dashboard/routes.php';
require __DIR__.'/Laporan/routes.php';
require __DIR__.'/MataKuliah/routes.php';
require __DIR__.'/PengajuanMahasiswa/routes.php';
require __DIR__.'/Prestasi/routes.php';
require __DIR__.'/Dokumen/routes.php';
require __DIR__.'/Mahasiswa/routes.php';
