<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Kelompok1\AdminKaprodi\DaftarPengajuan;
use App\Repositories\SuratPersetujuanStore;
use App\Repositories\TandaTanganStore;
use App\Support\ApiException;
use App\Support\SuratPersetujuan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pengajuan sisi KAPRODI terhubung ke Backend API.
 */
class KaprodiPengajuanController extends Controller
{
    use DaftarPengajuan;

    public function __construct(
        private SuratPersetujuanStore $surat,
        private TandaTanganStore $ttd,
    ) {}

    /** Daftar: semua pengajuan yang pernah dikirim admin ke kaprodi */
    public function index(Request $request)
    {
        return view('kaprodi.pengajuan', $this->daftarPengajuan($request, 'kaprodi'));
    }

    /** Detail + pratinjau surat + tombol tanda tangan */
    public function show(string $id)
    {
        try {
            $p = $this->apiGet("/kaprodi/pengajuan/{$id}")['data'] ?? [];
        } catch (ApiException $e) {
            if (in_array($e->getStatusCode(), [401, 403, 404], true)) {
                throw $e;
            }

            return redirect()->route('kaprodi.pengajuan')
                ->with('error', 'Detail pengajuan gagal dimuat. Silakan buka kembali pengajuan.');
        }
        $snap = $this->surat->find($id);

        $statusRaw = $p['status'] ?? 'direview';
        $status = $this->labelStatus($statusRaw);
        $sudahTtd = $statusRaw === 'diterima' && $snap !== null;
        $bisaTtd = $statusRaw === 'direview';
        $ttdAktif = $this->ttd->aktif(TandaTanganStore::kunci()) !== null;

        if ($sudahTtd) {
            $ttdUrl = route('kaprodi.pengajuan.ttd', $id).'?v='.strtotime((string) ($snap['ditandatangani_pada'] ?? 'now'));
        } else {
            $ttdUrl = $ttdAktif ? route('kaprodi.tanda-tangan.gambar') : null;
        }

        $ketua = $p['penandatangan'] ?? ($sudahTtd ? $snap['kaprodi'] : null);
        $namaKaprodi = $ketua['nama'] ?? 'Belum tersedia';
        $nipKaprodi = $ketua['nip'] ?? '-';

        $info = SuratPersetujuan::info($p);
        $anggota = $this->susunAnggota($p);
        $dokumen = $this->susunDokumen($p);
        $riwayat = $this->susunRiwayat($p);

        $nomorSurat = $p['nomor_sk'] ?? null;
        $tanggalSurat = SuratPersetujuan::tanggalIndo($p['tanggal_sk'] ?? null);

        $isiSurat = $this->buatIsiSurat(
            $p['template_surat'] ?? null,
            ['judul' => $p['nama_kegiatan'] ?? '-', 'info' => $info],
            (string) ($nomorSurat ?? '-'),
            $tanggalSurat
        );

        $lampiranDokumen = collect($p['dokumen'] ?? [])
            ->filter(fn (array $d) => (bool) ($d['is_lampiran'] ?? false))
            ->pluck('nama_file')
            ->values()
            ->all();

        return view('kaprodi.tinjau-pengajuan', [
            'id' => (string) ($p['id_kegiatan'] ?? $id),
            'judul' => $p['nama_kegiatan'] ?? '-',
            'status' => $status,
            'info' => SuratPersetujuan::infoTampil($info),
            'anggota' => $anggota,
            'dokumen' => $dokumen,
            'riwayat' => $riwayat,
            'catatan' => $p['catatan_revisi'] ?? null,
            'nomorSurat' => $nomorSurat,
            'isiSurat' => $isiSurat,
            'tanggalSurat' => $tanggalSurat,
            'adaLampiran' => (bool) ($p['lampiran_peserta'] ?? false),
            'peserta' => $anggota,
            'lampiranDokumen' => $lampiranDokumen,
            'namaKaprodi' => $namaKaprodi,
            'nipKaprodi' => $nipKaprodi,
            'ttdUrl' => $ttdUrl,
            'ttdAktif' => $ttdAktif,
            'sudahTtd' => $sudahTtd,
            'identitasLengkap' => filled($ketua['nama'] ?? null) && filled($ketua['nip'] ?? null),
            'bisaTtd' => $bisaTtd,
        ]);
    }

    /** Keputusan kaprodi: setujui (dengan tanda tangan), revisi, atau tolak */
    public function keputusan(Request $request, string $id)
    {
        $data = $request->validate([
            'aksi' => ['required', 'in:setujui,revisi,tolak'],
            'catatan' => ['nullable', 'string', 'max:1000', 'required_if:aksi,revisi,tolak'],
            'nomor_sk_pratinjau' => ['sometimes', 'nullable', 'string', 'max:100'],
        ], [
            'catatan.required_if' => 'Catatan wajib diisi saat meminta revisi atau menolak.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $setujui = $data['aksi'] === 'setujui';
        $payload = ['aksi' => $data['aksi']];
        if (! $setujui) {
            $payload['catatan_revisi'] = trim((string) $data['catatan']);
        } elseif (array_key_exists('nomor_sk_pratinjau', $data)) {
            $payload['nomor_sk_pratinjau'] = $data['nomor_sk_pratinjau'];
        }

        try {
            $respons = $this->apiPost("/kaprodi/pengajuan/{$id}/keputusan", $payload);
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 409) {
                return redirect()->route('kaprodi.pengajuan.show', $id)
                    ->with('error', $e->getMessage());
            }
            if ($e->getStatusCode() < 500) {
                throw $e;
            }

            $pesan = 'Keputusan belum dapat dipastikan. Periksa status pengajuan sebelum mencoba lagi.';

            return redirect()->route('kaprodi.pengajuan.show', $id)->withErrors([
                'aksi' => $e->errors['aksi'][0] ?? $pesan,
            ]);
        }

        if (! $setujui) {
            $this->surat->delete($id);
        }

        $pesan = $setujui ? 'Surat berhasil ditandatangani dan pengajuan disetujui.' : 'Keputusan Kaprodi berhasil disimpan.';

        return redirect()
            ->route('kaprodi.pengajuan.show', $id)
            ->with('success', $respons['message'] ?? $pesan);
    }

    /** Gambar tanda tangan pada surat yang SUDAH ditandatangani */
    public function ttdSurat(string $id)
    {
        $this->apiGet("/kaprodi/pengajuan/{$id}");

        $snap = $this->surat->find($id);
        $png = $this->surat->gambar($id, $snap);
        abort_unless($png, 404);

        return response($png, 200, [
            'Content-Type' => 'image/png',
            'Cache-Control' => 'private, no-cache',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /* ---------- bantu ---------- */

    private function susunAnggota(array $p): array
    {
        return array_map(
            fn (array $a) => [$a['nama'] ?? '-', ucfirst((string) ($a['peran'] ?? 'Anggota'))],
            $p['anggota'] ?? []
        );
    }

    private function susunDokumen(array $p): array
    {
        return array_map(function (array $d) {
            $link = $d['link_dokumen'] ?? '';
            if ($link === '') {
                $url = '#';
            } elseif (str_starts_with($link, 'http://') || str_starts_with($link, 'https://') || str_starts_with($link, '/')) {
                $url = $link;
            } else {
                $url = Storage::disk('public')->url($link);
            }

            return [
                $d['nama_file'] ?? '-',
                ucfirst((string) ($d['tipe_dokumen'] ?? 'Dokumen')),
                $url,
            ];
        }, $p['dokumen'] ?? []);
    }

    private function susunRiwayat(array $p): array
    {
        $namaPengaju = $p['pengaju']['nama'] ?? 'Pengaju';

        return array_map(function (array $t) use ($namaPengaju) {
            $tgl = ! empty($t['tanggal_status'])
                ? Carbon::parse($t['tanggal_status'])->locale('id')->translatedFormat('j F Y')
                : '';
            $catatan = ! empty($t['catatan_revisi']) ? ": {$t['catatan_revisi']}" : '';

            return match ($t['status'] ?? '') {
                'diajukan' => "Diajukan oleh {$namaPengaju}, {$tgl}",
                'direvisi' => "Direvisi, {$tgl}{$catatan}",
                'ditolak' => "Ditolak, {$tgl}{$catatan}",
                'direview' => "Disetujui admin dan dikirim ke Kaprodi, {$tgl}",
                'diterima' => "Ditandatangani dan disetujui oleh Kaprodi, {$tgl}",
                'selesai' => "Selesai, {$tgl}",
                default => ucfirst((string) ($t['status'] ?? ''))." ({$tgl}){$catatan}",
            };
        }, $p['riwayat'] ?? []);
    }

    private function buatIsiSurat(?string $template, array $k, string $nomor, ?string $tanggalSurat = null): ?string
    {
        if (! $template) {
            return null;
        }

        $teks = SuratPersetujuan::isiTeks($template, $k['info'], $k['judul'], $nomor, $tanggalSurat);

        return nl2br(e($teks));
    }
}
