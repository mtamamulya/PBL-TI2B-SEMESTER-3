<?php

namespace Tests\Feature;

use App\Models\JenisKegiatan;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminKategoriKegiatanLocalApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_index_uses_the_local_api_without_an_outbound_http_request(): void
    {
        config(['api_client.base_url' => null]);
        Http::fake();

        $roleId = DB::table('roles')->insertGetId(['nama_role' => 'admin'], 'id_role');
        $admin = User::create([
            'id_role' => $roleId,
            'email' => 'kategori-admin@test.local',
            'password' => 'password',
            'status' => true,
        ]);
        $jenis = JenisKegiatan::firstOrCreate(['nama_jenis_kegiatan' => 'Kegiatan Mahasiswa']);
        $namaKategori = 'Local API category '.uniqid();
        Kategori::create([
            'id_jenis_kegiatan' => $jenis->getKey(),
            'nama_kategori' => $namaKategori,
            'kebutuhan' => 'kegiatan',
        ]);

        $this->withSession(['api_token' => 'web-test-token'])
            ->actingAs($admin, 'web')
            ->get(route('admin.kegiatan.kategori-kegiatan'))
            ->assertOk()
            ->assertViewHas('apiError', null)
            ->assertViewHas('rows', fn (array $rows) => collect($rows)->contains('name', $namaKategori))
            ->assertViewHas('jenis', fn (array $jenis) => in_array('Kegiatan Mahasiswa', $jenis, true));

        $this->get(route('admin.kegiatan.kategori-kegiatan.create'))
            ->assertOk()
            ->assertViewHas('tipeIsian', fn (array $types) => $types !== []);

        Http::assertNotSent(fn ($request) => preg_match('~/api/v1/(kategori-kegiatan|jenis-kegiatan|tipe-isian)(?:/|\\?|$)~', $request->url()) === 1);
    }
}
