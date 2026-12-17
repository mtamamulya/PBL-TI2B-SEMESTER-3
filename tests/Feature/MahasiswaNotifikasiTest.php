<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\JenisKegiatan;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\Prestasi;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MahasiswaNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        DB::table('roles')->insertOrIgnore([
            ['id_role' => 1, 'nama_role' => 'admin'],
            ['id_role' => 3, 'nama_role' => 'dosen'],
            ['id_role' => 4, 'nama_role' => 'mahasiswa'],
        ]);
    }

    private function user(int $role, string $email): User
    {
        return User::create([
            'id_role' => $role,
            'email' => $email,
            'password' => 'password',
            'status' => true,
        ]);
    }

    private function kegiatan(User $pemilik, string $nama, string $kebutuhan = 'surat'): Kegiatan
    {
        $jenis = JenisKegiatan::firstOrCreate(['nama_jenis_kegiatan' => 'Kegiatan Mahasiswa']);
        $kategori = Kategori::firstOrCreate(
            [
                'id_jenis_kegiatan' => $jenis->getKey(),
                'nama_kategori' => 'Kegiatan '.$kebutuhan,
            ],
            ['kebutuhan' => $kebutuhan]
        );

        return Kegiatan::create([
            'id_kategori' => $kategori->getKey(),
            'id_user' => $pemilik->getKey(),
            'nama_kegiatan' => $nama,
        ]);
    }

    private function tambahStatus(Kegiatan $kegiatan, string $status, ?string $catatan = null): Timeline
    {
        return Timeline::create([
            'id_kegiatan' => $kegiatan->getKey(),
            'status' => $status,
            'tanggal_status' => now(),
            'catatan_revisi' => $catatan,
        ]);
    }

    public function test_student_gets_team_tags_status_feedback_and_staff_announcements(): void
    {
        $mahasiswa = $this->user(4, 'student@example.test');
        $pemilikTim = $this->user(4, 'team-owner@example.test');
        $dosen = $this->user(3, 'lecturer@example.test');
        $admin = $this->user(1, 'admin@example.test');

        $kegiatanTim = $this->kegiatan($pemilikTim, 'Kuliah Tamu Teknologi');
        DB::table('anggota_kegiatan')->insert([
            'id_kegiatan' => $kegiatanTim->getKey(),
            'id_user' => $mahasiswa->getKey(),
            'peran' => 'anggota',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $tag = $this->tambahStatus($kegiatanTim, 'diajukan');

        $kegiatanSendiri = $this->kegiatan($mahasiswa, 'Lomba Robotika');
        $feedback = $this->tambahStatus($kegiatanSendiri, 'direvisi', 'Mohon lengkapi bukti kegiatan.');

        $private = $this->kegiatan($pemilikTim, 'Kegiatan milik mahasiswa lain');
        $privateTimeline = $this->tambahStatus($private, 'diterima');

        Berita::create([
            'id_user' => $dosen->getKey(),
            'judul_berita' => 'Informasi Kuliah Tamu',
            'isi_berita' => 'Kuliah tamu akan berlangsung pada hari Jumat.',
            'status' => 'publish',
            'tanggal_publish' => now(),
        ]);
        Berita::create([
            'id_user' => $admin->getKey(),
            'judul_berita' => 'Pengumuman Admin',
            'isi_berita' => 'Informasi kegiatan untuk mahasiswa.',
            'status' => 'publish',
            'tanggal_publish' => now(),
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.notifikasi'))
            ->assertOk()
            ->assertSee('Anda ditambahkan ke kegiatan')
            ->assertSee('Pengajuan perlu direvisi')
            ->assertSee('Mohon lengkapi bukti kegiatan.')
            ->assertSee('Informasi Kuliah Tamu')
            ->assertSee('Pengumuman Admin')
            ->assertSee("Alpine.data('notifikasi'", false)
            ->assertSee('Pengajuan')
            ->assertSee('Tim')
            ->assertSee('Sistem')
            ->assertSee("['kegiatan', 'Kegiatan']", false)
            ->assertSee("['berita', 'Berita']", false)
            ->assertSee("n.type === 'berita' || n.type === 'sistem'", false)
            ->assertSee('student-notification-filters', false)
            ->assertSee('flex w-full min-w-0 flex-nowrap gap-2 overflow-x-auto overscroll-x-contain pb-2', false)
            ->assertSee('shrink-0 whitespace-nowrap', false)
            ->assertSee('text-sm font-medium leading-5 tracking-[-0.15px]', false)
            ->assertSee('mahasiswaNotifBell')
            ->assertSee('bg-blue-100 text-brand')
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('Kegiatan milik mahasiswa lain')
            ->assertViewHas('notifikasi', function (array $notifikasi) use ($tag, $feedback): bool {
                $items = collect($notifikasi);

                return $items->count() === 4
                    && $items->contains(fn (array $item) => $item['id'] === 'k-'.$tag->getKey() && $item['type'] === 'tim' && $item['unread'])
                    && $items->contains(fn (array $item) => $item['id'] === 'k-'.$feedback->getKey() && $item['type'] === 'pengajuan' && $item['unread'])
                    && $items->where('type', 'sistem')->count() === 2;
            });

        $this->post(route('mahasiswa.notifikasi.baca', ['kunci' => 'k-'.$privateTimeline->getKey()]))
            ->assertNotFound();
    }

    public function test_activity_history_creation_tagging_edits_and_deletes_are_persistently_notified(): void
    {
        $pemilik = $this->user(4, 'activity-owner@example.test');
        $anggota = $this->user(4, 'activity-member@example.test');
        $kategori = $this->kegiatan($pemilik, 'Seed kategori kegiatan', 'kegiatan')->id_kategori;

        $created = $this->actingAs($pemilik)
            ->postJson('/api/v1/pengajuan-mahasiswa', [
                'id_kategori' => $kategori,
                'nama_kegiatan' => 'Kegiatan Riwayat Baru',
                'participation' => 'Tim',
                'member_ids' => [$anggota->getKey()],
                'tanpa_timeline' => true,
            ])
            ->assertCreated()
            ->json('data.id_kegiatan');

        $this->assertDatabaseMissing('timeline', ['id_kegiatan' => $created]);
        $this->assertDatabaseHas('notifikasi_mahasiswa', [
            'id_user' => $pemilik->getKey(),
            'sumber' => 'kegiatan',
            'id_sumber' => $created,
            'aksi' => 'ditambahkan',
            'judul' => 'Kegiatan ditambahkan ke riwayat',
        ]);
        $tagEvent = DB::table('notifikasi_mahasiswa')
            ->where('id_user', $anggota->getKey())
            ->where('id_sumber', $created)
            ->where('aksi', 'ditambahkan')
            ->first();
        $this->assertNotNull($tagEvent);

        $this->actingAs($anggota)
            ->get(route('mahasiswa.notifikasi'))
            ->assertOk()
            ->assertViewHas('notifikasi', fn (array $items): bool => collect($items)->contains(
                fn (array $item): bool => $item['id'] === 'e-'.$tagEvent->id_notifikasi_mahasiswa
                    && $item['title'] === 'Anda ditambahkan ke kegiatan'
                    && $item['type'] === 'tim'
            ));

        $this->actingAs($pemilik)
            ->putJson('/api/v1/pengajuan-mahasiswa/'.$created, [
                'id_kategori' => $kategori,
                'nama_kegiatan' => 'Kegiatan Riwayat Diperbarui',
            ])
            ->assertOk();

        $this->assertDatabaseHas('notifikasi_mahasiswa', [
            'id_user' => $anggota->getKey(),
            'sumber' => 'kegiatan',
            'id_sumber' => $created,
            'aksi' => 'diperbarui',
            'judul' => 'Kegiatan diperbarui',
        ]);

        $this->actingAs($pemilik)
            ->deleteJson('/api/v1/pengajuan-mahasiswa/'.$created)
            ->assertOk();

        $this->assertDatabaseHas('notifikasi_mahasiswa', [
            'id_user' => $anggota->getKey(),
            'sumber' => 'kegiatan',
            'id_sumber' => $created,
            'aksi' => 'dihapus',
            'judul' => 'Kegiatan dihapus',
        ]);

        $this->actingAs($anggota)
            ->get(route('mahasiswa.notifikasi'))
            ->assertOk()
            ->assertSee('Kegiatan dihapus')
            ->assertSee('Kegiatan Riwayat Diperbarui');
    }

    public function test_student_can_mark_notifications_read_and_mark_all_read(): void
    {
        $mahasiswa = $this->user(4, 'student@example.test');
        $kegiatan = $this->kegiatan($mahasiswa, 'Kegiatan Revisi');
        $timeline = $this->tambahStatus($kegiatan, 'direvisi', 'Perbaiki dokumen.');

        $this->actingAs($mahasiswa)
            ->post(route('mahasiswa.notifikasi.baca', ['kunci' => 'k-'.$timeline->getKey()]))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('notifikasi_staf_dibaca', [
            'id_user' => $mahasiswa->getKey(),
            'kunci' => 'k-'.$timeline->getKey(),
        ]);

        Berita::create([
            'id_user' => $this->user(3, 'lecturer@example.test')->getKey(),
            'judul_berita' => 'Jadwal Kuliah Tamu',
            'isi_berita' => 'Informasi jadwal.',
            'status' => 'publish',
            'tanggal_publish' => now(),
        ]);

        $this->post(route('mahasiswa.notifikasi.baca-semua'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseCount('notifikasi_staf_dibaca', 2);
        $this->get(route('mahasiswa.notifikasi'))
            ->assertOk()
            ->assertViewHas('notifikasi', fn (array $notifikasi): bool => collect($notifikasi)->every(fn (array $item) => ! $item['unread']));
    }

    public function test_tagged_student_receives_prestasi_notification_and_can_mark_it_read(): void
    {
        $pemilik = $this->user(4, 'prestasi-owner@example.test');
        $mahasiswa = $this->user(4, 'prestasi-member@example.test');
        $prestasi = Prestasi::create([
            'id_user' => $pemilik->getKey(),
            'created_by' => $pemilik->getKey(),
            'capaian' => 'Juara 1',
            'jenis_prestasi' => 'akademik',
            'nama_lomba' => 'Kompetisi Tim',
            'penyelenggara' => 'Politeknik Negeri',
            'lokasi' => 'Semarang',
            'tingkat_kejuaraan' => 'nasional',
            'tanggal_mulai' => '2026-01-01',
            'tanggal_selesai' => '2026-01-02',
            'bentuk_partisipasi' => 'tim',
        ]);
        DB::table('anggota_kegiatan')->insert([
            'id_prestasi' => $prestasi->getKey(),
            'id_user' => $mahasiswa->getKey(),
            'peran' => 'anggota',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $response = $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.notifikasi'))
            ->assertOk();
        $notifikasi = collect($response->viewData('notifikasi'))->firstWhere('id', 'p-'.$prestasi->getKey());

        $this->assertNotNull($notifikasi);
        $this->assertSame('tim', $notifikasi['type']);
        $this->assertSame('Anda ditambahkan ke prestasi', $notifikasi['title']);
        $this->assertSame(route('mahasiswa.prestasi', ['detail' => $prestasi->getKey()], false), $notifikasi['href']);
        $this->assertTrue($notifikasi['unread']);

        $this->get($notifikasi['href'])
            ->assertOk()
            ->assertViewHas('prestasiDetailId', $prestasi->getKey())
            ->assertViewHas('prestasi', fn ($prestasiList): bool => $prestasiList->contains(
                fn (array $item): bool => $item['id'] === $prestasi->getKey()
                    && $item['ditag']
                    && ! $item['bisaUbah']
            ));

        $this->post(route('mahasiswa.notifikasi.baca-semua'))
            ->assertOk()
            ->assertJsonPath('ok', true);
        $this->assertDatabaseHas('notifikasi_staf_dibaca', [
            'id_user' => $mahasiswa->getKey(),
            'kunci' => 'p-'.$prestasi->getKey(),
        ]);

        $this->post(route('mahasiswa.notifikasi.baca', ['kunci' => 'p-'.$prestasi->getKey()]))
            ->assertOk()
            ->assertJsonPath('ok', true);
    }

    public function test_student_notification_api_lists_and_marks_notifications_read(): void
    {
        $mahasiswa = $this->user(4, 'notification-api@example.test');
        $kegiatan = $this->kegiatan($mahasiswa, 'Kegiatan API');
        $pertama = $this->tambahStatus($kegiatan, 'diajukan');
        $kedua = $this->tambahStatus($kegiatan, 'direvisi', 'Perbaiki lampiran.');
        $token = $mahasiswa->createToken('notification-test')->plainTextToken;

        $this->getJson('/api/v1/mahasiswa/notifikasi')
            ->assertUnauthorized();

        $this->withToken($token)
            ->getJson('/api/v1/mahasiswa/notifikasi')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.0.id', 'k-'.$kedua->getKey())
            ->assertJsonPath('data.0.unread', true)
            ->assertJsonPath('data.0.body', 'Pengajuan "Kegiatan API" dikembalikan untuk diperbaiki. Catatan: Perbaiki lampiran.');

        $this->withToken($token)
            ->getJson('/api/v1/mahasiswa/notifikasi/ringkasan')
            ->assertOk()
            ->assertJsonPath('data.jumlah_belum_dibaca', 2)
            ->assertJsonPath('data.terbaru.id', 'k-'.$kedua->getKey());

        $this->withToken($token)
            ->postJson('/api/v1/mahasiswa/notifikasi/k-'.$kedua->getKey().'/baca')
            ->assertOk()
            ->assertJsonPath('data.belum_dibaca', false);

        $this->withToken($token)
            ->postJson('/api/v1/mahasiswa/notifikasi/baca-semua')
            ->assertOk()
            ->assertJsonPath('data.jumlah_ditandai', 2);

        $this->assertDatabaseHas('notifikasi_staf_dibaca', [
            'id_user' => $mahasiswa->getKey(),
            'kunci' => 'k-'.$pertama->getKey(),
        ]);
        $this->assertDatabaseHas('notifikasi_staf_dibaca', [
            'id_user' => $mahasiswa->getKey(),
            'kunci' => 'k-'.$kedua->getKey(),
        ]);

        $dosen = $this->user(3, 'notification-api-dosen@example.test');
        $this->actingAs($dosen, 'sanctum')
            ->getJson('/api/v1/mahasiswa/notifikasi')
            ->assertForbidden();
    }

    public function test_student_notification_summary_returns_latest_item_and_unread_count(): void
    {
        $mahasiswa = $this->user(4, 'summary-student@example.test');
        $kegiatan = $this->kegiatan($mahasiswa, 'Ringkasan notifikasi');
        $timeline = $this->tambahStatus($kegiatan, 'direvisi');

        $this->actingAs($mahasiswa)
            ->getJson(route('mahasiswa.notifikasi.ringkasan'))
            ->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('data.jumlah_belum_dibaca', 1)
            ->assertJsonPath('data.terbaru.id', 'k-'.$timeline->getKey())
            ->assertJsonPath('data.terbaru.type', 'pengajuan')
            ->assertJsonPath('data.terbaru.unread', true);
    }

    public function test_activity_history_and_application_notifications_have_distinct_types_and_targets(): void
    {
        $mahasiswa = $this->user(4, 'activity-source-student@example.test');
        $riwayat = $this->kegiatan($mahasiswa, 'Kegiatan dari menu Kegiatan', 'kegiatan');
        DB::table('kategori')->where('id_kategori', $riwayat->id_kategori)->update(['kebutuhan' => 'kegiatan']);
        $timeline = $this->tambahStatus($riwayat, 'diajukan');

        $response = $this->actingAs($mahasiswa)->get(route('mahasiswa.notifikasi'))->assertOk();
        $item = collect($response->viewData('notifikasi'))->firstWhere('id', 'k-'.$timeline->getKey());

        $this->assertSame('kegiatan', $item['type']);
        $this->assertSame(route('kegiatan.show', $riwayat->getKey(), false), $item['href']);
    }

    public function test_tagged_student_notification_opens_read_only_activity_history(): void
    {
        $pemilik = $this->user(4, 'activity-owner@example.test');
        $teman = $this->user(4, 'tagged-student@example.test');
        $kegiatan = $this->kegiatan($pemilik, 'Kegiatan Tim');
        $tanggalMulai = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $kegiatan->id_kategori,
            'input' => 'Tanggal',
            'jenis_input' => 'tanggal',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_isian_kategori');
        $penyelenggara = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $kegiatan->id_kategori,
            'input' => 'Tempat Magang',
            'jenis_input' => 'teks',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_isian_kategori');
        $lokasi = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $kegiatan->id_kategori,
            'input' => 'Lokasi',
            'jenis_input' => 'teks',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_isian_kategori');
        $kegiatan->detail()->createMany([
            ['id_isian_kategori' => $tanggalMulai, 'isian' => '2026-12-01'],
            ['id_isian_kategori' => $penyelenggara, 'isian' => 'Politeknik Negeri'],
            ['id_isian_kategori' => $lokasi, 'isian' => 'Rumah Daryl'],
        ]);
        DB::table('anggota_kegiatan')->insert([
            'id_kegiatan' => $kegiatan->getKey(),
            'id_user' => $teman->getKey(),
            'peran' => 'anggota',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $timeline = $this->tambahStatus($kegiatan, 'diajukan');

        $this->actingAs($teman);
        $notificationResponse = $this->get(route('mahasiswa.notifikasi'))->assertOk();
        $notification = collect($notificationResponse->viewData('notifikasi'))
            ->firstWhere('id', 'k-'.$timeline->getKey());

        $this->assertSame('tim', $notification['type']);
        $this->assertSame(route('kegiatan.show', $kegiatan->getKey(), false), $notification['href']);
        $this->get($notification['href'])
            ->assertOk()
            ->assertSee('Riwayat Kegiatan')
            ->assertSee('Kegiatan Tim')
            ->assertSee('Diajukan')
            ->assertSee('1 Desember 2026')
            ->assertSee('Politeknik Negeri')
            ->assertSee('Rumah Daryl')
            ->assertDontSee('Edit pengajuan')
            ->assertDontSee('Hapus pengajuan')
            ->assertDontSee('Edit kegiatan');

        $this->get(route('kegiatan.index'))
            ->assertOk()
            ->assertViewHas('allActivities', function ($activities) use ($kegiatan): bool {
                $activity = $activities->firstWhere('id', 'kegiatan-'.$kegiatan->getKey());

                return $activity !== null
                    && $activity['peran'] === 'Anggota'
                    && $activity['editable'] === false
                    && $activity['raw_date'] === '2026-12-01'
                    && $activity['penyelenggara'] === 'Politeknik Negeri'
                    && $activity['lokasi'] === 'Rumah Daryl'
                    && $activity['edit_url'] === null
                    && $activity['detail_url'] === route('kegiatan.show', $kegiatan->getKey());
            });
        $this->get(route('pengajuan.index'))
            ->assertOk()
            ->assertViewHas('all', fn ($submissions): bool => $submissions->isEmpty());

        $this->get(route('kegiatan.edit', $kegiatan->getKey()))->assertNotFound();
        $this->put(route('kegiatan.update', $kegiatan->getKey()), ['nama_kegiatan' => 'Diubah'])->assertNotFound();
        $this->delete(route('pengajuan.destroy', $kegiatan->getKey()))->assertNotFound();
        $this->assertDatabaseHas('kegiatan', [
            'id_kegiatan' => $kegiatan->getKey(),
            'nama_kegiatan' => 'Kegiatan Tim',
        ]);
    }

    public function test_activity_location_is_used_when_no_organizer_was_submitted(): void
    {
        $mahasiswa = $this->user(4, 'activity-with-location@example.test');
        $kegiatan = $this->kegiatan($mahasiswa, 'Kegiatan dengan lokasi saja');
        $tanggal = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $kegiatan->id_kategori,
            'input' => 'Tanggal',
            'jenis_input' => 'tanggal',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_isian_kategori');
        $lokasi = DB::table('isian_kategori')->insertGetId([
            'id_kategori' => $kegiatan->id_kategori,
            'input' => 'Lokasi',
            'jenis_input' => 'teks',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_isian_kategori');
        $kegiatan->detail()->createMany([
            ['id_isian_kategori' => $tanggal, 'isian' => '2026-12-18'],
            ['id_isian_kategori' => $lokasi, 'isian' => 'Rumah Daryl'],
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('kegiatan.show', $kegiatan->getKey()))
            ->assertOk()
            ->assertSee('18 Desember 2026')
            ->assertSee('Penyelenggara')
            ->assertSee('Rumah Daryl')
            ->assertDontSee('<dt class="text-sm text-gray-500">Lokasi</dt>', false);
    }

    public function test_activity_list_opens_result_document_through_student_surat_route(): void
    {
        $mahasiswa = $this->user(4, 'activity-surat-link@example.test');
        $kegiatan = $this->kegiatan($mahasiswa, 'Kegiatan dengan surat hasil');
        $suratHasil = DB::table('jenis_dokumen')->insertGetId([
            'nama_jenis_dokumen' => 'Surat Hasil',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_jenis_dokumen');
        $lampiran = DB::table('jenis_dokumen')->insertGetId([
            'nama_jenis_dokumen' => 'Lampiran',
            'created_at' => now(),
            'updated_at' => now(),
        ], 'id_jenis_dokumen');
        $kegiatan->dokumen()->createMany([
            [
                'id_jenis_dokumen' => $suratHasil,
                'nama_file' => 'Surat Persetujuan.pdf',
                'tipe_dokumen' => 'application/pdf',
                'link_dokumen' => '/surat-hasil/123',
                'is_lampiran' => false,
            ],
            [
                'id_jenis_dokumen' => $lampiran,
                'nama_file' => 'Lampiran.pdf',
                'tipe_dokumen' => 'application/pdf',
                'link_dokumen' => 'dokumen/lampiran.pdf',
                'is_lampiran' => false,
            ],
        ]);

        $this->actingAs($mahasiswa)
            ->get(route('kegiatan.index'))
            ->assertOk()
            ->assertViewHas('allActivities', function ($activities) use ($kegiatan): bool {
                $activity = $activities->firstWhere('id', 'kegiatan-'.$kegiatan->getKey());
                if ($activity === null) {
                    return false;
                }

                $documents = collect($activity['documents']);
                $surat = $documents->firstWhere('name', 'Surat Persetujuan.pdf');
                $lampiran = $documents->firstWhere('name', 'Lampiran.pdf');
                if (! is_array($surat) || ! is_array($lampiran)) {
                    return false;
                }

                return $surat['url'] === route('pengajuan.surat', $kegiatan->getKey())
                    && $lampiran['url'] === Storage::disk('public')->url('dokumen/lampiran.pdf');
            });
    }

    public function test_student_notifications_group_older_items_by_calendar_date(): void
    {
        $mahasiswa = $this->user(4, 'dated-student@example.test');
        $today = $this->tambahStatus($this->kegiatan($mahasiswa, 'Notifikasi hari ini'), 'diajukan');
        $olderTime = now()->subDays(3)->setTime(12, 0);
        $older = $this->tambahStatus($this->kegiatan($mahasiswa, 'Notifikasi tanggal tertentu'), 'direview');
        $older->forceFill(['tanggal_status' => $olderTime])->save();

        $response = $this->actingAs($mahasiswa)->get(route('mahasiswa.notifikasi'))->assertOk();
        $items = collect($response->viewData('notifikasi'))->keyBy('id');
        $expectedDate = $olderTime->copy()
            ->timezone(config('app.display_timezone', 'Asia/Jakarta'))
            ->locale('id')
            ->translatedFormat('j F Y');

        $this->assertSame('Hari ini', $items['k-'.$today->getKey()]['g']);
        $this->assertSame($expectedDate, $items['k-'.$older->getKey()]['g']);
        $this->assertNotSame('Lebih lama', $items['k-'.$older->getKey()]['g']);
    }
}
