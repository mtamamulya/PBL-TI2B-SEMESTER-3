<?php

namespace App\Http\Controllers\Kelompok1\Admin;

use App\Http\Controllers\Controller;
use App\Support\ApiException;
use App\Support\PanggilApiWeb;
use App\Support\SuratPersetujuan;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Halaman detail Pengajuan Kegiatan (admin) terhubung ke Backend API.
 */
class AdminTinjauPengajuanController extends Controller
{
    use PanggilApiWeb;

    private const TOKEN_NOMOR = '@@NOMOR_SURAT@@';

    private const STATUS_TERKUNCI = ['diterima', 'selesai'];

    public function show(string $id)
    {
        try {
            $p = $this->apiGet("/admin/pengajuan/{$id}")['data'] ?? [];
        } catch (ApiException $e) {
            if (in_array($e->getStatusCode(), [401, 403, 404], true)) {
                throw $e;
            }

            return redirect()->route('admin.pengajuan')
                ->with('error', 'Detail pengajuan gagal dimuat. Silakan buka kembali pengajuan.');
        }

        $statusMentah = (string) ($p['status'] ?? 'diajukan');
        $status = $this->labelStatus($statusMentah);
        $keputusanTerkunci = in_array($statusMentah, self::STATUS_TERKUNCI, true);
        $aksiAdmin = $keputusanTerkunci ? [] : ($p['aksi_admin'] ?? match ($statusMentah) {
            'diajukan' => ['setujui', 'revisi', 'tolak'],
            'direvisi' => ['tolak'],
            default => [],
        });

        $nomorSurat = $p['nomor_sk'] ?? null;
        $catatan = $p['catatan_revisi'] ?? null;

        $info = SuratPersetujuan::info($p);
        $anggota = $this->susunAnggota($p);
        $dokumen = $this->susunDokumen($p);
        $riwayat = $this->susunRiwayat($p);

        $k = [
            'judul' => $p['nama_kegiatan'] ?? '-',
            'info' => $info,
        ];

        // Tanggal surat dihitung lebih dulu supaya [TANGGAL_SURAT] di isi surat
        // memakai tanggal_sk (bukan tanggal hari ini) setelah pengajuan disetujui.
        $tanggalSurat = SuratPersetujuan::tanggalIndo($p['tanggal_sk'] ?? null);

        $isiSurat = $this->buatIsiSurat($p['template_surat'] ?? null, $k, $nomorSurat, $tanggalSurat);

        // Pulihkan pilihan dari percobaan persetujuan hanya jika Admin masih boleh menyetujui.
        $lampiranSebelumnya = in_array('setujui', $aksiAdmin, true) && old('aksi') === 'setujui'
            ? array_map('intval', (array) old('lampiran', []))
            : null;
        $lampiranTerpilih = [];
        foreach (($p['dokumen'] ?? []) as $i => $doc) {
            $dipilih = $lampiranSebelumnya !== null
                ? in_array($i, $lampiranSebelumnya, true)
                : (bool) ($doc['is_lampiran'] ?? false);

            if ($dipilih) {
                $lampiranTerpilih[] = $i;
            }
        }

        return view('admin.tinjau-pengajuan', [
            'id' => (string) ($p['id_kegiatan'] ?? $id),
            'judul' => $p['nama_kegiatan'] ?? '-',
            'status' => $status,
            'keputusanTerkunci' => $keputusanTerkunci,
            'aksiAdmin' => $aksiAdmin,
            'bisaKoreksiNomorSurat' => $statusMentah === 'direview',
            'info' => SuratPersetujuan::infoTampil($info),
            'anggota' => $anggota,
            'dokumen' => $dokumen,
            'riwayat' => $riwayat,
            'nomorSurat' => $nomorSurat,
            'catatan' => $catatan,
            'isiSurat' => $isiSurat,
            'tanggalSurat' => $tanggalSurat,
            'adaLampiran' => (bool) ($p['lampiran_peserta'] ?? false),
            'peserta' => $anggota,
            'lampiranTerpilih' => $lampiranTerpilih,
            'namaKaprodi' => $p['penandatangan']['nama'] ?? 'Belum tersedia',
            'nipKaprodi' => $p['penandatangan']['nip'] ?? '-',
        ]);
    }

    public function koreksiNomorSurat(Request $request, string $id)
    {
        $data = $request->validate(['nomor_surat' => ['required', 'string', 'max:100']], [
            'nomor_surat.required' => 'Nomor surat wajib diisi.',
            'nomor_surat.max' => 'Nomor surat maksimal 100 karakter.',
        ]);
        $detail = redirect()->route('admin.pengajuan.show', $id);

        try {
            $hasil = $this->apiPut("/admin/pengajuan/{$id}/nomor-surat", ['nomor_sk' => $data['nomor_surat']]);
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 422) {
                return $detail->withInput()->withErrors(['nomor_surat' => $e->errors['nomor_sk'] ?? $e->getMessage()]);
            }
            if ($e->getStatusCode() === 409) {
                return $detail->with('error', $e->getMessage());
            }
            if ($e->getStatusCode() >= 500) {
                return $detail->with('error', 'Koreksi nomor surat belum dapat dipastikan. Periksa nomor surat sebelum mencoba lagi.');
            }

            throw $e;
        }

        return $detail->with('success', $hasil['message'] ?? 'Nomor surat berhasil dikoreksi.');
    }

    public function keputusan(Request $request, string $id)
    {
        $data = $request->validate([
            'aksi' => ['required', 'in:setujui,revisi,tolak'],
            'catatan' => ['nullable', 'string', 'max:1000', 'required_if:aksi,revisi,tolak'],
            'nomor_surat' => ['nullable', 'string', 'max:100', 'required_if:aksi,setujui'],
            'lampiran' => ['nullable', 'array'],
            'lampiran.*' => ['integer', 'min:0'],
        ], [
            'catatan.required_if' => 'Catatan revisi wajib diisi',
            'nomor_surat.required_if' => 'Nomor surat wajib diisi saat menyetujui',
            'catatan.max' => 'Catatan maksimal 1000 karakter',
            'nomor_surat.max' => 'Nomor surat maksimal 100 karakter',
        ]);

        try {
            // Konversi indeks checkbox [0, 1, ...] dari form Blade menjadi id_dokumen asli dari API
            $lampiranIds = [];
            if ($data['aksi'] === 'setujui' && ! empty($data['lampiran'])) {
                $detail = $this->apiGet("/admin/pengajuan/{$id}")['data'] ?? [];
                $daftarDokumen = $detail['dokumen'] ?? [];

                foreach (array_unique(array_map('intval', $data['lampiran'])) as $idx) {
                    if (isset($daftarDokumen[$idx]['id_dokumen'])) {
                        $lampiranIds[] = (int) $daftarDokumen[$idx]['id_dokumen'];
                    }
                }
            }

            $payload = [
                'aksi' => $data['aksi'],
                'nomor_sk' => $data['aksi'] === 'setujui' ? trim((string) $data['nomor_surat']) : null,
                'tanggal_sk' => $data['aksi'] === 'setujui' ? now()->toDateString() : null,
                'catatan_revisi' => $data['aksi'] !== 'setujui' ? trim((string) $data['catatan']) : null,
                'lampiran' => $lampiranIds,
            ];

            $respons = $this->apiPost("/admin/pengajuan/{$id}/keputusan", $payload);
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 422 && ! $request->expectsJson()) {
                $galat = [];
                foreach ($e->errors ?: ['api' => $e->getMessage()] as $kunci => $pesan) {
                    $kolom = match (true) {
                        $kunci === 'nomor_sk', $kunci === 'nomor_surat' => 'nomor_surat',
                        $kunci === 'catatan_revisi', $kunci === 'catatan' => 'catatan',
                        $kunci === 'lampiran', str_starts_with($kunci, 'lampiran.') => 'lampiran',
                        default => 'api',
                    };
                    $galat[$kolom] = array_merge($galat[$kolom] ?? [], (array) $pesan);
                }

                return redirect()->route('admin.pengajuan.show', $id)
                    ->withInput()
                    ->withErrors($galat);
            }

            if ($e->getStatusCode() === 409) {
                return redirect()
                    ->route('admin.pengajuan.show', $id)
                    ->with('error', $e->getMessage());
            }

            if ($e->getStatusCode() >= 500) {
                return redirect()->route('admin.pengajuan.show', $id)
                    ->with('error', 'Keputusan belum dapat dipastikan. Periksa status pengajuan sebelum mencoba lagi.');
            }

            throw $e;
        }

        return redirect()
            ->route('admin.pengajuan.show', $id)
            ->with('success', $respons['message'] ?? 'Keputusan pengajuan berhasil disimpan.');
    }

    public function selesaikan(string $id)
    {
        try {
            $respons = $this->apiPost("/admin/pengajuan/{$id}/selesaikan", []);
        } catch (ApiException $e) {
            report($e);

            return redirect()->route('admin.pengajuan.show', $id)
                ->with('error', $e->getMessage() ?: 'Pengajuan gagal diselesaikan.');
        } catch (\Throwable $e) {
            report($e);

            return redirect()->route('admin.pengajuan.show', $id)
                ->with('error', 'Terjadi kesalahan saat menyelesaikan pengajuan. Silakan coba lagi.');
        }

        return redirect()->route('admin.pengajuan.show', $id)
            ->with('success', $respons['message'] ?? 'Pengajuan berhasil diselesaikan.');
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

        // Tambahkan isian dinamis lainnya, memakai label asli (bukan versi huruf kecil)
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
                'direvisi' => "Direvisi oleh Admin, {$tgl}{$catatan}",
                'ditolak' => "Ditolak oleh Admin, {$tgl}{$catatan}",
                'direview' => "Disetujui admin dan dikirim ke Kaprodi, {$tgl}",
                'diterima' => "Disetujui Kaprodi, {$tgl}",
                'selesai' => "Selesai, {$tgl}",
                default => ucfirst((string) ($t['status'] ?? ''))." ({$tgl}){$catatan}",
            };
        }, $p['riwayat'] ?? []);
    }

    private function labelStatus(string $status): string
    {
        return match ($status) {
            'diajukan' => 'Diajukan',
            'direvisi' => 'Direvisi',
            'ditolak' => 'Ditolak',
            'direview' => 'Menunggu Tanda Tangan',
            'diterima' => 'Menunggu Diselesaikan',
            'selesai' => 'Selesai',
            default => ucfirst($status),
        };
    }

    private function buatIsiSurat(?string $template, array $k, ?string $nomorSurat, ?string $tanggalSurat = null): string
    {
        if (! $template) {
            return e('Kategori ini tidak memiliki template surat balasan.');
        }

        $isi = nl2br(e(SuratPersetujuan::isiTeks($template, $k['info'], $k['judul'], self::TOKEN_NOMOR, $tanggalSurat)));
        $nomor = trim((string) $nomorSurat);
        $tampil = $nomor !== '' ? e($nomor) : '[nomor surat belum diisi]';

        return str_replace(
            self::TOKEN_NOMOR,
            '<span class="js-nomor-surat">'.$tampil.'</span>',
            $isi
        );
    }
}
