<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\NotifikasiStaf;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class NotifikasiStafTampilanTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        config(['api_client.base_url' => 'http://api.test/api/v1']);
        $sudahDibaca = [];

        Http::fake(function (ClientRequest $request) use (&$sudahDibaca) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            $peran = str_contains($path, '/kaprodi/') ? 'kaprodi' : 'admin';
            $belumDibaca = ! ($sudahDibaca[$peran] ?? false);

            if (str_ends_with($path, '/baca-semua')) {
                $sudahDibaca[$peran] = true;

                return Http::response(['success' => true, 'data' => ['jumlah_ditandai' => $belumDibaca ? 3 : 0]]);
            }

            if (str_ends_with($path, '/jumlah')) {
                return Http::response(['success' => true, 'data' => ['belum_dibaca' => $belumDibaca ? 3 : 0]]);
            }

            $judul = $peran === 'kaprodi' ? 'Menunggu tanda tangan Anda' : 'Pengajuan baru masuk';
            $daftar = [];
            foreach (['Hari ini', 'Kemarin', 'Lebih lama'] as $indeks => $grup) {
                $daftar[] = [
                    'id' => 'k-'.($indeks + 1),
                    'type' => 'kegiatan',
                    'title' => $judul,
                    'body' => 'Pengajuan kegiatan.',
                    'time' => '11.00',
                    'g' => $grup,
                    'unread' => $belumDibaca,
                    'href' => '#',
                    'waktu_iso' => '2026-11-27T11:00:00+07:00',
                ];
            }

            return Http::response(['success' => true, 'data' => $daftar]);
        });
    }

    /** @return array<string, array{0:string,1:int}> */
    public static function peran(): array
    {
        return [
            'admin' => ['admin', 1],
            'kaprodi' => ['kaprodi', 2],
        ];
    }

    private function masuk(string $prefix, int $idRole): static
    {
        DB::table('roles')->insertOrIgnore(['id_role' => $idRole, 'nama_role' => $prefix]);
        $user = User::firstOrCreate(
            ['email' => "{$prefix}@trk.ac.id"],
            ['id_role' => $idRole, 'password' => 'password', 'status' => true]
        );

        return $this->actingAs($user)->withSession([
            $prefix => ['nama' => ucfirst($prefix)],
            'api_token' => $prefix.'-token',
        ]);
    }

    #[DataProvider('peran')]
    public function test_halaman_notifikasi_dapat_dibuka_dan_menampilkan_konten_api(string $prefix, int $idRole): void
    {
        $this->masuk($prefix, $idRole)
            ->get(route("{$prefix}.notifikasi"))
            ->assertOk()
            ->assertSee('Notifikasi')
            ->assertSee($prefix === 'kaprodi' ? 'Menunggu tanda tangan Anda' : 'Pengajuan baru masuk');
    }

    public function test_notifikasi_khusus_peran_tidak_tampil_di_peran_lain(): void
    {
        $this->masuk('admin', 1)
            ->get(route('admin.notifikasi'))
            ->assertOk()
            ->assertSee('Pengajuan baru masuk')
            ->assertDontSee('Menunggu tanda tangan Anda');

        $this->masuk('kaprodi', 2)
            ->get(route('kaprodi.notifikasi'))
            ->assertOk()
            ->assertSee('Menunggu tanda tangan Anda')
            ->assertDontSee('Pengajuan baru masuk');
    }

    #[DataProvider('peran')]
    public function test_tiga_judul_kelompok_waktu_tampil(string $prefix, int $idRole): void
    {
        $this->masuk($prefix, $idRole)
            ->get(route("{$prefix}.notifikasi"))
            ->assertOk()
            ->assertSee('Hari ini')
            ->assertSee('Kemarin')
            ->assertSee('Lebih lama');
    }

    #[DataProvider('peran')]
    public function test_setelah_baca_semua_lonceng_tidak_menampilkan_lencana_angka(string $prefix, int $idRole): void
    {
        $akun = $this->masuk($prefix, $idRole);

        $akun->get(route("{$prefix}.notifikasi"))
            ->assertOk()
            ->assertSee('aria-label="Notifikasi, 3 belum dibaca"', false);

        $akun->postJson(route("{$prefix}.notifikasi.baca-semua"))
            ->assertOk();

        $akun->get(route("{$prefix}.notifikasi"))
            ->assertOk()
            ->assertSee('Notifikasi')
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertDontSee('aria-label="Notifikasi, 3 belum dibaca"', false)
            ->assertSee('data-notif-badge', false)
            ->assertSee('style="display: none;"', false);
    }

    #[DataProvider('peran')]
    public function test_dashboard_memuat_tautan_ke_halaman_notifikasi(string $prefix, int $idRole): void
    {
        $this->masuk($prefix, $idRole)
            ->get(route("{$prefix}.dashboard"))
            ->assertOk()
            ->assertSee(route("{$prefix}.notifikasi"), false);
    }

    public function test_komponen_lonceng_tetap_tampil_tanpa_error_untuk_peran_tidak_dikenal(): void
    {
        $this->assertNull(NotifikasiStaf::jumlahBelumDibaca('tidak-ada'));

        $this->blade('<x-notifikasi-lonceng prefix="tidak-ada" />')
            ->assertSee('Notifikasi')
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertDontSee('data-notif-badge', false);

        $this->blade('<x-notifikasi-lonceng prefix="admin" />')
            ->assertSee('Notifikasi')
            ->assertSee('data-notif-badge', false);
    }
}
