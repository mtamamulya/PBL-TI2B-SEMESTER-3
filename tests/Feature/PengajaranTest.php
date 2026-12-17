<?php

namespace Tests\Feature;

use App\Models\Dosen;
use App\Models\EnrollmentKelasMataKuliah;
use App\Models\EnrollmentMataKuliah;
use App\Models\EnrollmentTingkatKelas;
use App\Models\JenisDokumen;
use App\Models\Kelas;
use App\Models\MataKuliah;
use App\Models\Prodi;
use App\Models\TahunAkademik;
use App\Models\Tingkat;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * Pengajaran dosen lewat API (/api/v1/pengajaran, dijaga auth:sanctum).
 * Plotting mata kuliah, kurikulum, dan kelas ditentukan oleh Admin;
 * dosen hanya melihat daftar pengajaran serta mengisi/mengubah dokumen pendukung.
 */
class PengajaranTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/pengajaran';

    private Prodi $prodi;

    private TahunAkademik $ta;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();

        $this->prodi = Prodi::create(['kode_prodi' => 'TRK', 'nama_prodi' => 'Teknologi Rekayasa Komputer', 'jenjang' => 'D4']);
        $this->ta = TahunAkademik::create(['tahun_akademik' => 'Ganjil 2025/2026', 'status' => true]);
    }

    private function dosen(string $nama = 'Kuwat Santoso'): Dosen
    {
        $role = DB::table('roles')->where('nama_role', 'dosen')->value('id_role')
            ?? DB::table('roles')->insertGetId(['nama_role' => 'dosen'], 'id_role');
        $user = User::create(['id_role' => $role, 'email' => uniqid().'@test.local', 'password' => 'password']);

        return Dosen::create(['id_user' => $user->getKey(), 'nip' => (string) random_int(10 ** 9, 10 ** 10 - 1), 'nama' => $nama]);
    }

    /** Login sebagai $dosen lewat guard sanctum (sama seperti request ber-token). */
    private function sebagai(Dosen $dosen): static
    {
        return $this->actingAs($dosen->user, 'sanctum');
    }

    private function rombel(int $tingkat = 2, string $huruf = 'A', ?TahunAkademik $ta = null): EnrollmentTingkatKelas
    {
        return EnrollmentTingkatKelas::create([
            'id_kelas' => Kelas::firstOrCreate(['jenis_kelas' => $huruf], ['keterangan' => "Kelas $huruf"])->getKey(),
            'id_prodi' => $this->prodi->getKey(),
            'id_tingkat' => Tingkat::firstOrCreate(['tingkat' => $tingkat], ['keterangan' => "Tingkat $tingkat"])->getKey(),
            'id_tahun_akademik' => ($ta ?? $this->ta)->getKey(),
        ]);
    }

    private function matkul(string $nama = 'Jaringan Komputer', string $kode = 'TI2101', ?TahunAkademik $ta = null): EnrollmentMataKuliah
    {
        $kurikulum = DB::table('kurikulum')->value('id_kurikulum')
            ?? DB::table('kurikulum')->insertGetId(['id_prodi' => $this->prodi->getKey(), 'nama_kurikulum' => 'K2024', 'status' => true], 'id_kurikulum');
        $mk = MataKuliah::create([
            'id_kurikulum' => $kurikulum, 'semester' => 3, 'kode_mk' => $kode, 'nama_mk' => $nama,
            'sks_teori' => 2, 'sks_praktik' => 1, 'jam_teori' => 2, 'jam_praktek' => 2,
        ]);

        return EnrollmentMataKuliah::create(['id_mk' => $mk->getKey(), 'id_tahun_akademik' => ($ta ?? $this->ta)->getKey()]);
    }

    private function ampu(Dosen $dosen, EnrollmentTingkatKelas $rombel, EnrollmentMataKuliah $mk): EnrollmentKelasMataKuliah
    {
        return EnrollmentKelasMataKuliah::create([
            'id_enrollment_tingkat_kelas' => $rombel->getKey(),
            'id_enrollment_mk' => $mk->getKey(),
            'id_dosen' => $dosen->getKey(),
        ]);
    }

    // ---------- Halaman web ----------

    public function test_penetapan_paket_pengampu_dan_arsip_tetap_menyimpan_id_lama(): void
    {
        $base = '/api/v1/penetapan-pengajaran';
        DB::table('roles')->insertOrIgnore([
            ['id_role' => 1, 'nama_role' => 'admin'],
            ['id_role' => 2, 'nama_role' => 'kaprodi'],
            ['id_role' => 3, 'nama_role' => 'dosen'],
            ['id_role' => 4, 'nama_role' => 'mahasiswa'],
        ]);
        $admin = User::factory()->create(['id_role' => 1, 'status' => true]);
        $kaprodi = User::factory()->create(['id_role' => 2, 'status' => true]);
        $dosen = $this->dosen();
        $mk = $this->matkul();
        DB::table('kurikulum_angkatan')->insert([
            'id_prodi' => $this->prodi->getKey(), 'id_kurikulum' => $mk->mataKuliah->id_kurikulum, 'angkatan' => 2024,
        ]);
        $kelas = $this->rombel();
        $periode = $this->ta->getKey();
        TahunAkademik::create(['tahun_akademik' => 'Genap 2025/2026', 'status' => false]);
        TahunAkademik::create(['tahun_akademik' => 'Ganjil 2023/2024', 'status' => false]);
        $data = ['id_tahun_akademik' => $periode, 'angkatan' => 2024, 'id_mk' => $mk->id_mk, 'jumlah_pertemuan' => 16];
        $this->actingAs($admin, 'sanctum')->getJson("$base/opsi?id_tahun_akademik=$periode&angkatan=2024")
            ->assertOk()->assertJsonPath('data.kelas.0.id_enrollment_tingkat_kelas', $kelas->getKey())
            ->assertJsonPath('data.periode.0.id_tahun_akademik', $periode)
            ->assertJsonPath('data.periode.0.label', 'Gasal 2025/2026')
            ->assertJsonPath('data.periode.1.label', 'Genap 2025/2026');
        $paket = $this->postJson("$base/paket", $data)->assertCreated()->json('data.id');
        $this->postJson("$base/paket", $data)->assertConflict();
        $payload = ['id_paket' => $paket, 'id_enrollment_tingkat_kelas' => $kelas->getKey(), 'id_dosen' => $dosen->getKey()];
        $id = $this->actingAs($kaprodi, 'sanctum')->postJson("$base/pengampu", $payload)->assertCreated()->json('data.id');
        $this->postJson("$base/pengampu", $payload)->assertConflict();
        $this->patchJson("$base/paket/$paket", ['jumlah_pertemuan' => 12])->assertOk()->assertJsonPath('data.jumlah_pertemuan', 12);
        $mhs = User::factory()->create(['id_role' => 4, 'status' => true]);
        $mhs->mahasiswa()->create(['nama' => 'Uji', 'nim' => '43324001', 'tahun_masuk' => 2024]);
        $this->actingAs($mhs, 'sanctum')->getJson("$base/mahasiswa?id_tahun_akademik=$periode&angkatan=2023")->assertOk()->assertJsonPath('data.0.id', $paket)->assertJsonMissingPath('data.0.id_dosen');
        $this->deleteJson("$base/paket/$paket")->assertForbidden();
        $this->actingAs($admin, 'sanctum')->deleteJson("$base/paket/$paket")->assertOk();
        $this->assertSoftDeleted('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $id]);
        $this->getJson("$base/pengampu?id_paket=$paket")->assertNotFound();
        $baru = $this->postJson("$base/paket", $data)->assertCreated()->json('data.id');
        $this->postJson("$base/pengampu", array_replace($payload, ['id_paket' => $baru]))->assertCreated();
        $this->assertDatabaseHas('enrollment_kelas_mata_kuliah', ['id_enrollment_kelas_mk' => $id, 'id_paket' => $paket]);
    }

    public function test_page_routes_point_to_web_pages_not_to_the_api(): void
    {
        $this->assertSame(url('/pengajaran'), route('pengajaran.index'));
        $this->assertFalse(Route::has('pengajaran.create'));
        $this->assertSame(url('/api/v1/pengajaran'), route('api.pengajaran.index'));
    }

    public function test_web_pages_require_a_lecturer_session(): void
    {
        $dosen = $this->dosen();
        $item = $this->ampu($dosen, $this->rombel(), $this->matkul());

        $this->get(route('pengajaran.index'))->assertRedirect(route('login'));
        $this->actingAs($dosen->user);

        $this->get(route('pengajaran.index'))
            ->assertOk()
            ->assertSee('Daftar pengajaran gagal dimuat.')
            ->assertSee('Muat ulang')
            ->assertDontSee('Tambah Pengajaran');

        $this->get('/pengajaran/create')->assertNotFound();

        $this->get(route('pengajaran.show', $item->getKey()))
            ->assertOk()
            ->assertSee('Detail pengajaran gagal dimuat.')
            ->assertSee('Masuk kembali');

        $this->get(route('pengajaran.edit', $item->getKey()))
            ->assertOk()
            ->assertSee('Dokumen gagal disimpan.')
            ->assertSee('Data pengajaran atau jenis dokumen gagal dimuat.')
            ->assertSee('Dokumen Pendukung')
            ->assertSee('Tambah dokumen');
    }

    // ---------- API: login ----------

    public function test_form_pengajaran_memakai_sesi_login_web_tanpa_bearer(): void
    {
        $dosen = $this->dosen();
        $item = $this->ampu($dosen, $this->rombel(), $this->matkul());
        $jenis = JenisDokumen::create(['nama_jenis_dokumen' => 'RPS']);

        $login = $this->post('/login', ['email' => $dosen->user->email, 'password' => 'password']);
        $login->assertRedirect();
        $this->assertAuthenticatedAs($dosen->user, 'web');

        $cookieName = config('session.cookie');
        $this->withCredentials()->withCookie($cookieName, $login->getCookie($cookieName)->getValue())
            ->withHeader('Origin', 'http://localhost:8000');
        config(['sanctum.stateful' => ['localhost:8000']]);

        $this->app['auth']->forgetGuards();
        $this->getJson(self::API.'/opsi')->assertOk()->assertJsonPath('data.dosen', $dosen->nama);

        $this->app['auth']->forgetGuards();
        $this->putJson(self::API.'/'.$item->getKey(), [
            'dokumen' => [
                [
                    'nama' => 'RPS Jaringan Komputer',
                    'id_jenis_dokumen' => $jenis->id_jenis_dokumen,
                    'tautan' => 'https://drive.google.com/file/d/contoh',
                ],
            ],
        ])->assertOk();
    }

    public function test_api_requires_login(): void
    {
        $this->getJson(self::API)->assertUnauthorized();
        $this->getJson(self::API.'/opsi')->assertUnauthorized();
        $this->putJson(self::API.'/1', [])->assertUnauthorized();
    }

    public function test_api_rejects_accounts_that_are_not_lecturers(): void
    {
        $role = DB::table('roles')->insertGetId(['nama_role' => 'mahasiswa'], 'id_role');
        $user = User::create(['id_role' => $role, 'email' => 'mhs@test.local', 'password' => 'password']);

        $this->actingAs($user, 'sanctum')->getJson(self::API)->assertForbidden();
        $this->actingAs($user, 'sanctum')->putJson(self::API.'/1', [])->assertForbidden();
    }

    // ---------- API: daftar & opsi ----------

    public function test_list_only_shows_the_logged_in_lecturers_teaching(): void
    {
        $saya = $this->dosen();
        $lain = $this->dosen('Dosen Lain');
        $this->ampu($saya, $this->rombel(2, 'A'), $this->matkul('Jaringan Komputer', 'TI2101'));
        $this->ampu($lain, $this->rombel(3, 'B'), $this->matkul('Sistem Operasi', 'TI3101'));

        $this->sebagai($saya)->getJson(self::API)
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonCount(1, 'data.pengajaran')
            ->assertJsonPath('data.pengajaran.0.matkul', 'Jaringan Komputer')
            ->assertJsonPath('data.pengajaran.0.kelas', '2A')
            ->assertJsonPath('data.pengajaran.0.tahun', '2025/2026')
            ->assertJsonPath('data.pengajaran.0.semester', 'Gasal')
            ->assertJsonPath('data.daftarKelas', ['2A']);
    }

    public function test_pengganti_melihat_pertemuan_dan_mengelola_dokumen_selama_ditugaskan(): void
    {
        $utama = $this->dosen();
        $pengganti = $this->dosen('Pengganti');
        $kelas = $this->ampu($utama, $this->rombel(), $this->matkul());
        $url = self::API.'/'.$kelas->getKey();
        foreach ([[6, 7], [2, 2]] as [$awal, $akhir]) {
            $kelas->pengganti()->create(['id_dosen' => $pengganti->getKey(), 'pertemuan_mulai' => $awal, 'pertemuan_sampai' => $akhir]);
        }
        $kelas->pengganti()->create(['id_dosen' => $this->dosen('Lain')->getKey(), 'pertemuan_mulai' => 9, 'pertemuan_sampai' => 10]);

        $this->sebagai($utama)->getJson($url)->assertOk()->assertJsonPath('data.detail.peran', 'utama');
        $this->sebagai($pengganti)->getJson(self::API)->assertOk()
            ->assertJsonCount(1, 'data.pengajaran')
            ->assertJsonPath('data.pengajaran.0.peran', 'pengganti')
            ->assertJsonPath('data.pengajaran.0.id', $kelas->getKey());
        $this->getJson($url)->assertOk()
            ->assertJsonPath('data.detail.dosen', $utama->nama)
            ->assertJsonPath('data.detail.pertemuan_pengganti', ['2', '6–7']);
        $jenis = JenisDokumen::create(['nama_jenis_dokumen' => 'Materi']);
        $materi = ['nama' => 'Materi 2', 'id_jenis_dokumen' => $jenis->getKey(), 'tautan' => 'https://example.test/2'];
        $this->putJson($url, ['dokumen' => [$materi]])->assertOk();
        $this->sebagai($utama)->getJson($url)->assertOk()->assertJsonPath('data.dokumen.0.nama', 'Materi 2');

        $materi['tautan'] = 'https://example.test/2-revisi';
        $this->sebagai($pengganti)->patchJson($url, [
            'id_dosen' => $pengganti->getKey(),
            'dokumen' => [$materi],
        ])->assertOk();
        $this->assertSame($utama->getKey(), $kelas->refresh()->id_dosen);
        $this->getJson($url)->assertOk()->assertJsonPath('data.dokumen.0.tautan', $materi['tautan']);
        $this->putJson($url, ['dokumen' => []])->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.dokumen', []);
        $this->putJson($url, ['dokumen' => [$materi]])->assertOk();

        $kelas->pengganti()->where('id_dosen', $pengganti->getKey())->delete();
        $this->getJson(self::API)->assertOk()->assertJsonCount(0, 'data.pengajaran');
        $this->getJson($url)->assertNotFound();
        $this->putJson($url, ['dokumen' => []])->assertNotFound();
        $this->sebagai($utama)->getJson($url)->assertOk()->assertJsonPath('data.dokumen.0.tautan', $materi['tautan']);
    }

    public function test_form_options_return_lecturer_name_and_document_types(): void
    {
        $dosen = $this->dosen();
        JenisDokumen::create(['nama_jenis_dokumen' => 'Kontrak Kuliah']);

        $this->sebagai($dosen)->getJson(self::API.'/opsi')
            ->assertOk()
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.dosen', 'Kuwat Santoso')
            ->assertJsonPath('data.jenis_dokumen.0.nama', 'Kontrak Kuliah');
    }

    // ---------- API: plotting hanya oleh Admin ----------

    public function test_lecturer_cannot_create_new_teaching_plotting(): void
    {
        $dosen = $this->dosen();
        $rombel = $this->rombel();
        $mk = $this->matkul();

        $this->sebagai($dosen)->postJson(self::API, [
            'id_enrollment_tingkat_kelas' => $rombel->getKey(),
            'id_mk' => $mk->id_mk,
        ])->assertForbidden();

        $this->assertDatabaseCount('enrollment_kelas_mata_kuliah', 0);
    }

    // ---------- API: detail & edit dokumen pendukung ----------

    public function test_detail_shows_only_own_teaching_and_hides_others_with_404(): void
    {
        $saya = $this->dosen();
        $lain = $this->dosen('Dosen Lain');
        $milik = $this->ampu($saya, $this->rombel(2, 'B'), $this->matkul('Jaringan Komputer', 'TI2101'));
        $orangLain = $this->ampu($lain, $this->rombel(3, 'A'), $this->matkul('Sistem Operasi', 'TI3101'));

        $this->sebagai($saya)->getJson(self::API.'/'.$milik->getKey())
            ->assertOk()
            ->assertJsonPath('data.detail.matkul', 'Jaringan Komputer')
            ->assertJsonPath('data.detail.kelas', 'Kelas 2B')
            ->assertJsonPath('data.detail.kode', 'TI2101')
            ->assertJsonPath('data.dokumen', []);

        $this->sebagai($saya)->getJson(self::API.'/'.$orangLain->getKey())->assertNotFound();
    }

    public function test_lecturer_can_update_supporting_documents_without_changing_admin_plotting(): void
    {
        $saya = $this->dosen();
        $rombelAsli = $this->rombel(2, 'A');
        $mkAsli = $this->matkul('Jaringan Komputer', 'TI2101');
        $item = $this->ampu($saya, $rombelAsli, $mkAsli);
        $jenis = JenisDokumen::create(['nama_jenis_dokumen' => 'RPS']);

        $rombelLain = $this->rombel(2, 'B');
        $mkLain = $this->matkul('Sistem Basis Data', 'TI2103');

        $this->sebagai($saya)->putJson(self::API.'/'.$item->getKey(), [
            'id_enrollment_tingkat_kelas' => $rombelLain->getKey(),
            'id_enrollment_mk' => $mkLain->getKey(),
            'dokumen' => [
                [
                    'nama' => 'RPS Jaringan Komputer',
                    'id_jenis_dokumen' => $jenis->id_jenis_dokumen,
                    'tautan' => 'https://drive.google.com/file/d/rps-jarkom',
                ],
            ],
        ])->assertOk()->assertJsonPath('status', 'success');

        // Plotting Admin tidak boleh berubah
        $item->refresh();
        $this->assertSame($rombelAsli->getKey(), $item->id_enrollment_tingkat_kelas);
        $this->assertSame($mkAsli->getKey(), $item->id_enrollment_mk);
        $this->assertSame($saya->getKey(), $item->id_dosen);

        // Dokumen pendukung tersimpan di tabel dokumen dan pengajaran
        $this->assertDatabaseHas('dokumen', [
            'id_jenis_dokumen' => $jenis->id_jenis_dokumen,
            'nama_file' => 'RPS Jaringan Komputer',
            'link_dokumen' => 'https://drive.google.com/file/d/rps-jarkom',
        ]);
        $this->assertDatabaseCount('pengajaran', 1);

        $dokumenId = DB::table('pengajaran')->sole()->id_dokumen;
        $url = self::API.'/'.$item->getKey();
        foreach ([[], ['dokumen' => null]] as $payload) {
            $this->putJson($url, $payload)->assertOk();
            $this->patchJson($url, $payload)->assertOk();
            $this->assertDatabaseHas('pengajaran', [
                'id_enrollment_kelas_mk' => $item->getKey(),
                'id_dokumen' => $dokumenId,
            ]);
            $this->assertDatabaseHas('dokumen', ['id_dokumen' => $dokumenId, 'nama_file' => 'RPS Jaringan Komputer']);
        }

        // Mengosongkan dokumen menghapus lampiran lama
        $this->sebagai($saya)->putJson(self::API.'/'.$item->getKey(), [
            'dokumen' => [],
        ])->assertOk();

        $this->assertDatabaseCount('pengajaran', 0);
        $this->assertDatabaseCount('dokumen', 0);
    }

    public function test_update_validates_document_fields(): void
    {
        $saya = $this->dosen();
        $item = $this->ampu($saya, $this->rombel(), $this->matkul());

        $this->sebagai($saya)->putJson(self::API.'/'.$item->getKey(), [
            'dokumen' => [
                [
                    'nama' => '',
                    'id_jenis_dokumen' => 9999,
                    'tautan' => 'bukan-url-valid',
                ],
            ],
        ])->assertStatus(422)
            ->assertJsonValidationErrors(['dokumen.0.nama', 'dokumen.0.id_jenis_dokumen', 'dokumen.0.tautan']);
    }

    public function test_lecturer_cannot_update_another_lecturers_teaching(): void
    {
        $saya = $this->dosen();
        $lain = $this->dosen('Dosen Lain');
        $orangLain = $this->ampu($lain, $this->rombel(), $this->matkul());

        $this->sebagai($saya)->putJson(self::API.'/'.$orangLain->getKey(), [
            'dokumen' => [],
        ])->assertNotFound();
    }

    public function test_dashboard_menghitung_satu_kelas_pengganti_untuk_beberapa_pertemuan(): void
    {
        $utama = $this->dosen();
        $pengganti = $this->dosen('Pengganti');
        $kelas = $this->ampu($utama, $this->rombel(), $this->matkul());
        foreach ([2, 6] as $nomor) {
            $kelas->pengganti()->create([
                'id_dosen' => $pengganti->getKey(), 'pertemuan_mulai' => $nomor, 'pertemuan_sampai' => $nomor,
            ]);
        }

        $this->sebagai($pengganti)->getJson(self::API)->assertOk()->assertJsonCount(1, 'data.pengajaran');
        $this->getJson('/api/v1/dosen/dashboard')->assertOk()->assertJsonPath('data.ringkasan.penugasan_mengajar', 1);
        $kelas->pengganti()->delete();
        $this->getJson('/api/v1/dosen/dashboard')->assertOk()->assertJsonPath('data.ringkasan.penugasan_mengajar', 0);
    }

    public function test_kartu_pengajaran_hanya_menghitung_kelas_aktif_pada_semester_yang_dipilih(): void
    {
        $dosen = $this->dosen();
        $lama = TahunAkademik::create(['tahun_akademik' => 'Genap 2024/2025', 'status' => false]);
        $this->ampu($dosen, $this->rombel(1, 'B', $lama), $this->matkul('Basis Data', 'TI1101', $lama));
        $this->ampu($dosen, $this->rombel(), $this->matkul())->delete();

        $url = '/api/v1/dosen/dashboard';
        $this->sebagai($dosen)->getJson($url)->assertOk()->assertJsonPath('data.ringkasan.penugasan_mengajar', 0);
        $this->getJson($url.'?tahun_akademik='.$lama->getKey())->assertOk()
            ->assertJsonPath('data.ringkasan.penugasan_mengajar', 1);
    }
}
