<?php

namespace App\Support;

use Carbon\Carbon;

/**
 * Aturan merangkai isi surat persetujuan dari template kategori + data pengajuan.
 * Dipakai bersama oleh pembuat PDF surat final (sisi API). Aturannya sama dengan pratinjau di controller web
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
        $mulai = self::tanggalIndo($p['tanggal_mulai'] ?? null) ?? '-';
        $selesai = self::tanggalIndo($p['tanggal_selesai'] ?? null);
        $tanggal = ($selesai && $selesai !== $mulai) ? "{$mulai} s.d. {$selesai}" : $mulai;

        $isianMap = [];
        $labelAsli = [];
        foreach (($p['isian'] ?? []) as $item) {
            $nama = trim((string) ($item['input'] ?? ''));
            if ($nama === '') {
                continue;
            }

            $kunci = strtolower($nama);
            $nilai = $item['nilai_tampil'] ?? $item['isian'] ?? '-';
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

        $sudahAda = ['penyelenggara', 'lokasi', 'tanggal', 'tanggal_mulai', 'tanggal_selesai'];
        foreach ($isianMap as $kunci => $nilai) {
            if (! in_array($kunci, $sudahAda, true)) {
                $rows[] = [$labelAsli[$kunci], $nilai];
            }
        }

        return $rows;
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
