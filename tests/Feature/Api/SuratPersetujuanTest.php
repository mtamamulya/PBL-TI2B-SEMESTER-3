<?php

namespace Tests\Unit;

use App\Support\SuratPersetujuan;
use PHPUnit\Framework\TestCase;

class SuratPersetujuanTest extends TestCase
{
    private function data(): array
    {
        return [
            'nama_kegiatan' => 'Lomba Cerdas Cermat',
            'kategori' => 'Lomba',
            'jenis' => 'Kegiatan Mahasiswa',
            'tanggal_mulai' => '2026-03-10',
            'tanggal_selesai' => '2026-03-12',
            'pengaju' => ['nama' => 'Budi', 'identitas' => '3.34.2301'],
            'isian' => [
                ['input' => 'penyelenggara', 'isian' => 'Himpunan'],
                ['input' => 'Tingkat Lomba', 'isian' => 'Nasional'],
            ],
        ];
    }

    public function test_isi_teks_mengganti_variabel_bawaan_dan_isian_dinamis(): void
    {
        $info = SuratPersetujuan::info($this->data());
        $teks = SuratPersetujuan::isiTeks(
            'Kepada [NAMA_PENGAJU] ([IDENTITAS]) untuk [NAMA_KEGIATAN] di [LOKASI] pada [TANGGAL], nomor [NOMOR_SURAT], tingkat [TINGKAT_LOMBA], surat [TANGGAL_SURAT].',
            $info,
            'Lomba Cerdas Cermat',
            '12/TRK/2026',
            '1 Maret 2026'
        );

        $this->assertSame(
            'Kepada Budi (3.34.2301) untuk Lomba Cerdas Cermat di Himpunan pada 10 Maret 2026 s.d. 12 Maret 2026, nomor 12/TRK/2026, tingkat Nasional, surat 1 Maret 2026.',
            $teks
        );
    }

    public function test_variabel_yang_diketik_pengaju_tidak_diganti_dua_kali(): void
    {
        $d = $this->data();
        $d['isian'][0]['isian'] = '[NOMOR_SURAT]';
        $teks = SuratPersetujuan::isiTeks('Lokasi: [LOKASI]', SuratPersetujuan::info($d), 'X', '99', '1 Maret 2026');

        $this->assertSame('Lokasi: [NOMOR_SURAT]', $teks);
    }

    public function test_tanggal_satu_hari_tidak_memakai_sampai_dengan(): void
    {
        $d = $this->data();
        $d['tanggal_selesai'] = '2026-03-10';
        $d['isian'][] = ['input' => 'Tanggal', 'isian' => '2026-03-10'];
        $info = array_column(SuratPersetujuan::info($d), 1, 0);

        $this->assertSame('10 Maret 2026', $info['Tanggal']);
    }
}
