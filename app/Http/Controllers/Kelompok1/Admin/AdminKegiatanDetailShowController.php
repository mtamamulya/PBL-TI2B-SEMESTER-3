<?php

namespace App\Http\Controllers\Kelompok1\Admin;

use App\Http\Controllers\Controller;
use App\Support\ApiClient;
use App\Support\ApiException;
use Carbon\Carbon;

/**
 * Detail satu kegiatan (baca saja) untuk SEMUA jenis: dosen, mahasiswa, prodi.
 * Menggantikan AdminKegiatanDosenDetailShowController dan AdminKegiatanMahasiswaDetailShowController.
 * Jenis datang dari route (->defaults('jenis', ...)), data dari API GET /admin/kegiatan/{id}.
 * Dipakai juga oleh kaprodi (KaprodiKegiatanDetailShowController) dengan mengganti $tampilan dan $awalan.
 */
class AdminKegiatanDetailShowController extends Controller
{
    private const JENIS = [
        'dosen' => ['label' => 'Kegiatan dosen', 'tab' => 'Kegiatan Dosen', 'pengaju' => 'Pengaju'],
        'mahasiswa' => ['label' => 'Kegiatan mahasiswa', 'tab' => 'Kegiatan Mahasiswa', 'pengaju' => 'Pengaju'],
        'prodi' => ['label' => 'Kegiatan prodi', 'tab' => 'Kegiatan Prodi', 'pengaju' => 'Penanggung jawab'],
    ];

    /** View detail. Kaprodi menimpa nilai ini. */
    protected string $tampilan = 'admin.kegiatan-detail';

    /** Awalan nama route ('admin' atau 'kaprodi'). Kaprodi menimpa nilai ini. */
    protected string $awalan = 'admin';

    public function show(string $id, string $jenis)
    {
        abort_unless(isset(self::JENIS[$jenis]), 404, 'Kegiatan tidak ditemukan.');

        try {
            $hasil = ApiClient::pengguna()->get('/admin/kegiatan/'.rawurlencode($id));
        } catch (ApiException $e) {
            if ($e->getStatusCode() === 404) {
                abort(404, 'Kegiatan tidak ditemukan.');
            }
            if (in_array($e->getStatusCode(), [401, 403], true)) {
                throw $e;
            }
            \Log::error('Gagal memuat detail kegiatan: '.$e->getMessage().' (Code: '.$e->getStatusCode().')');

            return redirect()->route($this->awalan.'.kegiatan.index', ['tab' => $jenis])
                ->with('error', 'Gagal mengambil data dari API: '.$e->getMessage());
        }

        $row = is_array($hasil['data'] ?? null) ? $hasil['data'] : [];

        // Jenis di URL harus sama dengan jenis kegiatannya (mencegah /dosen/{id kegiatan mahasiswa}).
        abort_if($row === [] || (isset($row['jenis']) && $row['jenis'] !== $jenis), 404, 'Kegiatan tidak ditemukan.');

        $d = $this->susunDetail($row, $jenis);

        return view($this->tampilan, compact('d'));
    }

    private function teks(array $row, string $kunci, string $default = '-'): string
    {
        $v = $row[$kunci] ?? null;

        return is_scalar($v) && trim((string) $v) !== '' ? (string) $v : $default;
    }

    /** "tanggal_mulai" -> "Tanggal mulai" */
    private function labelDari(string $input): string
    {
        return ucfirst(str_replace('_', ' ', trim($input)));
    }

    private function tanggalSk(?string $iso): string
    {
        if (! $iso) {
            return '-';
        }
        try {
            return Carbon::parse($iso)->locale('id')->translatedFormat('j F Y');
        } catch (\Throwable) {
            return $iso;
        }
    }

    private function susunDetail(array $row, string $jenis): array
    {
        $cfg = self::JENIS[$jenis];
        $pencatat = $row['dicatat_tanpa_pemilik'] ?? false;
        $pengaju = $this->teks($row, 'pengaju');
        $tanggal = $this->teks($row, 'tanggal');
        $status = $this->teks($row, 'status', 'Disetujui');

        // Isian dinamis (dari kategori): [{input, isian}] -> [label => nilai]. Nilai ganda pada input yang sama digabung.
        $isian = [];
        foreach ((array) ($row['isian'] ?? []) as $i) {
            if (! is_array($i) || ! isset($i['input'])) {
                continue;
            }
            $input = trim((string) $i['input']);
            if (strcasecmp($input, 'documents') === 0) {
                continue; // Metadata lampiran lama, bukan isian informasi kegiatan.
            }
            $label = $this->labelDari($input);
            $nilai = trim($this->teks($i, 'nilai_tampil', $this->teks($i, 'isian', '')));
            if ($nilai === '') {
                continue;
            }
            $isian[$label] = isset($isian[$label]) ? $isian[$label].', '.$nilai : $nilai;
        }

        // "penyelenggara" jadi baris tetap; sisanya informasi tambahan.
        $penyelenggara = $isian['Penyelenggara'] ?? '-';
        unset($isian['Penyelenggara']);

        // Informasi tambahan: SK + isian dinamis kategori (kunci lama "tambahan" dipertahankan untuk tes/view).
        $tambahan = [];
        if (! empty($row['nomor_sk'])) {
            $tambahan['Nomor SK'] = (string) $row['nomor_sk'];
        }
        if (! empty($row['tanggal_sk'])) {
            $tambahan['Tanggal SK'] = $this->tanggalSk((string) $row['tanggal_sk']);
        }
        $tambahan += $isian;

        $info = [
            ($pencatat ? 'Pencatat' : $cfg['pengaju']) => $pengaju,
            'Kategori' => $this->teks($row, 'kategori'),
            'Jenis' => $cfg['label'],
            'Penyelenggara' => $penyelenggara,
            'Tanggal' => $tanggal,
        ] + $tambahan;

        // Anggota: [{nama, status}]. Dokumen: [{nama, kategori, url}]. Riwayat: teks atau {status, tanggal, keterangan}.
        $anggota = [];
        foreach ((array) ($row['anggota'] ?? []) as $a) {
            if (is_array($a)) {
                $anggota[] = ['nama' => $a['nama'] ?? '-', 'status' => $a['status'] ?? $a['peran'] ?? '-'];
            }
        }

        $dokumen = [];
        foreach ((array) ($row['dokumen'] ?? []) as $x) {
            if (is_array($x)) {
                $dokumen[] = [
                    'nama' => $x['nama'] ?? $x['nama_dokumen'] ?? '-',
                    'kategori' => $x['kategori'] ?? $x['jenis_dokumen'] ?? '-',
                    'url' => $x['url'] ?? null,
                ];
            }
        }

        $riwayat = array_map(function ($r) {
            if (is_array($r)) {
                return trim(implode(' — ', array_filter([
                    $r['status'] ?? null, $r['tanggal'] ?? $r['waktu'] ?? null, $r['keterangan'] ?? $r['catatan'] ?? null,
                ])));
            }

            return (string) $r;
        }, (array) ($row['riwayat'] ?? []));

        return [
            'judul' => $this->teks($row, 'nama'),
            'status' => $status,
            'pengaju' => $pengaju,
            'kategori' => $this->teks($row, 'kategori'),
            'jenis' => $jenis,
            'penyelenggara' => $penyelenggara,
            'tanggal' => $tanggal,
            'tambahan' => $tambahan,
            'tab_label' => $cfg['tab'],
            'rute_daftar' => $this->awalan.'.kegiatan.'.$jenis,
            'info' => $info,
            'anggota' => $anggota || $pencatat ? $anggota : [['nama' => $pengaju, 'status' => $cfg['pengaju']]],
            'dokumen' => $dokumen,
            'riwayat' => $riwayat ?: ["Diajukan oleh {$pengaju}, {$tanggal}", "Status saat ini: {$status}"],
        ];
    }
}
