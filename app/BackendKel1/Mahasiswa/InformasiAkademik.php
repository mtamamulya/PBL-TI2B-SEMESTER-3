<?php

namespace App\BackendKel1\Mahasiswa;

use App\Support\NimMahasiswa;

class InformasiAkademik
{
    public static function dariApi(array $hasil): array
    {
        $mahasiswa = $hasil['data'] ?? [];
        $aktif = collect($hasil['history'] ?? [])->firstWhere('current', true);
        $prodi = $aktif['prodi'] ?? config('admin.prodi.nama');

        return [
            ['Angkatan', $mahasiswa['angkatan'] ?? '-'],
            ['Program studi', $prodi.', '.config('admin.prodi.jenjang')],
            ['Tingkat saat ini', $mahasiswa['level'] ?? '-'],
            ['Kelas', self::kelas($mahasiswa['kelas'] ?? null)],
            ['Email akun', filled($mahasiswa['email'] ?? null) ? $mahasiswa['email'] : '-'],
        ];
    }

    public static function kelas(?string $kelas): string
    {
        if (blank($kelas)) {
            return '-';
        }

        return preg_match('/^(\d+)([A-Z]+)$/i', $kelas, $bagian)
            ? NimMahasiswa::label((int) $bagian[1], $bagian[2])
            : $kelas;
    }
}
