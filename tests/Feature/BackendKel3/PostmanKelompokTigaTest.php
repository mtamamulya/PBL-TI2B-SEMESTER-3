<?php

namespace Tests\Feature\BackendKel3;

use App\Support\ApiDokumentasi;
use Symfony\Component\Yaml\Yaml;
use Tests\TestCase;

class PostmanKelompokTigaTest extends TestCase
{
    public function test_semua_operasi_swagger_memiliki_request_dan_tes_postman(): void
    {
        $spec = Yaml::parseFile(base_path('docs/openapi-kelompok-3.yaml'));
        $expected = [];
        foreach ($spec['paths'] as $path => $item) {
            foreach (array_diff_key($item, ['parameters' => true]) as $method => $operation) {
                $key = strtoupper($method).' '.ApiDokumentasi::seragam($path);
                $expected[$key] = array_keys($operation['responses']);
            }
        }

        $collection = json_decode(file_get_contents(base_path('postman/SIKAP-Kelompok-3.postman_collection.json')),
            true, flags: JSON_THROW_ON_ERROR);
        $actual = [];
        foreach ($collection['item'] as $folder) {
            foreach ($folder['item'] as $item) {
                $request = $item['request'];
                $method = $request['method'];
                foreach ($request['body']['formdata'] ?? [] as $field) {
                    if ($field['key'] === '_method' && ! ($field['disabled'] ?? false)) {
                        $this->assertSame('POST', $method);
                        $method = $field['value'];
                    }
                }

                $url = $request['url']['raw'];
                $this->assertStringStartsWith('{{baseUrl}}/', $url);
                $path = preg_replace('/\{\{\w+\}\}/', '{}', substr($url, strlen('{{baseUrl}}')));
                $key = "$method $path";
                $this->assertArrayHasKey($key, $expected);
                $actual[] = $key;

                $event = collect($item['event'] ?? [])->firstWhere('listen', 'test');
                $script = implode("\n", $event['script']['exec'] ?? []);
                $this->assertSame(1, preg_match('/pm\.response\.to\.have\.status\((\d+)\)/', $script, $status), $key);
                $this->assertContains((int) $status[1], $expected[$key], $key);
                $this->assertStringContainsString('pm.expect(', $script, $key);
            }
        }
        $this->assertEqualsCanonicalizing(array_keys($expected), $actual);
    }
}
