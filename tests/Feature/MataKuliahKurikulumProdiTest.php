<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MataKuliahKurikulumProdiTest extends TestCase
{
    use RefreshDatabase;

    public function test_katalog_mata_kuliah_dibedakan_berdasarkan_prodi_dan_angkatan(): void
    {
        $idProdiA = DB::table('prodi')->insertGetId([
            'kode_prodi' => 'PRODI-A',
            'nama_prodi' => 'Prodi A',
            'jenjang' => 'D4',
        ]);
        $idProdiB = DB::table('prodi')->insertGetId([
            'kode_prodi' => 'PRODI-B',
            'nama_prodi' => 'Prodi B',
            'jenjang' => 'D4',
        ]);

        foreach ([
            [$idProdiA, 'Mata Kuliah Prodi A'],
            [$idProdiB, 'Mata Kuliah Prodi B'],
        ] as [$idProdi, $namaMataKuliah]) {
            $idKurikulum = DB::table('kurikulum')->insertGetId([
                'id_prodi' => $idProdi,
                'nama_kurikulum' => 'Kurikulum '.$idProdi,
                'tahun_terbit' => 2024,
                'status' => true,
            ]);
            DB::table('kurikulum_angkatan')->insert([
                'id_prodi' => $idProdi,
                'id_kurikulum' => $idKurikulum,
                'angkatan' => 2025,
            ]);
            DB::table('mata_kuliah')->insert([
                'id_kurikulum' => $idKurikulum,
                'semester' => 1,
                'kode_mk' => 'MK'.$idProdi,
                'nama_mk' => $namaMataKuliah,
                'sks_teori' => 2,
                'sks_praktik' => 1,
                'jam_teori' => 2,
                'jam_praktek' => 1,
            ]);
        }

        $this->getJson('/api/v1/mata-kuliah?angkatan=2025&kode_prodi=PRODI-A')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_mk', 'Mata Kuliah Prodi A');

        $this->getJson('/api/v1/mata-kuliah?angkatan=2025&kode_prodi=PRODI-B')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama_mk', 'Mata Kuliah Prodi B');
    }

    public function test_tiga_tab_memakai_katalog_lokal_saat_server_lokal_tidak_tersedia(): void
    {
        config(['services.kelompok1.url' => 'http://localhost:8012/api/v1']);
        Http::fake([
            'http://localhost:8012/api/v1/mata-kuliah*' => Http::sequence()
                ->push([], 503)->push([], 503)->push([], 503),
        ]);
        DB::table('tahun_akademik')->insert(['tahun_akademik' => 'Ganjil 2026/2027', 'status' => true]);
        $prodi = DB::table('prodi')->insertGetId(['kode_prodi' => 'UJI', 'nama_prodi' => 'Uji', 'jenjang' => 'D4']);
        $kurikulum = DB::table('kurikulum')->insertGetId([
            'id_prodi' => $prodi, 'nama_kurikulum' => 'Uji', 'tahun_terbit' => 2025, 'status' => true,
        ]);
        DB::table('kurikulum_angkatan')->insert(['id_prodi' => $prodi, 'id_kurikulum' => $kurikulum, 'angkatan' => 2025]);
        foreach ([1, 3, 5] as $semester) {
            DB::table('mata_kuliah')->insert([
                'id_kurikulum' => $kurikulum, 'semester' => $semester, 'kode_mk' => 'UJI'.$semester,
                'nama_mk' => 'Matkul '.$semester, 'sks_teori' => 2, 'sks_praktik' => 1, 'jam_teori' => 2, 'jam_praktek' => 1,
            ]);
        }

        $query = '?angkatan=2025&kode_prodi=UJI';
        $this->getJson('/api/v1/mahasiswa/katalog-mk'.$query)->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/v1/mahasiswa/semester-berjalan'.$query)->assertOk()
            ->assertJsonCount(1, 'data_mata_kuliah')->assertJsonPath('data_mata_kuliah.0.kode_mk', 'UJI3');
        $this->getJson('/api/v1/mahasiswa/riwayat'.$query)->assertOk()
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.kode_mk', 'UJI1');
        Http::assertSentCount(3);
    }

    public function test_koneksi_putus_tetap_bisa_membaca_katalog(): void
    {
        config(['services.kelompok1.url' => 'http://127.0.0.1:8001/api/v1']);
        Http::fake(['*' => Http::failedConnection()]);
        $this->getJson('/api/v1/mahasiswa/katalog-mk?angkatan=2025')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_penolakan_akses_tidak_dialihkan_ke_katalog_lokal(): void
    {
        config(['services.kelompok1.url' => 'http://localhost:8012/api/v1']);
        Http::fake(['*' => Http::response([], 403)]);
        $this->getJson('/api/v1/mahasiswa/katalog-mk')->assertForbidden();
    }
}
