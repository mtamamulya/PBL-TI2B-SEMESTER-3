<?php

namespace App\Http\Controllers\Kelompok1\Landing;

use App\BackendKel1\Berita\BeritaController;
use App\Http\Controllers\Controller;
<<<<<<< HEAD
use App\Models\Prestasi;
use App\Support\ApiClient;
=======
use App\Support\BeritaPublik;
>>>>>>> 1aed487376ac0bb7dcd003b4b2ea72dceee22f92
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class LandingKel1BeritaController extends Controller
{
    public const CACHE_DAFTAR_KEY = 'publik_berita_daftar_v1';

    // Halaman daftar berita: /kabar (tujuan tombol "Muat lebih banyak")
    public function index(Request $request)
    {
        $semua = $this->ambilSemuaBerita();

        $q = trim((string) $request->query('q', ''));
        $kategoriAktif = trim((string) $request->query('kategori', ''));
        $urut = $request->query('urut', 'terbaru') === 'terlama' ? 'terlama' : 'terbaru';

        $kategoriList = $semua
            ->pluck('kategori')
            ->filter(fn ($k) => filled($k))
            ->unique()
            ->sort()
            ->values();

        $tersaring = $semua;

        if ($q !== '') {
            $needle = mb_strtolower($q, 'UTF-8');
            $tersaring = $tersaring->filter(function (array $item) use ($needle) {
                $haystack = mb_strtolower(
                    ($item['judul'] ?? '').' '.($item['ringkasan'] ?? '').' '.($item['kategori'] ?? ''),
                    'UTF-8'
                );

                return str_contains($haystack, $needle);
            });
        }

        if ($kategoriAktif !== '') {
            $katLower = mb_strtolower($kategoriAktif, 'UTF-8');
            $tersaring = $tersaring->filter(
                fn (array $item) => mb_strtolower((string) ($item['kategori'] ?? ''), 'UTF-8') === $katLower
            );
        }

        if ($urut === 'terlama') {
            $tersaring = $tersaring->sortBy(fn (array $item) => $item['timestamp'] ?? 0)->values();
        } else {
            $tersaring = $tersaring->sortByDesc(fn (array $item) => $item['timestamp'] ?? 0)->values();
        }

        $perHalaman = 4;
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        $berita = new LengthAwarePaginator(
            $tersaring->forPage($halaman, $perHalaman)->values(),
            $tersaring->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $terbaru = $semua->take(3);
        $prestasi = Prestasi::query()
            ->with('kegiatan:id_kegiatan,nama_kegiatan')
            ->latest('id_prestasi')
            ->take(3)
            ->get()
            ->map(function (Prestasi $item): array {
                $judul = $item->kegiatan?->nama_kegiatan ?: $item->nama_lomba ?: 'Prestasi TRK';
                $kategori = ucfirst((string) ($item->jenis_prestasi ?: 'Akademik'));
                $capaian = $item->capaian ?: $kategori;
                $tanggal = $item->tanggal_mulai ?? $item->created_at;
                $tanggalRingkas = $tanggal ? Carbon::parse($tanggal)->locale('id')->translatedFormat('d M Y') : '';

                return [
                    'id' => $item->getKey(),
                    'judul' => $judul,
                    'capaian' => $capaian,
                    'bidang' => $item->bidang_lomba ?: '',
                    'tanggal_ringkas' => $tanggalRingkas,
                    'url' => route('publik.prestasi.show', $item->getKey()),
                ];
            });

        $semuaRingkas = $semua->map(fn (array $item) => [
            'id' => $item['id'] ?? null,
            'slug' => (string) ($item['slug'] ?? $item['id'] ?? ''),
            'judul' => $item['judul'] ?? 'Tanpa Judul',
            'kategori' => $item['kategori'] ?? 'Umum',
            'tanggal_ringkas' => $item['tanggal_ringkas'] ?? '-',
            'timestamp' => $item['timestamp'] ?? 0,
            'gambar' => $item['gambar'] ?? null,
            'ringkasan' => $item['ringkasan'] ?? '',
            'url' => $item['url'] ?? route('publik.berita.show', $item['id'] ?? $item['slug'] ?? ''),
        ])->values()->all();

        return view('berita-index', compact('berita', 'terbaru', 'prestasi', 'q', 'kategoriAktif', 'urut', 'kategoriList', 'semuaRingkas'));
    }

    public function sampul(int $id)
    {
        $berita = \App\Models\Berita::query()->where('status', 'publish')->findOrFail($id);
        $bytes = $berita->sampul_data;
        $mime = $berita->sampul_mime;
        abort_unless(is_string($bytes) && $bytes !== '' && in_array($mime, [
            'image/jpeg', 'image/png', 'image/webp', 'image/gif',
        ], true), 404);

        return response($bytes, 200, ['Content-Type' => $mime, 'X-Content-Type-Options' => 'nosniff']);
    }

    public function show(string $slug)
    {
        $berita = null;
        $terkait = [];

        // 1. Jika identifier adalah angka, coba ambil via API
        if (ctype_digit($slug)) {
            try {
                $response = BeritaPublik::detail((int) $slug);
                $data = $response['data'] ?? null;
                if ($data && ($data['status'] ?? '') === 'publish') {
                    $berita = $this->formatBerita($data);
                    $terkait = collect($data['terkait'] ?? [])->map(function ($t) {
                        $tgl = ! empty($t['tanggal_publish']) ? Carbon::parse($t['tanggal_publish'])->locale('id') : null;

                        return [
                            'id' => $t['id_berita'],
                            'slug' => (string) $t['id_berita'],
                            'judul' => $t['judul_berita'] ?? 'Tanpa Judul',
<<<<<<< HEAD
                            'gambar' => $t['sampul_url'] ?? (! empty($t['sampul']) ? asset('storage/'.$t['sampul']) : null),
=======
                            'gambar' => BeritaPublik::sampul($t),
>>>>>>> 1aed487376ac0bb7dcd003b4b2ea72dceee22f92
                            'tanggal_ringkas' => $tgl ? $tgl->translatedFormat('d M Y') : '-',
                        ];
                    })->all();
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        // 2. Fallback ke config('berita') jika belum ditemukan
        if (! $berita) {
            $configBerita = config('berita', []);
            if (isset($configBerita[$slug])) {
                $berita = $configBerita[$slug];
                $teksPolos = trim(strip_tags(implode(' ', (array) ($berita['paragraf'] ?? []))));
                $kata = count(array_filter(preg_split('/\s+/u', $teksPolos)));
                $berita['waktu_baca'] = max(1, (int) ceil($kata / 200)).' menit';
                $terkait = collect($configBerita)
                    ->except($slug)
                    ->take(4)
                    ->all();
            }
        }

        abort_unless($berita !== null, 404);

        // Catat view count pengunjung unik (menggunakan cache database yang persisten & aman)
        $cacheKey = 'berita_views_'.$slug;
        $sessionKey = 'sudah_baca_berita_'.$slug;

        if (! session()->has($sessionKey)) {
            if (! Cache::has($cacheKey)) {
                Cache::forever($cacheKey, 1);
            } else {
                Cache::increment($cacheKey);
            }
            session()->put($sessionKey, true);
        }

        $berita['dilihat'] = (int) Cache::get($cacheKey, 1);

        return view('berita-show', compact('berita', 'terkait'));
    }

    private function ambilSemuaBerita()
    {
        try {
            $cached = Cache::store('file')->get(self::CACHE_DAFTAR_KEY);
            if (is_array($cached) && $cached !== []) {
                return collect($cached);
            }
        } catch (\Throwable) {
            // Lanjut ke API jika file cache bermasalah
        }

        try {
            $response = BeritaPublik::daftar(100);
            $items = $response['data'] ?? [];
            if (! empty($items)) {
                $hasil = collect($items)
                    ->filter(fn (array $item) => ($item['status'] ?? '') === 'publish')
                    ->map(fn (array $b) => $this->formatBerita($b, false))
                    ->values();

                try {
                    Cache::store('file')->put(self::CACHE_DAFTAR_KEY, $hasil->all(), 30);
                } catch (\Throwable) {
                    // Abaikan kegagalan tulis cache lokal
                }

                return $hasil;
            }
        } catch (\Throwable $e) {
            report($e);
        }

        return collect(config('berita', []))->values();
    }

    private function formatBerita(array $b, bool $denganHtml = true): array
    {
        $isi = $b['isi_berita'] ?? '';
        $isHtml = $denganHtml && strip_tags($isi) !== $isi;
        $isiHtml = $isHtml ? BeritaController::bersihkanHtml($isi) : null;

        // Bersihkan teks untuk ringkasan/cuplikan (beri spasi antar-tag blok agar kata tidak menempel)
        $teksBerjarak = str_replace(['<', '>'], [' <', '> '], $isi);
        $teksMurni = html_entity_decode(strip_tags($teksBerjarak), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $teksMurni = trim(preg_replace('/\s+/u', ' ', $teksMurni));
        $ringkasan = Str::limit($teksMurni, 260);

        $paragraf = [];
        if ($denganHtml) {
            if ($isHtml) {
                preg_match_all('/<p\b[^>]*>(.*?)<\/p>/is', $isi, $matches);
                $paragrafBersih = array_map(function ($p) {
                    return trim(html_entity_decode(strip_tags($p), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                }, $matches[1] ?? []);
                $paragraf = array_values(array_filter($paragrafBersih));
                if (empty($paragraf)) {
                    $paragraf = [$teksMurni];
                }
            } else {
                $paragraf = preg_split("/\r\n\r\n|\n\n|\r\r/", trim($isi));
                $paragraf = array_values(array_filter(array_map('trim', (array) $paragraf)));
                if (empty($paragraf)) {
                    $paragraf = [trim($isi)];
                }
            }
        }

        $rawTanggal = $b['tanggal_publish'] ?? $b['created_at'] ?? null;
        $tgl = $rawTanggal ? Carbon::parse($rawTanggal)->locale('id') : Carbon::now()->locale('id');
        $kata = $denganHtml ? count(array_filter(preg_split('/\s+/u', $teksMurni))) : 0;
        $waktuBaca = $denganHtml ? max(1, (int) ceil($kata / 200)).' menit' : '1 menit';

        return [
            'id' => $b['id_berita'] ?? null,
            'slug' => (string) ($b['id_berita'] ?? ''),
            'judul' => $b['judul_berita'] ?? 'Tanpa Judul',
            'penulis' => 'Humas TRK',
            'kategori' => $b['nama_kategori'] ?? 'Umum',
            'tanggal_pendek' => $tgl->format('d/m/Y'),
            'tanggal_panjang' => $tgl->translatedFormat('l, j F Y'),
            'tanggal_ringkas' => $tgl->translatedFormat('d M Y'),
            'jam' => $tgl->format('H:i'),
            'timestamp' => $tgl->timestamp,
            'dilihat' => 0,
            'waktu_baca' => $waktuBaca,
<<<<<<< HEAD
            'gambar' => $b['sampul_url'] ?? (! empty($b['sampul']) ? asset('storage/'.$b['sampul']) : null),
=======
            'gambar' => BeritaPublik::sampul($b),
>>>>>>> 1aed487376ac0bb7dcd003b4b2ea72dceee22f92
            'paragraf' => $paragraf,
            'ringkasan' => $ringkasan,
            'isi_html' => $isiHtml,
            'url' => route('publik.berita.show', $b['id_berita'] ?? ''),
        ];
    }
}
