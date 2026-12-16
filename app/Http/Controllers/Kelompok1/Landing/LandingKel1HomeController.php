<?php

namespace App\Http\Controllers\Kelompok1\Landing;

use App\Http\Controllers\Controller;
use App\Models\Prestasi;
use App\Models\User;
use App\Repositories\DosenStore;
use App\Support\ApiClient;
use App\Support\BeritaPublik;
use App\Support\ApiException;
use App\Support\FasilitasPublik;
use App\Support\PrestasiPhotoStorage;
use Illuminate\Support\Str;

class LandingKel1HomeController extends Controller
{
    public function __construct(private DosenStore $dosenStore) {}

    public function index()
    {
        $prestasi = Prestasi::query()
            ->with(['kegiatan:id_kegiatan,nama_kegiatan', 'buktiPrestasi'])
            ->latest('id_prestasi')
            ->take(8)
            ->get()
            ->map(function (Prestasi $record) {
                $badge = $record->capaian ?: ucfirst($record->jenis_prestasi);
                $event = $record->kegiatan?->nama_kegiatan;

                return [
                    'id' => $record->getKey(),
                    'slug' => null,
                    'badge' => $badge,
                    'color' => match (strtolower($badge)) {
                        'juara 1' => '#c09900',
                        'juara 2' => '#949494',
                        'juara 3' => '#AD5C00',
                        default => '#0B3A8C',
                    },
                    'title' => $event ?: $record->nama_lomba,
                    'sub' => $record->bidang_lomba,
                    'catatan' => $record->catatan,
                    'img' => PrestasiPhotoStorage::firstPhotoUrl($record->buktiPrestasi),
                ];
            });

        $counts = Prestasi::query()
            ->selectRaw('jenis_prestasi, COUNT(*) as total')
            ->groupBy('jenis_prestasi')
            ->pluck('total', 'jenis_prestasi');
        $stats = [
            [Prestasi::query()->count(), 'Total prestasi'],
            [$counts->get('akademik', 0), 'Prestasi akademik'],
            [$counts->get('non-akademik', 0), 'Prestasi non-akademik'],
        ];

        // Dosen AKTIF dari database (mode database). Mode json: null, jadi view memakai data sementaranya.
        $dosen = $this->dosenStore->publik();
        // Di TRK, semua dosen dengan akun aktif dihitung sebagai dosen tetap.
        $jumlahDosen = $dosen !== null
            ? count($dosen)
            : User::where('status', true)->whereHas('dosen')->count();
        $jumlahMahasiswa = User::where('status', true)
            ->whereHas('mahasiswa', fn ($q) => $q->where('status_mahasiswa', 'Aktif'))
            ->count();

        // Berita terbaru dari API (publik, tanpa token)
        $news = $this->ambilBerita();

        // Maksimal 5 fasilitas aktif teratas untuk section Fasilitas di beranda
        $fasilitasHasil = FasilitasPublik::ambil();
        $fasilitas = array_slice($fasilitasHasil['daftar'], 0, 5);

        try {
            $aktif = ApiClient::publik()->get('/akreditasi/aktif')['data'] ?? [];
            $peringkatAkreditasi = trim($aktif['peringkat'] ?? '');
        } catch (ApiException) {
            $peringkatAkreditasi = '';
        }

        return view('home', compact('prestasi', 'stats', 'dosen', 'news', 'fasilitas', 'jumlahDosen', 'jumlahMahasiswa', 'peringkatAkreditasi'));
    }

    /** Ambil 6 berita terbaru yang sudah publish via REST API. */
    private function ambilBerita(): array
    {
        try {
            $hasil = BeritaPublik::daftar(6);
            $items = $hasil['data'] ?? [];
        } catch (\Throwable $e) {
            report($e);
            $items = [];
        }

        return collect($items)
            ->filter(fn (array $item) => ($item['status'] ?? '') === 'publish')
            ->take(6)
            ->map(fn (array $item) => [
                'id' => $item['id_berita'] ?? null,
                'title' => $item['judul_berita'] ?? 'Tanpa Judul',
                'text' => Str::limit(strip_tags($item['isi_berita'] ?? ''), 120),
<<<<<<< HEAD
                'img' => $item['sampul_url'] ?? (! empty($item['sampul']) ? asset('storage/'.$item['sampul']) : null),
=======
                'img' => BeritaPublik::sampul($item),
>>>>>>> 1aed487376ac0bb7dcd003b4b2ea72dceee22f92
            ])
            ->values()
            ->all();
    }
}
