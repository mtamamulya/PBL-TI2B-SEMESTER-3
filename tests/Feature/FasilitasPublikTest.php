<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class FasilitasPublikTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Http::fake([
            '*/prodi/profil' => Http::response(['success' => true, 'data' => []]),
            '*/akreditasi/aktif' => Http::response(['data' => []]),
        ]);
    }

    private function daftarkanRouteApiFasilitas(): void
    {
        if (! Route::has('api.prodi.fasilitas')) {
            Route::get('/api/v1/prodi/fasilitas', fn () => response()->json(['data' => []]))
                ->name('api.prodi.fasilitas');
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function contohEnamFasilitas(): array
    {
        return [
            [
                'id' => 12,
                'nama' => 'Lab Komputer',
                'deskripsi' => 'Laboratorium praktikum pemrograman.',
                'urutan' => 1,
                'foto_utama_id' => 32,
                'foto' => [
                    ['id' => 31, 'url' => 'https://contoh.invalid/fasilitas/lab-samping.jpg'],
                    ['id' => 32, 'url' => 'https://contoh.invalid/fasilitas/lab-utama.jpg'],
                ],
            ],
            [
                'id' => 15,
                'nama' => 'Co-working Space',
                'deskripsi' => 'Ruang kolaborasi mahasiswa.',
                'urutan' => 2,
                'foto_utama_id' => 41,
                'foto' => [
                    ['id' => 41, 'url' => 'https://contoh.invalid/fasilitas/coworking.jpg'],
                ],
            ],
            ['id' => 18, 'nama' => 'Discuss Room', 'deskripsi' => 'Ruang diskusi.', 'urutan' => 3, 'foto_utama_id' => null, 'foto' => []],
            ['id' => 21, 'nama' => 'Private Room', 'deskripsi' => 'Ruang fokus.', 'urutan' => 4, 'foto_utama_id' => null, 'foto' => []],
            ['id' => 24, 'nama' => 'Ruang Kelas GKT', 'deskripsi' => 'Ruang kuliah.', 'urutan' => 5, 'foto_utama_id' => null, 'foto' => []],
            ['id' => 29, 'nama' => 'Lab IoT Keenam', 'deskripsi' => null, 'urutan' => 6, 'foto_utama_id' => null, 'foto' => []],
        ];
    }

    public function test_beranda_menampilkan_maksimal_lima_fasilitas_dan_tautan_berbasis_id(): void
    {
        $this->daftarkanRouteApiFasilitas();
        Http::fake([
            '*/api/v1/prodi/fasilitas*' => Http::response(['data' => $this->contohEnamFasilitas()], 200),
            '*/api/v1/berita*' => Http::response(['data' => []], 200),
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Lab Komputer')
            ->assertSee('https://contoh.invalid/fasilitas/lab-utama.jpg')
            ->assertSee(route('fasilitas', ['fasilitas' => 12]), false)
            ->assertDontSee('Lab IoT Keenam')
            ->assertSee('Lihat Semua');
    }

    public function test_halaman_fasilitas_memuat_semua_fasilitas_dan_memilih_berdasarkan_id(): void
    {
        $this->daftarkanRouteApiFasilitas();
        Http::fake([
            '*/api/v1/prodi/fasilitas*' => Http::response(['data' => $this->contohEnamFasilitas()], 200),
        ]);

        // Memilih fasilitas ke-6 berdasarkan ID dan deskripsi kosong tidak menampilkan paragraf deskripsi
        $this->get(route('fasilitas', ['fasilitas' => 29]))
            ->assertOk()
            ->assertSee('Lab IoT Keenam')
            ->assertSee('Pilih fasilitas: Lab Komputer')
            ->assertSee('Pilih fasilitas: Lab IoT Keenam');

        // ID tidak dikenal jatuh ke fasilitas aktif pertama
        $this->get(route('fasilitas', ['fasilitas' => 9999]))
            ->assertOk()
            ->assertSee('Laboratorium praktikum pemrograman.');
    }

    public function test_halaman_fasilitas_menangani_daftar_kosong_dan_api_gagal(): void
    {
        $this->daftarkanRouteApiFasilitas();
        Http::fake([
            '*/api/v1/prodi/fasilitas*' => Http::sequence()
                ->push(['data' => []], 200)
                ->push(['message' => 'Server error'], 500),
        ]);

        $this->get(route('fasilitas'))
            ->assertOk()
            ->assertSee('Fasilitas belum tersedia')
            ->assertSee(route('home').'#fasilitas', false);

        $this->get(route('fasilitas'))
            ->assertOk()
            ->assertSee('Gagal memuat data fasilitas')
            ->assertSee(route('home').'#fasilitas', false);
    }
}
