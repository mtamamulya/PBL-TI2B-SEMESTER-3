<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class FasilitasPublik
{
    /**
     * Ambil daftar fasilitas aktif dari API publik (atau data contoh lokal bila endpoint API belum terdaftar).
     *
     * @return array{daftar: array<int, array<string, mixed>>, gagal: bool, dummy: bool}
     */
    public static function ambil(): array
    {
        if (config('fasilitas.mode_dummy', false) || ! self::endpointTersedia()) {
            return [
                'daftar' => self::normalisasiDaftar(self::dataContoh()),
                'gagal' => false,
                'dummy' => true,
            ];
        }

        try {
            $respons = ApiClient::publik()->get('/prodi/fasilitas');
            $items = $respons['data'] ?? null;

            if (! is_array($items)) {
                return ['daftar' => [], 'gagal' => true, 'dummy' => false];
            }

            return [
                'daftar' => self::normalisasiDaftar($items),
                'gagal' => false,
                'dummy' => false,
            ];
        } catch (\Throwable) {
            return ['daftar' => [], 'gagal' => true, 'dummy' => false];
        }
    }

    /**
     * Normalisasi dan urutkan daftar fasilitas sesuai kontrak GET /api/v1/prodi/fasilitas.
     *
     * @param  array<int, mixed>  $items
     * @return array<int, array<string, mixed>>
     */
    public static function normalisasiDaftar(array $items): array
    {
        return collect($items)
            ->filter(fn ($item) => is_array($item) && isset($item['id']))
            ->map(function (array $item): array {
                $id = (int) $item['id'];
                $nama = trim((string) ($item['nama'] ?? ''));
                $deskripsiRaw = trim((string) ($item['deskripsi'] ?? ''));
                $urutan = isset($item['urutan']) ? (int) $item['urutan'] : PHP_INT_MAX;
                $fotoUtamaId = isset($item['foto_utama_id']) ? (int) $item['foto_utama_id'] : null;

                $semuaFoto = collect($item['foto'] ?? [])
                    ->filter(fn ($f) => is_array($f) && trim((string) ($f['url'] ?? '')) !== '')
                    ->map(fn (array $f): array => [
                        'id' => (int) ($f['id'] ?? 0),
                        'url' => self::normalisasiUrl((string) $f['url']),
                    ])
                    ->values();

                $fotoUtama = $fotoUtamaId !== null
                    ? $semuaFoto->firstWhere('id', $fotoUtamaId)
                    : null;

                if ($fotoUtama === null) {
                    $fotoUtama = $semuaFoto->first();
                }

                $galeri = $fotoUtama !== null
                    ? collect([$fotoUtama])
                        ->merge($semuaFoto->reject(fn (array $f) => $f === $fotoUtama))
                        ->values()
                        ->all()
                    : [];

                return [
                    'id' => $id,
                    'nama' => $nama !== '' ? $nama : 'Fasilitas TRK',
                    'deskripsi' => $deskripsiRaw !== '' ? $deskripsiRaw : null,
                    'urutan' => $urutan,
                    'foto_utama_id' => $fotoUtama['id'] ?? $fotoUtamaId,
                    'foto_utama' => $fotoUtama,
                    'foto' => $galeri,
                ];
            })
            ->sort(function (array $a, array $b): int {
                return ($a['urutan'] <=> $b['urutan']) ?: ($a['id'] <=> $b['id']);
            })
            ->values()
            ->all();
    }

    private static function normalisasiUrl(string $url): string
    {
        $url = trim($url);
        if ($url === '' || str_starts_with($url, 'http://') || str_starts_with($url, 'https://') || str_starts_with($url, '/') || str_starts_with($url, 'data:')) {
            return $url;
        }

        return asset($url);
    }

    private static function endpointTersedia(): bool
    {
        try {
            Route::getRoutes()->match(Request::create('/api/v1/prodi/fasilitas', 'GET'));

            return true;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Data contoh sesuai bentuk kontrak API untuk uji tampilan lokal sebelum endpoint API siap.
     *
     * @return array<int, array<string, mixed>>
     */
    private static function dataContoh(): array
    {
        $base = 'https://api.builder.io/api/v1/image/assets/TEMP/';

        return [
            [
                'id' => 1,
                'nama' => 'Lab Komputer',
                'deskripsi' => 'Laboratorium komputer dengan spesifikasi tinggi untuk menunjang praktikum pemrograman, kecerdasan buatan, jaringan komputer, dan rekayasa perangkat keras.',
                'urutan' => 1,
                'foto_utama_id' => 101,
                'foto' => [
                    ['id' => 101, 'url' => $base.'d85de1fefd9f5de7f85646e5eae18e98f4154ff2?width=1200'],
                    ['id' => 102, 'url' => $base.'d4d26540f985d832c65d0719054314a08b288e4a?width=1200'],
                    ['id' => 103, 'url' => $base.'ef269c73505424833dd0b3a65b588799a0a7b9bd?width=1200'],
                ],
            ],
            [
                'id' => 2,
                'nama' => 'Co-working Space',
                'deskripsi' => 'Ruang kolaboratif terbuka yang nyaman dan fleksibel bagi mahasiswa TRK untuk berdiskusi, mengerjakan proyek kelompok, dan bertukar ide kreatif.',
                'urutan' => 2,
                'foto_utama_id' => 201,
                'foto' => [
                    ['id' => 201, 'url' => $base.'d4d26540f985d832c65d0719054314a08b288e4a?width=1200'],
                    ['id' => 202, 'url' => $base.'b85fffdbc922839aff2a4e96209ccefe9ac73fd6?width=1200'],
                ],
            ],
            [
                'id' => 3,
                'nama' => 'Discuss Room',
                'deskripsi' => 'Ruang diskusi tertutup yang kondusif untuk koordinasi tim proyek, bimbingan tugas akhir, maupun presentasi kelompok kecil.',
                'urutan' => 3,
                'foto_utama_id' => 301,
                'foto' => [
                    ['id' => 301, 'url' => $base.'ef269c73505424833dd0b3a65b588799a0a7b9bd?width=1200'],
                ],
            ],
            [
                'id' => 4,
                'nama' => 'Private Room',
                'deskripsi' => 'Ruangan fokus dan hening untuk belajar mandiri, riset mendalam, maupun persiapan kompetisi teknologi.',
                'urutan' => 4,
                'foto_utama_id' => 401,
                'foto' => [
                    ['id' => 401, 'url' => $base.'b85fffdbc922839aff2a4e96209ccefe9ac73fd6?width=1200'],
                ],
            ],
            [
                'id' => 5,
                'nama' => 'Ruang Kelas Gedung Kuliah Terpadu',
                'deskripsi' => 'Ruang perkuliahan modern di Gedung Kuliah Terpadu (GKT) berfasilitas multimedia lengkap, proyektor, dan AC untuk kegiatan perkuliahan teori.',
                'urutan' => 5,
                'foto_utama_id' => 501,
                'foto' => [
                    ['id' => 501, 'url' => $base.'9cb23edb5c694e6944be6e883ae4547b5a1f42a7?width=1200'],
                ],
            ],
            [
                'id' => 6,
                'nama' => 'Lab Sistem Tertanam & IoT',
                'deskripsi' => null,
                'urutan' => 6,
                'foto_utama_id' => 601,
                'foto' => [
                    ['id' => 601, 'url' => $base.'d85de1fefd9f5de7f85646e5eae18e98f4154ff2?width=1200'],
                    ['id' => 602, 'url' => $base.'9cb23edb5c694e6944be6e883ae4547b5a1f42a7?width=1200'],
                ],
            ],
        ];
    }
}
