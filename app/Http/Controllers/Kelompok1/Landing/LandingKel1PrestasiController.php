<?php

namespace App\Http\Controllers\Kelompok1\Landing;

use App\Http\Controllers\Controller;
use App\Models\BuktiPrestasi;
use App\Models\Prestasi;
use App\Support\PrestasiPhotoStorage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class LandingKel1PrestasiController extends Controller
{
    public const CACHE_DAFTAR_KEY = 'publik_prestasi_daftar_v3';

    public function index(Request $request)
    {
        $semua = $this->ambilSemuaPrestasi();

        $q = trim((string) $request->query('q', ''));
        $kategoriAktif = trim((string) $request->query('kategori', ''));
        $urut = $request->query('urut', 'terbaru') === 'terlama' ? 'terlama' : 'terbaru';

        $kategoriList = $semua
            ->pluck('kategori')
            ->filter(fn ($k) => filled($k))
            ->unique()
            ->sort()
            ->values();

        if ($kategoriList->isEmpty()) {
            $kategoriList = collect(['Akademik', 'Non-akademik']);
        }

        $tersaring = $semua;

        if ($q !== '') {
            $needle = mb_strtolower($q, 'UTF-8');
            $tersaring = $tersaring->filter(function (array $item) use ($needle) {
                $haystack = mb_strtolower(
                    ($item['judul'] ?? '').' '.($item['ringkasan'] ?? '').' '.($item['kategori'] ?? '').' '.($item['capaian'] ?? '').' '.($item['bidang'] ?? '').' '.($item['penyelenggara'] ?? ''),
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
            $tersaring = $tersaring->sortBy(fn (array $item) => [$item['timestamp'] ?? 0, $item['id'] ?? 0])->values();
        } else {
            $tersaring = $tersaring->sortByDesc(fn (array $item) => [$item['timestamp'] ?? 0, $item['id'] ?? 0])->values();
        }

        $perHalaman = 4;
        $halaman = LengthAwarePaginator::resolveCurrentPage();

        $prestasi = new LengthAwarePaginator(
            $tersaring->forPage($halaman, $perHalaman)->values(),
            $tersaring->count(),
            $perHalaman,
            $halaman,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $terbaru = $semua->take(3);
        $akademik = $semua->filter(fn (array $item) => strtolower($item['kategori'] ?? '') === 'akademik')->take(3);
        if ($akademik->isEmpty()) {
            $akademik = $semua->skip(3)->take(3);
        }

        $semuaRingkas = $semua->values()->all();

        return view('prestasi-index', compact('prestasi', 'terbaru', 'akademik', 'q', 'kategoriAktif', 'urut', 'kategoriList', 'semuaRingkas'));
    }

    private function ambilSemuaPrestasi()
    {
        try {
            $cached = Cache::store('file')->get(self::CACHE_DAFTAR_KEY);
            if (is_array($cached)) {
                return collect($cached);
            }
        } catch (\Throwable) {
            // Lanjut ke database jika cache file gagal
        }

        $hasil = Prestasi::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan', ...PrestasiPhotoStorage::relasiBukti()])
            ->latest('id_prestasi')
            ->get()
            ->map(function (Prestasi $item): array {
                $judul = $item->kegiatan?->nama_kegiatan ?: $item->nama_lomba ?: 'Prestasi TRK';
                $kategori = ucfirst((string) ($item->jenis_prestasi ?: 'Akademik'));
                $capaian = $item->capaian ?: $kategori;
                $tgl = $item->tanggal_mulai ?? $item->created_at;
                $carbon = $tgl ? Carbon::parse($tgl)->locale('id') : null;
                $deskripsi = trim(preg_replace('/\s+/u', ' ', strip_tags((string) ($item->deskripsi ?: $item->catatan ?: ''))));

                return [
                    'id' => $item->getKey(),
                    'judul' => $judul,
                    'kategori' => $kategori,
                    'capaian' => $capaian,
                    'bidang' => $item->bidang_lomba ?: '',
                    'penyelenggara' => $item->penyelenggara ?: '',
                    'tingkat' => $item->tingkat_kejuaraan ?: '',
                    'tanggal_ringkas' => $carbon ? $carbon->translatedFormat('d M Y') : '',
                    'timestamp' => $carbon ? $carbon->timestamp : (int) $item->getKey(),
                    'ringkasan' => Str::limit($deskripsi, 260) ?: 'Lihat detail capaian dan bukti prestasi.',
                    'url' => route('publik.prestasi.show', $item->getKey()),
                    'img' => PrestasiPhotoStorage::firstPhotoUrl($item->buktiPrestasi),
                ];
            })
            ->values();

        try {
            Cache::store('file')->put(self::CACHE_DAFTAR_KEY, $hasil->all(), 30);
        } catch (\Throwable) {
            // Abaikan bila gagal menulis cache
        }

        return $hasil;
    }

    public function show(int $prestasi)
    {
        $record = Prestasi::query()
            ->with([
                'kegiatan.detail.isianKategori',
                ...PrestasiPhotoStorage::relasiBukti(),
            ])
            ->findOrFail($prestasi);

        $terkait = Prestasi::query()
            ->with('kegiatan:id_kegiatan,nama_kegiatan')
            ->whereKeyNot($record->getKey())
            ->latest('id_prestasi')
            ->take(4)
            ->get();

        return view('prestasi-show', compact('record', 'terkait'));
    }

    public function foto(int $id)
    {
        abort_unless(Schema::hasTable('prestasi_foto_salinan'), 404);
        $bukti = BuktiPrestasi::query()->with('jenisDokumen')->findOrFail($id);
        abort_unless(PrestasiPhotoStorage::driveDownloadUrl($bukti->link, $bukti) !== null, 404);
        $foto = $bukti->fotoSalinan()->where('siap', true)->where('link_hash', hash('sha256', $bukti->link))->firstOrFail();

        return response($foto->image_data, 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'no-store',
        ]);
    }
}
