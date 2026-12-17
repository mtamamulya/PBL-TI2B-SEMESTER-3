<?php

namespace Tests\Feature\BackendKel3;

use App\BackendKel3\Autentikasi\PastikanDosenAktif;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class SwaggerKelompokTigaTest extends TestCase
{
    public function test_swagger_menyajikan_kontrak_dosen_dan_mengikuti_akses_dokumentasi(): void
    {
        $url = '/api/docs/kelompok-3';
        config(['api_docs.publik' => false]);
        $this->get($url)->assertNotFound();
        $this->get("$url/openapi.yaml")->assertNotFound();

        config(['api_docs.publik' => true]);
        $this->get($url)->assertOk()->assertSee('swagger-ui')
            ->assertSee(json_encode("$url/openapi.yaml"), false);
        $this->get("$url/openapi.yaml")->assertOk()
            ->assertContent(file_get_contents(base_path('docs/openapi-kelompok-3.yaml')));
    }

    public function test_operasi_swagger_sesuai_dengan_route_dosen_dan_autentikasi_bersama(): void
    {
        $routes = [];
        foreach (Route::getRoutes() as $route) {
            $uri = $route->uri();
            if (! str_starts_with($uri, 'api/v1/')) {
                continue;
            }
            if (! in_array(PastikanDosenAktif::class, $route->gatherMiddleware(), true)
                && ! in_array($uri, ['api/v1/login', 'api/v1/logout'], true)) {
                continue;
            }
            foreach (array_diff($route->methods(), ['HEAD']) as $method) {
                $routes[] = "$method /$uri";
            }
        }

        $spec = Yaml::parseFile(base_path('docs/openapi-kelompok-3.yaml'));
        $this->assertSame('/api/v1', $spec['servers'][0]['url']);
        $this->assertSame('bearer', $spec['components']['securitySchemes']['bearerAuth']['scheme']);
        $operations = [];
        foreach ($spec['paths'] as $path => $item) {
            foreach (array_diff_key($item, ['parameters' => true]) as $method => $operation) {
                $key = strtoupper($method).' /api/v1'.$path;
                $operations[] = $key;
                $this->assertNotEmpty($operation['responses'], $key);
                $this->assertSame($key === 'POST /api/v1/login' ? [] : [['bearerAuth' => []]],
                    $operation['security'] ?? $spec['security'], $key);

                preg_match_all('/\{([^}]+)\}/', $path, $matches);
                $parameters = array_merge($item['parameters'] ?? [], $operation['parameters'] ?? []);
                $required = collect($parameters)->where('in', 'path')->whereStrict('required', true);
                $this->assertEqualsCanonicalizing($matches[1], $required->pluck('name')->all(), $key);
            }
        }
        $this->assertEqualsCanonicalizing($routes, $operations);
    }
}
