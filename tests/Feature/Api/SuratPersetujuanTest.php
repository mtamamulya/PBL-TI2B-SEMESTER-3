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

    public function test_tanggal_dinamis_berulang_dan_rentang_tidak_tertimpa(): void
    {
        $data = $this->data();
        $data['isian'] = [
            ['input' => 'Tanggal', 'jenis_input' => 'tanggal', 'isian' => '2026-03-10'],
            ['input' => 'Jadwal Uji', 'jenis_input' => 'tanggal', 'isian' => ['2026-03-11', '2026-03-12']],
            ['input' => 'Jadwal Uji', 'jenis_input' => 'tanggal', 'isian' => '2026-03-13'],
            ['input' => 'Kode', 'jenis_input' => 'teks', 'isian' => '2026-03-14'],
            ['input' => 'Tanggal Lama', 'jenis_input' => 'tanggal', 'isian' => '2026-02-31'],
        ];
        $info = SuratPersetujuan::info($data);
        $this->assertSame(
            '10 Maret 2026 s.d. 12 Maret 2026 | 11 Maret 2026, 12 Maret 2026, 13 Maret 2026 | 2026-03-14 | 2026-02-31',
            SuratPersetujuan::isiTeks('[TANGGAL] | [JADWAL_UJI] | [KODE] | [TANGGAL_LAMA]', $info, 'Uji', '1')
        );
    }

    public function test_tanggal_dari_isian_kategori_saat_tanggal_kegiatan_kosong(): void
    {
        $info = SuratPersetujuan::info(['isian' => [
            ['input' => 'Tanggal Mulai', 'isian' => '2026-12-25'],
            ['input' => 'tanggal_selesai', 'isian' => '2027-01-02'],
        ]]);
        $this->assertSame(
            '25 Desember 2026 s.d. 2 Januari 2027 | 25 Desember 2026 | 2 Januari 2027',
            SuratPersetujuan::isiTeks('[TANGGAL] | [TANGGAL_MULAI] | [TANGGAL_SELESAI]', $info, 'Uji', '1')
        );
    }
}
