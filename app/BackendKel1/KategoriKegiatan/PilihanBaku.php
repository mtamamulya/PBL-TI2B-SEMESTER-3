<?php

namespace App\BackendKel1\KategoriKegiatan;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Tipe isian "pilihan baku": daftar pilihannya ditentukan sistem dari enum tabel
 * atau tabel master terkait (skim, kelompok bidang, mahasiswa, jenis dokumen, dosen)
 * supaya data tetap konsisten.
 */
final class PilihanBaku
{
    /** Sumber pilihan dari kolom ENUM tabel di database. */
    public const DAFTAR = [
        'skim' => [
            'label' => 'Pilihan: Skim',
            'tabel' => 'skim',
            'kolom' => 'nama_skim',
            'cadangan' => [],
        ],
        'kelompok_bidang' => [
            'label' => 'Pilihan: Kelompok bidang',
            'tabel' => 'kelompok_bidang',
            'kolom' => 'nama_kelompok_bidang',
            'cadangan' => [],
        ],
        'tingkat_kejuaraan' => [
            'label' => 'Pilihan: Tingkat kejuaraan',
            'tabel' => 'prestasi',
            'kolom' => 'tingkat_kejuaraan',
            'cadangan' => ['kabupaten/kota', 'provinsi', 'nasional', 'internasional', 'internal', 'tidak berlaku'],
        ],
        'jenis_prestasi' => [
            'label' => 'Pilihan: Jenis prestasi',
            'tabel' => 'prestasi',
            'kolom' => 'jenis_prestasi',
            'cadangan' => ['akademik', 'non-akademik'],
        ],
    ];

    /** Sumber pilihan dari tabel master (nilai = primary key, teks = label dropdown). */
    public const MASTER = [
        'skim' => [
            'label' => 'Pilihan: Skim',
            'tabel' => 'skim',
            'nilai' => 'id_skim',
            'teks' => 'nama_skim',
        ],
        'kelompok_bidang' => [
            'label' => 'Pilihan: Kelompok bidang',
            'tabel' => 'kelompok_bidang',
            'nilai' => 'id_kelompok_bidang',
            'teks' => 'nama_kelompok_bidang',
        ],
        'mahasiswa' => [
            'label' => 'Pilihan: Mahasiswa',
            'tabel' => 'mahasiswa',
            'nilai' => 'id_mahasiswa',
            'teks' => 'nama',
            'awalan' => 'nim',
        ],
        'jenis_dokumen' => [
            'label' => 'Pilihan: Jenis dokumen',
            'tabel' => 'jenis_dokumen',
            'nilai' => 'id_jenis_dokumen',
            'teks' => 'nama_jenis_dokumen',
        ],
        'dosen' => [
            'label' => 'Pilihan: Dosen',
            'tabel' => 'dosen',
            'nilai' => 'id_dosen',
            'teks' => 'nama',
        ],
    ];

    /**
     * Pilihan tetap yang ditentukan sistem (tidak diambil dari database).
     * Nilainya sama dengan yang dipakai form pengajuan ("Individu" / "Tim").
     */
    public const TETAP = [
        'kepesertaan' => [
            'label' => 'Pilihan: Kepesertaan',
            'pilihan' => ['Individu', 'Tim'],
        ],
    ];

    /** Tipe isian biasa yang diketik atau diunggah pengaju. */
    public const BIASA = [
        'teks' => 'Teks pendek',
        'paragraf' => 'Teks panjang',
        'angka' => 'Angka',
        'rupiah' => 'Nominal rupiah',
        'tanggal' => 'Tanggal',
        'berkas' => 'Unggah berkas',
        'tautan' => 'Tautan (Google Drive / URL)',
        'ranah' => 'Ranah (otomatis dari skim)',
    ];

    /** Semua nilai jenis_input yang sah. */
    public static function semuaJenis(): array
    {
        return array_values(array_unique(array_merge(
            array_keys(self::BIASA),
            array_keys(self::DAFTAR),
            array_keys(self::TETAP),
            array_keys(self::MASTER),
            ['penelitian_sebelumnya']
        )));
    }

    /** Daftar nilai mentah untuk tipe baku (ID string untuk master, nilai enum untuk daftar), atau null jika bukan tipe baku. */
    public static function nilai(string $jenis): ?array
    {
        if (isset(self::MASTER[$jenis])) {
            $m = self::MASTER[$jenis];

            try {
                return DB::table($m['tabel'])
                    ->orderBy($m['teks'])
                    ->pluck($m['nilai'])
                    ->map(fn ($id) => (string) $id)
                    ->all();
            } catch (\Throwable) {
                return [];
            }
        }

        if (isset(self::TETAP[$jenis])) {
            return self::TETAP[$jenis]['pilihan'];
        }

        if (! isset(self::DAFTAR[$jenis])) {
            return null;
        }

        $info = self::DAFTAR[$jenis];

        return self::enumTabel($info['tabel'], $info['kolom'], $info['cadangan']);
    }

    /** Daftar pasangan nilai dan label untuk opsi dropdown pilihan baku. */
    public static function opsi(string $jenis): ?array
    {
        if (isset(self::MASTER[$jenis])) {
            $m = self::MASTER[$jenis];
            $kolom = array_values(array_filter([$m['nilai'], $m['teks'], $m['awalan'] ?? null]));

            try {
                return DB::table($m['tabel'])
                    ->orderBy($m['teks'])
                    ->get($kolom)
                    ->map(function ($row) use ($m) {
                        $teks = (string) $row->{$m['teks']};
                        if (! empty($m['awalan']) && ! empty($row->{$m['awalan']})) {
                            $teks = $row->{$m['awalan']}.' - '.$teks;
                        }

                        return [
                            'nilai' => (string) $row->{$m['nilai']},
                            'label' => $teks,
                        ];
                    })
                    ->all();
            } catch (\Throwable) {
                return [];
            }
        }

        $nilai = self::nilai($jenis);
        if ($nilai === null) {
            return null;
        }

        return array_map(fn (string $v) => [
            'nilai' => $v,
            'label' => Str::title($v),
        ], $nilai);
    }

    /** Daftar tipe isian untuk dropdown tipe di form admin. */
    public static function daftarTipe(): array
    {
        $out = [];

        foreach (self::BIASA as $nilai => $label) {
            $out[] = ['nilai' => $nilai, 'label' => $label, 'baku' => false];
        }

        foreach (self::DAFTAR as $nilai => $info) {
            $out[] = [
                'nilai' => $nilai,
                'label' => $info['label'],
                'baku' => true,
                'pilihan' => self::nilai($nilai),
            ];
        }

        foreach (self::TETAP as $nilai => $info) {
            $out[] = [
                'nilai' => $nilai,
                'label' => $info['label'],
                'baku' => true,
                'pilihan' => $info['pilihan'],
            ];
        }

        foreach (self::MASTER as $nilai => $info) {
            $out[] = [
                'nilai' => $nilai,
                'label' => $info['label'],
                'baku' => true,
                'pilihan' => self::opsi($nilai),
            ];
        }

        $out[] = [
            'nilai' => 'penelitian_sebelumnya',
            'label' => 'Pilihan: Penelitian sebelumnya',
            'baku' => true,
            'pilihan' => [],
        ];

        return $out;
    }

    /** Membaca nilai ENUM langsung dari struktur kolom tabel di database. */
    private static function enumTabel(string $tabel, string $kolom, array $cadangan): array
    {
        try {
            if (DB::getDriverName() === 'mysql') {
                $col = DB::selectOne("SHOW COLUMNS FROM `{$tabel}` WHERE Field = ?", [$kolom]);
                $type = $col->Type ?? $col->type ?? '';

                if (preg_match('/^enum\((.*)\)$/i', $type, $m)) {
                    preg_match_all("/'((?:[^']|'')*)'/", $m[1], $matches);
                    if (! empty($matches[1])) {
                        return array_map(fn (string $v) => str_replace("''", "'", $v), $matches[1]);
                    }
                }
            }
        } catch (\Throwable) {
            // Gunakan nilai cadangan bila tabel belum dimigrasi atau driver non-MySQL
        }

        return $cadangan;
    }
}
