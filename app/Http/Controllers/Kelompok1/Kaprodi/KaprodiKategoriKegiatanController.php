<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Kelompok1\Admin\AdminKategoriKegiatanController;
use Illuminate\Http\Request;

class KaprodiKategoriKegiatanController extends Controller
{
    /** Baca saja: pakai data yang sama dengan halaman admin. */
    public function index(Request $request)
    {
        $data = app(AdminKategoriKegiatanController::class)->index($request)->getData();

        return view('kaprodi.kategori-kegiatan', [
            'rows' => $data['rows'] ?? [],
            'apiError' => $data['apiError'] ?? null,
        ]);
    }
}
