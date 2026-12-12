<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PenetapanPengajaranTest extends TestCase
{
    use DatabaseMigrations;

    private function buatPenggunaPeran(string $namaRole): User
    {
        $role = Role::query()->firstOrCreate(['nama_role' => $namaRole]);

        return User::factory()->create([
            'id_role' => $role->getKey(),
        ]);
    }

    private function daftarkanRouteApiDummy(): void
    {
        if (! Route::has('api.penetapan-pengajaran.opsi')) {
            Route::prefix('/api/v1/penetapan-pengajaran')->group(function () {
                Route::get('/opsi', fn () => response()->json(['success' => true, 'data' => []]))->name('api.penetapan-pengajaran.opsi');
                Route::get('/paket', fn () => response()->json(['success' => true, 'data' => []]));
                Route::post('/paket', fn () => response()->json(['success' => true, 'data' => []], 201));
                Route::patch('/paket/{id}', fn () => response()->json(['success' => true, 'data' => []]));
                Route::delete('/paket/{id}', fn () => response()->json(['success' => true, 'data' => null]));
                Route::get('/pengampu', fn () => response()->json(['success' => true, 'data' => []]));
                Route::post('/pengampu', fn () => response()->json(['success' => true, 'data' => []], 201));
                Route::patch('/pengampu/{id}', fn () => response()->json(['success' => true, 'data' => []]));
                Route::delete('/pengampu/{id}', fn () => response()->json(['success' => true, 'data' => null]));
                Route::get('/pengampu/{id}/pengganti', fn () => response()->json(['success' => true, 'data' => []]));
                Route::post('/pengampu/{id}/pengganti', fn () => response()->json(['success' => true, 'data' => []], 201));
                Route::patch('/pengampu/{id}/pengganti/{idPengganti}', fn () => response()->json(['success' => true, 'data' => []]));
                Route::delete('/pengampu/{id}/pengganti/{idPengganti}', fn () => response()->json(['success' => true, 'data' => null]));
            });
        }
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

    public function test_alur_paket_pengampu_dan_pengganti_terhubung_ke_kontrak_api(): void
    {
        $this->daftarkanRouteApiDummy();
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
}
