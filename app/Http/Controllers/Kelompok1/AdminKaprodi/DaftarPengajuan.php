<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\Support\ApiException;
use App\Support\PanggilApiWeb;
use Carbon\Carbon;
use Illuminate\Http\Request;

trait DaftarPengajuan
{
    use PanggilApiWeb;

    private function daftarPengajuan(Request $request, string $peran): array
    {
        $sorot = filter_var($request->query('sorot'), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: null;
        $rows = [];
        $page = 1;

        // Filter dan pencarian DataTables bekerja pada seluruh daftar yang boleh dilihat peran ini.
        do {
            try {
                $hasil = $this->apiGet("/{$peran}/pengajuan", [
                    'status' => 'semua',
                    'per_page' => 100,
                    'page' => $page,
                    ...($sorot ? ['sorot' => $sorot] : []),
                ]);
            } catch (ApiException $e) {
                if (in_array($e->getStatusCode(), [401, 403], true)) {
                    throw $e;
                }

                return ['rows' => [], 'sorot' => $sorot, 'apiError' => true];
            }
            foreach ($hasil['data'] ?? [] as $item) {
                $rows[$item['id_kegiatan']] = $this->bentukBaris($item, $peran);
            }
            $page++;
        } while ($page <= (int) ($hasil['meta']['last_page'] ?? 1));

        return ['rows' => array_values($rows), 'sorot' => $sorot];
    }

    private function bentukBaris(array $r, string $peran): array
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
            'status' => $this->labelStatus($r['status'] ?? 'diajukan', $peran === 'admin'),
            'semester' => $semester,
            'jenis_pengaju' => $r['pengaju']['jenis_pengaju'] ?? 'Mahasiswa',
        ];
    }

    private function labelStatus(string $status, bool $labelBaru = false): string
    {
        return match ($status) {
            'direview' => 'Menunggu Tanda Tangan',
            'diterima' => $labelBaru ? 'Menunggu Diselesaikan' : 'Disetujui',
            'selesai' => $labelBaru ? 'Selesai' : 'Disetujui',
            'direvisi' => 'Direvisi',
            'ditolak' => 'Ditolak',
            'diajukan' => 'Diajukan',
            default => ucfirst($status),
        };
    }
}
