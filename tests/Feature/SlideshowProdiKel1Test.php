<?php

namespace Tests\Feature;

use App\BackendKel1\ProfilProdi\SlideshowProdi;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SlideshowProdiKel1Test extends TestCase
{
    use DatabaseMigrations;

    private const API = '/api/v1/prodi/slideshow';

    private function staf(int $role = 1): User
    {
        $nama = $role === 1 ? 'admin' : 'kaprodi';
        DB::table('roles')->insertOrIgnore(['id_role' => $role, 'nama_role' => $nama]);

        return User::firstOrCreate(['email' => "slide-$nama@example.org"], ['id_role' => $role, 'password' => 'sandi', 'status' => true]);
    }

    private function prodi(): object
    {
        $id = DB::table('prodi')->insertGetId(['kode_prodi' => 'UJI', 'nama_prodi' => 'Teknik Uji', 'jenjang' => 'D4'], 'id_prodi');

        return DB::table('prodi')->where('id_prodi', $id)->first();
    }

    private function input(string $judul, int $aktif = 1): array
    {
        return ['judul' => $judul, 'keterangan' => 'Keterangan slide', 'aktif' => $aktif,
            'foto' => new UploadedFile(public_path('images/slides/PBL.jpeg'), 'foto.jpg', 'image/jpeg', null, true)];
    }

    public function test_migrasi_mengisi_empat_slide_dan_bisa_dibatalkan(): void
    {
        $this->prodi();
        $migration = require database_path('migrations/2026_12_16_000004_create_slideshow_prodi_kel1.php');
        $migration->down();
        $this->assertFalse(Schema::hasTable('slideshow_prodi_foto'));
        $this->assertFalse(Schema::hasTable('slideshow_prodi'));
        $migration->up();
        $res = $this->getJson(self::API)->assertOk()->assertJsonCount(4, 'data');
        $this->get($res->json('data.0.foto_url'))->assertOk()->assertHeader('Content-Type', 'image/jpeg')
            ->assertContent(file_get_contents(public_path('images/slides/PBL.jpeg')));
    }

    public function test_batas_aktif_urutan_dan_hak_akses(): void
    {
        SlideshowProdi::isiAwal($this->prodi());
        $this->getJson(self::API.'/staf')->assertUnauthorized();
        Sanctum::actingAs($this->staf());
        $id = $this->postJson(self::API, $this->input('Kelima'))->assertCreated()->json('data.id');
        $this->postJson(self::API, $this->input('Keenam'))->assertUnprocessable()->assertJsonValidationErrors('aktif');
        $off = $this->postJson(self::API, $this->input('Arsip', 0))->assertCreated()->json('data.id');
        $this->getJson(self::API)->assertJsonCount(5, 'data')->assertJsonMissing(['judul' => 'Arsip']);
        $this->get(self::API."/$off/foto")->assertNotFound();
        $this->putJson(self::API."/$off", ['judul' => 'Aktifkan', 'keterangan' => 'Uji', 'aktif' => 1])->assertUnprocessable();
        $this->patchJson(self::API."/$id/urutan", ['arah' => 'naik'])->assertOk();
        $this->getJson(self::API)->assertJsonPath('data.3.judul', 'Kelima');
        $this->deleteJson(self::API."/$id")->assertOk();
        $this->assertDatabaseMissing('slideshow_prodi_foto', ['id_slideshow' => $id]);
        Sanctum::actingAs($this->staf(2));
        $this->getJson(self::API.'/staf')->assertJsonPath('data.4.urutan', 5);
        $this->get(self::API."/staf/$off/foto")->assertOk();
        $this->postJson(self::API, [])->assertForbidden();
        $this->putJson(self::API."/$off", [])->assertForbidden();
        $this->patchJson(self::API."/$off/urutan", ['arah' => 'naik'])->assertForbidden();
        $this->deleteJson(self::API."/$off")->assertForbidden();
    }

    public function test_validasi_dan_foto_terakhir(): void
    {
        $this->prodi();
        Sanctum::actingAs($this->staf());
        $this->postJson(self::API, ['judul' => str_repeat('x', 101), 'keterangan' => str_repeat('x', 301), 'aktif' => 1,
            'foto' => UploadedFile::fake()->create('besar.jpg', 10241, 'image/jpeg')])
            ->assertUnprocessable()->assertJsonValidationErrors(['judul', 'keterangan', 'foto']);
        $this->postJson(self::API, [])->assertJsonValidationErrors(['judul', 'keterangan', 'foto', 'aktif']);
        $this->postJson(self::API, $this->input('Kosong', 0))->assertUnprocessable();
        $id = $this->postJson(self::API, $this->input('Satu'))->assertCreated()->json('data.id');
        $url = self::API."/$id";
        $this->deleteJson($url)->assertUnprocessable();
        $this->putJson($url, ['judul' => 'Ubah', 'keterangan' => 'Isi', 'aktif' => 0])->assertUnprocessable();
        $this->putJson($url, ['judul' => 'Ubah', 'keterangan' => 'Isi', 'aktif' => 1])->assertOk();
        $this->get("$url/foto")->assertContent(file_get_contents(public_path('images/slides/PBL.jpeg')));
        $this->patchJson("$url/urutan", ['arah' => 'turun'])->assertUnprocessable();
    }

    public function test_foto_sepuluh_mb_dan_penggantian(): void
    {
        $this->prodi();
        Sanctum::actingAs($this->staf());
        $bytes = str_pad(file_get_contents(public_path('images/slides/PBL.jpeg')), 10 * 1024 * 1024, chr(0));
        $data = $this->input('Besar');
        $data['foto'] = UploadedFile::fake()->createWithContent('besar.jpg', $bytes);
        $id = $this->postJson(self::API, $data)->assertCreated()->json('data.id');
        $this->assertDatabaseCount('slideshow_prodi_foto', 10);
        $this->assertSame(hash('sha256', $bytes), hash('sha256', $this->get(self::API."/$id/foto")->assertOk()->getContent()));
        $this->postJson(self::API."/$id", $this->input('Ganti') + ['_method' => 'PUT'])->assertOk();
        $this->assertDatabaseCount('slideshow_prodi_foto', 1);
    }

    public function test_beranda_aktif_dan_cadangan(): void
    {
        config(['api_client.base_url' => 'https://uji.invalid/api/v1']);
        Http::fake(['*/prodi/slideshow' => Http::sequence()
            ->push(['data' => [['aktif' => true, 'id' => 7, 'judul' => 'Dinamis', 'keterangan' => 'Deskripsi']]])
            ->pushStatus(503)]);
        $this->assertSame('Dinamis', SlideshowProdi::beranda('Uji')[0]['title']);
        $this->assertSame(SlideshowProdi::bawaan('Uji'), SlideshowProdi::beranda('Uji'));
    }

    public function test_panel_admin_dan_kaprodi(): void
    {
        SlideshowProdi::isiAwal($this->prodi());
        Http::fake(['*' => Http::response(['success' => true, 'data' => []])]);
        $this->actingAs($this->staf())->withSession(['admin' => ['nama' => 'Admin']])
            ->get(route('admin.prodi.profil'))->assertOk()->assertSeeInOrder(['Slideshow Landing Page', 'Tambah Slide', 'Magang Industri', 'id="fasilitas-prodi"'], false);
        $this->postJson(route('admin.prodi.slideshow.store'), $this->input('Baru'))->assertCreated();
        $this->actingAs($this->staf(2))->withSession(['kaprodi' => ['nama' => 'Kaprodi']])
            ->get(route('kaprodi.prodi.profil'))->assertOk()->assertSee('Slideshow Landing Page')->assertSee('Magang Industri')->assertDontSee('Tambah Slide');
        $this->postJson(route('admin.prodi.slideshow.store'), $this->input('Terlarang'))->assertForbidden();
    }
}
