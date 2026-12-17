<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Aturan merangkai isi surat persetujuan dari template kategori + data pengajuan.
 * Dipakai bersama oleh pratinjau Admin, Kaprodi, dan pembuat PDF surat final
 * (variabel: [NAMA_PENGAJU] [IDENTITAS] [NAMA_KEGIATAN] [TANGGAL] [LOKASI] [TANGGAL_SURAT] [NOMOR_SURAT]
 * dan [NAMA_ISIAN] untuk isian dinamis kategori).
 */
final class SuratPersetujuan
{
    public static function tanggalIndo(?string $iso): ?string
    {
        if (! $iso) {
            return null;
        }

        return Carbon::parse($iso)->locale('id')->translatedFormat('j F Y');
    }

    /**
     * Baris info [label, nilai] dari data pengajuan lengkap (bentuk PengajuanAdminController::bentuk($k, true)).
     *
     * @return array<int, array{0:string,1:string}>
     */
    public static function info(array $p): array
    {
        $isianMap = [];
        $labelAsli = [];
        foreach (($p['isian'] ?? []) as $item) {
            $nama = trim((string) ($item['input'] ?? ''));
            if ($nama === '') {
                continue;
            }

            $kunci = strtolower($nama);
            $kunciTanggal = preg_replace('/[\s_-]+/', '_', $kunci);
            $bawaan = in_array($kunciTanggal, ['tanggal', 'tanggal_mulai', 'tanggal_selesai'], true);
            if ($bawaan) {
                $kunci = $kunciTanggal;
            }
            $tipe = $item['jenis_input'] ?? null;
            $tanggal = in_array($tipe, ['tanggal', 'date'], true) || ($tipe === null && $bawaan);
            $labelAsli[$kunci] ??= $nama;
            foreach ((array) ($item['nilai_tampil'] ?? $item['isian'] ?? '-') as $nilai) {
                $nilai = (string) $nilai;
                if ($tanggal && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', trim($nilai), $bagian)
                    && checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1])) {
                    $nilai = self::tanggalIndo($bagian[0]);
                }
                $isianMap[$kunci][] = $nilai;
            }
        }
        $isianMap = array_map(fn (array $v) => implode(', ', $v), $isianMap);

        // Pengajuan lama dapat menyimpan tanggal hanya pada isian kategori.
        $mulai = self::tanggalIndo($p['tanggal_mulai'] ?? null) ?? $isianMap['tanggal_mulai'] ?? $isianMap['tanggal'] ?? null;
        $selesai = self::tanggalIndo($p['tanggal_selesai'] ?? null) ?? $isianMap['tanggal_selesai'] ?? null;
        $tanggal = $mulai && $selesai && $selesai !== $mulai ? "{$mulai} s.d. {$selesai}" : ($mulai ?: $selesai ?: '-');

        $rows = [
            ['Pengaju', $p['pengaju']['nama'] ?? '-'],
            ['NIM/NIP', $p['pengaju']['identitas'] ?? '-'],
            ['Kategori', $p['kategori'] ?? '-'],
            ['Jenis', $p['jenis'] ?? '-'],
            ['Penyelenggara', $isianMap['penyelenggara'] ?? '-'],
            ['Lokasi', $isianMap['lokasi'] ?? ($isianMap['penyelenggara'] ?? '-')],
            ['Tanggal', $tanggal],
            ['Tanggal Mulai', $mulai ?: '-'],
            ['Tanggal Selesai', $selesai ?: '-'],
        ];

        $sudahAda = ['penyelenggara', 'lokasi', 'tanggal', 'tanggal_mulai', 'tanggal_selesai'];
        foreach ($isianMap as $kunci => $nilai) {
            if (! in_array($kunci, $sudahAda, true)) {
                $rows[] = [$labelAsli[$kunci], $nilai];
            }
        }

        return $rows;
    }

    /** Tanggal awal dan akhir sudah terangkum dalam baris Tanggal di panel informasi. */
    public static function infoTampil(array $info): array
    {
        return array_values(array_filter($info, fn ($row) => ! in_array($row[0], ['Tanggal Mulai', 'Tanggal Selesai'], true)));
    }

    /** Ganti semua variabel pada template menjadi teks biasa (belum di-escape). */
    public static function isiTeks(string $template, array $info, string $judul, string $nomor, ?string $tanggalSurat = null): string
    {
        $infoMap = [];
        foreach ($info as [$label, $nilai]) {
            $infoMap[$label] = $nilai;
        }

        $pemetaan = [
            '[NAMA_PENGAJU]' => $infoMap['Pengaju'] ?? '-',
            '[IDENTITAS]' => $infoMap['NIM/NIP'] ?? '-',
            '[NAMA_KEGIATAN]' => $judul,
            '[TANGGAL]' => $infoMap['Tanggal'] ?? '-',
            '[LOKASI]' => $infoMap['Lokasi'] ?? ($infoMap['Penyelenggara'] ?? '-'),
            '[TANGGAL_SURAT]' => $tanggalSurat ?? Carbon::now()->locale('id')->translatedFormat('j F Y'),
            '[NOMOR_SURAT]' => $nomor,
        ];

        foreach ($infoMap as $label => $nilai) {
            $kunci = '['.trim(strtoupper(preg_replace('/[^A-Za-z0-9]+/', '_', (string) $label)), '_').']';
            $pemetaan[$kunci] ??= $nilai;
        }

        // strtr() tidak memindai ulang hasil penggantian (isian pengaju yang berisi "[LOKASI]" tidak ikut diganti).
        return strtr($template, array_map('strval', $pemetaan));
    }
}
