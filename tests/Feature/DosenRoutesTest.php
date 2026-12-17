<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DosenRoutesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    private function loginDosen(): void
    {
        DB::table('roles')->insert(['id_role' => 3, 'nama_role' => 'dosen']);
        $this->actingAs(User::factory()->create(['id_role' => 3, 'status' => true]));
    }

    public function test_halaman_dosen_memerlukan_login_dan_peran_yang_tepat(): void
    {
        foreach (['/dosen/dashboard', '/profil', '/prestasi', '/berita', '/notifikasi', '/penelitian', '/pengabdian', '/pengajaran', '/pengajuan/dosen', '/pengajuan/mahasiswa', '/pengajuan'] as $path) {
            $this->get($path)->assertRedirect(route('login'));
        }
        foreach (['admin', 'kaprodi', 'mahasiswa'] as $role) {
            $id = DB::table('roles')->insertGetId(['nama_role' => $role], 'id_role');
            $this->actingAs(User::factory()->create(['id_role' => $id, 'status' => true]));
            $this->get('/profil')->assertRedirect(route('dashboard'));
            $this->get('/dashboard')->assertRedirect(route($role.'.dashboard'));
            $this->post('/pengajuan/dosen')->assertForbidden();
        }
    }

    public function test_tautan_lama_dan_tombol_form_tetap_di_area_dosen(): void
    {
        DB::table('roles')->insert(['id_role' => 3, 'nama_role' => 'dosen']);
        $this->actingAs(User::factory()->create(['id_role' => 3, 'status' => true]));

        foreach ([
            '/dashboard' => '/dosen/dashboard',
            '/kegiatan' => '/dosen/kegiatan',
            '/kegiatan/create' => '/dosen/kegiatan/create',
            '/kegiatan/42' => '/dosen/kegiatan/42',
            '/kegiatan/42/edit' => '/dosen/kegiatan/42/edit',
            '/pengajuan' => '/pengajuan/dosen',
            '/pengajuan/baru' => '/pengajuan/dosen/baru',
            '/pengajuan/dashboard' => '/dosen/dashboard',
            '/pengajuan/42' => '/pengajuan/dosen/42',
            '/pengajuan/42/edit' => '/pengajuan/dosen/42',
            '/pengajuan/berita' => '/berita',
            '/pengajuan/berita/baru' => '/berita/create',
            '/pengajuan/berita/42' => '/berita/42',
            '/pengajuan/berita/42/edit' => '/berita/42/edit',
        ] as $lama => $tujuan) {
            $this->get($lama)->assertRedirect($tujuan);
        }

        $this->get('/dosen/kegiatan/create')->assertOk()
            ->assertSee('href="'.route('dosen.kegiatan.index').'"', false)
            ->assertDontSee('href="'.route('kegiatan.index').'"', false)
            ->assertDontSee('Tampilan mahasiswa');
        $this->from('/mahasiswa/dashboard')->get('/pengajuan/dosen/42')->assertOk()
            ->assertDontSee('href="'.route('mahasiswa.dashboard').'"', false);
    }

    public function test_simpan_kegiatan_dosen_tetap_tersimpan_setelah_refresh(): void
    {
        DB::table('roles')->insert(['id_role' => 3, 'nama_role' => 'dosen']);
        $owner = User::factory()->create(['id_role' => 3, 'status' => true]);
        $jenis = DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Dosen'], 'id_jenis_kegiatan');
        $category = DB::table('kategori')->insertGetId(['nama_kategori' => 'Seminar', 'id_jenis_kegiatan' => $jenis], 'id_kategori');
        $field = DB::table('isian_kategori')->insertGetId(['id_kategori' => $category, 'input' => 'lokasi'], 'id_isian_kategori');
        $id = DB::table('kegiatan')->insertGetId(['id_user' => $owner->getKey(), 'id_kategori' => $category, 'nama_kegiatan' => 'Seminar lama'], 'id_kegiatan');
        $edit = route('dosen.kegiatan.edit', $id);
        $update = route('dosen.kegiatan.update', $id);
        $show = route('dosen.kegiatan.show', $id);

        $this->actingAs($owner)->get($edit)->assertOk()->assertSee('Seminar lama')->assertSee($update);
        $this->put($update, ['nama_kegiatan' => 'Seminar baru', 'detail' => [$field => 'Gedung A']])->assertRedirect($show);
        $this->get($show)->assertOk()->assertSee('Seminar baru');
        $this->get($show)->assertOk()->assertSee('Seminar baru')->assertDontSee('Seminar lama');
        $this->get($edit)->assertOk()->assertSee('Gedung A');
        $this->get(route('dosen.kegiatan.index'))->assertOk()->assertSee('Seminar baru');
        $this->assertDatabaseHas('detail_kegiatan', ['id_kegiatan' => $id, 'isian' => 'Gedung A']);
        $this->actingAs(User::factory()->create(['id_role' => 3, 'status' => true]))
            ->put($update, ['nama_kegiatan' => 'Timpa'])->assertForbidden();
        $this->assertDatabaseHas('kegiatan', ['id_kegiatan' => $id, 'nama_kegiatan' => 'Seminar baru']);
    }

    public function test_edit_draft_melengkapi_proposal_sebelum_diajukan_ke_admin(): void
    {
        Storage::fake('public');
        $this->loginDosen();
        $jenis = DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Dosen'], 'id_jenis_kegiatan');
        $kategori = DB::table('kategori')->insertGetId(['nama_kategori' => 'Penelitian', 'id_jenis_kegiatan' => $jenis, 'kebutuhan' => 'surat'], 'id_kategori');
        $proposal = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $kategori, 'input' => 'dokumen_proposal', 'jenis_input' => 'berkas', 'aturan' => 'NOT NULL',
        ], 'id_isian_kategori');
        $id = DB::table('kegiatan')->insertGetId(['id_user' => auth()->id(), 'id_kategori' => $kategori, 'nama_kegiatan' => 'Riset awal'], 'id_kegiatan');
        $show = route('pengajuan.dosen.show', $id);
        $edit = route('dosen.kegiatan.edit', [$id, 'asal' => 'pengajuan']);
        $update = route('dosen.kegiatan.update', $id);
        $ajukan = "/api/v1/dosen/pengajuan/$id/ajukan";

        $this->postJson($ajukan)->assertUnprocessable()->assertJsonValidationErrors('isian.dokumen_proposal');
        $this->get(route('pengajuan.dosen'))->assertOk()->assertSee('Edit Draft');
        $this->get($show)->assertOk()->assertSee('Edit Draft')->assertSee($edit);
        $this->get($edit)->assertOk()->assertSee('Riset awal')->assertSee("detail_files[$proposal]")->assertSee($show);
        $form = ['nama_kegiatan' => 'Riset baru', 'asal' => 'pengajuan'];
        $this->put($update, $form + ['detail_files' => [$proposal => UploadedFile::fake()->create('salah.exe')]])
            ->assertSessionHasErrors("detail_files.$proposal");
        $this->assertDatabaseHas('kegiatan', ['id_kegiatan' => $id, 'nama_kegiatan' => 'Riset awal']);
        $this->put($update, $form + ['detail_files' => [$proposal => UploadedFile::fake()->create('proposal.pdf', 20, 'application/pdf')]])
            ->assertRedirect($show);
        $this->assertDatabaseCount('timeline', 0);
        $detail = DB::table('detail_kegiatan')->where('id_kegiatan', $id)->sole();
        $this->assertEquals($proposal, $detail->id_isian_kategori);
        Storage::disk('public')->assertExists($detail->isian);
        $this->assertDatabaseHas('dokumen', ['id_kegiatan' => $id, 'id_detail_kegiatan' => $detail->id_detail_kegiatan, 'nama_file' => 'proposal.pdf']);
        $this->get($edit)->assertOk()->assertSee('Riset baru')->assertSee('proposal.pdf');
        $this->put($update, $form + ['detail_files' => [$proposal => UploadedFile::fake()->create('pengganti.pdf', 20, 'application/pdf')]])
            ->assertRedirect($show);
        $this->assertDatabaseHas('dokumen', ['id_detail_kegiatan' => $detail->id_detail_kegiatan, 'nama_file' => 'pengganti.pdf']);
        $this->put($update, $form)->assertRedirect($show);
        $this->assertDatabaseCount('dokumen', 1);
        $this->postJson($ajukan)->assertCreated();
        $this->get($edit)->assertForbidden();
        $this->put($update, $form)->assertForbidden();
    }

    public function test_edit_draft_memvalidasi_pilihan_dan_menjaga_kepemilikan(): void
    {
        Storage::fake('public');
        $this->loginDosen();
        $owner = auth()->user();
        $jenis = DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Dosen'], 'id_jenis_kegiatan');
        $kategori = DB::table('kategori')->insertGetId(['nama_kategori' => 'Penelitian', 'id_jenis_kegiatan' => $jenis, 'kebutuhan' => 'surat'], 'id_kategori');
        $skim = DB::table('skim')->insertGetId(['nama_skim' => 'Penelitian Dasar'], 'id_skim');
        $field = DB::table('isian_kategori')->insertGetId(['id_kategori' => $kategori, 'input' => 'Skim', 'jenis_input' => 'skim'], 'id_isian_kategori');
        $judul = DB::table('isian_kategori')->insertGetId(['id_kategori' => $kategori, 'input' => 'ringkasan', 'jenis_input' => 'paragraf', 'jumlah_isian' => 0], 'id_isian_kategori');
        $id = DB::table('kegiatan')->insertGetId(['id_user' => $owner->getKey(), 'id_kategori' => $kategori, 'nama_kegiatan' => 'Riset awal'], 'id_kegiatan');
        $edit = route('dosen.kegiatan.edit', [$id, 'asal' => 'pengajuan']);
        $update = route('dosen.kegiatan.update', $id);
        $form = ['nama_kegiatan' => 'Riset baru', 'asal' => 'pengajuan'];
        $this->actingAs(User::factory()->create(['id_role' => 3, 'status' => true]))->get($edit)->assertForbidden();
        $this->put($update, $form)->assertForbidden();
        $link = DB::table('isian_kategori')->insertGetId(['id_kategori' => $kategori, 'input' => 'Dokumen Proposal', 'jenis_input' => 'tautan'], 'id_isian_kategori');
        $peserta = DB::table('isian_kategori')->insertGetId(['id_kategori' => $kategori, 'input' => 'Kepesertaan', 'jenis_input' => 'kepesertaan'], 'id_isian_kategori');
        $this->actingAs($owner)->get($edit)->assertOk()->assertSee('Penelitian Dasar')->assertSee('Dokumen Proposal')->assertSee('Individu');
        $this->put($update, $form + ['detail' => [$link => 'invalid', $peserta => 'Lainnya']])
            ->assertSessionHasErrors(["detail.$link", "detail.$peserta"]);
        $this->put($update, $form + ['detail' => [$field => '99999']])->assertSessionHasErrors("detail.$field");
        $this->put($update, $form + [
            'detail' => [$field => (string) $skim, $judul => 'Ringkasan baru', $link => 'https://example.test/proposal', $peserta => 'Tim'],
            'lampiran' => UploadedFile::fake()->create('pendukung.pdf', 20, 'application/pdf'),
        ])->assertRedirect(route('pengajuan.dosen.show', $id));
        $this->get($edit)->assertOk()->assertSee('Ringkasan baru')->assertSee('pendukung.pdf')->assertSee('https://example.test/proposal');
        $this->assertDatabaseHas('kegiatan', ['id_kegiatan' => $id, 'id_skim' => $skim]);
        $this->assertDatabaseHas('detail_kegiatan', ['id_kegiatan' => $id, 'id_isian_kategori' => $field, 'isian' => $skim]);
    }

    public function test_dosen_dashboard_has_its_own_route_and_view(): void
    {
        $this->loginDosen();
        $this->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertViewIs('dosen.dashboard')
            ->assertSee('href="'.route('dosen.dashboard').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertSee('dosen-shell', false)
            ->assertSee('Dosen')
            ->assertSee('Penelitian')
            ->assertSee('Pengabdian')
            ->assertDontSee('Arya Bima')
            ->assertDontSee('Mahasiswa</span>', false);
    }

    public function test_dosen_navigation_routes_render_their_dosen_views(): void
    {
        $this->loginDosen();
        $routes = [
            ['dosen.kegiatan.index'],
            ['dosen.kegiatan.create'],
            ['penelitian.index'],
            ['penelitian.create'],
            ['penelitian.show', ['id' => 1]],
            ['penelitian.edit', ['id' => 1]],
            ['pengabdian.index'],
            ['pengajaran.index'],
            // ['pengajaran.create'],
            // ['pengajaran.show', ['id' => 1]],
            // ['pengajaran.edit', ['id' => 1]],
            ['prestasi.index'],
            ['prestasi.create'],
            ['prestasi.show', ['id' => 1]],
            ['prestasi.edit', ['id' => 1]],
            ['berita.index'],
            ['berita.create'],
            ['berita.show', ['id' => 1]],
            ['berita.edit', ['id' => 1]],
            ['pengajuan.dosen.create'],
            ['pengajuan.dosen'],
            ['pengajuan.mahasiswa'],
            ['notifikasi'],
            ['profil'],
        ];

        $this->get(route('pengabdian.create'))->assertNotFound(); // Belum ada kategori pengabdian.
        $this->get(route('pengabdian.show', ['id' => 1]))->assertNotFound();
        $this->get(route('pengabdian.edit', ['id' => 1]))->assertNotFound();

        foreach ($routes as $route) {
            $routeName = $route[0];
            $parameters = $route[1] ?? [];

            $this->get(route($routeName, $parameters))
                ->assertOk()
                ->assertSee('class="frontend-shell dosen-shell', false)
                ->assertDontSee('class="frontend-shell mahasiswa-shell', false);
        }
    }

    public function test_dosen_activity_list_uses_its_own_content_instead_of_student_summary(): void
    {
        $this->loginDosen();
        $this->get(route('dosen.kegiatan.index'))
            ->assertOk()
            ->assertViewIs('dosen.kegiatan.index')
            ->assertSee('class="frontend-shell dosen-shell', false)
            ->assertSee('Ajukan Kegiatan')
            ->assertSee('Status kegiatan')
            ->assertDontSee('class="frontend-shell mahasiswa-shell', false)
            ->assertDontSee('Kegiatan per semester')
            ->assertDontSee('masa perkuliahan')
            ->assertDontSee('LOMBA')
            ->assertDontSee('VOLUNTEER')
            ->assertDontSee('MAGANG');

        DB::table('roles')->insert([
            'id_role' => 4,
            'nama_role' => 'mahasiswa',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $studentId = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'student@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_user');

        $this->actingAs(User::findOrFail($studentId))
            ->get(route('kegiatan.index'))
            ->assertOk()
            ->assertSee('class="frontend-shell mahasiswa-shell', false)
            ->assertSee('Kegiatan per semester');
    }

    public function test_dosen_berita_list_keeps_detail_and_edit_links_in_dosen_routes(): void
    {
        $this->loginDosen();
        $this->get(route('berita.index'))
            ->assertOk()
            ->assertSee(url('/berita').'/${b.id}', false)
            ->assertDontSee(url('/pengajuan/berita'), false);
    }

    public function test_dosen_pengajuan_form_uses_dosen_store_route(): void
    {
        $roles = [];
        foreach ([1 => 'admin', 2 => 'kaprodi', 3 => 'dosen'] as $role => $name) {
            DB::table('roles')->insert(['id_role' => $role, 'nama_role' => $name]);
            $roles[$name] = User::factory()->create(['id_role' => $role, 'status' => true]);
        }
        $jenis = DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Dosen'], 'id_jenis_kegiatan');
        $kategori = DB::table('kategori')->insertGetId(['nama_kategori' => 'Seminar', 'id_jenis_kegiatan' => $jenis, 'kebutuhan' => 'surat', 'isi_surat' => 'Template surat uji.'], 'id_kategori');
        Storage::fake('public');
        $this->actingAs($roles['dosen'])->get(route('pengajuan.dosen.create'))->assertOk()
            ->assertSee('Seminar')->assertSee('action="'.route('pengajuan.dosen.store').'"', false);
        $response = $this->post(route('pengajuan.dosen.store'), [
            'id_kategori' => $kategori, 'title' => 'Seminar Integrasi',
            'lampiran' => UploadedFile::fake()->create('proposal.pdf', 12, 'application/pdf'),
        ]);
        $id = DB::table('kegiatan')->where('nama_kegiatan', 'Seminar Integrasi')->value('id_kegiatan');
        $this->assertNotNull($id);
        $response->assertRedirect(route('pengajuan.dosen.show', $id));
        $dokumen = DB::table('dokumen')->where('id_kegiatan', $id)->sole();
        $replace = route('dosen.kegiatan.dokumen.update', [$id, $dokumen->id_dokumen]);
        $this->get(route('dosen.kegiatan.show', $id))->assertDontSee('Perbaiki kegiatan');
        $this->get(route('dosen.kegiatan.edit', $id))->assertForbidden();
        $this->put($replace, ['file' => UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf')])->assertForbidden();
        $this->actingAs($roles['admin'], 'sanctum')->postJson("/api/v1/admin/pengajuan/$id/keputusan", [
            'aksi' => 'revisi', 'catatan_revisi' => 'Perbarui proposal.',
        ])->assertOk();
        $this->actingAs($roles['dosen'], 'web')->get(route('dosen.kegiatan.edit', $id))->assertSee('Simpan lampiran');
        $this->put($replace, ['file' => UploadedFile::fake()->create('baru.pdf', 10, 'application/pdf')])->assertRedirect();
        $this->get(route('dosen.kegiatan.show', $id))->assertSee('baru.pdf');
        $this->assertSame(1, DB::table('dokumen')->where('id_kegiatan', $id)->count());
        $baru = DB::table('dokumen')->where('id_dokumen', $dokumen->id_dokumen)->firstOrFail();
        $this->assertNotSame($dokumen->link_dokumen, $baru->link_dokumen);
        Storage::disk('public')->assertExists('dokumen_perbaikan/'.basename($baru->link_dokumen));
        $this->actingAs($roles['dosen'], 'sanctum')->postJson("/api/v1/dosen/pengajuan/$id/ajukan-ulang")->assertCreated();
        $this->get(route('dosen.kegiatan.show', $id))->assertDontSee('Perbaiki kegiatan');
        $this->put(route('dosen.kegiatan.update', $id), ['nama_kegiatan' => 'Edit setelah ajukan ulang'])->assertForbidden();
        $this->actingAs($roles['admin'])->get('/admin/pengajuan')->assertOk()->assertSee('Seminar Integrasi');
        $this->actingAs($roles['admin'], 'sanctum')->postJson("/api/v1/admin/pengajuan/$id/keputusan", [
            'aksi' => 'setujui', 'nomor_sk' => 'SK/123',
        ])->assertOk()->assertJsonPath('data.status', 'direview');
        $this->actingAs($roles['kaprodi'], 'web')->get('/kaprodi/pengajuan')->assertOk()->assertSee('Seminar Integrasi');

    }

    public function test_dosen_views_load_the_scripts_for_their_interactive_lists(): void
    {
        $this->loginDosen();
        $this->get(route('berita.index'))
            ->assertOk()
            ->assertSee("Alpine.data('beritaDaftar'", false);
    }

    public function test_dosen_pengajuan_pages_render_their_list_data(): void
    {
        $this->loginDosen();
        $this->get(route('dosen.dashboard'))
            ->assertOk()
            ->assertSee('href="'.route('pengajuan.dosen').'"', false);

        $this->get(route('pengajuan.dosen'))
            ->assertOk()
            ->assertViewIs('dosen.pengajuan.dosen')
            ->assertSee('<title>Pengajuan Dosen | DOSEN</title>', false)
            ->assertSee('role="tablist" aria-label="Status pengajuan"', false)
            ->assertSee('Cari kegiatan atau nama dosen...')
            ->assertSee('aria-label="Tahapan pengajuan"', false)
            ->assertSee('Tinjau')
            ->assertSee("Alpine.data('pengajuanDosen'", false);

        $this->get(route('pengajuan.mahasiswa.show', ['id' => 1]))->assertNotFound();
        $this->get('/verifikasi/999999')->assertNotFound();
        $this->get('/kegiatan-page')->assertRedirect('/kegiatan');
        $this->get(route('pengajuan.mahasiswa'))
            ->assertOk()
            ->assertViewIs('pengajuan.mahasiswa')
            ->assertViewHas('daftar', [])
            ->assertSee("Alpine.data('pengajuanMahasiswa'", false);
    }
}
