<?php

namespace App\BackendKel1\PengajuanKaprodi;

use App\BackendKel1\PengajuanAdmin\PengajuanAdminController;
use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\Timeline;
use App\Repositories\SuratPersetujuanStore;
use App\Support\ApiResponse;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * GET  /api/v1/kaprodi/pengajuan               (daftar pengajuan yang diteruskan admin - khusus kaprodi)
 * GET  /api/v1/kaprodi/pengajuan/{id}          (detail pengajuan lengkap - khusus kaprodi)
 * POST /api/v1/kaprodi/pengajuan/{id}/keputusan (setujui / revisi / tolak - khusus kaprodi)
 */
class PengajuanKaprodiController extends Controller
{
    private const STATUS_VALID = ['direview', 'diterima', 'selesai', 'direvisi', 'ditolak'];

    public function index(Request $request): JsonResponse
    {
        if ($this->bukanKaprodi($request)) {
            return $this->dilarang();
        }

        $request->validate([
            'status' => ['nullable', 'string', 'in:semua,menunggu,'.implode(',', self::STATUS_VALID)],
            'q' => ['nullable', 'string', 'max:100'],
            'sorot' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $statusFilter = $request->query('status', 'semua');

        $query = Kegiatan::query()
            ->with([
                'kategori.jenisKegiatan',
                'user.mahasiswa',
                'user.dosen',
                'user.role',
                'statusTerkini',
                'detail.isianKategori',
            ])
            // Hanya pengajuan yang pernah dikirim admin ke kaprodi (pernah berstatus direview)
            ->whereHas('timeline', fn (Builder $t) => $t->where('status', 'direview'))
            ->whereHas('kategori', fn (Builder $k) => $k->butuhSurat())
            ->when($statusFilter === 'menunggu', function (Builder $q) {
                $q->whereHas('statusTerkini', fn (Builder $t) => $t->where('status', 'direview'));
            })
            ->when(in_array($statusFilter, self::STATUS_VALID, true), function (Builder $q) use ($statusFilter) {
                $q->whereHas('statusTerkini', fn (Builder $t) => $t->where('status', $statusFilter));
            })
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $kata = '%'.$request->query('q').'%';
                $q->where(function (Builder $sub) use ($kata) {
                    $sub->where('nama_kegiatan', 'like', $kata)
                        ->orWhere('nomor_sk', 'like', $kata)
                        ->orWhereHas('user.mahasiswa', fn (Builder $m) => $m->where('nama', 'like', $kata)->orWhere('nim', 'like', $kata))
                        ->orWhereHas('user.dosen', fn (Builder $d) => $d->where('nama', 'like', $kata)->orWhere('nip', 'like', $kata));
                });
            })
            ->when($request->filled('sorot'), fn (Builder $q) => $q->orderByRaw(
                'CASE WHEN id_kegiatan = ? THEN 0 ELSE 1 END', [$request->integer('sorot')]
            ))
            ->orderByDesc('id_kegiatan');

        $paginator = $query->paginate((int) $request->query('per_page', 15));

        return ApiResponse::paginated(
            $paginator,
            $paginator->getCollection()->map(fn (Kegiatan $k) => PengajuanAdminController::bentuk($k))->all()
        );
    }

    public function show(Request $request, int $id): JsonResponse
    {
        if ($this->bukanKaprodi($request)) {
            return $this->dilarang();
        }

        $k = $this->cariUntukKaprodi($id);
        if (! $k) {
            return ApiResponse::gagal('Pengajuan kegiatan tidak ditemukan.', 404);
        }

        return ApiResponse::ok(PengajuanAdminController::bentuk($k, true));
    }

    public function keputusan(Request $request, int $id): JsonResponse
    {
        if ($this->bukanKaprodi($request)) {
            return $this->dilarang();
        }

        $k = $this->cariUntukKaprodi($id);
        if (! $k) {
            return ApiResponse::gagal('Pengajuan kegiatan tidak ditemukan.', 404);
        }

        if ($k->statusTerkini?->status !== 'direview') {
            return ApiResponse::gagal('Pengajuan ini tidak sedang menunggu tanda tangan Kaprodi.', 409);
        }

        if (! $request->filled('catatan_revisi') && $request->filled('catatan')) {
            $request->merge(['catatan_revisi' => $request->input('catatan')]);
        }

        $data = $request->validate([
            'aksi' => ['required', 'in:setujui,revisi,tolak'],
            'catatan_revisi' => ['nullable', 'string', 'max:1000', 'required_if:aksi,revisi,tolak'],
            'nomor_sk_pratinjau' => ['sometimes', 'nullable', 'string', 'max:100'],
        ], [
            'aksi.required' => 'Aksi keputusan wajib dipilih.',
            'aksi.in' => 'Aksi keputusan tidak valid.',
            'catatan_revisi.required_if' => 'Catatan wajib diisi saat meminta revisi atau menolak.',
            'catatan_revisi.max' => 'Catatan maksimal 1000 karakter.',
        ]);

        $surat = app(SuratHasilService::class);
        if ($data['aksi'] === 'setujui' && ! $surat->gdTersedia()) {
            $pesan = 'Surat belum disetujui. Ekstensi GD pada PHP belum aktif. Minta pengelola server mengaktifkan GD untuk membuat PDF.';

            return ApiResponse::gagal($pesan, 503, ['aksi' => [$pesan]]);
        }

        DB::transaction(function () use ($k, $data, $request, $surat) {
            $k = Kegiatan::lockForUpdate()->findOrFail($k->getKey());
            $terakhir = $k->statusTerkini;
            abort_unless($terakhir?->status === 'direview', 409, 'Pengajuan sudah diproses.');
            $waktuStatus = ($terakhir?->tanggal_status && now()->lte($terakhir->tanggal_status))
                ? $terakhir->tanggal_status->copy()->addSecond()
                : now();

            if ($data['aksi'] === 'setujui') {
                if (array_key_exists('nomor_sk_pratinjau', $data)
                    && (string) $data['nomor_sk_pratinjau'] !== (string) $k->nomor_sk) {
                    throw new HttpResponseException(ApiResponse::gagal('Nomor surat sudah dikoreksi Admin. Periksa pratinjau terbaru sebelum menandatangani.', 409));
                }

                $template = $k->kategori()->lockForUpdate()->value('isi_surat');
                $teks = html_entity_decode(strip_tags((string) $template), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                if (! preg_match('/[^\s\p{Z}\p{Cf}]/u', $teks)) {
                    throw ValidationException::withMessages([
                        'aksi' => 'Lengkapi template surat kategori sebelum menyetujui pengajuan.',
                    ]);
                }

                $timeline = new Timeline;
                $timeline->forceFill([
                    'id_kegiatan' => $k->id_kegiatan,
                    'status' => 'diterima',
                    'tanggal_status' => $waktuStatus,
                    'catatan_revisi' => null,
                    'id_user' => $request->user()->getKey(),
                ])->save();
                app(SuratPersetujuanStore::class)->tandatangani((string) $k->getKey(), $request->user());

                // Surat final (PDF) dicatat sebagai dokumen berjenis "Surat Hasil". Gagal membuat PDF = persetujuan dibatalkan.
                try {
                    $surat->buat(
                        PengajuanAdminController::bentuk($this->cariUntukKaprodi((int) $k->getKey()), true),
                        $timeline
                    );
                } catch (Throwable $e) {
                    report($e);
                    $pesan = 'PDF surat gagal dibuat atau disimpan. Persetujuan dibatalkan. Coba lagi atau hubungi pengelola server.';

                    // Lempar exception agar timeline dan tanda tangan ikut dibatalkan.
                    throw new HttpResponseException(ApiResponse::gagal($pesan, 503, ['aksi' => [$pesan]]));
                }

                return;
            }

            // Revisi atau tolak: kembalikan ke antrean admin dan kosongkan nomor SK
            $statusBaru = $data['aksi'] === 'revisi' ? 'direvisi' : 'ditolak';

            $k->update([
                'nomor_sk' => null,
                'tanggal_sk' => null,
            ]);

            $k->dokumen()->update(['is_lampiran' => false]);

            (new Timeline)->forceFill([
                'id_kegiatan' => $k->id_kegiatan,
                'status' => $statusBaru,
                'tanggal_status' => $waktuStatus,
                'catatan_revisi' => trim((string) $data['catatan_revisi']),
                'id_user' => $request->user()->getKey(),
            ])->save();
        });

        $pesan = match ($data['aksi']) {
            'setujui' => 'Surat berhasil ditandatangani dan pengajuan disetujui Kaprodi.',
            'revisi' => 'Pengajuan dikembalikan ke Admin untuk direvisi.',
            'tolak' => 'Pengajuan ditolak oleh Kaprodi.',
        };

        return ApiResponse::ok(PengajuanAdminController::bentuk($this->cariUntukKaprodi($id), true), $pesan);
    }

    private function cariUntukKaprodi(int $id): ?Kegiatan
    {
        return Kegiatan::query()
            ->whereHas('timeline', fn (Builder $t) => $t->where('status', 'direview'))
            ->whereHas('kategori', fn (Builder $k) => $k->butuhSurat())
            ->with([
                'kategori.jenisKegiatan',
                'user.mahasiswa',
                'user.dosen',
                'user.role',
                'statusTerkini',
                'timeline',
                'detail.isianKategori',
                'dokumen',
                'anggota.user.mahasiswa',
                'anggota.user.dosen',
                'anggota.user.role',
            ])
            ->find($id);
    }

    private function bukanKaprodi(Request $request): bool
    {
        return $request->user()?->loadMissing('role')->role?->nama_role !== 'kaprodi';
    }

    private function dilarang(): JsonResponse
    {
        return ApiResponse::gagal('Hanya Kaprodi yang dapat mengakses halaman ini.', 403);
    }
}
