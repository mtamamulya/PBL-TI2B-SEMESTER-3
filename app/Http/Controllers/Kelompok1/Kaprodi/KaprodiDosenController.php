<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Controller;
use App\Support\ApiClient;

/** Data dosen untuk kaprodi: HANYA BACA (tanpa tambah / ubah / hapus). Kontrak data sama dengan admin via API. */
class KaprodiDosenController extends Controller
{
    /** Daftar dosen (memanggil GET /api/v1/dosen via ApiClient). */
    public function index()
    {
        $hasil = ApiClient::pengguna()->get('/dosen');

        return view('kaprodi.dosen', [
            'dosen' => $hasil['data'] ?? [],
            'jabatan' => $hasil['meta']['opsi_pangkat'] ?? [],
        ]);
    }

    /** Detail satu dosen: profil, riwayat pangkat, dan aktivitas 4 tab (memanggil GET /api/v1/dosen/{id} via ApiClient). */
    public function show(string $id)
    {
        $hasil = ApiClient::pengguna()->get("/dosen/{$id}");
        $data = $hasil['data'] ?? [];
        $profil = $data['profil'] ?? [];

        $dosen = [
            'id' => $profil['id'] ?? $id,
            'nama' => $profil['nama'] ?? '-',
            'nip' => $profil['nip'] ?? '-',
            'status' => $profil['status'] ?? 'nonaktif',
            'foto' => $profil['foto'] ?? null,
        ];

        $info = [
            ['Email akun', $profil['email'] ?? '-'],
            ['Role', $profil['role'] ?? 'Dosen'],
            ['Pangkat / golongan saat ini', ($profil['jabatan'] ?? '-').', '.($profil['golongan'] ?? '-')],
            ['Akun login', ($profil['status_akun'] ?? '') === 'aktif' ? 'Aktif' : 'Nonaktif'],
        ];

        $riwayat = array_map(fn ($r) => [
            'pangkat' => $r['pangkat'],
            'golongan' => $r['golongan'],
            'sk' => $r['sk'],
            'tanggal' => $r['tanggal_formatted'] ?? $r['tanggal'],
            'now' => $r['now'] ?? false,
        ], $data['riwayat'] ?? []);

        return view('kaprodi.dosen-detail', [
            'dosen' => $dosen,
            'info' => $info,
            'riwayat' => $riwayat,
            'aktivitas' => $data['aktivitas'] ?? [],
        ]);
    }
}
