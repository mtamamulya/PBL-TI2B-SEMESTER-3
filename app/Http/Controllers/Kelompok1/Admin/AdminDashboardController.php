<?php

namespace App\Http\Controllers\Kelompok1\Admin;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

class AdminDashboardController extends Controller
{
    public function index()
    {
        $url = fn (string $nama) => Route::has($nama) ? route($nama) : null;

        // 1. Hitung Dosen Aktif (Wajib punya profil fisik di tabel 'dosen')
        $dosenAktif = User::whereHas('dosen')->where('status', true)->count();

        // 2. Hitung Mahasiswa Aktif (Wajib punya profil fisik di tabel 'mahasiswa')
        $mahasiswaAktif = User::whereHas('mahasiswa')->where('status', true)->count();

        // Filter status terakhir berdasarkan id_timeline terbaru per kegiatan
        $filterStatusTerakhir = function (Builder $query, string $status): Builder {
            return $query->whereIn('id_kegiatan', function ($sub) use ($status) {
                $sub->select('t.id_kegiatan')
                    ->from('timeline as t')
                    ->whereRaw('t.id_timeline = (SELECT MAX(t2.id_timeline) FROM timeline as t2 WHERE t2.id_kegiatan = t.id_kegiatan)')
                    ->whereRaw('LOWER(t.status) = ?', [strtolower($status)]);
            });
        };

        // 3. Hitung Jumlah Kegiatan (Resmi = Disetujui / diterima, termasuk Prodi, Dosen, Mahasiswa)
        $kegiatanDisetujuiQuery = Kegiatan::with(['detail.isianKategori', 'statusTerkini']);
        $filterStatusTerakhir($kegiatanDisetujuiQuery, 'diterima');
        $kegiatanDisetujui = $kegiatanDisetujuiQuery->get();

        $jumlahKegiatan = $kegiatanDisetujui->count();

        // Antrean yang dapat dibuka melalui daftar pengajuan peran ini.
        $pengajuanQuery = Kegiatan::with(['user.dosen', 'user.mahasiswa', 'statusTerkini'])
            ->whereHas('kategori', fn (Builder $k) => $k->butuhSurat())
            ->whereHas('statusTerkini', fn (Builder $t) => $t->whereIn('status', ['diajukan', 'direvisi']));

        $menungguValidasi = (clone $pengajuanQuery)->count();

        $stats = [
            ['label' => 'Dosen Aktif',       'value' => $dosenAktif, 'url' => $url('admin.dosen')],
            ['label' => 'Mahasiswa Aktif',   'value' => $mahasiswaAktif, 'url' => $url('admin.mahasiswa')],
            ['label' => 'Jumlah Kegiatan',   'value' => $jumlahKegiatan, 'url' => $url('admin.kegiatan.index')],
            ['label' => 'Menunggu Validasi', 'value' => $menungguValidasi, 'url' => $url('admin.pengajuan'), 'red' => $menungguValidasi > 0],
        ];

        // 5. Data Grafik Kegiatan Per Tahun (pakai tanggal_mulai -> fallback tanggal_status -> fallback created_at)
        $kegiatanRaw = [];
        foreach ($kegiatanDisetujui as $item) {
            $tanggal = $item->tanggal_mulai
                ?? $item->statusTerkini?->tanggal_status
                ?? $item->created_at;

            $tahun = $tanggal ? (string) Carbon::parse($tanggal)->year : (string) date('Y');
            $kegiatanRaw[$tahun] = ($kegiatanRaw[$tahun] ?? 0) + 1;
        }
        ksort($kegiatanRaw);

        $kegiatanPerTahun = empty($kegiatanRaw) ? [date('Y') => 0] : $kegiatanRaw;

        // Lima pengajuan teratas sesuai urutan daftar.
        $pengajuanTerbaru = $pengajuanQuery
            ->orderByDesc('id_kegiatan')
            ->limit(5)
            ->get();

        Carbon::setLocale('id');
        $rows = $pengajuanTerbaru->map(function ($item) {
            $pengaju = $item->user?->dosen?->nama
                ?? $item->user?->mahasiswa?->nama
                ?? $item->user?->email
                ?? 'Tanpa Nama';

            $namaKegiatan = $item->nama_kegiatan ?? $item->nama ?? 'Tanpa Judul';

            return [
                'id' => $item->id_kegiatan ?? $item->id,
                'kegiatan' => $namaKegiatan,
                'dosen' => $pengaju,
                'tanggal' => Carbon::parse($item->created_at)->diffForHumans(),
                'raw_date' => $item->created_at,
            ];
        })->toArray();

        return view('admin.dashboard', compact('stats', 'kegiatanPerTahun', 'rows'));
    }

    /** Halaman menu sidebar yang isinya belum dibuat. */
    public function placeholder(Request $request)
    {
        $nama = $request->route()->getName();
        $judul = 'Halaman';

        foreach (config('admin.menu') as $m) {
            foreach (isset($m['children']) ? $m['children'] : [$m] as $item) {
                if (($item['route'] ?? null) === $nama) {
                    $judul = $item['label'];
                }
            }
        }

        return view('admin.placeholder', compact('judul'));
    }
}
