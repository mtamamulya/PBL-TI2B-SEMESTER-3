<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\ApiLokal;
use App\Support\FasilitasPublik;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiLokalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['api_client.internal' => true, 'api_client.base_url' => 'http://127.0.0.1:8001/api/v1']);
        Http::preventStrayRequests();
    }

    private function akun(int $id, string $role): User
    {
        DB::table('roles')->updateOrInsert(['id_role' => $id], ['nama_role' => $role]);

        return User::factory()->create(['id_role' => $id, 'status' => true]);
    }

    public function test_hanya_server_lokal_dan_bisa_dinonaktifkan(): void
    {
        $this->assertTrue(ApiLokal::aktif(null));
        $this->assertTrue(ApiLokal::aktif('http://localhost:8001/api/v1/'));
        $this->assertFalse(ApiLokal::aktif('https://api.example.test/api/v1'));
        config(['api_client.internal' => false]);
        $this->assertFalse(ApiLokal::aktif(null));
    }

    public function test_url_situs_sendiri_memakai_sesi_tanpa_http_keluar(): void
    {
        config(['app.url' => 'https://sikap.test', 'api_client.base_url' => 'https://sikap.test/api/v1/']);
        $user = $this->akun(1, 'admin');
        $this->actingAs($user);
        $this->assertSame($user->getKey(), ApiClient::pengguna()->get('/me')['data']['id_user']);
        $this->assertFalse(ApiLokal::aktif('https://sikap.test.lain.test/api/v1'));
        Http::assertNothingSent();
    }

    public function test_v2_dan_alias_lama_memiliki_aksi_dan_autentikasi_yang_sama(): void
    {
        foreach (['berita', 'berita/kategori', 'laporan', 'laporan/export'] as $path) {
            $baru = Route::getRoutes()->match(Request::create('/api/v2/'.$path));
            $lama = Route::getRoutes()->match(Request::create('/api/v1/api/v2/'.$path));
            $this->assertSame($lama->getActionName(), $baru->getActionName());
            $this->getJson('/api/v2/'.$path)->assertUnauthorized();
        }
    }

    public function test_rute_publik_dan_admin_tanpa_server_kedua(): void
    {
        $this->actingAs($this->akun(1, 'admin'));
        $this->assertFalse(FasilitasPublik::ambil()['gagal']);
        foreach (['/tahun-akademik', '/kurikulum', '/penetapan-pengajaran/opsi', '/admin/notifikasi', '/kategori-kegiatan'] as $path) {
            $this->assertTrue(ApiClient::pengguna()->get($path)['success'], $path);
        }
        Http::assertNothingSent();
    }

    public function test_identitas_web_tidak_bocor_ke_publik_dan_token_salah_tetap_ditolak(): void
    {
        $user = $this->akun(4, 'mahasiswa');
        $this->actingAs($user);
        $asli = request();
        $this->assertSame($user->id_user, ApiClient::pengguna()->get('/me')['data']['id_user']);
        $this->assertSame(401, ApiClient::publik()->berkas('/me')->status());
        $this->assertSame(403, ApiClient::pengguna()->berkas('/penetapan-pengajaran/opsi')->status());
        session(['api_token' => 'invalid']);
        $this->assertSame(401, ApiClient::pengguna()->berkas('/me')->status());
        session(['api_token' => $user->createToken('uji')->plainTextToken]);
        $this->assertSame(200, ApiClient::pengguna()->berkas('/me')->status());
        $this->assertSame($asli, request());
        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_otp_dikirim_sekali_dan_validasi_aktif(): void
    {
        Mail::fake();
        $this->actingAs($this->akun(4, 'mahasiswa'));
        $this->assertTrue(ApiClient::pengguna()->post('/profil/ganti-sandi/kirim-otp')['success']);
        Mail::assertSentCount(1);
        try {
            ApiClient::pengguna()->post('/profil/ganti-sandi/verifikasi', ['otp' => 'abc']);
            $this->fail('OTP tidak valid harus ditolak.');
        } catch (ApiException $e) {
            $this->assertSame(422, $e->getStatusCode());
            $this->assertArrayHasKey('otp', $e->errors);
        }
    }

    public function test_unggahan_bertingkat_dan_unduhan_stream(): void
    {
        Route::post('/api/v1/uji-unggah', fn (Request $r) => response()->json([
            'nama' => $r->input('detail.5.0'), 'file' => $r->file('detail.8.1')->getClientOriginalName(),
        ]));
        Route::get('/api/v1/uji-unduh', fn () => response()->stream(fn () => print ('isi dokumen')));
        $hasil = ApiClient::pengguna()->post('/uji-unggah', ['detail[5][0]' => 'Uji'], [
            'detail[8][1]' => UploadedFile::fake()->create('uji.pdf'),
        ]);
        $this->assertSame(['nama' => 'Uji', 'file' => 'uji.pdf'], $hasil);
        $this->assertSame('isi dokumen', ApiClient::pengguna()->berkas('/uji-unduh')->body());
    }
}
