<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\Http\Controllers\Controller;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\NotifikasiStaf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Halaman dan aksi baca notifikasi untuk admin dan kaprodi. */
class AdminKaprodiNotifikasiController extends Controller
{
    public function index(Request $request)
    {
        [$prefix, $layout] = $this->peran($request);
        $apiError = null;

        try {
            $notifikasi = NotifikasiStaf::daftar($prefix);
        } catch (ApiException $e) {
            $notifikasi = [];
            $apiError = $e->getMessage();
        }
        $jumlahLonceng = NotifikasiStaf::jumlahBelumDibaca($prefix);

        return view('admin.notifikasi', compact('notifikasi', 'prefix', 'layout', 'apiError', 'jumlahLonceng'));
    }

    public function baca(Request $request, string $id): JsonResponse
    {
        [$prefix] = $this->peran($request);

        try {
            $data = $this->dataAksi(ApiClient::pengguna()->post(
                '/'.$prefix.'/notifikasi/'.rawurlencode($id).'/baca'
            ));
            NotifikasiStaf::lupakanCacheJumlah($prefix, (string) $request->user()->getAuthIdentifier());

            return response()->json(['ok' => true, 'data' => $data]);
        } catch (ApiException $e) {
            return $this->aksiGagal($e);
        }
    }

    public function bacaSemua(Request $request): JsonResponse
    {
        [$prefix] = $this->peran($request);

        try {
            $data = $this->dataAksi(ApiClient::pengguna()->post('/'.$prefix.'/notifikasi/baca-semua'));
            NotifikasiStaf::lupakanCacheJumlah($prefix, (string) $request->user()->getAuthIdentifier());

            return response()->json(['ok' => true, 'data' => $data]);
        } catch (ApiException $e) {
            return $this->aksiGagal($e);
        }
    }

    private function dataAksi(array $respons): array
    {
        if (($respons['success'] ?? false) !== true || ! is_array($respons['data'] ?? null)) {
            throw new ApiException(502, 'Respons aksi notifikasi dari API tidak valid.');
        }

        return $respons['data'];
    }

    private function aksiGagal(ApiException $exception): JsonResponse
    {
        return response()->json(
            ['ok' => false, 'message' => $exception->getMessage()],
            $exception->getStatusCode()
        );
    }

    /** @return array{0:string,1:string} */
    private function peran(Request $request): array
    {
        $kaprodi = $request->routeIs('kaprodi.*');

        return [$kaprodi ? 'kaprodi' : 'admin', $kaprodi ? 'layouts.kaprodi' : 'layouts.admin'];
    }
}
