<?php

namespace App\Http\Controllers\Kelompok1\Kaprodi;

use App\Http\Controllers\Controller;
use App\Repositories\SuratPersetujuanStore;
use App\Repositories\TandaTanganStore;
use App\Support\ApiException;
use App\Support\PanggilApiWeb;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Pengajuan sisi KAPRODI terhubung ke Backend API.
 */
class KaprodiPengajuanController extends Controller
{
    use PanggilApiWeb;

    public function __construct(
        private SuratPersetujuanStore $surat,
        private TandaTanganStore $ttd,
    ) {}

    /** Daftar: semua pengajuan yang pernah dikirim admin ke kaprodi */
    public function index(Request $request)
    {
        $sorot = filter_var($request->query('sorot'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $hasil = $this->apiGet('/kaprodi/pengajuan', [
            'per_page' => 100,
            ...($sorot ? ['sorot' => $sorot] : []),
        ]);
        $rows = array_map(fn (array $r) => $this->bentukBaris($r), $hasil['data'] ?? []);

        return view('kaprodi.pengajuan', compact('rows', 'sorot'));
    }

    /** Detail + pratinjau surat + tombol tanda tangan */
    public function show(string $id)
    {
        $p = $this->apiGet("/kaprodi/pengajuan/{$id}")['data'] ?? [];
        $snap = $this->surat->find($id);

        $status = $this->labelStatus($p['status'] ?? 'direview');
        $sudahTtd = $status === 'Disetujui' && $snap !== null;
        $bisaTtd = $status === 'Menunggu Tanda Tangan';
        $ttdAktif = $this->ttd->aktif(TandaTanganStore::kunci()) !== null;

        if ($sudahTtd) {
            $ttdUrl = route('kaprodi.pengajuan.ttd', $id).'?v='.strtotime((string) ($snap['ditandatangani_pada'] ?? 'now'));
        } else {
            $ttdUrl = $ttdAktif ? route('kaprodi.tanda-tangan.gambar') : null;
        }

        $ketua = $p['penandatangan'] ?? ($sudahTtd ? $snap['kaprodi'] : null);
        $namaKaprodi = $ketua['nama'] ?? 'Belum tersedia';
        $nipKaprodi = $ketua['nip'] ?? '-';

        $info = $this->susunInfo($p);
        $anggota = $this->susunAnggota($p);
        $dokumen = $this->susunDokumen($p);
        $riwayat = $this->susunRiwayat($p);

        $nomorSurat = $p['nomor_sk'] ?? null;
        $tanggalSurat = ! empty($p['tanggal_sk'])
            ? Carbon::parse($p['tanggal_sk'])->locale('id')->translatedFormat('j F Y')
            : null;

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
            'info' => $info,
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
        ], [
            'catatan.required_if' => 'Catatan wajib diisi saat meminta revisi atau menolak.',
            'catatan.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        if ($data['aksi'] === 'setujui') {
            try {
                $respons = $this->apiPost("/kaprodi/pengajuan/{$id}/keputusan", [
                    'aksi' => 'setujui',
                ]);
            } catch (ApiException $e) {
                if ($e->getStatusCode() < 500) {
                    throw $e;
                }

                return redirect()->route('kaprodi.pengajuan.show', $id)->withErrors([
                    'aksi' => $e->errors['aksi'][0] ?? 'Status persetujuan belum dapat dipastikan. Periksa status pengajuan sebelum mencoba lagi.',
                ]);
            }

            return redirect()
                ->route('kaprodi.pengajuan.show', $id)
                ->with('success', $respons['message'] ?? 'Surat berhasil ditandatangani dan pengajuan disetujui.');
        }

        $respons = $this->apiPost("/kaprodi/pengajuan/{$id}/keputusan", [
            'aksi' => $data['aksi'],
            'catatan_revisi' => trim((string) ($data['catatan'] ?? '')),
        ]);

        $this->surat->delete($id);

        return redirect()
            ->route('kaprodi.pengajuan.show', $id)
            ->with('success', $respons['message'] ?? 'Keputusan Kaprodi berhasil disimpan.');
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

    private function bentukBaris(array $r): array
    {
        $rawDate = $r['tanggal_mulai'] ?? ($r['tanggal_status'] ?? null);
        $tanggalIndo = '-';
        $semester = '';

        if ($rawDate) {
            $dt = Carbon::parse($rawDate);
            $tanggalIndo = $dt->locale('id')->translatedFormat('j F Y');
            $semester = ($dt->month >= 3 && $dt->month <= 8) ? 'Genap' : 'Ganjil';
        }

        return [
            'id' => $r['id_kegiatan'],
            'nama' => $r['nama_kegiatan'] ?? '-',
            'kategori' => $r['kategori'] ?? '-',
            'pengaju' => $r['pengaju']['nama'] ?? '-',
            'tanggal' => $tanggalIndo,
            'raw_date' => $rawDate,
            'status' => $this->labelStatus($r['status'] ?? 'direview'),
            'semester' => $semester,
            'jenis_pengaju' => $r['pengaju']['jenis_pengaju'] ?? 'Mahasiswa',
        ];
    }

    private function labelStatus(string $status): string
    {
        return match ($status) {
            'direview' => 'Menunggu Tanda Tangan',
            'diterima', 'selesai' => 'Disetujui',
            'direvisi' => 'Direvisi',
            'ditolak' => 'Ditolak',
            'diajukan' => 'Diajukan',
            default => ucfirst($status),
        };
    }

    private function susunInfo(array $p): array
    {
        $mulai = ! empty($p['tanggal_mulai'])
            ? Carbon::parse($p['tanggal_mulai'])->locale('id')->translatedFormat('j F Y')
            : '-';
        $selesai = ! empty($p['tanggal_selesai'])
            ? Carbon::parse($p['tanggal_selesai'])->locale('id')->translatedFormat('j F Y')
            : null;
        $tanggal = ($selesai && $selesai !== $mulai) ? "{$mulai} s.d. {$selesai}" : $mulai;

        // Kumpulkan isian per nama. Isian "lebih dari satu" muncul sebagai beberapa
        // item dengan nama sama, jadi nilainya digabung (bukan saling menimpa).
        $isianMap = [];   // kunci huruf kecil => nilai gabungan
        $labelAsli = [];  // kunci huruf kecil => label asli (huruf besar/kecil dipertahankan)
        foreach (($p['isian'] ?? []) as $item) {
            $nama = trim((string) ($item['input'] ?? ''));
            if ($nama === '') {
                continue;
            }

            $kunci = strtolower($nama);
            $nilai = $item['isian'] ?? '-';
            $labelAsli[$kunci] ??= $nama;
            $isianMap[$kunci][] = is_array($nilai) ? implode(', ', $nilai) : (string) $nilai;
        }
        $isianMap = array_map(fn (array $v) => implode(', ', $v), $isianMap);

        $rows = [
            ['Pengaju', $p['pengaju']['nama'] ?? '-'],
            ['NIM/NIP', $p['pengaju']['identitas'] ?? '-'],
            ['Kategori', $p['kategori'] ?? '-'],
            ['Jenis', $p['jenis'] ?? '-'],
            ['Penyelenggara', $isianMap['penyelenggara'] ?? '-'],
            ['Lokasi', $isianMap['lokasi'] ?? ($isianMap['penyelenggara'] ?? '-')],
            ['Tanggal', $tanggal],
        ];

        // Isian dinamis lainnya, memakai label asli (bukan versi huruf kecil)
        $sudahAda = ['penyelenggara', 'lokasi', 'tanggal_mulai', 'tanggal_selesai'];
        foreach ($isianMap as $kunci => $nilai) {
            if (! in_array($kunci, $sudahAda, true)) {
                $rows[] = [$labelAsli[$kunci], $nilai];
            }
        }

        return $rows;
    }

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

        $infoMap = collect($k['info'])->mapWithKeys(fn ($r) => [$r[0] => $r[1]]);

        $pemetaan = [
            '[NAMA_PENGAJU]' => $infoMap['Pengaju'] ?? '-',
            '[IDENTITAS]' => $infoMap['NIM/NIP'] ?? '-',
            '[NAMA_KEGIATAN]' => $k['judul'],
            '[TANGGAL]' => $infoMap['Tanggal'] ?? '-',
            '[LOKASI]' => $infoMap['Lokasi'] ?? ($infoMap['Penyelenggara'] ?? '-'),
            '[TANGGAL_SURAT]' => $tanggalSurat ?? Carbon::now()->locale('id')->translatedFormat('j F Y'),
            '[NOMOR_SURAT]' => $nomor,
        ];

        // Hubungkan semua isian kategori dinamis ke variabel [NAMA_ISIAN].
        // Aturan penamaan sama dengan jadiVar() di JavaScript form kategori
        // dan dengan controller admin.
        foreach ($infoMap as $label => $nilai) {
            $kunci = '['.trim(strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $label)), '_').']';
            $pemetaan[$kunci] ??= $nilai;
        }

        // strtr() tidak memindai ulang hasil penggantian, jadi teks seperti "[LOKASI]"
        // yang diketik pengaju di salah satu isian tidak ikut diganti lagi.
        $teks = strtr($template, array_map('strval', $pemetaan));

        return nl2br(e($teks));
    }
}
