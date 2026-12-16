<?php

namespace App\BackendKel1\PengajuanKaprodi;

use App\BackendKel1\PengajuanAdmin\PengajuanAdminController;
use App\Models\BuktiHistory;
use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\Kegiatan;
use App\Models\Timeline;
use App\Repositories\SuratPersetujuanStore;
use App\Support\SuratPersetujuan;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Membuat PDF surat persetujuan final saat kaprodi menandatangani, lalu mencatatnya di tabel `dokumen`
 * dengan jenis "Surat Hasil". File disimpan di disk privat; akses lewat SuratHasilController.
 */
class SuratHasilService
{
    public const JENIS = 'Surat Hasil';

    public function __construct(private SuratPersetujuanStore $store) {}

    public function gdTersedia(): bool
    {
        return extension_loaded('gd') && function_exists('imagecreatefrompng') && function_exists('imagepng');
    }

    /** Lokasi file di disk `local`. Satu surat per kegiatan, jadi namanya tetap. */
    public static function path(int|string $idKegiatan): string
    {
        return "surat/hasil/surat-{$idKegiatan}.pdf";
    }

    /** Path relatif unduhan yang disimpan di dokumen.link_dokumen agar tidak terkunci ke domain laptop tertentu. */
    public static function tautan(int|string $idDokumen): string
    {
        return '/surat-hasil/'.$idDokumen;
    }

    /**
     * Ambil file PDF dari disk lokal, atau render ulang dari data database (TiDB)
     * jika diakses dari perangkat/laptop lain yang belum memiliki cache file lokal.
     */
    public function ambilAtauBuatPdf(int $idKegiatan): ?string
    {
        $path = self::path($idKegiatan);
        if (Storage::disk('local')->exists($path)) {
            return Storage::disk('local')->get($path);
        }

        $kegiatan = Kegiatan::query()
            ->with([
                'kategori.jenisKegiatan',
                'user.mahasiswa',
                'user.dosen',
                'user.role',
                'statusTerkini',
                'timeline',
                'detail.isianKategori',
                'dokumen',
                'anggota.user.mahasiswa',
                'anggota.user.dosen',
                'anggota.user.role',
            ])
            ->find($idKegiatan);

        if (! $kegiatan) {
            return null;
        }

        $snap = $this->store->find((string) $idKegiatan);
        $png = $snap ? $this->store->gambar((string) $idKegiatan, $snap) : null;
        if (! $snap || ! $png) {
            return null;
        }

        $pdf = $this->renderPdf(PengajuanAdminController::bentuk($kegiatan, true), $snap, $png);
        Storage::disk('local')->put($path, $pdf);

        return $pdf;
    }

    /**
     * @param  array  $data  bentuk lengkap pengajuan: PengajuanAdminController::bentuk($kegiatan, true)
     * @param  Timeline  $timeline  baris timeline "diterima" yang baru dibuat
     */
    public function buat(array $data, Timeline $timeline): Dokumen
    {
        $idKegiatan = (int) $data['id_kegiatan'];

        $snap = $this->store->find((string) $idKegiatan);
        $png = $snap ? $this->store->gambar((string) $idKegiatan, $snap) : null;
        if (! $snap || ! $png) {
            throw new RuntimeException('Tanda tangan surat belum tersimpan, surat final tidak dapat dibuat.');
        }

        $pdf = $this->renderPdf($data, $snap, $png);

        $jenis = JenisDokumen::firstOrCreate(['nama_jenis_dokumen' => self::JENIS]);

        $dokumen = Dokumen::updateOrCreate(
            ['id_kegiatan' => $idKegiatan, 'id_jenis_dokumen' => $jenis->getKey()],
            [
                'nama_file' => Str::limit('Surat Persetujuan - '.($data['nama_kegiatan'] ?? $idKegiatan).'.pdf', 240, ''),
                'tipe_dokumen' => 'application/pdf',
                'link_dokumen' => '-',
                'is_lampiran' => false,
            ]
        );
        $dokumen->update(['link_dokumen' => self::tautan($dokumen->getKey())]);

        BuktiHistory::firstOrCreate([
            'id_dokumen' => $dokumen->getKey(),
            'id_timeline' => $timeline->getKey(),
        ]);

        if (! Storage::disk('local')->put(self::path($idKegiatan), $pdf)) {
            throw new RuntimeException('PDF surat gagal ditulis ke penyimpanan privat.');
        }

        return $dokumen;
    }

    private function renderPdf(array $data, array $snap, string $png): string
    {
        abort_unless($this->gdTersedia(), 503, 'Ekstensi GD pada PHP belum aktif. Hubungi pengelola server.');

        $info = SuratPersetujuan::info($data);
        $judul = (string) ($data['nama_kegiatan'] ?? '-');
        $tanggalSurat = SuratPersetujuan::tanggalIndo($data['tanggal_sk'] ?? null);
        $nomor = (string) ($data['nomor_sk'] ?? '-');
        $template = $data['template_surat'] ?? null;

        $isiSurat = $template
            ? SuratPersetujuan::isiTeks($template, $info, $judul, $nomor, $tanggalSurat)
            : 'Surat persetujuan kegiatan "'.$judul.'".';

        $lampiranDokumen = collect($data['dokumen'] ?? [])
            ->filter(fn (array $d) => (bool) ($d['is_lampiran'] ?? false))
            ->pluck('nama_file')->values()->all();

        $peserta = array_map(
            fn (array $a) => [$a['nama'] ?? '-', ucfirst((string) ($a['peran'] ?? 'Anggota'))],
            $data['anggota'] ?? []
        );

        $adaLampiran = (bool) ($data['lampiran_peserta'] ?? false);

        $logoPath = public_path('images/logo.png');
        $logo = is_file($logoPath) ? 'data:image/png;base64,'.base64_encode((string) file_get_contents($logoPath)) : null;

        $pdf = Pdf::loadView('surat.hasil-pdf', [
            'judul' => $judul,
            'nomor' => $nomor,
            'tanggalSurat' => $tanggalSurat ?? '-',
            'isiSurat' => $isiSurat,
            'namaKaprodi' => $snap['kaprodi']['nama'] ?? 'Kaprodi',
            'nipKaprodi' => $snap['kaprodi']['nip'] ?? '-',
            'ttd' => 'data:image/png;base64,'.base64_encode($png),
            'logo' => $logo,
            'adaLampiran' => $adaLampiran,
            'peserta' => $peserta,
            'lampiranDokumen' => $lampiranDokumen,
            'jumlahLampiran' => ($adaLampiran ? 1 : 0) + count($lampiranDokumen),
        ])->setPaper('a4')->output();

        if (! str_starts_with($pdf, '%PDF-')) {
            throw new RuntimeException('Hasil pembuatan PDF surat tidak valid.');
        }

        return $pdf;
    }
}
