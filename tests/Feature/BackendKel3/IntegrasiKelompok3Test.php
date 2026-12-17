<?php

namespace Tests\Feature\BackendKel3;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
use App\Models\AnggotaKegiatan;
use App\Models\Berita;
use App\Models\DetailKegiatan;
use App\Models\Dosen;
use App\Models\Kegiatan;
use App\Models\Mahasiswa;
use App\Models\Prestasi;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class IntegrasiKelompok3Test extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $other;

    private int $category;

    private int $field;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        $role = DB::table('roles')->insertGetId(['nama_role' => 'dosen'], 'id_role');
        $this->owner = User::create(['id_role' => $role, 'email' => 'owner@test.local', 'password' => 'password', 'status' => 1]);
        $this->other = User::create(['id_role' => $role, 'email' => 'other@test.local', 'password' => 'password', 'status' => 1]);
        Dosen::create(['id_user' => $this->owner->getKey(), 'nip' => '123456789', 'nama' => 'Pemilik']);
        $jenis = DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Dosen'], 'id_jenis_kegiatan');
        $this->category = DB::table('kategori')->insertGetId(['id_jenis_kegiatan' => $jenis, 'nama_kategori' => 'Penelitian', 'kebutuhan' => 'surat', 'isi_surat' => 'Surat untuk kegiatan'], 'id_kategori');
        $this->field = DB::table('isian_kategori')->insertGetId(['id_kategori' => $this->category, 'input' => 'tanggal_mulai', 'jenis_input' => 'tanggal', 'jumlah_isian' => 1], 'id_isian_kategori');
    }

    public function test_tanda_tangan_lama_tidak_diganti_jika_gagal_menulis_base64(): void
    {
        $this->owner->forceFill(['tanda_tangan_path' => 'tanda_tangan/lama.png'])->save();
        $kegiatan = $this->activity();
        $disk = \Mockery::mock(FilesystemAdapter::class);
        $disk->shouldReceive('put')->once()->andReturn(false);
        $disk->shouldNotReceive('delete');
        Storage::set('public', $disk);
        $this->actingAs($this->owner, 'sanctum')
            ->postJson('/api/v1/dosen/pengajuan/'.$kegiatan->getKey().'/surat/tanda-tangan', [
                'tanda_tangan_base64' => 'data:image/png;base64,'.base64_encode(UploadedFile::fake()->image('ttd.png')->get()),
            ])->assertStatus(503);
        $this->assertSame('tanda_tangan/lama.png', $this->owner->fresh()->tanda_tangan_path);
    }

    private function activity(?User $user = null): Kegiatan
    {
        return Kegiatan::create(['id_user' => ($user ?? $this->owner)->getKey(), 'id_kategori' => $this->category, 'nama_kegiatan' => 'Riset integrasi']);
    }

    private function tambahStatus(Kegiatan $k, string $status, int $minutes = 0): void
    {
        Timeline::create(['id_kegiatan' => $k->getKey(), 'status' => $status, 'tanggal_status' => now()->addMinutes($minutes)]);
    }

    public function test_daftar_dan_timeline_hanya_untuk_pembimbing_pengajuan_mahasiswa(): void
    {
        $role = DB::table('roles')->insertGetId(['nama_role' => 'mahasiswa'], 'id_role');
        $user = User::create(['id_role' => $role, 'email' => 'mhs@example.test', 'password' => 'password', 'status' => 1]);
        Mahasiswa::create(['id_user' => $user->getKey(), 'nama' => 'Mhs Uji', 'nim' => '33425001', 'tahun_masuk' => 2025]);
        $this->activity($user)->update(['dosen_pendamping' => 'Pemilik']);
        $k = $this->activity($user);
        $k->update(['dosen_pendamping' => 'Pemilik']);
        $this->tambahStatus($k, 'diajukan');
        $detail = route('pengajuan.mahasiswa.show', $k);
        $timeline = '/api/v1/dosen/pengajuan/'.$k->getKey().'/timeline';
        $this->actingAs($this->owner, 'web')->get(route('pengajuan.mahasiswa'))
            ->assertOk()->assertViewHas('daftar', fn ($data) => array_column($data, 'id') === [$k->getKey()]);
        $this->get($detail)->assertOk()->assertSee('Mhs Uji');
        $k->update(['dosen_pendamping' => null]);
        $field = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $this->category, 'input' => 'Dosen Pembimbing', 'jenis_input' => 'teks', 'jumlah_isian' => 1,
        ], 'id_isian_kategori');
        DetailKegiatan::create(['id_kegiatan' => $k->getKey(), 'id_isian_kategori' => $field, 'isian' => 'Pemilik']);
        $this->get($detail)->assertOk();
        $this->actingAs($this->owner, 'sanctum')->getJson($timeline)->assertOk();
        $this->actingAs($this->other, 'sanctum')->getJson($timeline)->assertNotFound();
        $this->actingAs($this->other, 'web')->get($detail)->assertNotFound();
        $this->get(route('pengajuan.mahasiswa'))->assertViewHas('daftar', []);
    }

    public function test_berita_tanpa_teks_tidak_bisa_diajukan_langsung_atau_dari_draft(): void
    {
        $this->actingAs($this->owner, 'sanctum');
        $url = '/api/v1/dosen/berita';
        $form = ['judul' => 'Uji', 'isi' => '<p>&nbsp;<br></p>'];
        $this->postJson($url, $form + ['status' => 'diajukan'])->assertUnprocessable()->assertJsonValidationErrors('isi_berita');
        $id = $this->postJson($url, $form + ['status' => 'draft'])->assertCreated()->json('data.id_berita');
        $this->patchJson($url.'/'.$id, ['status' => 'diajukan'])->assertUnprocessable()->assertJsonValidationErrors('isi_berita');
    }

    public function test_filter_draft_hanya_memilih_kegiatan_sendiri_tanpa_riwayat(): void
    {
        $draft = $this->activity();
        $this->activity()->update(['nama_kegiatan' => 'Seminar']);
        $this->activity($this->other);
        $this->tambahStatus($this->activity(), 'diajukan');

        $this->actingAs($this->owner, 'sanctum');
        $this->getJson('/api/v1/dosen/pengajuan?status=Draft&search=Riset')
            ->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_kegiatan', $draft->getKey())
            ->assertJsonPath('data.0.status_terkini', null)
            ->assertJsonPath('data.0.tanggal_pengajuan', null);
        $this->getJson('/api/v1/dosen/pengajuan?status=draft')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/v1/dosen/pengajuan?status=semua')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_daftar_memuat_satu_status_per_kegiatan_dan_riwayat_lengkap_tetap_di_detail(): void
    {
        $kegiatan = $this->activity();
        foreach (['diajukan', 'direvisi', 'diajukan', 'direview'] as $menit => $status) {
            $this->tambahStatus($kegiatan, $status, $menit);
        }

        $url = '/api/v1/dosen/pengajuan';
        $this->actingAs($this->owner, 'sanctum');
        $this->getJson($url)->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonMissingPath('data.0.timeline')
            ->assertJsonPath('data.0.status_terkini.status', 'direview');
        $this->getJson($url.'/'.$kegiatan->getKey().'/timeline')
            ->assertOk()->assertJsonCount(4, 'data.riwayat_tahapan');
    }

    public function test_status_dan_tanggal_daftar_konsisten_dengan_detail_setelah_pengajuan_ulang(): void
    {
        $this->freezeSecond();
        $kegiatan = $this->activity();
        $this->tambahStatus($kegiatan, 'diajukan', 1);
        $this->tambahStatus($kegiatan, 'direvisi', 2);
        $this->tambahStatus($kegiatan, 'diajukan', 3);
        // Dua keputusan pada detik yang sama mengikuti urutan id timeline.
        $this->tambahStatus($kegiatan, 'direview', 4);
        $this->tambahStatus($kegiatan, 'diterima', 4);

        $url = '/api/v1/dosen/pengajuan';
        $this->actingAs($this->owner, 'sanctum');
        $this->getJson($url.'?status=draft')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url.'?status=direview')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson($url.'?status=diterima')->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status_terkini.status', 'diterima')
            ->assertJsonPath('data.0.tanggal_pengajuan', now()->addMinute()->toJSON());

        $this->getJson($url.'/'.$kegiatan->getKey().'/timeline')->assertOk()
            ->assertJsonPath('data.status_terkini', 'diterima')
            ->assertJsonPath('data.riwayat_tahapan.0.tanggal_status', now()->addMinute()->toIso8601String())
            ->assertJsonPath('data.riwayat_tahapan.4.status', 'diterima')
            ->assertJsonPath('data.riwayat_tahapan.4.peran_peninjau', null);
    }

    public function test_form_surat_dosen_menyaring_dan_menolak_kategori_kegiatan_langsung(): void
    {
        $langsung = DB::table('kategori')->insertGetId([
            'id_jenis_kegiatan' => DB::table('kategori')->where('id_kategori', $this->category)->value('id_jenis_kegiatan'),
            'nama_kategori' => 'Kegiatan langsung',
            'kebutuhan' => 'kegiatan',
            'isi_surat' => 'Template lama',
        ], 'id_kategori');

        $this->actingAs($this->owner)->get(route('pengajuan.dosen.create'))
            ->assertOk()
            ->assertViewHas('categoriesData', fn ($items) => $items->pluck('id_kategori')->all() === [$this->category]);

        $this->post(route('pengajuan.dosen.store'), [
            'id_kategori' => $langsung,
            'title' => 'Tidak untuk ditinjau',
            'lampiran' => UploadedFile::fake()->create('proposal.pdf', 12, 'application/pdf'),
        ])->assertSessionHasErrors('id_kategori');
        $this->assertDatabaseCount('kegiatan', 0);
        $this->assertDatabaseCount('dokumen', 0);
    }

    public function test_api_pengajuan_dosen_menolak_kategori_kegiatan_meski_ada_template(): void
    {
        DB::table('kategori')->where('id_kategori', $this->category)->update(['kebutuhan' => 'kegiatan']);
        $kegiatan = $this->activity();
        $url = '/api/v1/dosen/pengajuan/'.$kegiatan->getKey();
        $this->actingAs($this->owner, 'sanctum')
            ->postJson($url.'/dokumen', ['link_dokumen' => 'https://example.org/proposal.pdf'])->assertCreated();

        foreach (['', '?status=draft', '?status=semua'] as $filter) {
            $this->getJson('/api/v1/dosen/pengajuan'.$filter)->assertOk()->assertJsonCount(0, 'data');
        }
        $this->postJson($url.'/ajukan')->assertUnprocessable()->assertJsonValidationErrors('id_kategori');
        $this->assertDatabaseMissing('timeline', ['id_kegiatan' => $kegiatan->getKey()]);
    }

    public function test_login_pengajuan_review_admin_kaprodi_sampai_unduh_surat(): void
    {
        DB::table('prodi')->insert([
            'kode_prodi' => 'TRK',
            'nama_prodi' => 'Prodi Uji',
            'jenjang' => 'D4',
            'nama_kaprodi' => 'Dr. Ketua Uji',
            'nip_kaprodi' => '001 234',
        ]);

        $token = $this->postJson('/api/v1/login', [
            'email' => $this->owner->email, 'password' => 'password', 'device_name' => 'integrasi',
        ])->assertOk()->json('data.token');
        $id = $this->withToken($token)->postJson('/api/v1/dosen/penelitian', [
            'id_kategori' => $this->category, 'nama_kegiatan' => 'Riset untuk surat',
        ])->assertCreated()->json('data.id_kegiatan');
        $url = "/api/v1/dosen/pengajuan/$id";
        $this->postJson("$url/dokumen", ['link_dokumen' => 'https://example.org/proposal.pdf'])->assertCreated();
        $this->postJson("$url/ajukan")->assertCreated()->assertJsonPath('data.status', 'diajukan');
        foreach (['admin' => 'direview', 'kaprodi' => 'diterima'] as $role => $status) {
            $reviewer = User::create([
                'id_role' => DB::table('roles')->insertGetId(['nama_role' => $role], 'id_role'),
                'email' => "$role@test.local", 'password' => 'password', 'status' => true,
            ]);
            if ($role === 'kaprodi') {
                Storage::fake('local');
                $path = 'kaprodi/tanda-tangan/uji.png';
                Storage::disk('local')->put($path, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNgYGAAAAAEAAH2FzhVAAAAAElFTkSuQmCC'));
                $reviewer->update(['tanda_tangan_path' => $path]);
            }
            $this->travel(1)->minutes();
            $this->actingAs($reviewer, 'sanctum')->postJson("/api/v1/$role/pengajuan/$id/keputusan", [
                'aksi' => 'setujui', 'nomor_sk' => 'SK/Integrasi/1', 'tanggal_sk' => now()->toDateString(),
            ])->assertOk()->assertJsonPath('data.status', $status);
        }
        $this->actingAs($this->owner, 'sanctum')->getJson("$url/timeline")
            ->assertOk()
            ->assertJsonPath('data.status_terkini', 'diterima')
            ->assertJsonPath('data.riwayat_tahapan.0.peran_peninjau', null)
            ->assertJsonPath('data.riwayat_tahapan.1.status', 'direview')
            ->assertJsonPath('data.riwayat_tahapan.1.peran_peninjau', 'Admin')
            ->assertJsonPath('data.riwayat_tahapan.2.status', 'diterima')
            ->assertJsonPath('data.riwayat_tahapan.2.peran_peninjau', 'Kaprodi');

        $asli = Storage::disk('local')->get(SuratHasilService::path($id));
        DB::table('kategori')->where('id_kategori', $this->category)->update(['isi_surat' => '']);
        // Server dosen memakai database yang sama dan storage privat yang kosong.
        Storage::fake('local');
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $pdf = $this->actingAs($this->owner, 'sanctum')->get("$url/surat/pdf-final")
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($asli, $pdf->getContent());
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
        $this->assertMatchesRegularExpression('~/Subtype\s*/Image~', $pdf->getContent());

        config(['api_client.base_url' => null]);
        $web = route('pengajuan.dosen.surat', $id);
        $surat = $this->actingAs($this->owner, 'web')->get($web)
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertSame($asli, $surat->getContent());
        $this->assertStringStartsWith('inline', $surat->headers->get('Content-Disposition'));
        $this->assertMatchesRegularExpression('~/Subtype\s*/Image~', $surat->getContent());
        $this->actingAs($this->other, 'web')->get($web)->assertNotFound();
    }

    public function test_semua_modul_baru_memerlukan_dosen_aktif(): void
    {
        foreach (['penelitian', 'pengabdian', 'dashboard', 'notifikasi', 'berita', 'pengajuan/1/dokumen'] as $path) {
            $this->getJson('/api/v1/dosen/'.$path)->assertUnauthorized();
        }
        $this->other->update(['status' => false]);
        $this->actingAs($this->other, 'sanctum')->getJson('/api/v1/dosen/dashboard')->assertForbidden();
    }

    public function test_penelitian_menyimpan_tanggal_dinamis_dan_mendukung_detail_update_delete(): void
    {
        $this->actingAs($this->owner, 'sanctum');
        $id = $this->postJson('/api/v1/dosen/penelitian', [
            'id_kategori' => $this->category, 'nama_kegiatan' => 'Riset baru', 'tanggal_mulai' => '2026-11-20',
        ])->assertCreated()->json('data.id_kegiatan');
        $this->assertDatabaseHas('kegiatan', ['id_kegiatan' => $id, 'id_user' => $this->owner->getKey()]);
        $this->assertDatabaseHas('detail_kegiatan', ['id_kegiatan' => $id, 'id_isian_kategori' => $this->field, 'isian' => '2026-11-20']);
        $this->getJson('/api/v1/dosen/penelitian/'.$id)->assertOk()
            ->assertJsonPath('data.tanggal_mulai', '2026-11-20')
            ->assertJsonPath('data.status', 'draft');
        $this->patchJson('/api/v1/dosen/penelitian/'.$id, ['nama_kegiatan' => 'Riset diubah', 'tanggal_mulai' => '2026-11-21'])->assertOk();
        $this->getJson('/api/v1/dosen/penelitian?per_page=0')->assertUnprocessable();
        $this->deleteJson('/api/v1/dosen/penelitian/'.$id)->assertOk();
        $this->assertDatabaseMissing('kegiatan', ['id_kegiatan' => $id]);
    }

    public function test_penelitian_menerima_isian_admin_dan_jawaban_berulang(): void
    {
        $judul = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $this->category,
            'input' => 'Judul Penelitian',
            'jenis_input' => 'teks',
            'aturan' => 'NOT NULL',
            'jumlah_isian' => 1,
        ], 'id_isian_kategori');
        $paragraf = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $this->category,
            'input' => 'Ringkasan Penelitian',
            'jenis_input' => 'paragraf',
            'aturan' => 'NOT NULL',
            'jumlah_isian' => 1,
        ], 'id_isian_kategori');
        $kataKunci = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $this->category,
            'input' => 'Kata Kunci',
            'jenis_input' => 'teks',
            'jumlah_isian' => 0,
        ], 'id_isian_kategori');

        $id = $this->actingAs($this->owner, 'sanctum')->postJson('/api/v1/dosen/penelitian', [
            'id_kategori' => $this->category,
            'nama_kegiatan' => 'Riset dinamis',
            'detail' => [
                'Judul Penelitian' => 'Riset dinamis',
                'Ringkasan Penelitian' => 'Penelitian ini membahas kecerdasan buatan.',
                'Kata Kunci' => ['kecerdasan buatan', 'pendidikan'],
            ],
        ])->assertCreated()->json('data.id_kegiatan');

        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $id,
            'id_isian_kategori' => $judul,
            'isian' => 'Riset dinamis',
        ]);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $id,
            'id_isian_kategori' => $paragraf,
            'isian' => 'Penelitian ini membahas kecerdasan buatan.',
        ]);
        $this->assertDatabaseCount('detail_kegiatan', 4);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $id,
            'id_isian_kategori' => $kataKunci,
            'isian' => 'kecerdasan buatan',
        ]);
        $this->assertDatabaseHas('detail_kegiatan', [
            'id_kegiatan' => $id,
            'id_isian_kategori' => $kataKunci,
            'isian' => 'pendidikan',
        ]);
    }

    public function test_penelitian_memetakan_isian_master_sk_nomor_dan_dana(): void
    {
        $skim = DB::table('skim')->insertGetId(['nama_skim' => 'Penelitian Dasar'], 'id_skim');
        $kelompok = DB::table('kelompok_bidang')->insertGetId([
            'nama_kelompok_bidang' => 'Teknologi Informasi',
        ], 'id_kelompok_bidang');
        Dosen::create(['id_user' => $this->other->getKey(), 'nip' => '987654321', 'nama' => 'Dosen lain']);
        $sebelumnya = $this->activity($this->other);
        DB::table('isian_kategori')->where('id_isian_kategori', $this->field)->update(['input' => 'Tanggal mulai']);
        $fields = ['Tanggal mulai' => $this->field];
        foreach ([
            ['Nama Kegiatan', 'teks'],
            ['Afiliasi', 'teks'],
            ['Tahun penyelenggaraan', 'angka'],
            ['Tanggal selesai', 'tanggal'],
            ['Skim', 'skim'],
            ['Ranah', 'ranah'],
            ['Kelompok bidang', 'kelompok_bidang'],
            ['Penelitian sebelumnya', 'penelitian_sebelumnya'],
            ['Tahun pelaksanaan ke-', 'angka'],
            ['Lama kegiatan', 'angka'],
            ['Lokasi', 'teks'],
            ['Mitra', 'teks'],
            ['Nomor SK penugasan', 'teks'],
            ['Tanggal SK penugasan', 'tanggal'],
            ['Dana DIKTI', 'rupiah'],
            ['Dana perguruan tinggi', 'rupiah'],
            ['Dana institusi lain', 'rupiah'],
            ['In kind', 'teks'],
        ] as [$input, $type]) {
            $fields[$input] = DB::table('isian_kategori')->insertGetId([
                'id_kategori' => $this->category,
                'input' => $input,
                'jenis_input' => $type,
                'jumlah_isian' => 1,
            ], 'id_isian_kategori');
        }

        $id = $this->actingAs($this->owner, 'sanctum')->postJson('/api/v1/dosen/penelitian', [
            'id_kategori' => $this->category,
            'nama_kegiatan' => 'Riset master',
            'penyelenggara' => 'Universitas Contoh',
            'tahun_penyelenggaraan' => '2026',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-12-30',
            'detail' => [
                'Nama Kegiatan' => 'Riset master',
                'Skim' => 'Penelitian Dasar',
                'Ranah' => 'Penelitian Dasar',
                'Kelompok bidang' => 'Teknologi Informasi',
                'Penelitian sebelumnya' => (string) $sebelumnya->getKey(),
                'Tahun pelaksanaan ke-' => '2',
                'Lama kegiatan' => '3',
                'Lokasi' => 'Bandung',
                'Mitra' => 'Mitra Riset',
                'Nomor SK penugasan' => 'SK/RISET/2026/1',
                'Tanggal SK penugasan' => '2026-02-01',
                'Dana DIKTI' => 'Rp 12.500.000',
                'Dana perguruan tinggi' => 'Rp 2.000.000',
                'Dana institusi lain' => 'Rp 500.000',
                'In kind' => 'Perangkat laboratorium',
            ],
        ])->assertCreated()->json('data.id_kegiatan');

        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $id,
            'id_skim' => $skim,
            'id_kelompok_bidang' => $kelompok,
            'nomor_sk' => 'SK/RISET/2026/1',
            'tanggal_sk' => '2026-02-01 00:00:00',
        ]);
        foreach ([
            'Nama Kegiatan' => 'Riset master',
            'Afiliasi' => 'Universitas Contoh',
            'Tahun penyelenggaraan' => '2026',
            'Tanggal mulai' => '2026-01-01',
            'Tanggal selesai' => '2026-12-30',
            'Skim' => 'Penelitian Dasar',
            'Ranah' => 'Penelitian Dasar',
            'Kelompok bidang' => 'Teknologi Informasi',
            'Penelitian sebelumnya' => (string) $sebelumnya->getKey(),
            'Tahun pelaksanaan ke-' => '2',
            'Lama kegiatan' => '3',
            'Lokasi' => 'Bandung',
            'Mitra' => 'Mitra Riset',
            'Nomor SK penugasan' => 'SK/RISET/2026/1',
            'Tanggal SK penugasan' => '2026-02-01',
            'Dana DIKTI' => '12500000',
            'Dana perguruan tinggi' => '2000000',
            'Dana institusi lain' => '500000',
            'In kind' => 'Perangkat laboratorium',
        ] as $input => $value) {
            $this->assertDatabaseHas('detail_kegiatan', [
                'id_kegiatan' => $id,
                'id_isian_kategori' => $fields[$input],
                'isian' => $value,
            ]);
        }
    }

    public function test_definisi_isian_kategori_penelitian_dapat_dimuat_untuk_form(): void
    {
        DB::table('isian_kategori')->where('id_isian_kategori', $this->field)->update(['aturan' => 'NOT NULL']);

        $this->actingAs($this->owner, 'sanctum')
            ->getJson('/api/v1/dosen/kategori/'.$this->category.'/isian')
            ->assertOk()
            ->assertJsonPath('data.kategori.id_kategori', $this->category)
            ->assertJsonPath('data.isian.0.id_isian_kategori', $this->field)
            ->assertJsonPath('data.isian.0.input', 'tanggal_mulai')
            ->assertJsonPath('data.isian.0.wajib', true);
    }

    public function test_penelitian_menolak_kategori_pengabdian_dan_akses_silang(): void
    {
        $k = $this->activity();
        $this->actingAs($this->other, 'sanctum');
        foreach (['get', 'patch', 'delete'] as $method) {
            $this->{$method.'Json'}('/api/v1/dosen/penelitian/'.$k->getKey(), [])->assertNotFound();
        }
        $this->actingAs($this->owner, 'sanctum')->postJson('/api/v1/dosen/pengabdian', [
            'id_kategori' => $this->category, 'nama_kegiatan' => 'Salah modul',
        ])->assertUnprocessable();
        $this->getJson('/api/v1/dosen/pengabdian/'.$k->getKey())->assertNotFound();
    }

    public function test_penelitian_menolak_isian_kategori_lain_tanpa_menyimpan_data_parsial(): void
    {
        $jenis = DB::table('jenis_kegiatan')->where('nama_jenis_kegiatan', 'Kegiatan Dosen')->value('id_jenis_kegiatan');
        $kategoriLain = DB::table('kategori')->insertGetId([
            'id_jenis_kegiatan' => $jenis,
            'nama_kategori' => 'Pengabdian',
            'isi_surat' => 'Surat pengabdian',
        ], 'id_kategori');
        $isianLain = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $kategoriLain,
            'input' => 'mitra',
            'jenis_input' => 'teks',
            'jumlah_isian' => 1,
        ], 'id_isian_kategori');

        $this->actingAs($this->owner, 'sanctum')->postJson('/api/v1/dosen/penelitian', [
            'id_kategori' => $this->category,
            'nama_kegiatan' => 'Riset dengan isian salah',
            'detail' => [['id_isian_kategori' => $isianLain, 'isian' => 'Mitra']],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('kegiatan', 0);
        $this->assertDatabaseCount('detail_kegiatan', 0);
    }

    public function test_penelitian_mendukung_filter_tahun_status_dan_validasi_filter(): void
    {
        $draft = $this->activity();
        DetailKegiatan::create([
            'id_kegiatan' => $draft->getKey(),
            'id_isian_kategori' => $this->field,
            'isian' => '2026-11-20',
        ]);

        $diajukan = $this->activity();
        DetailKegiatan::create([
            'id_kegiatan' => $diajukan->getKey(),
            'id_isian_kategori' => $this->field,
            'isian' => '2025-11-20',
        ]);
        $this->tambahStatus($diajukan, 'diajukan');

        $this->actingAs($this->owner, 'sanctum');
        $this->getJson('/api/v1/dosen/penelitian?tahun=2026&status=draft')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id_kegiatan', $draft->getKey())
            ->assertJsonPath('data.0.status', 'draft');
        $this->getJson('/api/v1/dosen/penelitian?tahun=2025&status=diajukan')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.status', 'diajukan');
        $this->getJson('/api/v1/dosen/penelitian?tahun=invalid')->assertUnprocessable();
        $this->getJson('/api/v1/dosen/penelitian?status=review')->assertUnprocessable();
    }

    public function test_pengajuan_menolak_isian_wajib_yang_belum_lengkap(): void
    {
        DB::table('isian_kategori')
            ->where('id_isian_kategori', $this->field)
            ->update(['aturan' => 'NOT NULL']);
        $k = $this->activity();

        $this->actingAs($this->owner, 'sanctum');
        $this->postJson('/api/v1/dosen/pengajuan/'.$k->getKey().'/ajukan')
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['isian.tanggal_mulai']);

        DetailKegiatan::create([
            'id_kegiatan' => $k->getKey(),
            'id_isian_kategori' => $this->field,
            'isian' => '2026-11-20',
        ]);
        $this->postJson('/api/v1/dosen/kegiatan/'.$k->getKey().'/dokumen', [
            'file_path' => 'https://example.test/proposal.pdf',
        ])->assertCreated();
        $this->postJson('/api/v1/dosen/pengajuan/'.$k->getKey().'/ajukan')
            ->assertCreated();
    }

    public function test_payload_form_lama_memakai_kategori_dan_lampiran_yang_sama(): void
    {
        $id = $this->actingAs($this->owner, 'sanctum')->postJson('/api/v1/dosen/penelitian', [
            'kategori' => 'Penelitian', 'nama_kegiatan' => 'Form lama',
            'detail' => ['tanggal_mulai' => '2026-11-20'],
            'dokumen' => [['nama' => 'Proposal', 'jenis' => 'Proposal', 'tautan' => 'https://example.test/proposal.pdf']],
        ])->assertCreated()->json('data.id_kegiatan');
        $this->assertDatabaseHas('dokumen', ['id_kegiatan' => $id, 'nama_file' => 'Proposal']);
    }

    public function test_anggota_bisa_membaca_tetapi_tidak_menghapus_penelitian_pemilik(): void
    {
        $k = $this->activity();
        AnggotaKegiatan::create(['id_kegiatan' => $k->getKey(), 'id_user' => $this->other->getKey(), 'peran' => 'anggota']);
        $this->actingAs($this->other, 'sanctum')->getJson('/api/v1/dosen/penelitian/'.$k->getKey())->assertOk();
        $this->patchJson('/api/v1/dosen/penelitian/'.$k->getKey(), ['nama_kegiatan' => 'Tidak boleh'])->assertForbidden();
        $this->deleteJson('/api/v1/dosen/penelitian/'.$k->getKey())->assertForbidden();
        $this->tambahStatus($k, 'diterima');
        $this->actingAs($this->owner, 'sanctum')->patchJson('/api/v1/dosen/penelitian/'.$k->getKey(), ['nama_kegiatan' => 'Tidak boleh'])->assertForbidden();
        $this->deleteJson('/api/v1/dosen/penelitian/'.$k->getKey())->assertForbidden();
    }

    public function test_lampiran_terhubung_ke_pengajuan_dan_dapat_diajukan_ulang(): void
    {
        $k = $this->activity();
        $url = '/api/v1/dosen/pengajuan/'.$k->getKey().'/dokumen';
        $this->actingAs($this->owner, 'sanctum');
        $id = $this->postJson($url, ['jenis_dokumen' => 'Proposal', 'files' => [UploadedFile::fake()->create('proposal.pdf', 20, 'application/pdf')]])
            ->assertCreated()->json('data.0.id_dokumen');
        $this->getJson($url)->assertOk()->assertJsonPath('data.0.id_kegiatan', $k->getKey());
        $this->assertDatabaseHas('dokumen', ['id_dokumen' => $id, 'id_kegiatan' => $k->getKey()]);
        $this->postJson('/api/v1/dosen/pengajuan/'.$k->getKey().'/ajukan')->assertCreated();
        $this->deleteJson($url.'/'.$id)->assertForbidden();
        $this->tambahStatus($k, 'direvisi', 1);
        $this->travel(2)->minutes();
        $this->postJson($url, ['nama_file' => 'Revisi', 'file_path' => 'https://example.test/revisi.pdf', 'ajukan_kembali' => true])->assertCreated();
        $this->assertDatabaseCount('timeline', 3);
        $this->actingAs($this->other, 'sanctum')->getJson($url)->assertNotFound();
        $this->postJson($url, ['file_path' => 'https://example.test/wrong'])->assertNotFound();
        $this->deleteJson($url.'/'.$id)->assertNotFound();
    }

    public function test_dokumen_menolak_detail_kegiatan_lain_dan_menghapus_lampiran_draft(): void
    {
        $k = $this->activity();
        $other = $this->activity($this->other);
        $detail = DetailKegiatan::create(['id_kegiatan' => $other->getKey(), 'id_isian_kategori' => $this->field, 'isian' => '2026-11-22']);
        $url = '/api/v1/dosen/kegiatan/'.$k->getKey().'/dokumen';
        $this->actingAs($this->owner, 'sanctum')->postJson($url, ['file_path' => 'https://example.test/test', 'id_detail_kegiatan' => $detail->getKey()])->assertUnprocessable();
        $this->assertDatabaseCount('dokumen', 0);
        $id = $this->postJson($url, ['file_path' => 'https://example.test/test'])->assertCreated()->json('data.0.id_dokumen');
        $this->deleteJson($url.'/'.$id)->assertOk();
        $this->assertDatabaseCount('dokumen', 0);
        $this->postJson($url, ['file_path' => 'javascript:alert(1)'])->assertUnprocessable();
    }

    public function test_surat_belum_terbit_dan_kepemilikan_diperiksa(): void
    {
        $k = $this->activity();
        $url = '/api/v1/dosen/pengajuan/'.$k->getKey().'/surat';
        $this->actingAs($this->owner, 'sanctum')->getJson($url)->assertNotFound();
        $k->update(['nomor_sk' => 'SK/2026/1', 'tanggal_sk' => '2026-11-22']);
        $this->tambahStatus($k, 'diterima');
        $this->getJson($url)->assertOk()->assertJsonPath('data.nomor_sk', 'SK/2026/1');
        $this->actingAs($this->other, 'sanctum')->getJson($url)->assertNotFound();
    }

    public function test_dashboard_membaca_status_terakhir_dan_notifikasi_terbatas_pemilik(): void
    {
        $k = $this->activity();
        $this->tambahStatus($k, 'diajukan');
        $this->tambahStatus($k, 'diterima', 1);
        $this->tambahStatus($this->activity($this->other), 'direvisi', 2);
        $this->actingAs($this->owner, 'sanctum')->getJson('/api/v1/dosen/dashboard')->assertOk()
            ->assertJsonPath('data.ringkasan.total_kegiatan', 1)->assertJsonPath('data.ringkasan.pengajuan_menunggu', 0);
        $this->getJson('/api/v1/dosen/notifikasi')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.status', 'diterima');
        $this->get('/dosen/dashboard')->assertOk();
    }

    public function test_penelitian_form_anggota_dan_validasi_dokumen(): void
    {
        $this->actingAs($this->owner, 'web');
        $this->get('/dosen/kegiatan/create')->assertOk()->assertSee('pesanValidasi');
        $input = [
            'id_kategori' => $this->category, 'nama_kegiatan' => 'Kegiatan tim',
            'anggota' => [1 => ['id_user' => $this->other->getKey()]],
            'dokumen' => [['nama' => 'Proposal', 'jenis' => 'Proposal', 'tautan' => 'tautan tidak valid']],
        ];
        $url = '/api/v1/dosen/penelitian';
        $this->postJson($url, $input)->assertUnprocessable()->assertJsonValidationErrors('dokumen.0.tautan');
        $input['dokumen'][0]['tautan'] = 'https://example.org/proposal.pdf';
        $id = $this->postJson($url, $input)->assertCreated()->json('data.id_kegiatan');
        $this->assertDatabaseHas('anggota_kegiatan', ['id_kegiatan' => $id, 'id_user' => $this->other->getKey()]);
    }

    public function test_urut_berita_diterapkan_sebelum_paginasi(): void
    {
        $this->actingAs($this->owner, 'web');
        $url = '/api/v1/dosen/berita';
        foreach (range(1, 11) as $i) {
            $this->postJson($url, ['judul' => sprintf('Judul %02d', $i), 'status' => 'draft',
                'id_kategori' => $i === 1 ? $this->category : null])->assertCreated();
        }
        $this->getJson($url.'?urut=judul&arah=asc&page=2')->assertOk()
            ->assertJsonPath('meta.total', 11)->assertJsonPath('data.0.judul_berita', 'Judul 11');
        $this->getJson($url.'?urut=kategori&arah=desc&search=Judul')->assertOk()
            ->assertJsonPath('data.0.judul_berita', 'Judul 01');
        $this->getJson($url.'?urut=status&arah=asc&status=draft')->assertOk()->assertJsonPath('meta.total', 11);
    }

    public function test_opsi_prestasi_dosen_sesuai_validasi_simpan(): void
    {
        $kategori = DB::table('kategori')->insertGetId([
            'id_jenis_kegiatan' => DB::table('kategori')->where('id_kategori', $this->category)->value('id_jenis_kegiatan'),
            'nama_kategori' => 'Kegiatan langsung', 'kebutuhan' => 'kegiatan',
        ], 'id_kategori');
        $langsung = $this->activity();
        $langsung->forceFill(['id_kategori' => $kategori])->save();
        $this->activity($this->other)->forceFill(['id_kategori' => $kategori])->save();
        $this->activity(); // Draf surat.
        $diterima = $this->activity();
        $this->tambahStatus($diterima, 'diterima');
        $selesai = $this->activity();
        $this->tambahStatus($selesai, 'selesai');
        $this->tambahStatus($this->activity(), 'diajukan');

        $opsi = $this->actingAs($this->owner, 'sanctum')->getJson('/api/v1/dosen/prestasi/opsi')
            ->assertOk()->json('data.kegiatan');
        $this->assertEqualsCanonicalizing([$langsung->getKey(), $diterima->getKey(), $selesai->getKey()], array_column($opsi, 'id'));
        $prestasi = Prestasi::create([
            'id_kegiatan' => $langsung->getKey(), 'id_user' => $this->owner->getKey(), 'created_by' => $this->owner->getKey(),
            'penyelenggara' => 'Prodi', 'lokasi' => 'Semarang', 'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-02', 'bentuk_partisipasi' => 'individu',
            'nama_lomba' => 'Lomba Riset', 'jenis_prestasi' => 'akademik', 'capaian' => 'Juara 1',
        ]);
        $this->assertSame($langsung->getKey(), $prestasi->id_kegiatan);
    }

    public function test_form_berita_dosen_menyimpan_dan_mengajukan_ulang_id_yang_sama(): void
    {
        $this->actingAs($this->owner, 'web');
        $base = '/api/v1/dosen/berita';
        $prestasi = Prestasi::create([
            'id_user' => $this->owner->getKey(), 'created_by' => $this->owner->getKey(),
            'penyelenggara' => 'Prodi', 'lokasi' => 'Semarang', 'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-11-01', 'tanggal_selesai' => '2026-11-02', 'bentuk_partisipasi' => 'individu',
            'nama_lomba' => 'Lomba Riset', 'jenis_prestasi' => 'akademik', 'capaian' => 'Juara 1',
        ]);
        $this->getJson("$base/opsi")->assertOk()->assertJsonPath('data.prestasi.0.id_prestasi', $prestasi->getKey());
        $form = ['judul' => 'Draf riset', 'isi' => '', 'status' => 'draft', 'id_prestasi' => $prestasi->getKey()];
        $id = $this->post($base, $form, ['Accept' => 'application/json'])->assertCreated()->json('data.id_berita');
        $url = "$base/$id";
        $this->getJson($url)->assertOk()->assertJsonPath('data.sampul_url', null);
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=');
        $this->post($url, ['_method' => 'PATCH', 'foto' => UploadedFile::fake()->createWithContent('sampul.png', $png)],
            ['Accept' => 'application/json'])->assertOk();
        $sampul = route('berita.sampul', ['berita' => $id], false);
        $this->getJson($url)->assertOk()->assertJsonPath('data.sampul_url', $sampul)
            ->assertJsonPath('data.id_prestasi', $prestasi->getKey());
        $this->get($sampul)->assertOk()->assertContent($png);
        $this->get("/berita/$id/edit")->assertOk()->assertSee("formBerita($id)", false)
            ->assertSee('Ganti sampul')->assertSee('Batalkan pilihan');
        $form = array_merge($form, ['_method' => 'PATCH', 'isi' => 'Isi berita baru', 'judul' => 'Judul baru']);
        $this->post($url, $form)->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.judul_berita', 'Judul baru')->assertJsonPath('data.isi_berita', 'Isi berita baru');
        $this->get($sampul)->assertOk()->assertContent($png);
        $form['status'] = 'diajukan';
        $this->post($url, $form)->assertOk();
        $admin = User::factory()->create(['status' => true, 'id_role' => DB::table('roles')->insertGetId(['nama_role' => 'admin'], 'id_role')]);
        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/berita/$id/tinjau", ['aksi' => 'revisi', 'catatan_revisi' => 'Perjelas capaian'])->assertOk();
        app('auth')->forgetGuards();
        $this->actingAs($this->owner, 'web')->getJson($url)->assertOk()->assertJsonPath('data.catatan_revisi', 'Perjelas capaian');
        $form['isi'] = 'Capaian telah diperjelas';
        $form['sampul'] = UploadedFile::fake()->image('revisi.jpg', 40, 30);
        $revisi = $form['sampul']->get();
        $this->post($url, $form)->assertOk();
        $this->getJson($url)->assertOk()->assertJsonPath('data.status', 'diajukan')->assertJsonPath('data.isi_berita', $form['isi']);
        $this->get($sampul)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertContent($revisi);
        $this->assertDatabaseCount('berita', 1);
        $this->assertDatabaseHas('berita', ['id_berita' => $id, 'id_prestasi' => $prestasi->getKey(), 'sampul' => null, 'tanggal_publish' => null]);
        $this->actingAs($admin, 'sanctum')->patchJson("/api/v1/berita/$id/tinjau", ['aksi' => 'terima'])->assertOk();
        app('auth')->forgetGuards();
        $this->getJson('/api/v1/berita')->assertOk()->assertJsonPath('data.0.sampul_url', $sampul);
        $this->getJson("/api/v1/berita/$id")->assertOk()->assertJsonPath('data.sampul_url', $sampul);
        $this->get($sampul)->assertOk()->assertContent($revisi);
    }

    public function test_sampul_draf_dosen_tersimpan_sejak_dibuat_dan_tidak_terganti_jika_file_tidak_valid(): void
    {
        $this->actingAs($this->owner, 'web');
        $base = '/api/v1/dosen/berita';
        $foto = UploadedFile::fake()->image('sampul.jpg');
        $isi = $foto->get();
        $id = $this->post($base, ['judul' => 'Inovasi', 'status' => 'draft', 'sampul' => $foto],
            ['Accept' => 'application/json'])->assertCreated()->json('data.id_berita');
        $url = route('berita.sampul', ['berita' => $id], false);
        $this->get($url)->assertOk()->assertContent($isi);
        $this->post("$base/$id", ['_method' => 'PATCH', 'sampul' => UploadedFile::fake()->image('besar.jpg')->size(2049)],
            ['Accept' => 'application/json'])->assertUnprocessable()->assertJsonValidationErrors('sampul');
        $this->get($url)->assertOk()->assertContent($isi);
        $this->actingAs($this->other, 'web')->get($url)->assertNotFound();
    }

    public function test_berita_draft_dapat_diubah_dan_diajukan_tanpa_menerbitkan_sendiri(): void
    {
        $this->actingAs($this->owner, 'sanctum');
        $input = ['judul_berita' => 'Berita riset', 'isi_berita' => 'Hasil kegiatan'];
        $id = $this->postJson('/api/v1/dosen/berita', $input)->assertCreated()->json('data.id_berita');
        $url = '/api/v1/dosen/berita/'.$id;
        $this->patchJson($url, ['judul_berita' => 'Revisi judul'])->assertOk()->assertJsonPath('data.judul_berita', 'Revisi judul');
        $this->patchJson($url, ['status' => 'publish'])->assertUnprocessable();
        $this->actingAs($this->other, 'sanctum')->getJson($url)->assertNotFound();
        $this->deleteJson($url)->assertNotFound();
        $this->actingAs($this->owner, 'sanctum')->patchJson($url, ['status' => 'diajukan'])->assertOk();
        $this->patchJson($url, ['judul_berita' => 'Ubah sesudah kirim'])->assertForbidden();
        $this->assertNull(Berita::findOrFail($id)->tanggal_publish);
        $admin = User::factory()->create(['status' => true, 'id_role' => DB::table('roles')->insertGetId(['nama_role' => 'admin'], 'id_role')]);
        $review = "/api/v1/berita/$id/tinjau";
        $this->actingAs($admin, 'sanctum')->patchJson($review, ['aksi' => 'revisi', 'catatan_revisi' => 'Perjelas judul'])->assertOk();
        $this->actingAs($this->owner, 'sanctum')->getJson($url)->assertOk()->assertJsonPath('data.status', 'direvisi');
        $this->patchJson($url, ['status' => 'diajukan', 'judul_berita' => 'Judul diperjelas'])->assertOk();
        $this->actingAs($admin, 'sanctum')->patchJson($review, ['aksi' => 'terima'])->assertOk();
        $this->actingAs($this->owner, 'sanctum')->getJson($url)->assertOk()->assertJsonPath('data.status', 'publish');
    }
}
