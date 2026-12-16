<?php

namespace Tests\Feature\Api;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotifikasiStafApiTest extends TestCase
{
    use RefreshDatabase;

    private ?int $kategoriId = null;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow('2026-11-28 12:00:00');
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function user(int $role, string $identitas = ''): User
    {
        $nama = [1 => 'admin', 2 => 'kaprodi', 3 => 'dosen', 4 => 'mahasiswa'][$role];
        DB::table('roles')->insertOrIgnore(['id_role' => $role, 'nama_role' => $nama]);

        return User::firstOrCreate(
            ['email' => $nama.$identitas.'@trk.ac.id'],
            ['id_role' => $role, 'password' => 'password', 'status' => true]
        );
    }

    private function sebagai(User $user): static
    {
        return $this->actingAs($user, 'sanctum');
    }

    /** Fixture kegiatan minimal dengan kategori sungguhan (bukan menonaktifkan foreign key). */
    private function kegiatan(?User $pengaju = null, string $judul = 'Uji Pengajuan'): int
    {
        $pengaju ??= $this->user(4);
        if ($this->kategoriId === null) {
            $jenis = DB::table('jenis_kegiatan')
                ->where('nama_jenis_kegiatan', 'Kegiatan Mahasiswa')
                ->value('id_jenis_kegiatan');
            if ($jenis === null) {
                $jenis = DB::table('jenis_kegiatan')->insertGetId([
                    'nama_jenis_kegiatan' => 'Kegiatan Mahasiswa',
                    'created_at' => now(), 'updated_at' => now(),
                ], 'id_jenis_kegiatan');
            }
            $this->kategoriId = DB::table('kategori')->insertGetId([
                'id_jenis_kegiatan' => $jenis,
                'nama_kategori' => 'Lomba Notifikasi',
                'kebutuhan' => 'surat',
                'isi_surat' => 'Template surat uji.',
                'created_at' => now(), 'updated_at' => now(),
            ], 'id_kategori');
        }

        return DB::table('kegiatan')->insertGetId([
            'id_user' => $pengaju->getKey(),
            'id_kategori' => $this->kategoriId,
            'nama_kegiatan' => $judul,
            'created_at' => now(), 'updated_at' => now(),
        ], 'id_kegiatan');
    }

    private function timeline(int $kegiatan, string $status, int $menitLalu = 1, ?User $pelaku = null, ?string $catatan = null): int
    {
        return DB::table('timeline')->insertGetId([
            'id_kegiatan' => $kegiatan,
            'status' => $status,
            'tanggal_status' => now()->subMinutes($menitLalu),
            'id_user' => $pelaku?->getKey(),
            'catatan_revisi' => $catatan,
            'created_at' => now(), 'updated_at' => now(),
        ], 'id_timeline');
    }

    private function berita(User $pemilik, string $status, string $judul = 'Berita Notifikasi'): int
    {
        return DB::table('berita')->insertGetId([
            'id_user' => $pemilik->getKey(),
            'judul_berita' => $judul,
            'isi_berita' => 'Isi berita untuk uji notifikasi.',
            'status' => $status,
            'catatan_revisi' => in_array($status, ['direvisi', 'revisi', 'ditolak']) ? 'Perbaiki judul' : null,
            'tanggal_publish' => $status === 'publish' ? now()->subMinutes(4) : null,
            'created_at' => now()->subMinutes(5),
            'updated_at' => now()->subMinutes(4),
        ], 'id_berita');
    }

    private function daftar(string $role): array
    {
        return $this->getJson('/api/v1/'.$role.'/notifikasi')->assertOk()->json('data');
    }

    public function test_endpoint_mewajibkan_token_dan_role_yang_tepat(): void
    {
        $this->getJson('/api/v1/admin/notifikasi')->assertUnauthorized();
        $this->getJson('/api/v1/kaprodi/notifikasi/jumlah')->assertUnauthorized();
        foreach ([3, 4] as $role) {
            $this->sebagai($this->user($role))->getJson('/api/v1/admin/notifikasi')->assertForbidden();
            $this->getJson('/api/v1/kaprodi/notifikasi')->assertForbidden();
        }
        $this->sebagai($this->user(2))->getJson('/api/v1/admin/notifikasi')->assertForbidden();
        $this->sebagai($this->user(1))->getJson('/api/v1/kaprodi/notifikasi')->assertForbidden();
    }

    public function test_admin_mendapat_pengajuan_baru_dan_diajukan_ulang(): void
    {
        $kegiatan = $this->kegiatan();
        $this->timeline($kegiatan, 'diajukan', 25);
        $this->timeline($kegiatan, 'direvisi', 20, $this->user(1));
        $this->timeline($kegiatan, 'diajukan', 15);

        $daftar = $this->sebagai($this->user(1))->daftar('admin');
        $this->assertSame(['Pengajuan diajukan ulang', 'Pengajuan baru masuk'], array_column($daftar, 'title'));
    }

    public function test_admin_mendapat_tiga_jenis_keputusan_kaprodi(): void
    {
        $kaprodi = $this->user(2);
        foreach (['diterima', 'direvisi', 'ditolak'] as $i => $status) {
            $kegiatan = $this->kegiatan(null, 'Kegiatan '.$status);
            $this->timeline($kegiatan, 'direview', 20 + $i * 10, $this->user(1));
            $this->timeline($kegiatan, $status, 19 + $i * 10, $kaprodi, 'Perbaiki surat');
        }
        $judul = array_column($this->sebagai($this->user(1))->daftar('admin'), 'title');
        $this->assertContains('Kaprodi menyetujui pengajuan', $judul);
        $this->assertContains('Kaprodi mengembalikan pengajuan', $judul);
        $this->assertContains('Kaprodi menolak pengajuan', $judul);
        $this->assertTrue(collect($this->daftar('admin'))->contains(fn ($item) => str_contains($item['body'], 'Catatan: Perbaiki surat')));
    }

    public function test_keputusan_admin_bukan_keputusan_kaprodi_dan_legacy_tanpa_aktor_dikenali(): void
    {
        $admin = $this->user(1);
        $adminLain = $this->user(1, 'B');

        foreach (['direvisi', 'ditolak'] as $status) {
            $kegiatan = $this->kegiatan();

            $this->timeline($kegiatan, 'direview', 30, $admin);
            $this->timeline($kegiatan, $status, 29, $adminLain);
        }

        $k1 = $this->kegiatan();
        $this->timeline($k1, 'direview', 28, $admin);
        $this->timeline($k1, 'ditolak', 27, $admin);

        $k2 = $this->kegiatan(null, 'Keputusan Lama');
        $this->timeline($k2, 'direview', 25, $admin);
        $this->timeline($k2, 'diterima', 24);

        $daftar = $this->sebagai($admin)->daftar('admin');

        $this->assertCount(1, $daftar);
        $this->assertSame('Kaprodi menyetujui pengajuan', $daftar[0]['title']);
    }

    public function test_admin_hanya_mendapat_berita_diajukan(): void
    {
        $pemilik = $this->user(4);
        foreach (['draft', 'diajukan', 'publish'] as $status) {
            $this->berita($pemilik, $status, 'Berita '.$status);
        }
        $daftar = $this->sebagai($this->user(1))->daftar('admin');
        $this->assertCount(1, $daftar);
        $this->assertSame('Berita menunggu tinjauan', $daftar[0]['title']);
    }

    public function test_kaprodi_mendapat_riwayat_direview_walau_sudah_diputuskan(): void
    {
        $kegiatan = $this->kegiatan();
        $this->timeline($kegiatan, 'diajukan', 30);
        $this->timeline($kegiatan, 'direview', 20, $this->user(1));
        $this->timeline($kegiatan, 'diterima', 10, $this->user(2));
        $daftar = $this->sebagai($this->user(2))->daftar('kaprodi');
        $this->assertCount(1, $daftar);
        $this->assertSame('Menunggu tanda tangan Anda', $daftar[0]['title']);
    }

    public function test_berita_kaprodi_dibatasi_kepemilikan_dan_status(): void
    {
        $kaprodi = $this->user(2);
        foreach (['publish', 'direvisi', 'ditolak', 'diajukan'] as $status) {
            $this->berita($kaprodi, $status, 'Berita '.$status);
        }
        $this->berita($this->user(3), 'publish', 'Berita dosen');
        $judul = array_column($this->sebagai($kaprodi)->daftar('kaprodi'), 'title');
        $this->assertEqualsCanonicalizing([
            'Berita Anda dipublikasikan', 'Berita Anda perlu direvisi', 'Berita Anda ditolak',
        ], $judul);
    }

    public function test_alias_revisi_pada_sqlite_ikut_dikenali(): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            $this->markTestSkipped('Fixture revisi khusus SQLite; enum MySQL menggunakan direvisi.');
        }
        $this->berita($this->user(2), 'revisi');
        $daftar = $this->sebagai($this->user(2))->daftar('kaprodi');
        $this->assertSame('Berita Anda perlu direvisi', $daftar[0]['title']);
    }

    public function test_kegiatan_tercatat_dan_aksi_sendiri_tidak_muncul(): void
    {
        $this->kegiatan(); // tanpa timeline
        $diterima = $this->kegiatan();
        $this->timeline($diterima, 'diterima', 11, $this->user(1)); // KegiatanAdminSimpan
        $kegiatan = $this->kegiatan();
        $this->timeline($kegiatan, 'diajukan', 10, $this->user(1));
        $kegiatan2 = $this->kegiatan();
        $this->timeline($kegiatan2, 'direview', 9, $this->user(2));
        $this->assertSame([], $this->sebagai($this->user(1))->daftar('admin'));
        $this->assertSame([], $this->sebagai($this->user(2))->daftar('kaprodi'));
    }

    public function test_item_tepat_sembilan_kunci_dan_href_relatif(): void
    {
        $this->timeline($this->kegiatan(), 'diajukan');
        $item = $this->sebagai($this->user(1))->daftar('admin')[0];
        $this->assertEqualsCanonicalizing(
            ['id', 'type', 'title', 'body', 'time', 'g', 'unread', 'href', 'waktu_iso'], array_keys($item)
        );
        $this->assertMatchesRegularExpression('/^(\/|#)/', $item['href']);
        $this->assertStringNotContainsString('http', $item['href']);
    }

    public function test_baca_satu_idempoten_dan_menurunkan_jumlah(): void
    {
        $id = $this->timeline($this->kegiatan(), 'diajukan');
        $admin = $this->sebagai($this->user(1));
        $this->assertTrue($admin->daftar('admin')[0]['unread']);
        $admin->postJson('/api/v1/admin/notifikasi/k-'.$id.'/baca')->assertOk()
            ->assertJsonPath('data.belum_dibaca', false);
        $admin->postJson('/api/v1/admin/notifikasi/k-'.$id.'/baca')->assertOk();
        $this->assertSame(1, DB::table('notifikasi_staf_dibaca')->count());
        $this->assertFalse($this->daftar('admin')[0]['unread']);
        $this->getJson('/api/v1/admin/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 0);
    }

    public function test_kejadian_lebih_dari_30_hari_tidak_unread(): void
    {
        $this->timeline($this->kegiatan(), 'diajukan', 31 * 24 * 60);
        $daftar = $this->sebagai($this->user(1))->daftar('admin');
        $this->assertCount(1, $daftar);
        $this->assertFalse($daftar[0]['unread']);
        $this->getJson('/api/v1/admin/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 0);
    }

    public function test_status_baca_terpisah_antardua_akun_admin(): void
    {
        $id = $this->timeline($this->kegiatan(), 'diajukan');
        $adminA = $this->user(1, 'A');
        $adminB = $this->user(1, 'B');
        $this->sebagai($adminA)->postJson('/api/v1/admin/notifikasi/k-'.$id.'/baca')->assertOk();
        $this->assertFalse($this->daftar('admin')[0]['unread']);
        $this->assertTrue($this->sebagai($adminB)->daftar('admin')[0]['unread']);
    }

    public function test_status_baca_admin_dan_kaprodi_terpisah(): void
    {
        $admin = $this->user(1);
        $kaprodi = $this->user(2);

        $kegiatan = $this->kegiatan();

        $idAdmin = $this->timeline($kegiatan, 'diajukan', 20);
        $idKaprodi = $this->timeline($kegiatan, 'direview', 10, $admin);

        $this->sebagai($admin)
            ->postJson('/api/v1/admin/notifikasi/k-'.$idAdmin.'/baca')
            ->assertOk();

        $this->assertFalse($this->daftar('admin')[0]['unread']);

        $this->assertTrue(
            $this->sebagai($kaprodi)->daftar('kaprodi')[0]['unread']
        );

        $this->postJson('/api/v1/kaprodi/notifikasi/k-'.$idKaprodi.'/baca')
            ->assertOk();

        $this->assertFalse($this->daftar('kaprodi')[0]['unread']);

        $this->assertDatabaseHas('notifikasi_staf_dibaca', [
            'id_user' => $admin->getKey(),
            'kunci' => 'k-'.$idAdmin,
        ]);

        $this->assertDatabaseHas('notifikasi_staf_dibaca', [
            'id_user' => $kaprodi->getKey(),
            'kunci' => 'k-'.$idKaprodi,
        ]);

        $this->assertSame(2, DB::table('notifikasi_staf_dibaca')->count());
    }

    public function test_baca_satu_menolak_id_tidak_dikenal_atau_di_luar_50(): void
    {
        $kegiatan = $this->kegiatan();
        $pertama = $this->timeline($kegiatan, 'diajukan', 200);
        for ($i = 0; $i < 50; $i++) {
            $this->timeline($kegiatan, 'diajukan', 150 - $i);
        }
        $this->sebagai($this->user(1))
            ->postJson('/api/v1/admin/notifikasi/tidak-ada/baca')->assertNotFound();
        $this->postJson('/api/v1/admin/notifikasi/k-'.$pertama.'/baca')->assertNotFound();
        $this->postJson('/api/v1/admin/notifikasi/b-123-publish/baca')->assertNotFound();
        $kaprodi = $this->user(2);
        $berita = $this->berita($kaprodi, 'publish');
        $this->postJson('/api/v1/admin/notifikasi/b-'.$berita.'-publish/baca')->assertNotFound();
    }

    public function test_baca_semua_mencakup_luar_50_tetapi_tidak_yang_lebih_dari_30_hari(): void
    {
        $kegiatan = $this->kegiatan();
        $this->timeline($kegiatan, 'diajukan', 31 * 24 * 60);
        for ($i = 0; $i < 51; $i++) {
            $this->timeline($kegiatan, 'diajukan', 100 - $i);
        }
        $this->sebagai($this->user(1));
        $this->assertCount(50, $this->daftar('admin'));
        $this->getJson('/api/v1/admin/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 50);
        $this->postJson('/api/v1/admin/notifikasi/baca-semua')->assertJsonPath('data.jumlah_ditandai', 51);
        $this->postJson('/api/v1/admin/notifikasi/baca-semua')->assertJsonPath('data.jumlah_ditandai', 0);
        $this->assertSame(51, DB::table('notifikasi_staf_dibaca')->count());
        $this->getJson('/api/v1/admin/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 0);
    }

    public function test_urut_terbaru_dulu_termaksud_saat_waktunya_sama(): void
    {
        $kegiatan = $this->kegiatan();
        $pertama = $this->timeline($kegiatan, 'diajukan', 10);
        $kedua = $this->timeline($kegiatan, 'diajukan', 10);
        $daftar = $this->sebagai($this->user(1))->daftar('admin');
        $this->assertSame(['k-'.$kedua, 'k-'.$pertama], array_column($daftar, 'id'));
    }

    public function test_jumlah_konsisten_dengan_index(): void
    {
        $this->timeline($this->kegiatan(), 'diajukan', 20);
        $this->timeline($this->kegiatan(), 'diajukan', 30);
        $this->sebagai($this->user(1));
        $dariDaftar = collect($this->daftar('admin'))->where('unread', true)->count();
        $this->getJson('/api/v1/admin/notifikasi/jumlah')
            ->assertJsonPath('data.belum_dibaca', $dariDaftar);
    }

    public function test_riwayat_lama_dan_pendahulu_tepat_tetap_diperiksa(): void
    {
        $admin = $this->user(1);
        $kaprodi = $this->user(2);
        $kegiatan = $this->kegiatan();
        // ID yang lebih tinggi tidak selalu berarti waktu yang lebih baru.
        $ulang = $this->timeline($kegiatan, 'diajukan', 10);
        $this->timeline($kegiatan, 'direvisi', 31 * 24 * 60, $admin);
        $this->timeline($kegiatan, 'diajukan', 32 * 24 * 60);

        $diterima = $this->kegiatan();
        $this->timeline($diterima, 'direview', 30, $admin);
        $keputusan = $this->timeline($diterima, 'diterima', 30, $kaprodi);

        $bukanKeputusan = $this->kegiatan();
        $this->timeline($bukanKeputusan, 'direview', 20, $admin);
        $this->timeline($bukanKeputusan, 'diajukan', 20);
        $bukan = $this->timeline($bukanKeputusan, 'ditolak', 20, $kaprodi);

        $this->sebagai($admin);
        $daftar = collect($this->daftar('admin'))->keyBy('id');
        $this->assertSame('Pengajuan diajukan ulang', $daftar['k-'.$ulang]['title']);
        $this->assertSame('Kaprodi menyetujui pengajuan', $daftar['k-'.$keputusan]['title']);
        $this->assertFalse($daftar->has('k-'.$bukan));
        $this->getJson('/api/v1/admin/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 3);
    }

    public function test_jumlah_dan_daftar_memilih_50_terbaru_gabungan_sebelum_filter_unread(): void
    {
        $pengaju = $this->user(4);
        foreach (['admin' => 1, 'kaprodi' => 2] as $peran => $role) {
            $penerima = $this->user($role);
            $kegiatan = $this->kegiatan($pengaju);
            $statusTimeline = $peran === 'admin' ? 'diajukan' : 'direview';
            $statusBerita = $peran === 'admin' ? 'diajukan' : 'publish';
            $harapan = [];
            for ($i = 0; $i < 55; $i++) {
                $id = $this->timeline($kegiatan, $statusTimeline, 2 * $i + 1, $pengaju);
                $berita = $this->berita($peran === 'admin' ? $pengaju : $penerima, $statusBerita);
                $kolomWaktu = $peran === 'admin' ? 'updated_at' : 'tanggal_publish';
                DB::table('berita')->where('id_berita', $berita)->update([
                    $kolomWaktu => now()->subMinutes(2 * $i + 2),
                ]);
                $harapan[] = 'k-'.$id;
                $harapan[] = 'b-'.$berita.'-'.$statusBerita;
                // Lebih baru, tetapi tidak boleh menghabiskan slot kandidat.
                $this->timeline($kegiatan, 'selesai', 0);
                $this->timeline($kegiatan, $statusTimeline, 0, $penerima);
                $this->berita($penerima, 'draft');
            }

            $this->sebagai($penerima);
            $this->assertSame(array_slice($harapan, 0, 50), array_column($this->daftar($peran), 'id'));
            $this->getJson('/api/v1/'.$peran.'/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 50);
            foreach (array_slice($harapan, 0, 2) as $id) {
                $this->postJson('/api/v1/'.$peran.'/notifikasi/'.$id.'/baca')->assertOk();
            }
            $this->assertSame(48, collect($this->daftar($peran))->where('unread', true)->count());
            $this->getJson('/api/v1/'.$peran.'/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 48);
            $this->postJson('/api/v1/'.$peran.'/notifikasi/baca-semua')->assertJsonPath('data.jumlah_ditandai', 108);
            $this->getJson('/api/v1/'.$peran.'/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 0);
        }
    }

    public function test_waktu_berita_fallback_dan_batas_tepat_30_hari(): void
    {
        $kaprodi = $this->user(2);
        $publish = $this->berita($kaprodi, 'publish');
        $revisi = $this->berita($kaprodi, 'direvisi');
        DB::table('berita')->where('id_berita', $publish)->update([
            'tanggal_publish' => null,
            'updated_at' => now()->subMinutes(2),
        ]);
        DB::table('berita')->where('id_berita', $revisi)->update([
            'updated_at' => null,
            'created_at' => now()->subDays(30),
        ]);
        $this->sebagai($kaprodi);
        $daftar = $this->daftar('kaprodi');
        $this->assertSame(['b-'.$publish.'-publish', 'b-'.$revisi.'-direvisi'], array_column($daftar, 'id'));
        $this->assertSame([true, false], array_column($daftar, 'unread'));
        $this->getJson('/api/v1/kaprodi/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 1);
    }

    public function test_jumlah_membatasi_query_dan_tidak_memuat_relasi_tampilan(): void
    {
        $this->timeline($this->kegiatan(), 'diajukan');
        $this->berita($this->user(4), 'diajukan');
        $this->sebagai($this->user(1));

        DB::flushQueryLog();
        DB::enableQueryLog();
        try {
            $this->getJson('/api/v1/admin/notifikasi/jumlah')->assertJsonPath('data.belum_dibaca', 2);
            $sql = collect(DB::getQueryLog())->pluck('query')->map(fn ($query) => strtolower($query));
        } finally {
            DB::disableQueryLog();
            DB::flushQueryLog();
        }

        foreach (['timeline', 'berita'] as $tabel) {
            $query = $sql->filter(fn ($q) => preg_match('/\bfrom\s+["`]?'.$tabel.'["`]?\s/i', $q));
            $this->assertCount(1, $query);
            $this->assertMatchesRegularExpression('/\blimit\s+50\s*$/', $query->first());
        }
        foreach ($sql as $query) {
            // Subquery EXISTS boleh merujuk kegiatan, tetapi tidak ada SELECT relasi tersendiri.
            $this->assertDoesNotMatchRegularExpression('/^select\s+[^()]*?\bfrom\s+["`]?(kegiatan|mahasiswa|dosen)["`]?\s/i', $query);
            $this->assertStringNotContainsString('isi_berita', $query);
            $this->assertStringNotContainsString('catatan_revisi', $query);
            $this->assertStringNotContainsString('pernah_direvisi', $query);
        }
    }

    public function test_keputusan_pengajuan_merekam_id_user_pelaku(): void
    {
        $admin = $this->user(1);
        $kaprodi = $this->user(2);
        foreach (['setujui', 'revisi', 'tolak'] as $aksi) {
            $idKegiatan = $this->kegiatan(null, 'Pengajuan admin '.$aksi);
            $this->timeline($idKegiatan, 'diajukan', 60);
            $payload = ['aksi' => $aksi];
            if ($aksi === 'setujui') {
                $payload['nomor_sk'] = 'SK/123';
            } else {
                $payload['catatan_revisi'] = 'Alasan keputusan';
            }
            $this->sebagai($admin)->postJson('/api/v1/admin/pengajuan/'.$idKegiatan.'/keputusan', $payload)
                ->assertOk();
            $this->assertSame((int) $admin->getKey(), (int) DB::table('timeline')->where('id_kegiatan', $idKegiatan)->orderByDesc('id_timeline')->value('id_user'));
        }
        Storage::fake('local');
        DB::table('prodi')->insert([
            'kode_prodi' => 'TRK', 'nama_prodi' => 'Prodi Uji', 'jenjang' => 'D4',
            'nama_kaprodi' => 'Dr. Ketua Uji', 'nip_kaprodi' => '001 222',
        ]);
        $path = 'kaprodi/tanda-tangan/uji.png';
        Storage::disk('local')->put($path, 'gambar uji');
        $kaprodi->update(['tanda_tangan_path' => $path]);
        foreach (['setujui', 'revisi', 'tolak'] as $aksi) {
            $idKegiatan = $this->kegiatan(null, 'Pengajuan kaprodi '.$aksi);
            $this->timeline($idKegiatan, 'direview', 60, $admin);
            $payload = ['aksi' => $aksi];
            if ($aksi !== 'setujui') {
                $payload['catatan_revisi'] = 'Alasan keputusan';
            }
            $this->sebagai($kaprodi)->postJson('/api/v1/kaprodi/pengajuan/'.$idKegiatan.'/keputusan', $payload)
                ->assertOk();
            $this->assertSame((int) $kaprodi->getKey(), (int) DB::table('timeline')->where('id_kegiatan', $idKegiatan)->orderByDesc('id_timeline')->value('id_user'));
        }
    }
}
