<?php

namespace Tests\Feature;

use App\Support\ApiDokumentasi;
use Tests\TestCase;

class ApiDokumentasiTest extends TestCase
{
    public function test_berkas_kontrak_terbaca_dan_punya_endpoint(): void
    {
        $this->assertGreaterThan(10, count(ApiDokumentasi::endpoint()));
    }

    public function test_endpoint_yang_dianggap_aktif_punya_route_nyata(): void
    {
        $nyata = ApiDokumentasi::routeNyata();

        foreach (ApiDokumentasi::endpoint() as $e) {
            if ($e['belum_aktif']) {
                continue;
            }
            $this->assertArrayHasKey(ApiDokumentasi::kunci($e), $nyata, 'Route tidak ada: '.$e['metode'].' '.$e['path']);
        }
    }

    public function test_pemeriksa_hanya_membandingkan_rute_kelompok_satu(): void
    {
        $rute = ApiDokumentasi::routeNyata();
        $this->assertArrayHasKey('get /me', $rute);
        $this->assertArrayHasKey('get /admin/prestasi/rekap', $rute);
        $this->assertArrayHasKey('get /dosen/timeline', $rute);
        $this->assertArrayHasKey('get /mahasiswa/timeline', $rute);
        $this->assertArrayNotHasKey('get /ping', $rute);
        $this->assertArrayNotHasKey('get /pengajuan-mahasiswa', $rute);
        $this->assertArrayNotHasKey('get /dosen/dashboard', $rute);

        $this->artisan('api:dokumentasi-cek')
            ->doesntExpectOutputToContain('BELUM didokumentasikan')
            ->assertSuccessful();
    }

    public function test_halaman_docs_terbuka_bila_publik(): void
    {
        config(['api_docs.publik' => true]);

        $url = '/api/docs/kelompok-1';
        $this->get($url)->assertOk()->assertSee('swagger-ui')
            ->assertSee(json_encode("$url/openapi.yaml"), false);
        $this->get("$url/openapi.yaml")->assertOk()->assertSee('openapi: 3.0.3')
            ->assertSee('API SIKAP / TRK - Kelompok 1');
    }

    public function test_halaman_docs_kelompok_dua_menyajikan_kontrak_yang_benar(): void
    {
        config(['api_docs.publik' => false]);
        $this->get('/api/docs/kelompok-2')->assertNotFound();
        $this->get('/docs/openapi-kelompok-2')->assertNotFound();

        config(['api_docs.publik' => true]);
        $url = '/api/docs/kelompok-2';

        $this->get($url)->assertOk()
            ->assertSee('Dokumentasi API SIKAP · Kelompok 2')
            ->assertSee('swagger-ui')
            ->assertSee(json_encode("$url/openapi.yaml"), false);
        $this->get("$url/openapi.yaml")->assertOk()
            ->assertContent(file_get_contents(base_path('docs/openapi-kelompok-2.yaml')));
        $this->get('/docs/openapi-kelompok-2')->assertOk()
            ->assertSee('Dokumentasi API SIKAP · Kelompok 2')
            ->assertSee('swagger-ui');
    }

    public function test_halaman_docs_tertutup_di_luar_local(): void
    {
        config(['api_docs.publik' => false]);

        $this->get('/api/docs/kelompok-1')->assertNotFound();
        $this->get('/api/docs/kelompok-1/openapi.yaml')->assertNotFound();
    }
}
