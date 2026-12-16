<?php

namespace Tests\Feature\Api;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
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
        DB::table('roles')->insertOrIgnore(['id_role' => 2, 'nama_role' => 'kaprodi']);
        $kaprodi = $this->pengguna('kaprodi');
        $kaprodi->update(['status' => true]);
        $pesan = 'PDF surat gagal dibuat atau disimpan.';
        Http::fake(['*' => Http::response(['success' => false, 'errors' => ['aksi' => [$pesan]]], 503)]);
        $this->actingAs($kaprodi)->withSession(['api_token' => 'uji'])
            ->post(route('kaprodi.pengajuan.keputusan', 123), ['aksi' => 'setujui'])
            ->assertRedirect(route('kaprodi.pengajuan.show', 123))
            ->assertSessionHasErrors(['aksi' => $pesan]);
    }

    public function test_kaprodi_can_approve_and_sign_submission(): void
    {
        $k = $this->buatPengajuan('direview', 'Kompetisi Nasional');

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
        $this->postJson(self::API.'/'.$k->id_kegiatan.'/keputusan', [
            'aksi' => 'setujui',
        ])->assertOk()
            ->assertJsonPath('data.status', 'diterima');

        $this->assertDatabaseHas('timeline', [
            'id_kegiatan' => $k->id_kegiatan,
            'status' => 'diterima',
        ]);

        // Pastikan link_dokumen tersimpan sebagai path relatif (bukan hardcoded domain lokal)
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

        // Pastikan PDF tetap bisa dirender ulang dari database meski file lokal di laptop lain tidak ada
        Storage::fake('local');
        $pdfUlang = app(SuratHasilService::class)->ambilAtauBuatPdf((int) $k->getKey());
        $this->assertNotNull($pdfUlang);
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
