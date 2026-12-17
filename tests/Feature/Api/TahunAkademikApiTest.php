<?php

namespace Tests\Feature\Api;

use App\BackendKel2\Akademik\PeriodeAkademik;
use App\Models\TahunAkademik;
use App\Models\User;
use App\Support\SemesterAkademik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class TahunAkademikApiTest extends TestCase
{
    use RefreshDatabase;

    private function user(int $idRole): User
    {
        $nama = [1 => 'admin', 2 => 'kaprodi', 3 => 'dosen', 4 => 'mahasiswa'][$idRole];
        DB::table('roles')->insertOrIgnore(['id_role' => $idRole, 'nama_role' => $nama]);

        return User::firstOrCreate(
            ['email' => "{$nama}@trk.ac.id"],
            ['id_role' => $idRole, 'password' => 'password', 'status' => true]
        );
    }

    private function sebagai(int $idRole): static
    {
        return $this->actingAs($this->user($idRole), 'sanctum');
    }

    public function test_daftar_dan_aktif_dapat_diakses_publik(): void
    {
        $this->getJson('/api/v1/tahun-akademik/aktif')
            ->assertStatus(404)
            ->assertJsonPath('message', 'Belum ada tahun akademik yang aktif.');

        $lama = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2025/2026', 'status' => false]);
        $aktif = TahunAkademik::create(['tahun_akademik' => 'Genap 2025/2026', 'status' => true]);

        $res = $this->getJson('/api/v1/tahun-akademik')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonCount(2, 'data');

        $this->assertSame($aktif->id_tahun_akademik, $res->json('data.0.id_tahun_akademik'));
        $this->assertSame($lama->id_tahun_akademik, $res->json('data.1.id_tahun_akademik'));

        $this->getJson('/api/v1/tahun-akademik/aktif')
            ->assertOk()
            ->assertJsonPath('data.tahun_akademik', 'Genap 2025/2026');
    }

    public function test_riwayat_yang_diimpor_belakangan_tetap_urut_di_api_admin_dan_kaprodi(): void
    {
        foreach (['Ganjil 2026/2027', 'Genap 2026/2027', 'Genap 2023/2024', 'Ganjil 2023/2024',
            'Ganjil 2024/2025', 'Genap 2024/2025', 'Ganjil 2025/2026', 'Genap 2025/2026'] as $label) {
            TahunAkademik::create(['tahun_akademik' => $label, 'status' => $label === 'Genap 2026/2027']);
        }

        $expected = [
            'Genap 2026/2027', 'Ganjil 2026/2027', 'Genap 2025/2026', 'Ganjil 2025/2026',
            'Genap 2024/2025', 'Ganjil 2024/2025', 'Genap 2023/2024', 'Ganjil 2023/2024',
        ];
        $api = $this->getJson('/api/v1/tahun-akademik')->assertOk()->json();
        $this->assertSame($expected, array_column($api['data'], 'tahun_akademik'));
        Http::fake(['*/tahun-akademik' => Http::response($api)]);
        foreach ([1 => 'admin', 2 => 'kaprodi'] as $id => $role) {
            $this->actingAs($this->user($id), 'web')->get(route("$role.kurikulum.tahun-akademik"))
                ->assertOk()->assertViewIs("$role.tahun-akademik")
                ->assertViewHas('tahunAkademikList', fn ($list) => array_column($list, 'tahun_akademik') === str_replace('Ganjil', 'Gasal', $expected))
                ->assertViewHas('tahunAkademikAktif', $api['data'][0])
                ->assertViewHas('defaultSemester', 'Gasal')
                ->assertViewHas('defaultTahunAjaran', '2027/2028');
        }
    }

    public function test_periode_aktif_lama_tetap_ditandai_tanpa_mendahului_periode_terbaru_di_tabel(): void
    {
        TahunAkademik::create(['tahun_akademik' => 'Ganjil 2026/2027', 'status' => false]);
        TahunAkademik::create(['tahun_akademik' => 'Genap 2025/2026', 'status' => true]);
        $api = $this->getJson('/api/v1/tahun-akademik')->assertOk()->assertJsonPath('data.0.status', true)->json();
        Http::fake(['*/tahun-akademik' => Http::response($api)]);
        $this->actingAs($this->user(1), 'web')->get(route('admin.kurikulum.tahun-akademik'))
            ->assertOk()->assertViewHas('tahunAkademikList', fn ($list) => array_column($list, 'tahun_akademik') === ['Gasal 2026/2027', 'Genap 2025/2026'])
            ->assertViewHas('tahunAkademikAktif', $api['data'][0])
            ->assertViewHas('defaultSemester', 'Genap')
            ->assertViewHas('defaultTahunAjaran', '2026/2027');
    }

    public function test_tambah_ditolak_tanpa_token_atau_non_admin(): void
    {
        $payload = ['semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027'];

        $this->postJson('/api/v1/tahun-akademik', $payload)->assertStatus(401);
        $this->sebagai(2)->postJson('/api/v1/tahun-akademik', $payload)->assertStatus(403);
        $this->sebagai(3)->postJson('/api/v1/tahun-akademik', $payload)->assertStatus(403);
        $this->sebagai(4)->postJson('/api/v1/tahun-akademik', $payload)->assertStatus(403);
    }

    public function test_admin_dapat_menambah_dan_otomatis_mengaktifkan_yang_baru(): void
    {
        $lama = TahunAkademik::create(['tahun_akademik' => 'Genap 2025/2026', 'status' => true]);

        $res = $this->sebagai(1)
            ->postJson('/api/v1/tahun-akademik', [
                'semester' => 'Ganjil',
                'tahun_ajaran' => '2026/2027',
            ])
            ->assertStatus(201)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tahun_akademik', 'Ganjil 2026/2027');

        $this->assertTrue((bool) $res->json('data.status'));

        $this->assertDatabaseHas('tahun_akademik', [
            'id_tahun_akademik' => $lama->id_tahun_akademik,
            'status' => false,
        ]);
        $this->assertDatabaseHas('tahun_akademik', [
            'tahun_akademik' => 'Ganjil 2026/2027',
            'status' => true,
        ]);
    }

    public function test_menyiapkan_genap_tidak_memajukan_angkatan_2025_sebelum_diaktifkan(): void
    {
        $gasal = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2026/2027', 'status' => true]);
        $url = '/api/v1/tahun-akademik';
        $this->sebagai(1)->postJson($url, ['semester' => 'Gasal', 'tahun_ajaran' => '2026/2027', 'aktifkan' => false])
            ->assertUnprocessable()->assertJsonValidationErrors('tahun_ajaran');
        $genap = $this->postJson($url, ['semester' => 'Genap', 'tahun_ajaran' => '2026/2027', 'aktifkan' => false])
            ->assertCreated()->assertJsonPath('data.status', false)->json('data.id_tahun_akademik');
        $this->assertSame(3, PeriodeAkademik::sekarang()->semesterKe(2025));
        $this->assertSame('2026/2027 Gasal', PeriodeAkademik::sekarang()->label());
        $this->patchJson("$url/aktif", ['id_tahun_akademik' => $genap])->assertOk()->assertJsonPath('data.status', true);
        $this->assertSame(4, PeriodeAkademik::sekarang()->semesterKe(2025));

        $this->patchJson("$url/aktif", ['id_tahun_akademik' => $gasal->getKey()])->assertOk();
        $this->assertSame(3, PeriodeAkademik::sekarang()->semesterKe(2025));
        $this->assertDatabaseCount('tahun_akademik', 2);
        $this->assertSame(1, TahunAkademik::where('status', true)->count());
    }

    public function test_aktivasi_memerlukan_admin_dan_id_yang_terdaftar(): void
    {
        $periode = TahunAkademik::create(['tahun_akademik' => 'Gasal 2026/2027', 'status' => true]);
        $url = '/api/v1/tahun-akademik/aktif';
        $data = ['id_tahun_akademik' => $periode->getKey()];
        $this->patchJson($url, $data)->assertUnauthorized();
        foreach ([2, 3, 4] as $role) {
            $this->sebagai($role)->patchJson($url, $data)->assertForbidden();
        }
        $this->sebagai(1)->patchJson($url, ['id_tahun_akademik' => 9999])->assertUnprocessable();
        $this->assertTrue((bool) $periode->refresh()->status);
        $this->assertSame(3, PeriodeAkademik::sekarang()->semesterKe(2025));
    }

    public function test_form_admin_memisahkan_simpan_dan_aktivasi_periode(): void
    {
        Http::fake([
            '*/tahun-akademik' => Http::response(['success' => true, 'data' => [
                ['id_tahun_akademik' => 2, 'tahun_akademik' => 'Ganjil 2026/2027', 'status' => true],
                ['id_tahun_akademik' => 3, 'tahun_akademik' => 'Genap 2026/2027', 'status' => false],
            ]]),
            '*/tahun-akademik/aktif' => Http::response(['success' => true]),
        ]);
        $this->actingAs($this->user(1), 'web')->get(route('admin.kurikulum.tahun-akademik'))
            ->assertOk()->assertSee('Gasal 2026/2027')->assertDontSee('Ganjil')
            ->assertSee('Simpan Periode')->assertSee('Ubah Periode Aktif?');
        $this->post(route('admin.kurikulum.tahun-akademik.store'), [
            'semester' => 'Gasal', 'tahun_ajaran' => '2027/2028',
        ])->assertSessionHasNoErrors()->assertRedirect(route('admin.kurikulum.tahun-akademik'));
        Http::assertSent(fn ($req) => $req->method() === 'POST' && $req['semester'] === 'Gasal' && $req['aktifkan'] === false);
        $this->post(route('admin.kurikulum.tahun-akademik.aktifkan'), ['id_tahun_akademik' => 3])
            ->assertSessionHasNoErrors()->assertRedirect(route('admin.kurikulum.tahun-akademik'));
        Http::assertSent(fn ($req) => $req->method() === 'PATCH' && $req['id_tahun_akademik'] === 3);
    }

    public function test_kalender_cadangan_mengikuti_batas_semester_lokal(): void
    {
        config(['app.display_timezone' => 'Asia/Jakarta']);
        foreach (['2026-08-01' => 3, '2026-12-16' => 3, '2027-01-31' => 3, '2027-02-01' => 4, '2027-07-31' => 4] as $tanggal => $semester) {
            $this->travelTo(Carbon::parse($tanggal, 'Asia/Jakarta'));
            $this->assertSame($semester, PeriodeAkademik::sekarang()->semesterKe(2025));
        }
        $this->assertSame(SemesterAkademik::parse('Ganjil 2026/2027'), SemesterAkademik::parse('2026/2027 Gasal'));
        $this->assertSame(3, SemesterAkademik::semester(2025, SemesterAkademik::parse('Gasal 2026/2027')));
    }

    public function test_validasi_tambah_tahun_akademik(): void
    {
        TahunAkademik::create(['tahun_akademik' => 'Ganjil 2026/2027', 'status' => true]);

        // Semester tidak valid
        $this->sebagai(1)
            ->postJson('/api/v1/tahun-akademik', ['semester' => 'Antara', 'tahun_ajaran' => '2026/2027'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('semester');

        // Format tahun_ajaran salah
        $this->sebagai(1)
            ->postJson('/api/v1/tahun-akademik', ['semester' => 'Genap', 'tahun_ajaran' => '2026-2027'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tahun_ajaran');

        // Selisih tahun bukan +1
        $this->sebagai(1)
            ->postJson('/api/v1/tahun-akademik', ['semester' => 'Genap', 'tahun_ajaran' => '2026/2028'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tahun_ajaran');

        // Duplikat label
        $this->sebagai(1)
            ->postJson('/api/v1/tahun-akademik', ['semester' => 'Ganjil', 'tahun_ajaran' => '2026/2027'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('tahun_ajaran');
    }
}
