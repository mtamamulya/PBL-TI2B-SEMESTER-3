<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FasilitasProdiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/prodi/fasilitas';

    private function staf(int $id): User
    {
        DB::table('roles')->insertOrIgnore(['id_role' => $id, 'nama_role' => $id === 1 ? 'admin' : 'kaprodi']);

        return User::factory()->create(['id_role' => $id, 'status' => true]);
    }

    public function test_api_publik_memuat_data_awal_sesuai_kontrak(): void
    {
        $this->getJson(self::API)->assertOk()->assertJsonCount(5, 'data')
            ->assertJsonPath('data.0.nama', 'Lab Komputer')
            ->assertJsonPath('data.0.urutan', 1)
            ->assertJsonStructure(['data' => [['id', 'nama', 'deskripsi', 'urutan', 'foto_utama_id', 'foto' => [['id', 'url']]]]]);
    }

    public function test_admin_mengelola_foto_dan_visibilitas(): void
    {
        Storage::fake('local');
        Sanctum::actingAs($this->staf(1));
        $payload = ['nama' => 'Lab Pengujian', 'deskripsi' => 'Ruang uji', 'urutan' => 0, 'tampil' => true];
        $res = $this->postJson(self::API, $payload + [
            'foto' => [UploadedFile::fake()->image('utama.jpg'), UploadedFile::fake()->image('tambahan.png')],
        ])->assertCreated();
        $id = $res->json('data.id');
        $utama = $res->json('data.foto.0.id');
        $kedua = $res->json('data.foto.1.id');
        $this->getJson(self::API)->assertJsonPath('data.0.id', $id)->assertJsonPath('data.0.foto_utama_id', $utama);
        $this->get($res->json('data.foto.0.url'))->assertOk();
        $this->deleteJson(self::API."/$id/foto/$utama")->assertUnprocessable();
        $this->patchJson(self::API."/$id/foto/1/utama")->assertNotFound();
        $this->patchJson(self::API."/$id/foto/$kedua/utama")->assertOk()->assertJsonPath('data.foto_utama_id', $kedua);
        $this->deleteJson(self::API."/$id/foto/$utama")->assertOk()->assertJsonCount(1, 'data.foto');
        $this->get($res->json('data.foto.0.url'))->assertNotFound();
        $this->putJson(self::API."/$id", array_replace($payload, ['tampil' => false]))->assertOk();
        $this->getJson(self::API)->assertJsonMissing(['id' => $id, 'nama' => $payload['nama']]);

        Sanctum::actingAs($this->staf(2));
        $this->postJson(self::API, $payload)->assertForbidden();
        $this->putJson(self::API."/$id", $payload)->assertForbidden();
        $this->postJson(self::API."/$id/foto")->assertForbidden();
        $this->patchJson(self::API."/$id/foto/$kedua/utama")->assertForbidden();
        $this->deleteJson(self::API."/$id/foto/$kedua")->assertForbidden();
    }

    public function test_pengelolaan_web_hanya_muncul_untuk_admin(): void
    {
        Http::fake([
            '*/prodi/profil' => Http::response(['success' => true, 'data' => ['nama_prodi' => 'TRK']]),
            '*/prodi/profil/ketua' => Http::response(['success' => true, 'data' => []]),
        ]);
        $this->withSession(['api_token' => 'token-uji']);
        $this->actingAs($this->staf(1))->get(route('admin.prodi.profil'))
            ->assertOk()->assertSee('Tambah fasilitas')->assertSee('Lab Komputer')->assertSee('Hapus fasilitas');
        Storage::fake('local');
        $this->post(route('admin.prodi.fasilitas.store'), [
            'nama' => 'Ruang baru', 'urutan' => 6, 'tampil' => '0',
            'foto' => [UploadedFile::fake()->image('ruang.jpg')],
        ])->assertRedirect(route('admin.prodi.profil').'#fasilitas-prodi');
        $this->actingAs($this->staf(2))->get(route('kaprodi.prodi.profil'))
            ->assertOk()->assertSee('Lab Komputer')->assertSee('Ruang baru')->assertDontSee('Tambah fasilitas')
            ->assertDontSee('Unggah foto')->assertDontSee('Hapus fasilitas');
        $this->postJson(route('admin.prodi.fasilitas.store'))->assertForbidden();
        $id = DB::table('fasilitas_prodi')->where('nama', 'Ruang baru')->value('id');
        $this->deleteJson(route('admin.prodi.fasilitas.destroy', $id))->assertForbidden();
        $this->actingAs($this->staf(1))->delete(route('admin.prodi.fasilitas.destroy', $id))
            ->assertRedirect(route('admin.prodi.profil').'#fasilitas-prodi')
            ->assertSessionHas('status-fasilitas', 'Fasilitas dan fotonya telah dihapus.');
        $this->assertDatabaseMissing('fasilitas_prodi', ['id' => $id]);
    }

    public function test_hapus_fasilitas_dari_api_membersihkan_galeri_dan_berkas_unggahan(): void
    {
        Storage::fake('local');
        $admin = $this->staf(1);
        Sanctum::actingAs($admin);
        $res = $this->postJson(self::API, [
            'nama' => 'Lab yang akan dihapus', 'urutan' => 0, 'tampil' => true,
            'foto' => [UploadedFile::fake()->image('utama.jpg'), UploadedFile::fake()->image('lain.png')],
        ])->assertCreated();
        $id = $res->json('data.id');
        $berkas = Storage::disk('local')->allFiles('fasilitas-prodi');
        $this->assertCount(2, $berkas);

        Sanctum::actingAs($this->staf(2));
        $this->deleteJson(self::API."/$id")->assertForbidden();
        Storage::disk('local')->assertExists($berkas);

        Sanctum::actingAs($admin);
        $this->deleteJson(self::API."/$id")->assertOk();
        $this->assertDatabaseMissing('fasilitas_prodi', ['id' => $id]);
        $this->assertDatabaseMissing('foto_fasilitas_prodi', ['fasilitas_id' => $id]);
        Storage::disk('local')->assertMissing($berkas);
        $this->get($res->json('data.foto.0.url'))->assertNotFound();
        $this->getJson(self::API)->assertOk()->assertJsonCount(5, 'data');
        $this->deleteJson(self::API."/$id")->assertNotFound();
    }
}
