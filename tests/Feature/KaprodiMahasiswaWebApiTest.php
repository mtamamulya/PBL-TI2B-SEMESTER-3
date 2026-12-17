<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KaprodiMahasiswaWebApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_kaprodi_hanya_membaca_daftar_dan_detail_dari_api_mahasiswa(): void
    {
        $this->seed(DatabaseSeeder::class);
        $base = 'https://api.example.test/api/v1';
        config(['api_client.internal' => false, 'api_client.base_url' => $base]);
        $data = ['id' => 71, 'nim' => 'UJI71', 'status' => 'Aktif', 'level' => 'Tingkat 2'];
        $daftar = [$data + ['name' => 'Mahasiswa API', 'className' => 'TI-2B']];
        Http::preventStrayRequests();
        Http::fake([
            "$base/kaprodi/notifikasi/jumlah" => Http::response(['success' => true, 'data' => ['jumlah' => 0]]),
            "$base/mahasiswa" => Http::response(['success' => true, 'data' => $daftar]),
            "$base/mahasiswa/71" => Http::response([
                'success' => true,
                'data' => $data + ['nama' => 'Mahasiswa API', 'kelas' => 'TI-2B', 'angkatan' => 2025],
                'fotoUrl' => '/foto/uji71.jpg',
                'history' => [],
                'kegiatan' => [['title' => 'Seminar API', 'year' => '2026', 'type' => 'Seminar', 'role' => 'Peserta']],
            ]),
        ]);

        $this->actingAs(User::where('id_role', 2)->firstOrFail())->withSession(['api_token' => 'uji']);
        $this->get(route('kaprodi.mahasiswa'))->assertOk()
            ->assertViewHas('students', $daftar)
            ->assertDontSeeText('Tambah Mahasiswa')->assertDontSeeText('Sinkronisasi Kelas');
        $this->get(route('kaprodi.mahasiswa.show', 71))->assertOk()
            ->assertViewHas('academic', fn ($items) => in_array(['Email akun', '-'], $items, true))
            ->assertSeeText('Mahasiswa API')->assertSee('/foto/uji71.jpg')
            ->assertSeeText('Seminar API')->assertDontSeeText('Edit Mahasiswa');

        foreach (['/mahasiswa', '/mahasiswa/71'] as $path) {
            Http::assertSent(fn (Request $request) => $request->method() === 'GET'
                && $request->url() === $base.$path && $request->hasHeader('Authorization', 'Bearer uji'));
        }
        Http::assertNotSent(fn (Request $request) => $request->method() !== 'GET');
        $this->post('/kaprodi/mahasiswa')->assertStatus(405);
        $this->put('/kaprodi/mahasiswa/71')->assertStatus(405);
        $this->delete('/kaprodi/mahasiswa/71')->assertStatus(405);
    }
}
