<?php

namespace App\BackendKel1\KegiatanAdmin;

use App\Models\Dosen;
use App\Models\Kegiatan;

final class IsianKegiatan
{
    public static function detail(Kegiatan $k, bool $lengkap = false): array
    {
        // Pilihan dosen menyimpan id_dosen, sedangkan isian lama bisa langsung berisi nama.
        $idDosen = $k->detail->where('isianKategori.jenis_input', 'dosen')
            ->map(fn ($d) => trim((string) $d->isian))
            ->filter(fn ($nilai) => ctype_digit($nilai));
        $nama = $idDosen->isEmpty() ? [] : Dosen::query()
            ->whereIn('id_dosen', $idDosen->unique()->values())
            ->pluck('nama', 'id_dosen')->all();

        return $k->detail->map(function ($d, $index) use ($idDosen, $nama, $lengkap) {
            $baris = ['input' => $d->isianKategori?->input, 'isian' => $d->isian];
            if ($lengkap) {
                $baris['id_detail_kegiatan'] = $d->id_detail_kegiatan;
                $baris['id_isian_kategori'] = $d->id_isian_kategori;
                $baris['jenis_input'] = $d->isianKategori?->jenis_input;
            }
            if (isset($idDosen[$index])) {
                $baris['nilai_tampil'] = $nama[(int) $idDosen[$index]] ?? 'Dosen tidak ditemukan';
            }

            return $baris;
        })->values()->all();
    }
}
