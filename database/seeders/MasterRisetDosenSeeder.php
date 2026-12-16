<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class MasterRisetDosenSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $jenis = $this->id('jenis_kegiatan', 'id_jenis_kegiatan', ['nama_jenis_kegiatan' => 'Kegiatan Dosen']);
            foreach (['Penelitian', 'Pengabdian'] as $nama) {
                $kategori = $this->id('kategori', 'id_kategori', ['id_jenis_kegiatan' => $jenis, 'nama_kategori' => $nama]);
                $isian = $nama === 'Penelitian'
                    ? [
                        'Nama kegiatan' => ['teks', true],
                        'Afiliasi' => ['teks', true],
                        'Tahun penyelenggaraan' => ['angka', false],
                        'Tanggal mulai' => ['tanggal', true],
                        'Tanggal selesai' => ['tanggal', true],
                        'Skim' => ['skim', true],
                        'Ranah' => ['ranah', true],
                        'Kelompok bidang' => ['kelompok_bidang', false],
                        'Penelitian sebelumnya' => ['penelitian_sebelumnya', false],
                        'Tahun pelaksanaan ke-' => ['angka', true],
                        'Lama kegiatan' => ['angka', true],
                        'Lokasi' => ['teks', true],
                        'Mitra' => ['teks', false],
                        'Nomor SK penugasan' => ['teks', false],
                        'Tanggal SK penugasan' => ['tanggal', false],
                        'Dana DIKTI' => ['rupiah', false],
                        'Dana perguruan tinggi' => ['rupiah', false],
                        'Dana institusi lain' => ['rupiah', false],
                        'In kind' => ['teks', false],
                    ]
                    : [
                        'penyelenggara' => ['teks', false],
                        'tahun_penyelenggaraan' => ['angka', false],
                        'tanggal_mulai' => ['tanggal', true],
                        'tanggal_selesai' => ['tanggal', true],
                        'tahun_pelaksanaan_ke' => ['angka', true],
                        'lama_kegiatan_tahun' => ['angka', true],
                        'lokasi' => ['teks', true],
                        'mitra' => ['teks', false],
                        'tahun_anggaran' => ['angka', false],
                        'afiliasi' => ['teks', false],
                        'dana_dikti' => ['rupiah', false],
                        'dana_pt' => ['rupiah', false],
                        'dana_institusi_lain' => ['rupiah', false],
                        'in_kind' => ['rupiah', false],
                    ];

                foreach ($isian as $input => [$tipe, $wajib]) {
                    if ($nama === 'Penelitian') {
                        $this->isian($kategori, $input, $tipe, $wajib);
                    } else {
                        $this->isianLegacy($kategori, $input, $tipe, $wajib);
                    }
                }
            }
            foreach ([
                'Penelitian Dasar Unggulan Perguruan Tinggi', 'Penelitian Terapan', 'Penelitian Pengembangan',
                'Pengabdian Kepada Masyarakat Unggulan Perguruan Tinggi', 'Pengabdian Kemitraan Masyarakat',
                'Pengabdian Pemberdayaan Berbasis Kewilayahan',
            ] as $skim) {
                $this->id('skim', 'id_skim', ['nama_skim' => $skim]);
            }
            foreach (['Teknologi Informasi', 'Energi', 'Pendidikan', 'Kesehatan', 'Pertanian'] as $bidang) {
                $this->id('kelompok_bidang', 'id_kelompok_bidang', ['nama_kelompok_bidang' => $bidang]);
            }
        });
    }

    private function isian(int $idKategori, string $input, string $jenisInput, bool $wajib): void
    {
        $field = $this->cariIsian($idKategori, $input);

        if ($field) {
            $perubahan = [];
            if ($field->input !== $input) {
                $perubahan['input'] = $input;
            }
            if ($field->jenis_input !== $jenisInput) {
                if (DB::table('detail_kegiatan')->where('id_isian_kategori', $field->id_isian_kategori)->exists()) {
                    $this->command?->warn("Tipe isian '{$field->input}' tidak diubah karena sudah dipakai kegiatan.");
                } else {
                    $perubahan['jenis_input'] = $jenisInput;
                }
            }
            if ($perubahan !== []) {
                DB::table('isian_kategori')->where('id_isian_kategori', $field->id_isian_kategori)->update($perubahan);
            }

            return;
        }

        DB::table('isian_kategori')->insert([
            'id_kategori' => $idKategori,
            'input' => $input,
            'jenis_input' => $jenisInput,
            'aturan' => $wajib ? 'NOT NULL' : 'NULL',
            'jumlah_isian' => 1,
        ]);
    }

    private function isianLegacy(int $idKategori, string $input, string $jenisInput, bool $wajib): void
    {
        if ($this->cariIsian($idKategori, $input)) {
            return;
        }

        DB::table('isian_kategori')->insert([
            'id_kategori' => $idKategori,
            'input' => $input,
            'jenis_input' => $jenisInput,
            'aturan' => $wajib ? 'NOT NULL' : 'NULL',
            'jumlah_isian' => 1,
        ]);
    }

    private function cariIsian(int $idKategori, string $input): ?object
    {
        $nama = $this->normalisasiNamaIsian($input);

        return DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->get()
            ->first(fn ($candidate) => $this->normalisasiNamaIsian($candidate->input) === $nama);
    }

    private function normalisasiNamaIsian(string $input): string
    {
        $lower = mb_strtolower($input, 'UTF-8');
        $nama = trim((string) preg_replace('/[^a-z0-9]+/u', '_', $lower), '_');

        return match ($nama) {
            'dana_pt' => 'dana_perguruan_tinggi',
            'lama_kegiatan' => 'lama_kegiatan_tahun',
            'nomor_sk' => 'nomor_sk_penugasan',
            'tanggal_sk' => 'tanggal_sk_penugasan',
            'penyelenggara' => 'afiliasi',
            default => $nama,
        };
    }

    private function id(string $table, string $key, array $match, array $defaults = []): int
    {
        return DB::table($table)->where($match)->value($key)
            ?? DB::table($table)->insertGetId($match + $defaults, $key);
    }
}
