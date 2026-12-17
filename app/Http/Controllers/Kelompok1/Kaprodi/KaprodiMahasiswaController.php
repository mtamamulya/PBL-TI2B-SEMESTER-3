<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Kelompok1\Admin\AdminMahasiswaController;
use App\Support\ApiClient;
use Illuminate\Support\Str;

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
            'academic' => [
                ['Angkatan', $mahasiswa['angkatan'] ?? '-'],
                ['Program studi', config('admin.prodi.nama', 'Teknologi Rekayasa Komputer').', '.config('admin.prodi.jenjang', 'D4')],
                ['Tingkat saat ini', $mahasiswa['level'] ?? '-'],
                ['Kelas saat ini', Str::after($mahasiswa['kelas'] ?? '-', 'TI-')],
                ['Email akun', filled($mahasiswa['email'] ?? null) ? $mahasiswa['email'] : '-'],
            ],
            'history' => $hasil['history'] ?? [],
            'kegiatan' => $hasil['kegiatan'] ?? [],
        ]);
    }
}
