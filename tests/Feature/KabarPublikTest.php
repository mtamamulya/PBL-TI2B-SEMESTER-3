<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Support\BeritaPublik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KabarPublikTest extends TestCase
{
    use RefreshDatabase;

    public function test_kabar_lokal_tanpa_http_dan_draf_tidak_terlihat(): void
    {
        config(['api_client.base_url' => null]);
        Http::preventStrayRequests();
        DB::table('roles')->updateOrInsert(['id_role' => 4], ['nama_role' => 'mahasiswa']);
        $user = DB::table('users')->insertGetId(['id_role' => 4, 'email' => 'kabar@example.test', 'password' => 'test', 'status' => true]);
        $data = ['id_user' => $user, 'isi_berita' => 'Isi uji'];
        $id = Berita::create($data + ['judul_berita' => 'Terbit', 'status' => 'publish'])->getKey();
        $draft = Berita::create($data + ['judul_berita' => 'Draf', 'status' => 'draft'])->getKey();
        $this->assertSame([$id], array_column(BeritaPublik::daftar(6)['data'], 'id_berita'));
        $this->assertNull(BeritaPublik::detail($draft)['data']);
        $this->assertSame([], BeritaPublik::detail($id)['data']['terkait']);
        $this->assertSame('Terbit', BeritaPublik::detail($id)['data']['judul_berita']);
        Http::assertNothingSent();

        DB::statement('ALTER TABLE berita ADD COLUMN sampul_data BLOB');
        DB::statement('ALTER TABLE berita ADD COLUMN sampul_mime VARCHAR(64)');
        DB::table('berita')->update(['sampul_data' => 'test-image', 'sampul_mime' => 'image/png']);
        Http::fake(['*' => Http::response(['success' => true, 'data' => []])]);
        $this->get('/')->assertOk()->assertSee('Terbit')->assertSee("/kabar/$id/sampul")->assertDontSee('Draf');
        $this->get('/kabar')->assertOk()->assertSee('Terbit');
        $this->get("/kabar/$id")->assertOk()->assertSee('Isi uji');
        $this->get("/kabar/$id/sampul")->assertOk()->assertContent('test-image');
        $this->get("/kabar/$draft/sampul")->assertNotFound();
    }

    public function test_server_terpisah_menggunakan_api_dan_url_sampul(): void
    {
        config(['api_client.base_url' => 'https://api.example.test/api/v1']);
        Http::fake(['https://api.example.test/api/v1/berita*' => Http::response([
            'success' => true, 'data' => [['sampul_url' => '/berita/7/sampul', 'sampul' => 'lama.jpg']],
        ])]);
        $this->assertSame('/berita/7/sampul', BeritaPublik::sampul(BeritaPublik::daftar(6)['data'][0]));
        $this->assertSame(asset('storage/lama.jpg'), BeritaPublik::sampul(['sampul' => 'storage/lama.jpg']));
    }
}
