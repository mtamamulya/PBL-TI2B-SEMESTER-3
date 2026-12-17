<?php

namespace Tests\Feature\Api;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
use App\Models\DetailKegiatan;
use App\Models\IsianKategori;
use App\Models\JenisKegiatan;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\Mahasiswa;
use App\Models\Timeline;
use App\Models\User;
use App\Repositories\KetuaProdi;
use App\Repositories\SuratPersetujuanStore;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PengajuanKaprodiApiTest extends TestCase
{
    use RefreshDatabase;

    private const API = '/api/v1/kaprodi/pengajuan';

    private static int $urut = 0;

    private function pengguna(string $role): User
    {
        $id = DB::table('roles')->where('nama_role', $role)->value('id_role')
            ?? DB::table('roles')->insertGetId(['nama_role' => $role], 'id_role');

        return User::create([
            'id_role' => $id,
            'email' => uniqid().'@test.local',
            'password' => 'password',
        ]);
    }

    private function sebagai(string $role = 'kaprodi'): static
    {
        return $this->actingAs($this->pengguna($role), 'sanctum');
    }

    private function buatPengajuan(string $status = 'direview', string $nama = 'Lomba Gemastik'): Kegiatan
    {
        self::$urut++;
        $nomor = str_pad((string) self::$urut, 4, '0', STR_PAD_LEFT);

        $jenis = JenisKegiatan::firstOrCreate(['nama_jenis_kegiatan' => 'Kegiatan Mahasiswa']);
        $kategori = Kategori::updateOrCreate(
            ['id_jenis_kegiatan' => $jenis->id_jenis_kegiatan, 'nama_kategori' => 'Lomba'],
            ['kebutuhan' => 'surat', 'isi_surat' => 'Surat tugas [NOMOR_SURAT]', 'lampiran_peserta' => false]
        );

        $mhs = $this->pengguna('mahasiswa');
        Mahasiswa::create(['id_user' => $mhs->id_user, 'nim' => '33424'.$nomor, 'nama' => 'Mahasiswa '.$nomor, 'tahun_masuk' => 2024]);

        $k = Kegiatan::create([
            'id_kategori' => $kategori->id_kategori,
            'id_user' => $mhs->id_user,
            'nama_kegiatan' => $nama,
            'nomor_sk' => $status !== 'diajukan' ? '010/SK/2026' : null,
            'tanggal_sk' => $status !== 'diajukan' ? '2026-11-16' : null,
        ]);

        if ($status !== 'diajukan') {
            Timeline::create([
                'id_kegiatan' => $k->id_kegiatan,
                'status' => 'direview',
                'tanggal_status' => now()->subMinutes(2),
            ]);
        }

        if ($status !== 'direview') {
            Timeline::create([
                'id_kegiatan' => $k->id_kegiatan,
                'status' => $status,
                'tanggal_status' => now()->subMinute(),
            ]);
        }

        return $k;
    }

    public function test_api_requires_kaprodi_role(): void
    {
        $k = $this->buatPengajuan('direview');

        $this->getJson(self::API)->assertUnauthorized();
        $this->sebagai('admin')->getJson(self::API)->assertForbidden();
        $this->sebagai('mahasiswa')->getJson(self::API.'/'.$k->id_kegiatan)->assertForbidden();
        $this->sebagai('admin')->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', ['aksi' => 'setujui'])->assertForbidden();
    }

    public function test_index_only_shows_submissions_sent_by_admin(): void
    {
        $this->buatPengajuan('diajukan', 'Belum Diperiksa Admin');
        $this->buatPengajuan('direview', 'Menunggu TTD Kaprodi');
        $this->buatPengajuan('diterima', 'Sudah Disetujui Kaprodi');

        $this->sebagai()->getJson(self::API)
            ->assertOk()
            ->assertJsonPath('meta.total', 2);

        $this->sebagai()->getJson(self::API.'?status=menunggu')
            ->assertOk()
            ->assertJsonPath('meta.total', 1)
            ->assertJsonPath('data.0.nama_kegiatan', 'Menunggu TTD Kaprodi');
    }

    public function test_template_kosong_membatalkan_persetujuan(): void
    {
        $k = $this->buatPengajuan();
        $k->kategori->update(['isi_surat' => '']);
        $this->sebagai()->postJson(self::API.'/'.$k->getKey().'/keputusan', ['aksi' => 'setujui'])
            ->assertUnprocessable()->assertJsonValidationErrors('aksi');
        $this->assertSame('direview', $k->fresh()->statusTerkini->status);
        $this->assertDatabaseMissing('tanda_tangan_surat', ['id_kegiatan' => $k->getKey()]);
    }

    public function test_gd_tidak_aktif_mencegah_persetujuan(): void
    {
        $k = $this->buatPengajuan('direview', 'Uji GD');
        if (extension_loaded('gd')) {
            $this->partialMock(SuratHasilService::class)->shouldReceive('gdTersedia')->once()->andReturn(false);
        }
        $res = $this->sebagai()->postJson(self::API.'/'.$k->getKey().'/keputusan', ['aksi' => 'setujui']);
        $res->assertStatus(503)->assertJsonValidationErrors('aksi');
        $this->assertStringContainsString('GD', $res->json('errors.aksi.0'));
        $this->assertSame('direview', $k->fresh()->statusTerkini->status);
        $this->assertDatabaseMissing('tanda_tangan_surat', ['id_kegiatan' => $k->getKey()]);
    }

    public static function kegagalanPdf(): array
    {
        return ['render' => [false], 'simpan' => [true]];
    }

    #[DataProvider('kegagalanPdf')]
    public function test_pdf_gagal_membatalkan_persetujuan_dan_tanda_tangan(bool $gagalSimpan): void
    {
        $k = $this->buatPengajuan('direview', 'Uji PDF');
        $kaprodi = $this->pengguna('kaprodi');
        Storage::fake('local');
        $path = 'kaprodi/tanda-tangan/uji.png';
        Storage::disk('local')->put($path, 'uji');
        $kaprodi->update(['tanda_tangan_path' => $path]);
        DB::table('prodi')->insert([
            'kode_prodi' => 'TRK', 'nama_prodi' => 'Prodi Uji', 'jenjang' => 'D4',
            'nama_kaprodi' => 'Dr. Ketua Uji', 'nip_kaprodi' => '001 222',
        ]);
        if ($gagalSimpan) {
            Pdf::shouldReceive('loadView->setPaper->output')->andReturn('%PDF-1.4');
            $disk = \Mockery::mock(Storage::disk('local'))->makePartial();
            $disk->shouldReceive('put')->once()->with(SuratHasilService::path($k->getKey()), '%PDF-1.4')->andReturn(false);
            Storage::set('local', $disk);
        } else {
            Pdf::shouldReceive('loadView')->once()->andThrow(new \RuntimeException('detail internal PDF'));
        }
        $res = $this->actingAs($kaprodi, 'sanctum')->postJson(self::API.'/'.$k->getKey().'/keputusan', ['aksi' => 'setujui']);
        $res->assertStatus(503)->assertJsonValidationErrors('aksi')->assertDontSee('detail internal PDF');
        $this->assertSame('direview', $k->fresh()->statusTerkini->status);
        $this->assertDatabaseMissing('tanda_tangan_surat', ['id_kegiatan' => $k->getKey()]);
        $this->assertDatabaseMissing('dokumen', ['id_kegiatan' => $k->getKey()]);
        Storage::disk('local')->assertMissing(SuratHasilService::path($k->getKey()));
    }

    public function test_kegagalan_pdf_kembali_ke_banner_tinjau(): void
    {
        // Http::fake hanya menangani permintaan HTTP, bukan pemanggilan rute internal.
        config(['api_client.base_url' => 'https://uji.invalid/api/v1']);
        DB::table('roles')->insertOrIgnore(['id_role' => 2, 'nama_role' => 'kaprodi']);
        $kaprodi = $this->pengguna('kaprodi');
        $kaprodi->update(['status' => true]);
        $pesan = 'PDF surat gagal dibuat atau disimpan.';
        Http::preventStrayRequests();
        Http::fake(['https://uji.invalid/api/v1/kaprodi/pengajuan/123/keputusan' => Http::response([
            'success' => false, 'errors' => ['aksi' => [$pesan]],
        ], 503)]);
        $this->actingAs($kaprodi)->withSession(['api_token' => 'uji'])
            ->post(route('kaprodi.pengajuan.keputusan', 123), ['aksi' => 'setujui'])
            ->assertRedirect(route('kaprodi.pengajuan.show', 123))
            ->assertSessionHasErrors(['aksi' => $pesan]);
        Http::assertSentCount(1);
    }

    public function test_pratinjau_admin_dan_kaprodi_memakai_tanggal_indonesia(): void
    {
        Storage::fake('local');
        config(['api_client.base_url' => 'https://uji.invalid/api/v1']);
        Http::fake(['*' => Http::response(['data' => [
            'tanggal_mulai' => '2026-12-25', 'tanggal_sk' => '2026-12-16',
            'template_surat' => '[TANGGAL] / [JADWAL_UJI] / [TANGGAL_SURAT]',
            'isian' => [
                ['input' => 'Tanggal', 'jenis_input' => 'tanggal', 'isian' => '2026-12-25'],
                ['input' => 'Jadwal Uji', 'jenis_input' => 'tanggal', 'isian' => '2027-01-04'],
            ],
        ]])]);
        foreach ([1 => 'admin', 2 => 'kaprodi'] as $id => $role) {
            DB::table('roles')->insertOrIgnore(['id_role' => $id, 'nama_role' => $role]);
            $user = $this->pengguna($role);
            $user->update(['status' => true]);
            $this->actingAs($user)->withSession(['api_token' => 'uji'])
                ->get(route($role.'.pengajuan.show', 123))->assertOk()
                ->assertSee('25 Desember 2026 / 4 Januari 2027 / 16 Desember 2026');
        }
    }

    public function test_kaprodi_can_approve_and_sign_submission(): void
    {
        // Middleware mahasiswa memakai id_role 4 untuk halaman cetak.
        DB::table('roles')->insert(['id_role' => 4, 'nama_role' => 'mahasiswa']);
        $k = $this->buatPengajuan('direview', 'Kompetisi Nasional');
        $k->kategori->update(['isi_surat' => 'Surat tugas [NOMOR_SURAT] pada [TANGGAL], uji [JADWAL_UJI]']);
        foreach (['Tanggal' => '2026-12-25', 'Jadwal Uji' => '2027-01-04'] as $label => $nilai) {
            $field = IsianKategori::create(['id_kategori' => $k->id_kategori, 'input' => $label, 'jenis_input' => 'tanggal']);
            DetailKegiatan::create(['id_kegiatan' => $k->getKey(), 'id_isian_kategori' => $field->getKey(), 'isian' => $nilai]);
        }
        $teksPdf = null;
        view()->composer('surat.hasil-pdf', function ($view) use (&$teksPdf) {
            $teksPdf = $view->getData()['isiSurat'];
        });

        Storage::fake('local');
        $kaprodi = $this->pengguna('kaprodi');
        $this->actingAs($kaprodi, 'sanctum')->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', [
            'aksi' => 'setujui',
        ])->assertUnprocessable()->assertJsonValidationErrors('tanda_tangan');
        $this->assertSame('direview', $k->fresh()->statusTerkini->status);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNgYGAAAAAEAAH2FzhVAAAAAElFTkSuQmCC');
        $path = 'kaprodi/tanda-tangan/uji.png';
        Storage::disk('local')->put($path, $png);
        $kaprodi->update(['tanda_tangan_path' => $path]);
        $this->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', [
            'aksi' => 'setujui',
        ])->assertUnprocessable()->assertJsonValidationErrors('nama_kaprodi');
        $this->assertSame('direview', $k->fresh()->statusTerkini->status);

        DB::table('prodi')->insert([
            'kode_prodi' => 'TRK', 'nama_prodi' => 'Prodi Uji', 'jenjang' => 'D4',
            'nama_kaprodi' => 'Dr. Ketua Uji', 'nip_kaprodi' => '001 222',
        ]);
        $this->getJson(self::API.'/'.$k->id_kegiatan)->assertOk()
            ->assertJsonPath('data.penandatangan.nama', 'Dr. Ketua Uji');
        $nomorLama = $k->nomor_sk;
        $this->actingAs($this->pengguna('admin'), 'sanctum')
            ->putJson('/api/v1/admin/pengajuan/'.$k->id_kegiatan.'/nomor-surat', ['nomor_sk' => '013/KOREKSI/2026'])
            ->assertOk();
        $this->actingAs($kaprodi, 'sanctum')->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', [
            'aksi' => 'setujui',
            'nomor_sk_pratinjau' => $nomorLama,
        ])->assertConflict()->assertJsonPath('message', 'Nomor surat sudah dikoreksi Admin. Periksa pratinjau terbaru sebelum menandatangani.');
        $this->assertSame('direview', $k->fresh()->statusTerkini->status);
        $this->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', [
            'aksi' => 'setujui',
            'nomor_sk_pratinjau' => '013/KOREKSI/2026',
        ])->assertOk()
            ->assertJsonPath('data.status', 'diterima');

        $this->assertDatabaseHas('timeline', [
            'id_kegiatan' => $k->id_kegiatan,
            'status' => 'diterima',
        ]);

        // Pastikan link_dokumen tersimpan sebagai path relatif (bukan hardcoded domain lokal)
        $this->assertStringContainsString('pada 25 Desember 2026, uji 4 Januari 2027', $teksPdf);
        $this->assertStringContainsString('013/KOREKSI/2026', $teksPdf);
        $dokumenSurat = $k->fresh()->dokumen()->first();
        $this->assertNotNull($dokumenSurat);
        $this->assertSame('/surat-hasil/'.$dokumenSurat->getKey(), $dokumenSurat->link_dokumen);

        $snap = app(SuratPersetujuanStore::class)->find((string) $k->getKey());
        $this->assertCount(2, $snap['kaprodi']);
        $this->assertSame('Dr. Ketua Uji', $snap['kaprodi']['nama']);
        $this->assertSame('001 222', $snap['kaprodi']['nip']);
        KetuaProdi::simpan(['nama_kaprodi' => 'Ketua Baru', 'nip_kaprodi' => '003']);
        $this->assertNull($kaprodi->fresh()->tanda_tangan_path);
        $this->getJson(self::API.'/'.$k->id_kegiatan)->assertOk()
            ->assertJsonPath('data.penandatangan.nama', 'Dr. Ketua Uji')
            ->assertJsonPath('data.penandatangan.nip', '001 222');
        Storage::disk('local')->delete($path);
        $this->assertSame($png, app(SuratPersetujuanStore::class)->gambar((string) $k->getKey(), $snap));

        $asli = Storage::disk('local')->get(SuratHasilService::path($k->getKey()));
        $k->kategori->update(['isi_surat' => 'Template pengganti']);
        Storage::fake('local');
        $pdfUlang = app(SuratHasilService::class)->ambilPdf((int) $k->getKey());
        $this->assertSame($asli, $pdfUlang);
        $this->assertSame($asli, $this->actingAs($k->user, 'web')
            ->get(route('pengajuan.surat', $k))->assertOk()->getContent());
        DB::table('tanda_tangan_surat')->where('id_kegiatan', $k->getKey())->update(['pdf_sha256' => str_repeat('0', 64)]);
        $this->assertNull(app(SuratHasilService::class)->ambilPdf($k->getKey()));
        $this->assertStringStartsWith('%PDF-', $pdfUlang);

        // Tidak bisa disetujui ulang jika sudah diterima
        $this->sebagai()->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', [
            'aksi' => 'setujui',
        ])->assertStatus(409);
    }

    public function test_impor_arsip_asli_tidak_menimpa_surat_dan_tetap_terbaca_di_server_lain(): void
    {
        Storage::fake('local');
        $id = (string) $this->buatPengajuan('diterima')->getKey();
        $store = app(SuratPersetujuanStore::class);
        $this->artisan('surat:impor-ttd', ['id' => $id])->assertFailed();
        $this->assertDatabaseMissing('tanda_tangan_surat', ['id_kegiatan' => $id]);

        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAIAAACQd1PeAAAADElEQVR4nGNgYGAAAAAEAAH2FzhVAAAAAElFTkSuQmCC');
        $path = "surat/tanda-tangan/{$id}-asli.png";
        Storage::disk('local')->put($path, $png);
        Storage::disk('local')->put("surat/persetujuan/{$id}.json", json_encode([
            'tanda_tangan_path' => $path,
            'ditandatangani_pada' => now()->subMinute()->toIso8601String(),
            'kaprodi' => ['nama' => 'Kaprodi Uji', 'nip' => '-'],
        ]));
        $this->artisan('surat:impor-ttd', ['id' => $id])->assertSuccessful();
        Storage::fake('local');
        $this->artisan('surat:impor-ttd', ['id' => $id])->assertSuccessful();
        $snap = $store->find($id);
        $this->assertSame($png, $store->gambar($id, $snap));
        $this->assertSame('Kaprodi Uji', $snap['kaprodi']['nama']);
    }

    public function test_kaprodi_revision_returns_submission_to_admin_and_clears_sk(): void
    {
        $k = $this->buatPengajuan('direview', 'Workshop UI');

        $this->sebagai()->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', [
            'aksi' => 'revisi',
            'catatan_revisi' => 'Perbaiki tanggal pelaksanaan pada surat.',
        ])->assertOk()
            ->assertJsonPath('data.status', 'direvisi')
            ->assertJsonPath('data.nomor_sk', null);

        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $k->id_kegiatan,
            'nomor_sk' => null,
        ]);

        $this->sebagai('admin')->postJson('/api/v1/admin/pengajuan/'.$k->getKey().'/keputusan', [
            'aksi' => 'setujui', 'nomor_sk' => 'SK/REVISI',
        ])->assertOk()->assertJsonPath('data.status', 'direview')->assertJsonPath('data.aksi_admin', []);
    }

    public function test_surat_tanpa_template_dapat_disorot_sebelum_paginasi_dan_dibuka(): void
    {
        $k = $this->buatPengajuan('direview', 'Tanpa template');
        $this->buatPengajuan('direview', 'Pengajuan terbaru');
        Kategori::where('id_kategori', $k->id_kategori)->update(['isi_surat' => '']);

        $this->sebagai()->getJson(self::API.'?per_page=1&sorot='.$k->getKey())
            ->assertOk()->assertJsonPath('data.0.id_kegiatan', $k->getKey());
        $this->sebagai()->getJson(self::API.'/'.$k->getKey())->assertOk();
    }

    public function test_kegiatan_langsung_tidak_masuk_pengajuan_kaprodi(): void
    {
        $k = $this->buatPengajuan('direview', 'Magang Tanpa Surat');
        Kategori::where('id_kategori', $k->id_kategori)->update(['kebutuhan' => 'kegiatan']);

        $this->sebagai()->getJson(self::API)->assertOk()->assertJsonPath('meta.total', 0);
        $this->sebagai()->getJson(self::API.'/'.$k->id_kegiatan)->assertNotFound();
    }
}
