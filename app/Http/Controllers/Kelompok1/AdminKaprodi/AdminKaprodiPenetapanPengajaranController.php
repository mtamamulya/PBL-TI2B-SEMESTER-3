<?php

namespace App\Http\Controllers\Kelompok1\AdminKaprodi;

use App\Http\Controllers\Controller;
use App\Support\PenetapanPengajaranProxy;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminKaprodiPenetapanPengajaranController extends Controller
{
    public function index(Request $request)
    {
        $peran = str_starts_with((string) $request->route()?->getName(), 'kaprodi.') ? 'kaprodi' : 'admin';

        return view('admin-kaprodi.penetapan-pengajaran', [
            'peran' => $peran,
            'layout' => $peran === 'kaprodi' ? 'layouts.kaprodi' : 'layouts.admin',
            'routePrefix' => $peran.'.kurikulum.penetapan-pengajaran',
            'dashboardRoute' => $peran.'.dashboard',
            'loginUrl' => route('login'),
            'initialQuery' => [
                'id_tahun_akademik' => $request->query('id_tahun_akademik'),
                'angkatan' => $request->query('angkatan'),
                'tab' => in_array($request->query('tab'), ['paket', 'pengampu', 'arsip'], true) ? $request->query('tab') : 'paket',
            ],
        ]);
    }

    public function opsi(Request $request): JsonResponse
    {
        $query = array_filter([
            'id_tahun_akademik' => $request->query('id_tahun_akademik'),
            'angkatan' => $request->query('angkatan'),
        ], fn ($v) => $v !== null && $v !== '');

        return PenetapanPengajaranProxy::get('/opsi', $query);
    }

    public function arsipIndex(Request $request): JsonResponse
    {
        return PenetapanPengajaranProxy::get('/arsip', $request->only('id_tahun_akademik', 'angkatan'));
    }

    public function arsipDetail(int $id): JsonResponse
    {
        return PenetapanPengajaranProxy::get("/arsip/{$id}");
    }

    public function arsipHapus(int $id): JsonResponse
    {
        return PenetapanPengajaranProxy::delete("/arsip/{$id}");
    }

    public function arsipPulihkan(int $id): JsonResponse
    {
        return PenetapanPengajaranProxy::patch("/arsip/{$id}/pulihkan");
    }

    public function paketIndex(Request $request): JsonResponse
    {
        return PenetapanPengajaranProxy::get('/paket', [
            'id_tahun_akademik' => $request->query('id_tahun_akademik'),
            'angkatan' => $request->query('angkatan'),
        ]);
    }

    public function paketStore(Request $request): JsonResponse
    {
        return PenetapanPengajaranProxy::post('/paket', [
            'id_tahun_akademik' => $request->input('id_tahun_akademik'),
            'angkatan' => $request->input('angkatan'),
            'id_mk' => $request->input('id_mk'),
            'jumlah_pertemuan' => $request->input('jumlah_pertemuan'),
        ]);
    }

    public function paketUpdate(Request $request, int $idPaket): JsonResponse
    {
        return PenetapanPengajaranProxy::patch("/paket/{$idPaket}", [
            'jumlah_pertemuan' => $request->input('jumlah_pertemuan'),
        ]);
    }

    public function paketDestroy(int $idPaket): JsonResponse
    {
        return PenetapanPengajaranProxy::delete("/paket/{$idPaket}");
    }

    public function pengampuPaket(Request $request, int $idPaket): JsonResponse
    {
        return PenetapanPengajaranProxy::patch("/paket/{$idPaket}/pengampu", [
            'id_dosen' => $request->input('id_dosen'),
        ]);
    }

    public function pengampuIndex(Request $request): JsonResponse
    {
        return PenetapanPengajaranProxy::get('/pengampu', [
            'id_paket' => $request->query('id_paket'),
        ]);
    }

    public function pengampuStore(Request $request): JsonResponse
    {
        return PenetapanPengajaranProxy::post('/pengampu', [
            'id_paket' => $request->input('id_paket'),
            'id_enrollment_tingkat_kelas' => $request->input('id_enrollment_tingkat_kelas'),
            'id_dosen' => $request->input('id_dosen'),
        ]);
    }

    public function pengampuUpdate(Request $request, int $idPenugasan): JsonResponse
    {
        return PenetapanPengajaranProxy::patch("/pengampu/{$idPenugasan}", [
            'id_dosen' => $request->input('id_dosen'),
        ]);
    }

    public function pengampuDestroy(int $idPenugasan): JsonResponse
    {
        return PenetapanPengajaranProxy::delete("/pengampu/{$idPenugasan}");
    }

    public function penggantiIndex(int $idPenugasan): JsonResponse
    {
        return PenetapanPengajaranProxy::get("/pengampu/{$idPenugasan}/pengganti");
    }

    public function penggantiStore(Request $request, int $idPenugasan): JsonResponse
    {
        return PenetapanPengajaranProxy::post("/pengampu/{$idPenugasan}/pengganti", [
            'id_dosen' => $request->input('id_dosen'),
            'pertemuan_mulai' => $request->input('pertemuan_mulai'),
            'pertemuan_sampai' => $request->input('pertemuan_sampai'),
        ]);
    }

    public function penggantiUpdate(Request $request, int $idPenugasan, int $idPengganti): JsonResponse
    {
        return PenetapanPengajaranProxy::patch("/pengampu/{$idPenugasan}/pengganti/{$idPengganti}", [
            'id_dosen' => $request->input('id_dosen'),
            'pertemuan_mulai' => $request->input('pertemuan_mulai'),
            'pertemuan_sampai' => $request->input('pertemuan_sampai'),
        ]);
    }

    public function penggantiDestroy(int $idPenugasan, int $idPengganti): JsonResponse
    {
        return PenetapanPengajaranProxy::delete("/pengampu/{$idPenugasan}/pengganti/{$idPengganti}");
    }
}
