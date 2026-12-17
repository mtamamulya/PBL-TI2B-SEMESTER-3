<?php

namespace App\Http\Controllers;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
use App\Models\Dokumen;
use App\Models\Kegiatan;
use Illuminate\Http\Request;

/**
 * GET /surat-hasil/{dokumen}  (web, wajib login)
 * Surat hasil boleh dibuka oleh: pengaju, anggota kegiatan, admin, dan kaprodi. Selain itu 404.
 */
class SuratHasilController extends Controller
{
    public function unduh(Request $request, int $dokumen, SuratHasilService $service)
    {
        $user = $request->user()->loadMissing('role');
        $dok = Dokumen::query()->with(['jenisDokumen', 'kegiatan'])->findOrFail($dokumen);
        abort_unless($dok->jenisDokumen?->nama_jenis_dokumen === SuratHasilService::JENIS, 404);
        $kegiatan = $dok->kegiatan;
        $role = strtolower((string) $user->role?->nama_role);
        abort_unless($kegiatan && (in_array($role, ['admin', 'kaprodi'], true) || (int) $kegiatan->id_user === (int) $user->getKey()), 403);

        return $this->kirimPdf($dok, $service);
    }

    public function bukaPengajuan(Request $request, int $id, SuratHasilService $service)
    {
        $kegiatan = Kegiatan::findOrFail($id);
        $user = $request->user()->loadMissing('role');
        $role = strtolower((string) $user->role?->nama_role);
        abort_unless(in_array($role, ['admin', 'kaprodi'], true) || ($role === 'dosen' && (int) $kegiatan->id_user === (int) $user->getKey()), 403);
        $dok = $kegiatan->dokumen()->whereHas('jenisDokumen', fn ($q) => $q->whereRaw('LOWER(TRIM(nama_jenis_dokumen)) = ?', [mb_strtolower(SuratHasilService::JENIS)]))->latest('id_dokumen')->first();
        abort_if(! $dok, 404, 'Surat belum tersedia.');

        return $this->kirimPdf($dok, $service);
    }

    private function kirimPdf(Dokumen $dok, SuratHasilService $service)
    {
        $kegiatan = $dok->kegiatan;
        $pdf = $kegiatan ? $service->ambilPdf((int) $kegiatan->getKey()) : null;
        abort_if($pdf === null, 404, 'Surat belum tersedia.');

        return response($pdf, 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="surat-hasil-'.$kegiatan->getKey().'.pdf"', 'Cache-Control' => 'private, no-store']);
    }
}
