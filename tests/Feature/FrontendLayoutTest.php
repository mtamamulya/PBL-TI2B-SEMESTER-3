<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class FrontendLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function studentUser(): User
    {
        DB::table('roles')->insert([
            'id_role' => 4,
            'nama_role' => 'mahasiswa',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $id = DB::table('users')->insertGetId([
            'id_role' => 4,
            'email' => 'student-layout@test.local',
            'password' => bcrypt('password'),
            'status' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return User::findOrFail($id);
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_mahasiswa_melihat_halaman_sendiri_dan_diarahkan_dari_halaman_dosen(): void
    {
        $this->actingAs($this->studentUser());

        $this->get('/mahasiswa/dashboard')
            ->assertOk()
            ->assertViewIs('mahasiswa.dashboard.dashboard')
            ->assertSee('class="frontend-shell mahasiswa-shell min-h-dvh overflow-x-hidden', false)
            ->assertSee('class="sticky top-0 z-40 flex w-full shrink-0 flex-col', false)
            ->assertSee('class="w-full bg-linear-to-r from-[#1f66e5] via-[#1550bd] to-[#0b2f7a] text-white lg:hidden"', false)
            ->assertSee('data-student-mobile-nav', false)
            ->assertSee('data-student-desktop-sidebar', false)
            ->assertSee('id="mobile-pengajuan-nav" aria-label="Navigasi mahasiswa"', false)
            ->assertSee('class="hidden flex-col text-left sm:flex"', false)
            ->assertSee('data-frontend-shell', false)
            ->assertSee('fixed inset-y-0 left-0 z-30 hidden w-60', false)
            ->assertSee('rect x="4" y="4" width="7" height="7" rx="2.5"', false)
            ->assertSee('M13.0815 18.1953', false)
            ->assertSee('M12 3.5l2.6 5.3', false)
            ->assertSee('M18.3042 12.8089', false)
            ->assertSee('lg:ml-60', false)
            ->assertSee('class="frontend-main flex min-h-0 min-w-0 flex-1 flex-col gap-6 overflow-visible', false)
            ->assertSee('bg-[#2277FF]" aria-hidden="true"', false)
            ->assertSee('grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4', false)
            ->assertSee('bottom-4 left-4 top-4 z-0 w-[3px] bg-[#93C5FD]', false)
            ->assertSee('href="'.route('mahasiswa.dashboard').'"', false)
            ->assertSee('class="flex h-10 items-center gap-3 rounded-lg px-3 text-[15px] transition-colors bg-white text-[#1f66e5] font-semibold shadow-sm hover:bg-white"', false)
            ->assertDontSee('href="'.route('mahasiswa.index').'" aria-current="page"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('dosen-shell', false);
        $this->get('/mahasiswa/kegiatan')
            ->assertOk()
            ->assertViewIs('mahasiswa.kegiatan.index')
            ->assertSee('class="frontend-main flex min-h-0 min-w-0 flex-1 flex-col gap-6 overflow-visible', false)
            ->assertDontSee('FKBSE 2025')
            ->assertSee('href="'.route('kegiatan.index').'"', false)
            ->assertSee('aria-current="page"', false)
            ->assertDontSee('dosen-shell', false);
        $this->get('/dashboard')->assertRedirect('/mahasiswa/dashboard');
        $this->get('/kegiatan')->assertRedirect('/mahasiswa/kegiatan');
        $this->get('/pengajuan')->assertRedirect('/mahasiswa/pengajuan');
        $this->get('/mahasiswa')->assertRedirect('/mahasiswa/mahasiswa/dashboard');
        $this->get('/mahasiswa/mahasiswa/dashboard')
            ->assertOk()
            ->assertSee('Mahasiswa')
            ->assertSee('grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4', false)
            ->assertSee('aria-label="Breadcrumb"', false)
            ->assertSee('href="'.route('mahasiswa.dashboard').'"', false)
            ->assertSee('href="'.route('pengajuan.index', ['status' => 'Aktif']).'"', false);
        $this->get('/mahasiswa/pengajuan')
            ->assertOk()
            ->assertSee('pengajuan-shell min-h-dvh overflow-x-hidden', false)
            ->assertSee('grid grid-cols-2 gap-3 sm:gap-4 lg:grid-cols-4 lg:gap-6', false)
            ->assertSee('text-sm font-medium leading-5 tracking-[-0.15px]', false)
            ->assertSee('fixed inset-y-0 left-0 z-30 hidden w-60', false)
            ->assertSee('lg:ml-60', false)
            ->assertSee('class="frontend-main flex min-h-0 min-w-0 flex-1 flex-col overflow-visible lg:overflow-y-auto', false);
        $this->get('/mahasiswa/akademik')->assertRedirect('/mahasiswa/mahasiswa/dashboard');
        foreach (['/dosen/dashboard', '/dosen/kegiatan', '/dosen/kegiatan/create', '/profil', '/notifikasi', '/pengajuan/dosen', '/pengajuan/mahasiswa', '/pengajuan/dosen/1', '/pengajuan/mahasiswa/1', '/verifikasi/1'] as $path) {
            $this->get($path)->assertRedirect(route('dashboard'));
        }
        foreach (['penelitian', 'pengabdian', 'prestasi'] as $module) {
            $paths = $module === 'pengabdian' ? [''] : ['', '/create', '/1', '/1/edit'];
            foreach ($paths as $suffix) {
                $this->get('/'.$module.$suffix)->assertRedirect(route('dashboard'));
            }
        }
        // Pengajaran sudah memakai database: daftar & form bisa dibuka, detail/edit dicek di PengajaranTest.
        foreach (['/pengajaran'] as $path) {
            $this->get($path)->assertRedirect(route('dashboard'));
        }
    }

    public function test_local_root_opens_public_program_landing_and_service_cards_open_login(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*/api/v1/*' => Http::response(['success' => true, 'data' => []])]);
        $this->get('/')
            ->assertOk()
            ->assertViewIs('home')
            ->assertSee('Teknologi Rekayasa Komputer')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee('Mahasiswa')
            ->assertSee('Dosen');
    }

    public function test_student_mobile_navigation_is_a_separate_row_after_the_header(): void
    {
        $this->actingAs($this->studentUser());
        $html = $this->get('/mahasiswa/dashboard')->assertOk()->getContent();
        $headerEnd = strpos($html, '</header>');
        $mobileNavigationStart = strpos($html, '<div data-student-mobile-nav');

        $this->assertNotFalse($headerEnd);
        $this->assertNotFalse($mobileNavigationStart);
        $this->assertGreaterThan($headerEnd, $mobileNavigationStart);
    }

    public function test_lecturer_pages_keep_their_owner_scope_and_students_cannot_access_them(): void
    {
        $role = DB::table('roles')->insertGetId(['nama_role' => 'dosen'], 'id_role');
        $kind = DB::table('jenis_kegiatan')->insertGetId(['nama_jenis_kegiatan' => 'Kegiatan Dosen'], 'id_jenis_kegiatan');
        $category = DB::table('kategori')->insertGetId(['nama_kategori' => 'Penelitian', 'id_jenis_kegiatan' => $kind], 'id_kategori');
        $ownerId = DB::table('users')->insertGetId(['id_role' => $role, 'email' => 'owner@test.local', 'password' => 'test', 'status' => true], 'id_user');
        $otherId = DB::table('users')->insertGetId(['id_role' => $role, 'email' => 'other@test.local', 'password' => 'test', 'status' => true], 'id_user');
        $tanggal = DB::table('isian_kategori')->insertGetId(['id_kategori' => $category, 'input' => 'tanggal_mulai', 'jenis_input' => 'tanggal'], 'id_isian_kategori');
        foreach ([$ownerId => 'Kegiatan Milik Saya', $otherId => 'Kegiatan Milik Orang Lain'] as $user => $title) {
            $id = DB::table('kegiatan')->insertGetId(['id_kategori' => $category, 'id_user' => $user, 'nama_kegiatan' => $title, 'created_at' => now(), 'updated_at' => now()], 'id_kegiatan');
            DB::table('detail_kegiatan')->insert(['id_kegiatan' => $id, 'id_isian_kategori' => $tanggal, 'isian' => now()->toDateString()]);
            DB::table('timeline')->insert(['id_kegiatan' => $id, 'status' => 'diajukan', 'tanggal_status' => now()]);
        }

        $this->actingAs(User::findOrFail($ownerId));

        $this->get('/mahasiswa/dashboard')->assertForbidden();
        $this->get('/mahasiswa/kegiatan')->assertForbidden();
        $this->get('/dosen/dashboard')->assertOk()->assertSee('Kegiatan Milik Saya')->assertDontSee('Kegiatan Milik Orang Lain')->assertViewHas('stats', fn ($stats) => $stats[1]['value'] === 1 && $stats[3]['value'] === 1);
        $this->get('/dosen/kegiatan')->assertOk()
            ->assertOk()
            ->assertSee('class="frontend-shell dosen-shell', false)
            ->assertDontSee('class="frontend-shell mahasiswa-shell', false)
            // ->assertSee('Kegiatan Milik Saya')->assertDontSee('Kegiatan Milik Orang Lain')
            ->assertViewHas('allActivities', fn ($activities) => $activities->every(fn ($activity) => $activity['detail_url'] === route('dosen.kegiatan.show', $activity['id'])));

        $own = DB::table('kegiatan')->where('id_user', $ownerId)->value('id_kegiatan');
        $other = DB::table('kegiatan')->where('id_user', $otherId)->value('id_kegiatan');

        $this->get('/dosen/kegiatan/'.$own)->assertOk()->assertSee('Detail Kegiatan');
        $this->get('/dosen/kegiatan/'.$other)->assertNotFound();
        $this->assertDatabaseCount('kegiatan', 2);
    }
}
