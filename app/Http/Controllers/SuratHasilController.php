<?php

namespace App\Http\Controllers;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
use App\Models\Dokumen;
use Illuminate\Http\Request;

/**
 * GET /surat-hasil/{dokumen}  (web, wajib login)
 * Surat hasil boleh dibuka oleh: pengaju, anggota kegiatan, admin, dan kaprodi. Selain itu 404.
 */
class SuratHasilController extends Controller
{
    public function unduh(Request $request, int $dokumen, SuratHasilService $service)
    {
        $user = $request->user();
        abort_unless($user, 404);

        $dok = Dokumen::query()->with(['jenisDokumen', 'kegiatan'])->find($dokumen);
        abort_unless(
            $dok
            && $dok->jenisDokumen?->nama_jenis_dokumen === SuratHasilService::JENIS
            && $dok->kegiatan,
            404
        );

        $kegiatan = $dok->kegiatan;
        $peran = $user->loadMissing('role')->role?->nama_role;

        $boleh = in_array($peran, ['admin', 'kaprodi'], true)
            || (int) $kegiatan->id_user === (int) $user->getKey()
            || $kegiatan->anggota()->where('id_user', $user->getKey())->exists();
        abort_unless($boleh, 404);

        $pdf = $service->ambilPdf((int) $kegiatan->getKey());
        abort_unless($pdf !== null, 404, 'Arsip surat tidak tersedia. Hubungi admin untuk memulihkan PDF asli.');

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="surat-hasil-'.$kegiatan->getKey().'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
