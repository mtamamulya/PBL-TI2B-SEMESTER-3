<?php

namespace Tests\Feature\Api;

use App\Models\Berita;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class BeritaPengelolaTest extends TestCase
{
    use RefreshDatabase;

    #[TestWith(['admin', 200])]
    #[TestWith(['kaprodi', 200])]
    #[TestWith(['dosen', 403])]
    #[TestWith(['mahasiswa', 403])]
    #[TestWith([null, 401])]
    public function test_opsi_berita_khusus_pengelola(?string $role, int $status): void
    {
        if ($role !== null) {
            $this->actingAs($this->pengguna($role), 'sanctum');
        }

        $respons = $this->getJson(route('api.berita.opsi'))->assertStatus($status);
        if ($status === 200) {
            $respons->assertJsonStructure(['data' => ['kategori', 'kegiatanList']]);
        }
    }

    #[TestWith(['terima', 'publish'])]
    #[TestWith(['revisi', 'direvisi'])]
    #[TestWith(['tolak', 'ditolak'])]
    public function test_keputusan_pertama_saja_berlaku_selama_berita_masih_diajukan(string $aksi, string $status): void
    {
        $berita = $this->berita('diajukan');
        $url = route('api.berita.tinjau', $berita);
        $this->actingAs($this->pengguna('kaprodi'), 'sanctum')
            ->patchJson($url, ['aksi' => 'terima'])->assertForbidden();
        $this->actingAs($this->pengguna('admin'), 'sanctum')
            ->patchJson($url, ['aksi' => $aksi, 'catatan_revisi' => 'Catatan pertama'])
            ->assertOk()->assertJsonPath('data.status', $status);

        $this->patchJson($url, ['aksi' => 'revisi', 'catatan_revisi' => 'Keputusan kedua'])->assertConflict();
        $berita->refresh();
        $this->assertSame($status, $berita->status);
        $this->assertSame($status === 'publish' ? null : 'Catatan pertama', $berita->catatan_revisi);
        $this->assertSame($status === 'publish', $berita->tanggal_publish !== null);
    }

    public function test_admin_kembali_ke_detail_dengan_banner_saat_berita_sudah_diproses(): void
    {
        config(['api_client.internal' => true, 'api_client.base_url' => null]);
        $berita = $this->berita('publish');
        $this->actingAs($this->pengguna('admin'));

        $this->patch(route('admin.berita.tinjau', $berita), ['aksi' => 'tolak', 'catatan_revisi' => 'Catatan uji'])
            ->assertRedirect(route('admin.berita.show', $berita));

        $this->get(route('admin.berita.show', $berita))
            ->assertOk()
            ->assertSee('Berita ini sudah diproses atau tidak lagi menunggu tinjauan.')
            ->assertDontSee('id="form-tinjau-berita"', false);
    }

    private function berita(string $status): Berita
    {
        return Berita::create([
            'id_user' => $this->pengguna('dosen')->id_user,
            'judul_berita' => 'Berita uji tinjauan',
            'isi_berita' => 'Isi berita.',
            'status' => $status,
        ]);
    }

    private function pengguna(string $role): User
    {
        $id = DB::table('roles')->where('nama_role', $role)->value('id_role')
            ?? DB::table('roles')->insertGetId(['nama_role' => $role], 'id_role');

        return User::create(['id_role' => $id, 'email' => uniqid().'@test.local', 'password' => 'password', 'status' => true]);
    }
}
