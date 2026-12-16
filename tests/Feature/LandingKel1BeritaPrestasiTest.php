<?php

namespace Tests\Feature;

use App\Models\Prestasi;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LandingKel1BeritaPrestasiTest extends TestCase
{
    use RefreshDatabase;

    public function test_berita_sidebar_shows_records_from_the_prestasi_table(): void
    {
        $this->seed(DatabaseSeeder::class);
        Http::fake(['*' => Http::response(['data' => []])]);
        Cache::store('file')->forget('publik_berita_daftar_v1');

        $user = User::firstOrCreate(
            ['email' => 'landing.prestasi@trk.ac.id'],
            ['id_role' => 4, 'password' => 'password', 'status' => true]
        );

        $prestasi = Prestasi::create([
            'id_user' => $user->id_user,
            'created_by' => $user->id_user,
            'id_kegiatan' => null,
            'jenis_prestasi' => 'akademik',
            'bidang_lomba' => 'Teknologi',
            'nama_lomba' => 'Capaian Prestasi Uji',
            'penyelenggara' => 'Polines',
            'lokasi' => 'Semarang',
            'capaian' => 'Juara 1',
            'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-09-10',
            'tanggal_selesai' => '2026-09-12',
            'bentuk_partisipasi' => 'individu',
        ]);

        $this->get(route('publik.berita.index'))
            ->assertOk()
            ->assertSeeText('Capaian Prestasi Uji')
            ->assertSeeText('Juara 1')
            ->assertSee(route('publik.prestasi.show', $prestasi->getKey()), false);
    }
}
