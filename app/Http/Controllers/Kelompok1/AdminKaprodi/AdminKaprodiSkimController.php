<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\Http\Controllers\Controller;
use App\Support\ApiException;
use App\Support\PanggilApiWeb;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Halaman master Skim (admin + kaprodi, keduanya bisa CRUD).
 * Data lewat REST API /api/v1/skim (dibuat Virgi di app/BackendKel1/Skim).
 */
class AdminKaprodiSkimController extends Controller
{
    use PanggilApiWeb;

    public function index(Request $request)
    {
        [$prefix, $layout] = $this->peran($request);

        $rows = [];
        $page = 1;
        do {
            $hasil = $this->apiGet('/skim', ['per_page' => 100, 'page' => $page]);
            foreach ($hasil['data'] ?? [] as $item) {
                $rows[] = $this->bentukBaris($item);
            }
            $page++;
        } while ($page <= ($hasil['meta']['last_page'] ?? 1));

        return view('admin.skim', compact('rows', 'prefix', 'layout'));
    }

    public function store(Request $request): JsonResponse
    {
        $data = $this->validasi($request);

        try {
            $hasil = $this->apiPost('/skim', ['nama_skim' => $data['name']]);
        } catch (ApiException $e) {
            return $this->responGagalApi($e);
        }

        return response()->json(['ok' => true, 'row' => $this->bentukBaris($hasil['data'] ?? [])]);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $data = $this->validasi($request);

        try {
            $hasil = $this->apiPut("/skim/{$id}", ['nama_skim' => $data['name']]);
        } catch (ApiException $e) {
            return $this->responGagalApi($e);
        }

        return response()->json(['ok' => true, 'row' => $this->bentukBaris($hasil['data'] ?? [])]);
    }

    public function destroy(string $id): JsonResponse
    {
        try {
            $this->apiDelete("/skim/{$id}");
        } catch (ApiException $e) {
            return $this->responGagalApi($e);
        }

        return response()->json(['ok' => true]);
    }

    /** @return array{0:string,1:string} */
    private function peran(Request $request): array
    {
        $kaprodi = $request->routeIs('kaprodi.*');

        return [$kaprodi ? 'kaprodi' : 'admin', $kaprodi ? 'layouts.kaprodi' : 'layouts.admin'];
    }

    private function validasi(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama skim wajib diisi.',
            'name.max' => 'Nama skim maksimal 100 karakter.',
        ]);
    }

    /** @param array<string, mixed> $item */
    private function bentukBaris(array $item): array
    {
        return [
            'id' => $item['id_skim'] ?? null,
            'name' => $item['nama_skim'] ?? '',
            'total' => (int) ($item['total_kegiatan'] ?? 0),
        ];
    }

    private function responGagalApi(ApiException $e): JsonResponse
    {
        $status = method_exists($e, 'getStatusCode')
            ? $e->getStatusCode()
            : ($e->status ?? ($e->getCode() ?: 422));

        if ($status < 400 || $status > 599) {
            $status = 422;
        }

        return response()->json(['message' => $e->getMessage()], $status);
    }
}
