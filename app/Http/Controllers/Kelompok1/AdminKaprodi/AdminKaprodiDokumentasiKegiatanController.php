<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\Support\ApiClient;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;

class AdminKaprodiDokumentasiKegiatanController
{
    private function path(int $id): string
    {
        return "/admin/kegiatan/{$id}/dokumentasi";
    }

    public function index(int $id)
    {
        return response()->json(ApiClient::pengguna()->get($this->path($id)))->header('Cache-Control', 'private, no-store');
    }

    public function store(Request $request, int $id)
    {
        $data = $request->validate([
            'file' => ['required', 'file', 'max:10240'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ]);

        return response()->json(ApiClient::pengguna()->post($this->path($id),
            ['keterangan' => $data['keterangan'] ?? ''], ['file' => $data['file']]), 201);
    }

    public function destroy(int $id, int $file)
    {
        return ApiClient::pengguna()->delete($this->path($id).'/'.$file);
    }

    public function show(Request $request, int $id, int $file)
    {
        // Teruskan respons biner tanpa mengekspos token sesi atau lokasi file ke browser.
        try {
            $res = Http::baseUrl(config('api_client.base_url') ?: url('/api/v1'))
                ->withToken((string) session('api_token'))->acceptJson()->withoutRedirecting()
                ->timeout((int) config('api_client.timeout', 10))
                ->get($this->path($id).'/'.$file, ['unduh' => (int) $request->boolean('unduh')]);
        } catch (ConnectionException) {
            abort(503);
        }
        abort_unless($res->ok(), $res->failed() ? $res->status() : 502);
        $mime = $res->header('Content-Type');
        abort_unless(in_array($mime, ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'], true), 502);

        return response($res->body(), 200, [
            'Content-Type' => $mime,
            'Content-Disposition' => $res->header('Content-Disposition'),
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
