<?php

namespace Tests\Feature;

use App\Models\User;
use App\Repositories\DosenDbStore;
use App\Repositories\DosenStore;
use App\Support\ProfilProdiLanding;
use Database\Seeders\ProfilTrkSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ProfilProdiBerandaTest extends TestCase
{
    use RefreshDatabase;

    public function test_identitas_beranda_mengikuti_api_profil_prodi(): void
    {
        Http::fake([
            '*/prodi/profil' => Http::response(['data' => [
                'kode_prodi' => 'TIK', 'nama_prodi' => 'Teknik Informasi & Komunikasi', 'jenjang' => 'D3',
            ]]),
            '*' => Http::response(['data' => []]),
        ]);

        $this->get('/')->assertOk()
            ->assertSee('<title>Teknik Informasi &amp; Komunikasi - POLINES</title>', false)
            ->assertSeeText('Tentang TIK')->assertSeeText('Apa itu TIK?')
            ->assertSeeText('D3 (Diploma III) Teknik Informasi & Komunikasi')
            ->assertSeeText('Kabar Terbaru TIK')->assertSeeText('Kabar TIK')
            ->assertSeeText('Mahasiswa Teknik Informasi & Komunikasi')
            ->assertSeeText('Teknik Informasi & Komunikasi POLINES')
            ->assertDontSeeText('Teknologi Rekayasa Komputer')->assertDontSeeText('Tentang TRK');
    }

    public function test_kartu_akreditasi_mengikuti_peringkat_aktif_saat_beranda_dimuat_ulang(): void
    {
        Http::fake([
            '*/akreditasi/aktif' => Http::sequence()
                ->push(['data' => ['peringkat' => 'Baik Sekali']])
                ->push(['data' => ['peringkat' => 'Unggul']])
                ->push(['data' => ['peringkat' => null]])
                ->push(['message' => 'Belum ada akreditasi aktif'], 404)
                ->push([], 503),
            '*' => Http::response(['data' => []]),
        ]);

        $this->get('/')->assertOk()->assertSeeInOrder(['Laboratorium', 'Akreditasi', 'Baik Sekali']);
        $this->get('/')->assertOk()->assertSeeInOrder(['Laboratorium', 'Akreditasi', 'Unggul'])->assertDontSee('Baik Sekali');
        foreach (['peringkat kosong', 'tidak ada data aktif', 'API gagal'] as $kondisi) {
            $this->get('/')->assertOk()->assertSeeInOrder(['Laboratorium', 'Akreditasi', 'Belum tersedia'])
                ->assertDontSee('Baik Sekali')->assertDontSee('Unggul');
        }
    }

    public function test_statistik_trk_mengikuti_status_mahasiswa_dan_dosen_saat_halaman_dimuat_ulang(): void
    {
        Http::fake(['*' => Http::response(['data' => []])]);
        $this->app->bind(DosenStore::class, DosenDbStore::class);
        DB::table('roles')->insertOrIgnore([
            ['id_role' => 3, 'nama_role' => 'dosen'],
            ['id_role' => 4, 'nama_role' => 'mahasiswa'],
        ]);
        foreach (['Aktif', 'Aktif', 'Cuti', 'Lulus', 'Aktif'] as $i => $status) {
            $user = User::factory()->create(['id_role' => 4, 'status' => $i !== 4]);
            $user->mahasiswa()->create([
                'nim' => '4322600'.$i, 'nama' => 'Mahasiswa '.$i, 'tahun_masuk' => 2026, 'status_mahasiswa' => $status,
            ]);
        }
        foreach ([true, false] as $i => $aktif) {
            $user = User::factory()->create(['id_role' => 3, 'status' => $aktif]);
            $user->dosen()->create(['nip' => '19850101201001200'.$i, 'nama' => 'Dosen '.$i]);
        }

        $this->get('/')->assertOk()->assertViewHas('jumlahMahasiswa', 2)->assertViewHas('jumlahDosen', 1)
            ->assertSeeInOrder(['Apa itu TRK?', '2', 'Mahasiswa aktif', '1', 'Dosen tetap']);

        DB::table('mahasiswa')->where('status_mahasiswa', 'Aktif')->update(['status_mahasiswa' => 'Lulus']);
        User::whereHas('dosen')->update(['status' => false]);
        $this->get('/')->assertOk()->assertViewHas('jumlahMahasiswa', 0)->assertViewHas('jumlahDosen', 0);
    }

    public function test_data_awal_hanya_mengisi_kolom_kosong_trk(): void
    {
        DB::table('prodi')->insert([
            'kode_prodi' => 'TRK', 'nama_prodi' => 'Teknologi Rekayasa Komputer',
            'jenjang' => 'D4', 'visi' => 'Visi Admin', 'misi' => '[]',
        ]);
        Cache::put(ProfilProdiLanding::CACHE_KEY, ['lama' => true], 300);
        $this->seed(ProfilTrkSeeder::class);
        $this->assertFalse(Cache::has(ProfilProdiLanding::CACHE_KEY));
        $this->getJson('/api/v1/prodi/profil')->assertOk()
            ->assertJsonPath('data.visi', 'Visi Admin')->assertJsonCount(5, 'data.misi')
            ->assertJsonPath('data.deskripsi', fn ($isi) => str_contains($isi, 'Indonesia Emas 2045'));

        DB::table('prodi')->where('kode_prodi', 'TRK')->update([
            'misi' => json_encode(['Misi Admin']), 'deskripsi' => 'Profil Admin', 'visi' => null,
        ]);
        $this->seed(ProfilTrkSeeder::class);
        $this->getJson('/api/v1/prodi/profil')->assertOk()
            ->assertJsonPath('data.visi', fn ($isi) => str_contains($isi, 'unggul, inovatif'))
            ->assertJsonPath('data.deskripsi', 'Profil Admin')->assertJsonPath('data.misi', ['Misi Admin']);
    }

    public function test_beranda_mengikuti_isi_dan_jumlah_misi_api(): void
    {
        Http::fake([
            '*/prodi/profil' => Http::response(['data' => [
                'kode_prodi' => 'TRK', 'deskripsi' => 'Profil & riset', 'visi' => 'Visi terbaru',
                'misi' => ['Misi pertama', 'Misi kedua'],
            ]]),
            '*' => Http::response(['data' => []]),
        ]);
        $this->get('/')->assertOk()->assertSeeInOrder(['Profil & riset', 'Visi terbaru', 'Misi program studi',
            '2', 'poin misi', 'Misi pertama', 'Misi kedua'])->assertDontSee('Indonesia Emas 2045');
    }

    public function test_isian_yang_dikosongkan_tidak_kembali_ke_teks_lama(): void
    {
        Http::fake([
            '*/prodi/profil' => Http::response(['data' => ['kode_prodi' => 'TRK', 'deskripsi' => null, 'visi' => null, 'misi' => []]]),
            '*' => Http::response(['data' => []]),
        ]);
        $this->get('/')->assertOk()->assertSee('Deskripsi program studi belum tersedia.')
            ->assertSee('Visi program studi belum tersedia.')->assertSee('Misi program studi belum tersedia.')
            ->assertDontSee('Menerapkan budaya akademik yang berkarakter.');
    }

    #[TestWith([true, true])]
    #[TestWith([true, false])]
    #[TestWith([false, true])]
    #[TestWith([false, false])]
    public function test_beranda_menampilkan_tujuan_dan_profil_lulusan_jika_ada(bool $punyaTujuan, bool $punyaProfil): void
    {
        Http::fake([
            '*/prodi/profil' => Http::response(['data' => [
                'kode_prodi' => 'TRK',
                'misi' => ['Misi uji'],
                'tujuan' => $punyaTujuan ? ['Tujuan <Terapan>'] : [],
                'profil_lulusan' => $punyaProfil ? [['judul' => 'Insinyur Perangkat Lunak', 'deskripsi' => 'Merancang aplikasi.']] : [],
            ]]),
            '*' => Http::response(['data' => []]),
        ]);

        $halaman = $this->get('/')->assertOk();
        $urutan = ['Misi uji'];
        if ($punyaTujuan) {
            array_push($urutan, 'id="judul-tujuan-prodi"', 'Tujuan &lt;Terapan&gt;');
        } else {
            $halaman->assertDontSee('id="judul-tujuan-prodi"', false);
        }
        if ($punyaProfil) {
            array_push($urutan, 'id="judul-profil-lulusan"', 'Insinyur Perangkat Lunak', 'Merancang aplikasi.');
        } else {
            $halaman->assertDontSee('id="judul-profil-lulusan"', false);
        }

        $halaman->assertSeeInOrder([...$urutan, 'id="dosen"'], false);
    }
}
