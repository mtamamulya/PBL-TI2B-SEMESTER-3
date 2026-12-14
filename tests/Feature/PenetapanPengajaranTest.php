<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PenetapanPengajaranTest extends TestCase
{
    use DatabaseMigrations;

    private function buatPenggunaPeran(string $namaRole): User
    {
        $id = $namaRole === 'admin' ? 1 : 2;
        $role = Role::unguarded(fn () => Role::firstOrCreate(['id_role' => $id], ['nama_role' => $namaRole]));

        return User::factory()->create([
            'id_role' => $role->getKey(),
            'status' => true,
        ]);
    }

    public function test_menu_sidebar_penetapan_pengajaran_tepat_di_bawah_mata_kuliah_untuk_admin_dan_kaprodi(): void
    {
        foreach (['admin.menu', 'kaprodi.menu'] as $key) {
            $kurikulum = collect(config($key))->firstWhere('label', 'Kurikulum');
            $this->assertNotNull($kurikulum);
            $labels = array_column($kurikulum['children'], 'label');
            $idxMk = array_search('Mata Kuliah', $labels, true);
            $idxPenetapan = array_search('Penetapan Pengajaran', $labels, true);

            $this->assertNotFalse($idxMk);
            $this->assertSame($idxMk + 1, $idxPenetapan);
        }
    }

    public function test_admin_dan_kaprodi_dapat_membuka_halaman_penetapan_pengajaran(): void
    {
        $admin = $this->buatPenggunaPeran('admin');
        $kaprodi = $this->buatPenggunaPeran('kaprodi');

        $this->actingAs($admin)
            ->get(route('admin.kurikulum.penetapan-pengajaran'))
            ->assertOk()
            ->assertSee('Penetapan Pengajaran')
            ->assertSee('Paket Mata Kuliah')
            ->assertSee('Dosen Pengampu');

        $this->actingAs($kaprodi)
            ->get(route('kaprodi.kurikulum.penetapan-pengajaran'))
            ->assertOk()
            ->assertSee('Penetapan Pengajaran')
            ->assertSee('Paket Mata Kuliah')
            ->assertSee('Dosen Pengampu');
    }

    public function test_kedua_peran_dapat_menyimpan_dan_memeriksa_ulang_pengampu(): void
    {
        $item = [
            'id' => 32, 'id_paket' => 21, 'id_enrollment_tingkat_kelas' => 9,
            'nama_kelas' => 'B', 'id_dosen' => 7, 'nama_dosen' => 'Dosen Uji',
        ];
        Http::fake([
            '*/api/v1/penetapan-pengajaran/pengampu*' => Http::sequence()
                ->push(['success' => true, 'data' => $item], 201)
                ->push(['success' => true, 'data' => [$item]])
                ->push(['success' => true, 'data' => $item], 201)
                ->push(['success' => true, 'data' => [$item]]),
        ]);
        foreach (['admin', 'kaprodi'] as $peran) {
            $this->actingAs($this->buatPenggunaPeran($peran));
            $prefix = $peran.'.kurikulum.penetapan-pengajaran.pengampu.';
            $this->postJson(route($prefix.'store'), [
                'id_paket' => 21, 'id_enrollment_tingkat_kelas' => 9, 'id_dosen' => 7,
            ])->assertCreated()->assertJsonPath('data', $item);
            $this->getJson(route($prefix.'index', ['id_paket' => 21]))
                ->assertOk()->assertJsonPath('data.0', $item);
        }
    }

    public function test_pengampu_paket_tanpa_kelas_untuk_admin_dan_kaprodi(): void
    {
        Http::fake(['*/api/v1/penetapan-pengajaran/paket/21/pengampu' => Http::response([
            'success' => true, 'data' => ['id' => 21, 'id_dosen_utama' => 7],
        ])]);
        foreach (['admin', 'kaprodi'] as $peran) {
            $this->actingAs($this->buatPenggunaPeran($peran))
                ->patchJson(route($peran.'.kurikulum.penetapan-pengajaran.paket.pengampu', 21), ['id_dosen' => 7])
                ->assertOk()->assertJsonPath('data.id_dosen_utama', 7);
        }
    }

    public function test_api_tidak_tersedia_tidak_menghasilkan_sukses_semu(): void
    {
        Http::fake(['*' => Http::response(['message' => 'Tidak tersedia'], 503)]);
        foreach (['admin', 'kaprodi'] as $peran) {
            $this->actingAs($this->buatPenggunaPeran($peran))
                ->postJson(route($peran.'.kurikulum.penetapan-pengajaran.paket.store'), [
                    'id_tahun_akademik' => 8, 'angkatan' => 2025, 'id_mk' => 14, 'jumlah_pertemuan' => 65,
                ])->assertStatus(503)->assertJsonPath('success', false);
        }
    }

    public function test_alur_paket_pengampu_dan_pengganti_terhubung_ke_kontrak_api(): void
    {
        $admin = $this->buatPenggunaPeran('admin');

        Http::fake([
            '*/api/v1/penetapan-pengajaran/paket*' => Http::sequence()
                ->push([
                    'success' => true,
                    'message' => 'OK',
                    'data' => [[
                        'id' => 21,
                        'id_tahun_akademik' => 8,
                        'angkatan' => 2025,
                        'id_mk' => 14,
                        'kode_mk' => 'TRK210',
                        'nama_mk' => 'Pemrograman Web',
                        'jumlah_pertemuan' => 16,
                    ]],
                ], 200)
                ->push([
                    'success' => true,
                    'message' => 'Paket ditambahkan',
                    'data' => ['id' => 22, 'kode_mk' => 'TRK212', 'nama_mk' => 'Sistem Tertanam', 'jumlah_pertemuan' => 16],
                ], 201),
            '*/api/v1/penetapan-pengajaran/pengampu/32/pengganti*' => Http::sequence()
                ->push([
                    'success' => true,
                    'message' => 'Pengganti ditambahkan',
                    'data' => [
                        'id' => 45,
                        'id_penugasan' => 32,
                        'id_dosen' => 11,
                        'nama_dosen' => 'Pak B',
                        'pertemuan_mulai' => 1,
                        'pertemuan_sampai' => 16,
                    ],
                ], 201)
                ->push([
                    'success' => false,
                    'message' => 'Rentang pertemuan bentrok dengan pengganti lain.',
                ], 409),
        ]);

        $this->actingAs($admin)
            ->getJson(route('admin.kurikulum.penetapan-pengajaran.paket.index', ['id_tahun_akademik' => 8, 'angkatan' => 2025]))
            ->assertOk()
            ->assertJsonPath('data.0.kode_mk', 'TRK210');

        $this->actingAs($admin)
            ->postJson(route('admin.kurikulum.penetapan-pengajaran.paket.store'), [
                'id_tahun_akademik' => 8,
                'angkatan' => 2025,
                'id_mk' => 15,
                'jumlah_pertemuan' => 16,
            ])
            ->assertCreated()
            ->assertJsonPath('data.id', 22);

        $this->actingAs($admin)
            ->postJson(route('admin.kurikulum.penetapan-pengajaran.pengganti.store', ['idPenugasan' => 32]), [
                'id_dosen' => 11,
                'pertemuan_mulai' => 1,
                'pertemuan_sampai' => 16,
            ])
            ->assertCreated()
            ->assertJsonPath('data.pertemuan_sampai', 16);

        $this->actingAs($admin)
            ->postJson(route('admin.kurikulum.penetapan-pengajaran.pengganti.store', ['idPenugasan' => 32]), [
                'id_dosen' => 12,
                'pertemuan_mulai' => 5,
                'pertemuan_sampai' => 6,
            ])
            ->assertStatus(409)
            ->assertJsonPath('message', 'Rentang pertemuan bentrok dengan pengganti lain.');
    }

    public function test_tab_detail_dan_pulihkan_arsip_kedua_peran(): void
    {
        Http::fake(['*/penetapan-pengajaran/arsip*' => Http::response(['success' => true, 'data' => []])]);
        foreach (['admin', 'kaprodi'] as $role) {
            $this->actingAs($this->buatPenggunaPeran($role));
            $nama = $role.'.kurikulum.penetapan-pengajaran';
            $this->get(route($nama, ['tab' => 'arsip']))->assertOk()->assertSeeText('Arsip')
                ->assertDontSeeText('1. Paket Mata Kuliah')
                ->assertDontSeeText('2. Dosen Pengampu')
                ->assertDontSeeText('3. Arsip')
                ->assertViewHas('initialQuery', fn ($q) => $q['tab'] === 'arsip');
            $this->getJson(route($nama.'.arsip.index', ['id_tahun_akademik' => 8, 'angkatan' => 2026]))->assertOk();
            $this->getJson(route($nama.'.arsip.detail', 8))->assertOk();
            $this->patchJson(route($nama.'.arsip.pulihkan', 8))->assertOk();
            $this->deleteJson(route($nama.'.arsip.hapus', 8))->assertOk();
        }
    }
}
