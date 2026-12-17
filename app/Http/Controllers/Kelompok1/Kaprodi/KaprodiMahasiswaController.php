<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\BackendKel1\Mahasiswa\InformasiAkademik;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Kelompok1\Admin\AdminMahasiswaController;
use App\Support\ApiClient;

class KaprodiMahasiswaController extends Controller
{
    public function index()
    {
        $hasil = ApiClient::pengguna()->get('/mahasiswa');
        $students = $hasil['data'] ?? [];
        $meta = $hasil['meta'] ?? [];

        return view('kaprodi.mahasiswa', [
            'students' => $students,
            'levels' => $meta['levels'] ?? ['Tingkat 1', 'Tingkat 2', 'Tingkat 3', 'Tingkat 4'],
            'statuses' => collect($meta['status'] ?? AdminMahasiswaController::STATUS_OPSI)
                ->merge(array_column($students, 'status'))->filter()->unique()->values()->all(),
        ]);
    }

    public function show(string $id)
    {
        $hasil = ApiClient::pengguna()->get("/mahasiswa/{$id}");
        $mahasiswa = $hasil['data'] ?? [];
        $mahasiswa['foto'] = $hasil['fotoUrl'] ?? null;

        return view('kaprodi.mahasiswa-detail', [
            'mahasiswa' => $mahasiswa,
            'academic' => InformasiAkademik::dariApi($hasil),
            'history' => $hasil['history'] ?? [],
            'kegiatan' => $hasil['kegiatan'] ?? [],
        ]);
    }
}
