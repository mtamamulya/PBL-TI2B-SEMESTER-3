<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\NotifikasiStaf;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class NotifikasiStafIntegrasiWebTest extends TestCase
{
    use DatabaseMigrations;

    protected function setUp(): void
    {
        parent::setUp();
        config(['api_client.base_url' => 'http://api.test/api/v1']);
        Cache::flush();
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_tamu_diarahkan_ke_login(): void
    {
        Http::fake();

        $this->post(route('admin.notifikasi.baca-semua'))->assertRedirect(route('login'));
        $this->post(route('kaprodi.notifikasi.baca', 'k-9011'))->assertRedirect(route('login'));
        Http::assertNothingSent();
    }

    public function test_daftar_dan_kedua_aksi_diteruskan_dengan_token_akun_dan_peran(): void
    {
        $panggilanJumlah = [];
        Http::fake(function (ClientRequest $request) use (&$panggilanJumlah) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if (str_ends_with($path, '/notifikasi/jumlah')) {
                $token = $request->header('Authorization')[0] ?? '';
                $panggilanJumlah[$token] = ($panggilanJumlah[$token] ?? 0) + 1;

                return Http::response(['success' => true, 'data' => ['belum_dibaca' => 4]], 200);
            }
            if (str_ends_with($path, '/notifikasi/baca-semua')) {
                return Http::response(['success' => true, 'data' => ['jumlah_ditandai' => 51]], 200);
            }
            if (str_ends_with($path, '/notifikasi/item-1/baca')) {
                return Http::response(['success' => true, 'data' => ['id' => 'item-1', 'belum_dibaca' => false]], 200);
            }

            return Http::response(['success' => true, 'data' => [$this->notifikasi()]], 200);
        });

        foreach (['admin', 'kaprodi'] as $peran) {
            $token = $peran.'-token';
            $this->masuk($peran, $token)
                ->get(route($peran.'.notifikasi'))
                ->assertOk()
                ->assertSee('Notifikasi integrasi');

            $this->postJson(route($peran.'.notifikasi.baca', 'item-1'))
                ->assertOk()
                ->assertExactJson(['ok' => true, 'data' => ['id' => 'item-1', 'belum_dibaca' => false]]);

            $this->postJson(route($peran.'.notifikasi.baca-semua'))
                ->assertOk()
                ->assertExactJson(['ok' => true, 'data' => ['jumlah_ditandai' => 51]]);

            Http::assertSent(fn (ClientRequest $request) => $request->method() === 'GET'
                && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/'.$peran.'/notifikasi')
                && $request->hasHeader('Authorization', 'Bearer '.$token));
            Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
                && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/'.$peran.'/notifikasi/item-1/baca')
                && $request->hasHeader('Authorization', 'Bearer '.$token));
            Http::assertSent(fn (ClientRequest $request) => $request->method() === 'POST'
                && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/'.$peran.'/notifikasi/baca-semua')
                && $request->hasHeader('Authorization', 'Bearer '.$token));
        }
    }

    public function test_jumlah_nol_dicache_60_detik_dan_dipisahkan_per_akun(): void
    {
        $jumlahPerToken = ['Bearer admin-a' => 0, 'Bearer admin-b' => 7];
        Http::fake(function (ClientRequest $request) use ($jumlahPerToken) {
            $token = $request->header('Authorization')[0] ?? '';

            return Http::response([
                'success' => true,
                'data' => ['belum_dibaca' => $jumlahPerToken[$token] ?? 0],
            ], 200);
        });

        $akunA = $this->pengguna('admin', 'admin-a');
        $this->actingAs($akunA)->withSession(['api_token' => 'admin-a']);
        $this->assertSame(0, NotifikasiStaf::jumlahBelumDibaca('admin'));
        $this->assertSame(0, NotifikasiStaf::jumlahBelumDibaca('admin'));

        $akunB = $this->pengguna('admin', 'admin-b');
        $this->actingAs($akunB)->withSession(['api_token' => 'admin-b']);
        $this->assertSame(7, NotifikasiStaf::jumlahBelumDibaca('admin'));

        Http::assertSentCount(2);
        $this->travel(61)->seconds();
        $this->actingAs($akunA)->withSession(['api_token' => 'admin-a']);
        $this->assertSame(0, NotifikasiStaf::jumlahBelumDibaca('admin'));
        Http::assertSentCount(3);
    }

    public function test_gagal_menyimpan_penanda_30_detik_lalu_mencoba_lagi(): void
    {
        Carbon::setTestNow('2026-11-29 12:00:00');
        $panggilan = 0;
        Http::fake(function () use (&$panggilan) {
            $panggilan++;

            return $panggilan === 1
                ? Http::response(['success' => false, 'message' => 'sementara gagal'], 503)
                : Http::response(['success' => true, 'data' => ['belum_dibaca' => 3]], 200);
        });

        $this->masuk('admin', 'token');
        $this->assertNull(NotifikasiStaf::jumlahBelumDibaca('admin'));
        $this->assertNull(NotifikasiStaf::jumlahBelumDibaca('admin'));
        Http::assertSentCount(1);

        $this->travel(31)->seconds();
        $this->assertSame(3, NotifikasiStaf::jumlahBelumDibaca('admin'));
        Http::assertSentCount(2);
    }

    public function test_halaman_tetap_terbuka_dan_aksi_gagal_dengan_json_saat_api_gagal(): void
    {
        Http::fake(function () {
            throw new ConnectionException('Koneksi gagal.');
        });
        $this->masuk('admin', 'token');

        $this->get(route('admin.notifikasi'))
            ->assertOk()
            ->assertSee('Notifikasi gagal dimuat')
            ->assertDontSee('Notifikasi integrasi')
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertSee('style="display: none;"', false);

        $this->postJson(route('admin.notifikasi.baca', 'item-1'))
            ->assertStatus(503)
            ->assertExactJson(['ok' => false, 'message' => 'Layanan API tidak dapat dihubungi.']);

        $this->postJson(route('admin.notifikasi.baca-semua'))
            ->assertStatus(503)
            ->assertExactJson(['ok' => false, 'message' => 'Layanan API tidak dapat dihubungi.']);
    }

    public function test_lonceng_tetap_tanpa_angka_jika_endpoint_jumlah_gagal(): void
    {
        Http::fake(function (ClientRequest $request) {
            $path = parse_url($request->url(), PHP_URL_PATH);
            if (str_ends_with($path, '/notifikasi/jumlah')) {
                return Http::response(['success' => false, 'message' => 'Gagal mengambil jumlah.'], 503);
            }

            return Http::response(['success' => true, 'data' => [$this->notifikasi()]], 200);
        });

        $this->masuk('admin', 'jumlah-gagal')
            ->get(route('admin.notifikasi'))
            ->assertOk()
            ->assertViewHas('jumlahLonceng', null)
            ->assertSee('Notifikasi integrasi')
            ->assertSee('aria-label="Notifikasi"', false)
            ->assertSee('style="display: none;"', false);

        Http::assertSent(fn (ClientRequest $request) => $request->method() === 'GET'
            && str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/admin/notifikasi'));
    }

    public function test_api_404_diteruskan_dan_cache_hanya_dihapus_setelah_aksi_sukses(): void
    {
        Http::fake(function (ClientRequest $request) {
            if (str_ends_with(parse_url($request->url(), PHP_URL_PATH), '/notifikasi/jumlah')) {
                return Http::response(['success' => true, 'data' => ['belum_dibaca' => 5]], 200);
            }

            return Http::response(['success' => false, 'message' => 'Notifikasi tidak ditemukan.'], 404);
        });
        $this->masuk('kaprodi', 'token');

        $this->assertSame(5, NotifikasiStaf::jumlahBelumDibaca('kaprodi'));
        $this->postJson(route('kaprodi.notifikasi.baca', 'missing'))
            ->assertNotFound()
            ->assertExactJson(['ok' => false, 'message' => 'Notifikasi tidak ditemukan.']);
        $this->assertSame(5, NotifikasiStaf::jumlahBelumDibaca('kaprodi'));
        Http::assertSentCount(2);
    }

    public function test_kedua_aksi_sukses_hanya_menghapus_cache_akun_pemanggil(): void
    {
        foreach (['baca', 'baca-semua'] as $aksi) {
            Cache::flush();
            $tokenPemanggil = $aksi.'-pemanggil';
            $tokenLain = $aksi.'-akun-lain';
            Http::fake(function (ClientRequest $request) {
                $path = parse_url($request->url(), PHP_URL_PATH);
                if (str_ends_with($path, '/notifikasi/jumlah')) {
                    return Http::response(['success' => true, 'data' => ['belum_dibaca' => 4]], 200);
                }
                if ($request->method() === 'GET' && str_ends_with($path, '/notifikasi')) {
                    return Http::response(['success' => true, 'data' => [$this->notifikasi()]], 200);
                }

                return Http::response(['success' => true, 'data' => ['ok' => true]], 200);
            });

            $pemanggil = $this->pengguna('admin', $tokenPemanggil);
            $akunLain = $this->pengguna('admin', $tokenLain);
            $this->actingAs($pemanggil)->withSession(['api_token' => $tokenPemanggil])
                ->get(route('admin.notifikasi'))
                ->assertOk()
                ->assertSee('Notifikasi, 4 belum dibaca');
            $this->actingAs($akunLain)->withSession(['api_token' => $tokenLain])
                ->get(route('admin.notifikasi'))
                ->assertOk()
                ->assertSee('Notifikasi, 4 belum dibaca');
            Cache::put('notifikasi_staf.gagal.admin.'.$pemanggil->getKey(), true, 30);
            Cache::put('notifikasi_staf.gagal.admin.'.$akunLain->getKey(), true, 30);

            $this->actingAs($pemanggil)->withSession(['api_token' => $tokenPemanggil]);
            $route = $aksi === 'baca'
                ? route('admin.notifikasi.baca', 'item-1')
                : route('admin.notifikasi.baca-semua');
            $this->postJson($route)->assertOk()->assertJsonPath('ok', true);
            $this->assertFalse(Cache::has('notifikasi_staf.jumlah.admin.'.$pemanggil->getKey()));
            $this->assertFalse(Cache::has('notifikasi_staf.gagal.admin.'.$pemanggil->getKey()));
            $this->assertTrue(Cache::has('notifikasi_staf.jumlah.admin.'.$akunLain->getKey()));
            $this->assertTrue(Cache::has('notifikasi_staf.gagal.admin.'.$akunLain->getKey()));
        }
    }

    private function masuk(string $peran, string $token): static
    {
        $user = $this->pengguna($peran, $token);

        return $this->actingAs($user)->withSession(['api_token' => $token]);
    }

    private function pengguna(string $peran, string $token): User
    {
        $idRole = $peran === 'admin' ? 1 : 2;
        DB::table('roles')->insertOrIgnore(['id_role' => $idRole, 'nama_role' => $peran]);

        return User::create([
            'id_role' => $idRole,
            'email' => $token.'@trk.ac.id',
            'password' => 'password',
            'status' => true,
        ]);
    }

    private function notifikasi(): array
    {
        return [
            'id' => 'item-1',
            'type' => 'kegiatan',
            'title' => 'Notifikasi integrasi',
            'body' => 'Isi notifikasi.',
            'time' => '11.00',
            'g' => 'Hari ini',
            'unread' => true,
            'href' => '#',
            'waktu_iso' => '2026-11-29T11:00:00+07:00',
        ];
    }
}
