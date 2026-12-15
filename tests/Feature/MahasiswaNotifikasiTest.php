<?php

namespace Tests\Feature;

use App\Models\Berita;
use App\Models\JenisKegiatan;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\Timeline;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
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

    public function test_student_prestasi_page_shows_submission_and_team_notifications(): void
    {
        $mahasiswa = $this->user(4, 'prestasi-notification-student@example.test');
        $pemilikTim = $this->user(4, 'prestasi-notification-owner@example.test');
        $pengajuan = $this->kegiatan($mahasiswa, 'Pengajuan mahasiswa');
        $timelinePengajuan = $this->tambahStatus($pengajuan, 'diajukan');
        $kegiatanTim = $this->kegiatan($pemilikTim, 'Kegiatan dengan tag');
        DB::table('anggota_kegiatan')->insert([
            'id_kegiatan' => $kegiatanTim->getKey(),
            'id_user' => $mahasiswa->getKey(),
            'peran' => 'anggota',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $timelineTim = $this->tambahStatus($kegiatanTim, 'diajukan');

        $this->actingAs($mahasiswa)
            ->get(route('mahasiswa.prestasi'))
            ->assertOk()
            ->assertSee('Notifikasi terbaru')
            ->assertSee('Pengajuan terkirim')
            ->assertSee('Anda ditambahkan ke kegiatan')
            ->assertSee('Lihat semua notifikasi')
            ->assertViewHas('notifikasiTerbaru', function (array $items) use ($timelinePengajuan, $timelineTim, $pengajuan, $kegiatanTim): bool {
                $byId = collect($items)->keyBy('id');

                return $byId->has('k-'.$timelinePengajuan->getKey())
                    && $byId->has('k-'.$timelineTim->getKey())
                    && $byId['k-'.$timelinePengajuan->getKey()]['type'] === 'pengajuan'
                    && $byId['k-'.$timelineTim->getKey()]['type'] === 'tim'
                    && $byId['k-'.$timelinePengajuan->getKey()]['href'] === route('pengajuan.show', $pengajuan->getKey(), false)
                    && $byId['k-'.$timelineTim->getKey()]['href'] === route('kegiatan.show', $kegiatanTim->getKey(), false);
            });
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
            'input' => 'Tanggal Mulai',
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
        $kegiatan->detail()->createMany([
            ['id_isian_kategori' => $tanggalMulai, 'isian' => '2026-12-01'],
            ['id_isian_kategori' => $penyelenggara, 'isian' => 'Politeknik Negeri'],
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
