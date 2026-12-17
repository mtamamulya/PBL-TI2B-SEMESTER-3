<?php

namespace App\BackendKel3\Pengajuan;

use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengajuanController extends Controller
{
    public function __construct(
        private AlurPengajuan $alurPengajuan
    ) {}

    /**
     * GET /dosen/pengajuan
     * Daftar pengajuan dosen login dengan filter status & pencarian.
     */
    public function index(Request $request): JsonResponse
    {
        $filterStatus = strtolower(trim($request->string('status')->toString()));
        $search = $request->query('search');

        $query = Kegiatan::with(['kategori', 'statusTerkini'])
            ->whereHas('kategori', fn ($q) => $q->butuhSurat())
            ->withMin([
                'timeline as tanggal_pengajuan' => fn ($q) => $q->where('status', AlurPengajuan::STATUS_DIAJUKAN),
            ], 'tanggal_status')
            ->withCasts(['tanggal_pengajuan' => 'datetime'])
            ->where('id_user', $request->user()->getKey());

        // Draft belum memiliki baris timeline sampai pengajuan pertama.
        if ($filterStatus === 'draft') {
            $query->whereDoesntHave('timeline');
        } elseif ($filterStatus !== '' && $filterStatus !== 'semua') {
            $query->whereHas('statusTerkini', fn ($q) => $q->where('status', $filterStatus));
        }

        if (! empty($search)) {
            $query->where('nama_kegiatan', 'like', "%{$search}%");
        }

        $daftarPengajuan = $query->latest('updated_at')->get();

        return response()->json([
            'status' => 'success',
            'data' => $daftarPengajuan,
        ]);
    }

    /**
     * GET /dosen/pengajuan/{id}/timeline
     * Menampilkan semua tahap beserta tanggal dan catatan revisi.
     */
    public function timeline(Request $request, int $id): JsonResponse
    {
        $idUser = (int) $request->user()->getKey();

        $kegiatan = Kegiatan::with(['kategori', 'timeline.pelaku.role', 'statusTerkini', 'skim', 'kelompokBidang'])
            ->where('id_kegiatan', $id)
            ->where(fn ($q) => $q->where('id_user', $idUser)
                ->orWhere(fn ($bimbingan) => $bimbingan->bimbinganDosen($request->user())))
            ->firstOrFail();

        return response()->json([
            'status' => 'success',
            'data' => [
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'nama_kegiatan' => $kegiatan->nama_kegiatan,
                'kategori' => $kegiatan->kategori,
                'skim' => $kegiatan->skim?->nama_skim,
                'kelompok_bidang' => $kegiatan->kelompokBidang?->nama_kelompok_bidang,
                'status_terkini' => $kegiatan->statusTerkini?->status,
                'riwayat_tahapan' => $kegiatan->timeline->map(function ($item) {
                    return [
                        'id_timeline' => $item->id_timeline,
                        'peran_peninjau' => match (strtolower($item->pelaku?->role?->nama_role ?? '')) {
                            'admin' => 'Admin',
                            'kaprodi' => 'Kaprodi',
                            default => null,
                        },
                        'status' => $item->status,
                        'catatan_revisi' => $item->catatan_revisi,
                        'tanggal_status' => $item->tanggal_status?->toIso8601String(),
                    ];
                }),
            ],
        ]);
    }

    /**
     * POST /dosen/pengajuan/{id}/ajukan
     */
    public function ajukan(Request $request, int $id): JsonResponse
    {
        $idUser = (int) $request->user()->getKey();
        $timeline = $this->alurPengajuan->ajukanBaru($id, $idUser);

        return response()->json([
            'status' => 'success',
            'message' => 'Kegiatan berhasil diajukan.',
            'data' => $timeline,
        ], 201);
    }

    /**
     * POST /dosen/pengajuan/{id}/ajukan-ulang
     */
    public function ajukanUlang(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'catatan' => 'nullable|string|max:1000',
        ]);

        $idUser = (int) $request->user()->getKey();
        $timeline = $this->alurPengajuan->ajukanUlang(
            $id,
            $idUser,
            $request->input('catatan')
        );

        return response()->json([
            'status' => 'success',
            'message' => 'Pengajuan ulang berhasil dikirim.',
            'data' => $timeline,
        ], 201);
    }
}
