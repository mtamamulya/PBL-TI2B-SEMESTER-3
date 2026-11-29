<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\Http\Controllers\Controller;
use App\Support\ApiClient;
use App\Support\ApiException;
use App\Support\NotifikasiStaf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Notifikasi admin + kaprodi (satu controller, satu halaman, beda $prefix/$layout).
 *
 * FASE 1 (sekarang): MODE DUMMY. Data dari App\Support\NotifikasiStaf, status "dibaca" di session.
 * FASE 3: cabang non-dummy diisi panggilan ke API notifikasi Kelompok 1 (dibuat di Fase 2).
 */
class AdminKaprodiNotifikasiController extends Controller
{
    public function index(Request $request)
    {
        [$prefix, $layout] = $this->peran($request);
        $dummy = NotifikasiStaf::modeDummy();
        $apiError = null;

        try {
            $notifikasi = NotifikasiStaf::daftar($prefix, $this->dibaca($request, $prefix));
        } catch (ApiException $e) {
            $notifikasi = [];
            $apiError = $e->getMessage();
        }
        $jumlahLonceng = NotifikasiStaf::jumlahBelumDibaca($prefix);

        return view('admin.notifikasi', compact('notifikasi', 'prefix', 'layout', 'dummy', 'apiError', 'jumlahLonceng'));
    }

    public function baca(Request $request, string $id): JsonResponse
    {
        [$prefix] = $this->peran($request);

        if (NotifikasiStaf::modeDummy()) {
            // id milik peran lain (atau tidak dikenal) = 404, tidak bocor.
            if (! NotifikasiStaf::idValid($prefix, $id)) {
                return response()->json(['ok' => false, 'message' => 'Notifikasi tidak ditemukan.'], 404);
            }

            $this->simpanDibaca($request, $prefix, [$id]);

            return response()->json(['ok' => true, 'data' => ['id' => $id, 'belum_dibaca' => false]]);
        }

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

        if (NotifikasiStaf::modeDummy()) {
            $belum = array_values(array_filter(
                NotifikasiStaf::daftar($prefix, $this->dibaca($request, $prefix)),
                fn ($n) => $n['unread']
            ));
            $this->simpanDibaca($request, $prefix, array_column($belum, 'id'));

            return response()->json(['ok' => true, 'data' => ['jumlah_ditandai' => count($belum)]]);
        }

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

    /** @return list<string> */
    private function dibaca(Request $request, string $prefix): array
    {
        return array_values((array) $request->session()->get(NotifikasiStaf::kunciSession($prefix), []));
    }

    /** @param list<string> $ids */
    private function simpanDibaca(Request $request, string $prefix, array $ids): void
    {
        $request->session()->put(
            NotifikasiStaf::kunciSession($prefix),
            array_values(array_unique(array_merge($this->dibaca($request, $prefix), $ids)))
        );
    }

    /** @return array{0:string,1:string} */
    private function peran(Request $request): array
    {
        $kaprodi = $request->routeIs('kaprodi.*');

        return [$kaprodi ? 'kaprodi' : 'admin', $kaprodi ? 'layouts.kaprodi' : 'layouts.admin'];
    }
}
