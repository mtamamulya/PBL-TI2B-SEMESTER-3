<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;

class ApiDokumentasiController extends Controller
{
    private function izinkan(): void
    {
        abort_unless(config('api_docs.publik') || app()->isLocal(), 404);
    }

    public function ui()
    {
        $this->izinkan();

        return view('api-docs', [
            'kel2' => request()->routeIs('api.docs.kel2.*'),
            'kel3' => request()->routeIs('api.docs.kel3.*'),
        ]);
    }

    public function spec(): Response
    {
        $this->izinkan();

        $file = match (true) {
            request()->routeIs('api.docs.kel2.*') => base_path('docs/openapi-kelompok-2.yaml'),
            request()->routeIs('api.docs.kel3.*') => base_path('docs/openapi-kelompok-3.yaml'),
            default => config('api_docs.file'),
        };

        return response(file_get_contents($file), 200, [
            'Content-Type' => 'application/yaml; charset=UTF-8',
        ]);
    }

    public function postmanKel3()
    {
        $this->izinkan();

        return response()->download(base_path('postman/SIKAP-Kelompok-3.postman_collection.json'));
    }
}
