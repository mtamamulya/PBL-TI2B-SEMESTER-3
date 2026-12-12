<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Kelompok1\Admin\AdminKegiatanDetailShowController;

/**
 * Detail kegiatan (baca saja) untuk kaprodi: dosen, mahasiswa, prodi.
 * Logikanya sama dengan admin (AdminKegiatanDetailShowController); hanya view dan awalan route yang berbeda.
 * Menggantikan KaprodiKegiatanDosenDetailShowController dan KaprodiKegiatanMahasiswaDetailShowController.
 */
class KaprodiKegiatanDetailShowController extends AdminKegiatanDetailShowController
{
    protected string $tampilan = 'kaprodi.kegiatan-detail';

    protected string $awalan = 'kaprodi';
}
