<?php

namespace Tests\Feature;

use App\Support\ProfilProdiLanding;
use Database\Seeders\ProfilTrkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ProfilProdiBerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_data_awal_hanya_mengisi_kolom_kosong_trk(): void
    {
        DB::table('prodi')->insert([
            'kode_prodi' => 'TRK', 'nama_prodi' => 'Teknologi Rekayasa Komputer',
            'jenjang' => 'D4', 'visi' => 'Visi Admin', 'misi' => '[]',
        ]);
        Cache::put(ProfilProdiLanding::CACHE_KEY, ['lama' => true], 300);
        $this->seed(ProfilTrkSeeder::class);
        $this->assertFalse(Cache::has(ProfilProdiLanding::CACHE_KEY));
        $this->getJson('/api/v1/prodi/profil')->assertOk()
            ->assertJsonPath('data.visi', 'Visi Admin')->assertJsonCount(5, 'data.misi')
            ->assertJsonPath('data.deskripsi', fn ($isi) => str_contains($isi, 'Indonesia Emas 2045'));

        DB::table('prodi')->where('kode_prodi', 'TRK')->update([
            'misi' => json_encode(['Misi Admin']), 'deskripsi' => 'Profil Admin', 'visi' => null,
        ]);
        $this->seed(ProfilTrkSeeder::class);
        $this->getJson('/api/v1/prodi/profil')->assertOk()
            ->assertJsonPath('data.visi', fn ($isi) => str_contains($isi, 'unggul, inovatif'))
            ->assertJsonPath('data.deskripsi', 'Profil Admin')->assertJsonPath('data.misi', ['Misi Admin']);
    }

    public function test_beranda_mengikuti_isi_dan_jumlah_misi_api(): void
    {
        Http::fake([
            '*/prodi/profil' => Http::response(['data' => [
                'kode_prodi' => 'TRK', 'deskripsi' => 'Profil & riset', 'visi' => 'Visi terbaru',
                'misi' => ['Misi pertama', 'Misi kedua'],
            ]]),
            '*' => Http::response(['data' => []]),
        ]);
        $this->get('/')->assertOk()->assertSeeInOrder(['Profil & riset', 'Visi terbaru', 'Misi program studi',
            '2', 'poin misi', 'Misi pertama', 'Misi kedua'])->assertDontSee('Indonesia Emas 2045');
    }

    public function test_isian_yang_dikosongkan_tidak_kembali_ke_teks_lama(): void
    {
        Http::fake([
            '*/prodi/profil' => Http::response(['data' => ['kode_prodi' => 'TRK', 'deskripsi' => null, 'visi' => null, 'misi' => []]]),
            '*' => Http::response(['data' => []]),
        ]);
        $this->get('/')->assertOk()->assertSee('Deskripsi program studi belum tersedia.')
            ->assertSee('Visi program studi belum tersedia.')->assertSee('Misi program studi belum tersedia.')
            ->assertDontSee('Menerapkan budaya akademik yang berkarakter.');
    }
}
