<?php

namespace App\Support;

use App\BackendKel1\Berita\BeritaController;
use App\Models\Berita;
use Illuminate\Database\Eloquent\Builder;

final class BeritaPublik
{
    // Hindari HTTP ke server PHP yang sedang melayani halaman ini.
    private static function terbit(): Builder
    {
        return Berita::query()->where('status', 'publish')
            ->with(['kegiatan.kategori', 'kategori', 'gambarBerita']);
    }

    private static function bentuk(Berita $berita): array
    {
        $data = BeritaController::bentuk($berita);
        if ($berita->sampul_data !== null) {
            $data['sampul_url'] = route('publik.berita.sampul', $berita->getKey(), false);
        } elseif (preg_match('#^https?://#i', (string) $berita->sampul)) {
            $data['sampul_url'] = $berita->sampul;
        }

        return $data;
    }

    // Respons kosong dari API tetap sah. Hanya gangguan layanan 503 yang
    // mengalihkan pembacaan berita publik ke database aplikasi.
    private static function dariApi(string $path, array $query = []): ?array
    {
        if (ApiClient::satuAplikasi()) {
            return null;
        }

        try {
            return ApiClient::publik()->get($path, $query);
        } catch (ApiException $e) {
            if ($e->getStatusCode() !== 503) {
                throw $e;
            }

            logger()->warning('API berita tidak tersedia, membaca berita terbit dari database.', ['path' => $path]);

            return null;
        }
    }

    public static function daftar(int $jumlah): array
    {
        $hasil = self::dariApi('/berita', ['per_page' => $jumlah]);
        if ($hasil !== null) {
            return $hasil;
        }

        $items = self::terbit()->latest()->latest('id_berita')->limit($jumlah)->get();

        return ['data' => $items->map(fn (Berita $b) => self::bentuk($b))->all()];
    }

    public static function detail(int $id): array
    {
        $hasil = self::dariApi('/berita/'.$id);
        if ($hasil !== null) {
            return $hasil;
        }

        $berita = self::terbit()->find($id);
        if (! $berita) {
            return ['data' => null];
        }

        $data = self::bentuk($berita);
        $data['terkait'] = self::terbit()->whereKeyNot($id)->latest('tanggal_publish')
            ->limit(4)->get()->map(fn (Berita $b) => self::bentuk($b))->all();

        return ['data' => $data];
    }

    public static function sampul(array $item): ?string
    {
        $url = $item['sampul_url'] ?? null;
        if ($url) {
            return $url;
        }

        $path = $item['sampul'] ?? null;
        if (! $path || preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return asset('storage/'.preg_replace('#^/?storage/#', '', ltrim($path, '/')));
    }
}
