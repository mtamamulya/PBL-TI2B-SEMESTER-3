<?php

namespace Tests\Feature\Api;

use App\Models\JenisDokumen;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JenisDokumenApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/jenis-dokumen';

    private function gunakanToken(int $peran, bool $aktif = true): void
    {
        DB::table('roles')->insertOrIgnore([
            'id_role' => $peran,
            'nama_role' => [1 => 'admin', 2 => 'kaprodi', 3 => 'dosen', 4 => 'mahasiswa'][$peran],
        ]);
        $user = User::create([
            'id_role' => $peran,
            'email' => 'uji-jenis@example.test',
            'password' => 'password',
            'status' => $aktif,
        ]);
        $this->withToken($user->createToken('uji-jenis')->plainTextToken);
    }

    public function test_daftar_dan_detail_tetap_dapat_dibaca_tanpa_token(): void
    {
        $item = JenisDokumen::create(['nama_jenis_dokumen' => 'Uji publik']);
        $this->getJson(self::API)->assertOk()->assertJsonFragment(['nama_jenis_dokumen' => 'Uji publik']);
        $this->getJson(self::API.'/'.$item->getKey())->assertOk()->assertJsonPath('data.nama_jenis_dokumen', 'Uji publik');
    }

    public function test_admin_aktif_dapat_menambah_mengubah_dan_menghapus(): void
    {
        $this->gunakanToken(1);
        $id = $this->postJson(self::API, ['nama_jenis_dokumen' => 'Uji baru'])
            ->assertOk()->json('data.id_jenis_dokumen');
        $this->putJson(self::API.'/'.$id, ['nama_jenis_dokumen' => 'Uji perubahan'])
            ->assertOk()->assertJsonPath('data.nama_jenis_dokumen', 'Uji perubahan');
        $this->deleteJson(self::API.'/'.$id)->assertOk();
        $this->assertDatabaseMissing('jenis_dokumen', ['id_jenis_dokumen' => $id]);
    }

    public static function aksesDitolak(): array
    {
        return [
            'tanpa token' => [null, true, 401],
            'kaprodi' => [2, true, 403],
            'dosen' => [3, true, 403],
            'mahasiswa' => [4, true, 403],
            'admin nonaktif' => [1, false, 403],
        ];
    }

    #[DataProvider('aksesDitolak')]
    public function test_akses_tulis_ditolak_tanpa_mengubah_data(?int $peran, bool $aktif, int $status): void
    {
        $item = JenisDokumen::create(['nama_jenis_dokumen' => 'Uji awal']);
        if ($peran !== null) {
            $this->gunakanToken($peran, $aktif);
        }
        $url = self::API.'/'.$item->getKey();
        $data = ['nama_jenis_dokumen' => 'Uji ditolak'];
        $this->postJson(self::API, $data)->assertStatus($status);
        $this->putJson($url, $data)->assertStatus($status);
        $this->deleteJson($url)->assertStatus($status);
        $this->assertDatabaseMissing('jenis_dokumen', $data);
        $this->assertDatabaseHas('jenis_dokumen', ['id_jenis_dokumen' => $item->getKey(), 'nama_jenis_dokumen' => 'Uji awal']);
    }
}
