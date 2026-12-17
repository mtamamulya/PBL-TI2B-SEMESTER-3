<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Controller;
use App\Models\Prestasi;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\TingkatPrestasi;
use Illuminate\Support\Carbon;

class KaprodiPrestasiController extends Controller
{
    public function index()
    {
        return view('kaprodi.prestasi', ['rows' => $this->daftar()]);
    }

    public function show($id)
    {
        try {
            $hasil = ApiClient::pengguna()->get("/prestasi/{$id}");
        } catch (ApiException $e) {
            if ($e->getCode() === 404) {
                abort(404);
            }

            throw $e;
        }

        $item = $hasil['data'] ?? null;

        if (! is_array($item)) {
            abort(404);
        }

        $prestasi = $this->bentukBaris($item);
        $modelAsli = $this->bentukObjekDetail($item);

        return view('kaprodi.prestasi-detail', compact('prestasi', 'modelAsli'));
    }

    /**
     * Daftar untuk tabel: dari API rekap (admin dan kaprodi), semua halaman.
     * Memakai sumber yang sama dengan laporan PDF/Excel dan halaman Prestasi admin, jadi tipe, pemilik, dan semester akurat.
     */
    private function daftar(): array
    {
        $baris = [];
        $halaman = 1;

        do {
            $hasil = ApiClient::pengguna()->get('/admin/prestasi/rekap', ['per_page' => 200, 'page' => $halaman]);

            foreach ($hasil['data'] ?? [] as $r) {
                if (! is_array($r)) {
                    continue;
                }

                $baris[] = [
                    'id' => $r['id'] ?? null,
                    'nama' => $r['nama'] ?? '-',
                    'kategori' => $r['kategori'] ?? '-',
                    'pengunggah' => $r['pemilik_prestasi'] ?? '-',
                    'tipe' => $r['tipe'] ?? '-',
                    'tanggal' => $r['tanggal'] ?? '-',
                    'raw_date' => $r['raw_date'] ?? null,
                    'semester' => $r['semester'] ?? '-',
                ];
            }

            $terakhir = max(1, (int) ($hasil['meta']['last_page'] ?? 1));
            $halaman++;
        } while ($halaman <= $terakhir && $halaman <= 50);

        return $baris;
    }

    /** @param array<string, mixed> $item */
    private function bentukBaris(array $item): array
    {
        $keg = is_array($item['kegiatan'] ?? null) ? $item['kegiatan'] : null;

        // Ambil user dari prestasi langsung (mandiri), fallback ke kegiatan->user atau creator
        $usr = collect([
            $item['user'] ?? null,
            $keg['user'] ?? null,
            $item['creator'] ?? null,
        ])->first(fn ($u) => is_array($u));

        $namaPengunggah = is_array($usr)
            ? ($usr['nama'] ?? $usr['name'] ?? 'User Tidak Diketahui')
            : ($item['pemilik_prestasi'] ?? 'Sistem');

        $tipeUser = 'Mahasiswa';
        if (is_array($usr)) {
            $role = strtolower((string) ($usr['role'] ?? $usr['peran'] ?? ''));
            if ($role === 'dosen' || ! empty($usr['is_dosen']) || ! empty($usr['dosen'])) {
                $tipeUser = 'Dosen';
            }
        }

        // Prioritaskan judul lomba/prestasi dari tabel prestasi sebelum fallback ke nama_kegiatan
        $namaPrestasi = collect([
            $item['nama_lomba'] ?? null,
            $item['nama_prestasi'] ?? null,
            $item['nama'] ?? null,
            $keg['nama_kegiatan'] ?? null,
        ])->first(fn ($v) => is_string($v) && trim($v) !== '') ?? 'Tidak Ada Judul';

        // Samakan dengan formatRow(): prioritaskan tanggal_selesai sebelum tanggal_mulai
        $rawTanggal = collect([
            $item['tanggal_selesai'] ?? null,
            $item['tanggal_mulai'] ?? null,
            $keg['tanggal_selesai'] ?? null,
            $keg['tanggal_mulai'] ?? null,
            $item['created_at'] ?? null,
        ])->first(fn ($v) => ! empty($v));

        $tanggalMulai = $rawTanggal ? Carbon::parse($rawTanggal) : now();

        $bulanAngka = (int) $tanggalMulai->format('n');
        $namaBulan = ['', 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $stringTanggal = $tanggalMulai->format('j').' '.$namaBulan[$bulanAngka].' '.$tanggalMulai->format('Y');
        $semester = ($bulanAngka >= 8 || $bulanAngka <= 1) ? 'Ganjil' : 'Genap';

        // Gabungkan pengunggah dengan daftar anggota tim jika ada
        $daftarAnggota = collect($item['anggota'] ?? ($keg['anggota'] ?? []))
            ->map(function ($a) {
                if (is_string($a)) {
                    return trim($a);
                }
                if (is_array($a)) {
                    return $a['user']['nama'] ?? $a['nama'] ?? $a['name'] ?? null;
                }

                return null;
            })
            ->filter(fn ($nama) => is_string($nama) && trim($nama) !== '')
            ->prepend($namaPengunggah)
            ->unique()
            ->values()
            ->all();

        return [
            'id' => $item['id_prestasi'] ?? null,
            'nama' => $namaPrestasi,
            'kategori' => ! empty($item['jenis_prestasi']) ? ucfirst((string) $item['jenis_prestasi']) : '-',
            'tingkat' => TingkatPrestasi::label($item['tingkat_kejuaraan'] ?? null),
            'capaian' => $item['capaian'] ?? '',
            'pengunggah' => $namaPengunggah,
            'tipe' => $tipeUser,
            'anggota' => $daftarAnggota,
            'tanggal' => $stringTanggal,
            'raw_date' => $rawTanggal ? $tanggalMulai->toDateString() : null,
            'semester' => $semester,
        ];
    }

    /**
     * Membentuk objek kompatibel Eloquent dari respons API agar view kaprodi.prestasi-detail tetap berjalan tanpa query DB langsung.
     *
     * @param  array<string, mixed>  $item
     */
    private function bentukObjekDetail(array $item): Prestasi
    {
        $model = new Prestasi;
        $model->forceFill([
            'id_prestasi' => $item['id_prestasi'] ?? null,
            'id_kegiatan' => $item['id_kegiatan'] ?? null,
            'id_prodi' => $item['id_prodi'] ?? null,
            'nama_lomba' => $item['nama_lomba'] ?? null,
            'jenis_prestasi' => $item['jenis_prestasi'] ?? null,
            'bidang_lomba' => $item['bidang_lomba'] ?? null,
            'capaian' => $item['capaian'] ?? null,
            'deskripsi' => $item['deskripsi'] ?? null,
            'catatan' => $item['catatan'] ?? ($item['deskripsi'] ?? null),
        ]);

        if (is_array($item['kegiatan'] ?? null)) {
            $kegData = $item['kegiatan'];
            $kegObj = (object) $kegData;
            if (! empty($kegData['tanggal_mulai'])) {
                $kegObj->tanggal_mulai = Carbon::parse($kegData['tanggal_mulai']);
            }
            if (! empty($kegData['tanggal_selesai'])) {
                $kegObj->tanggal_selesai = Carbon::parse($kegData['tanggal_selesai']);
            }
            $model->setRelation('kegiatan', $kegObj);
        } else {
            $model->setRelation('kegiatan', null);
        }

        $buktiList = collect($item['bukti_prestasi'] ?? [])->map(function (array $b) {
            $bObj = (object) array_merge([
                'nama_file' => $b['nama_file'] ?? $b['file_path'] ?? null,
                'link' => $b['link'] ?? null,
            ], $b);

            if (is_array($b['jenis_dokumen'] ?? null)) {
                $jd = $b['jenis_dokumen'];
                $bObj->jenisDokumen = (object) array_merge([
                    'nama_jenis' => $jd['nama_jenis'] ?? $jd['nama_jenis_dokumen'] ?? null,
                ], $jd);
            } else {
                $bObj->jenisDokumen = null;
            }

            return $bObj;
        });
        $model->setRelation('buktiPrestasi', $buktiList);

        return $model;
    }
}
