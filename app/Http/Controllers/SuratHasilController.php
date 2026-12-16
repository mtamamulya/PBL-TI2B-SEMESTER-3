<?php

namespace App\Http\Controllers;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
use App\Models\Dokumen;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * GET /surat-hasil/{dokumen}  (web, wajib login)
 * Surat hasil boleh dibuka oleh: pengaju, anggota kegiatan, admin, dan kaprodi. Selain itu 404.
 */
class SuratHasilController extends Controller
{
    public function unduh(Request $request, int $dokumen)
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

        $path = SuratHasilService::path($kegiatan->getKey());
        abort_unless(Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $dok->nama_file, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="surat-hasil-'.$kegiatan->getKey().'.pdf"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
