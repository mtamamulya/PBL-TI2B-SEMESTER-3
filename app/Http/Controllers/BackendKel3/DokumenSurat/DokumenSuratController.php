<?php

namespace App\Http\Controllers\BackendKel3\DokumenSurat;

use App\BackendKel1\PengajuanKaprodi\SuratHasilService;
use App\BackendKel3\Pengajuan\AlurPengajuan;
use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\JenisDokumen;
use App\Models\Kegiatan;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\BerkasPublik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class DokumenSuratController extends Controller
{
    public function index(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401, 'Tidak terautentikasi.');

        $kegiatan = Kegiatan::untukUser($user)->findOrFail($id);

        return ApiResponse::ok(
            $kegiatan->dokumen()->with('jenisDokumen')->get()->map($this->bentuk(...))
        );
    }

    public function store(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401, 'Tidak terautentikasi.');

        $data = $request->validate([
            'file' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'dokumen' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'berkas' => 'nullable|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'files' => 'nullable|array|max:20',
            'files.*' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:5120',
            'nama_file' => 'nullable|string|max:255',
            'id_jenis_dokumen' => 'nullable|integer|exists:jenis_dokumen,id_jenis_dokumen',
            'jenis_dokumen' => 'nullable|string|max:100',
            'file_path' => 'nullable|url:http,https|max:2048',
            'link_dokumen' => 'nullable|url:http,https|max:2048',
            'id_detail_kegiatan' => 'nullable|integer|exists:detail_kegiatan,id_detail_kegiatan',
            'ajukan_kembali' => 'sometimes|boolean',
        ]);

        $files = $request->file('files') ?? array_filter([
            $request->file('file') ?? $request->file('dokumen') ?? $request->file('berkas'),
        ]);
        $link = $data['link_dokumen'] ?? $data['file_path'] ?? null;

        if (! $files && ! $link) {
            return ApiResponse::gagal('Pilih berkas atau isi tautan dokumen.', 422);
        }

        $paths = [];

        try {
            $saved = DB::transaction(function () use ($request, $user, $id, $data, $files, $link, &$paths) {
                $kegiatan = $this->dapatDiubah($request, $id);
                $jenis = $data['id_jenis_dokumen'] ?? JenisDokumen::firstOrCreate([
                    'nama_jenis_dokumen' => $data['jenis_dokumen'] ?? 'Dokumen pendukung',
                ])->getKey();

                $saved = collect();
                foreach ($files ?: [null] as $file) {
                    $path = $file ? BerkasPublik::unggah($file, 'dokumen_perbaikan') : null;
                    if ($path) {
                        $paths[] = $path;
                    }

                    $saved->push(Dokumen::create([
                        'id_kegiatan' => $kegiatan->getKey(),
                        'id_jenis_dokumen' => $jenis,
                        'id_detail_kegiatan' => $data['id_detail_kegiatan'] ?? null,
                        'nama_file' => $file?->getClientOriginalName() ?? $data['nama_file'] ?? 'Dokumen',
                        'tipe_dokumen' => $file?->getMimeType() ?? 'tautan',
                        'link_dokumen' => $path ? Storage::disk('public')->url($path) : $link,
                        'is_lampiran' => false,
                    ]));
                }

                if ($request->boolean('ajukan_kembali')) {
                    app(AlurPengajuan::class)->ajukanUlang($id, (int) $user->getKey());
                }

                return $saved;
            });
        } catch (\Throwable $e) {
            Storage::disk('public')->delete($paths);
            throw $e;
        }

        return ApiResponse::ok($saved->map($this->bentuk(...)), 'Dokumen berhasil disimpan.', 201);
    }

    public function destroy(Request $request, int $id, int $dokumenId): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401, 'Tidak terautentikasi.');

        DB::transaction(function () use ($request, $id, $dokumenId) {
            $kegiatan = $this->dapatDiubah($request, $id);
            $dokumen = $kegiatan->dokumen()->findOrFail($dokumenId);
            abort_if($dokumen->buktiHistory()->exists(), 403, 'Bukti riwayat tidak dapat dihapus.');
            $dokumen->delete();
        });

        return ApiResponse::ok(null, 'Dokumen berhasil dihapus.');
    }

    public function showSurat(Request $request, int $id): Response|JsonResponse
    {
        $wantsPdf = $request->boolean('preview')
            || $request->boolean('download')
            || $request->boolean('pdf');

        if (! $wantsPdf && $request->wantsJson()) {
            $user = $request->user();
            abort_unless($user, 401, 'Tidak terautentikasi.');

            $k = Kegiatan::untukUser($user)
                ->with(['kategori', 'anggota', 'user'])
                ->findOrFail($id);

            $timelineAkhir = $k->timeline()
                ->reorder()
                ->orderByDesc('tanggal_status')
                ->orderByDesc('id_timeline')
                ->first();

            $status = $timelineAkhir?->status;

            if (! in_array($status, ['diterima', 'selesai'], true) || ! $k->nomor_sk) {
                return ApiResponse::gagal('Surat belum diterbitkan.', 404);
            }

            return ApiResponse::ok([
                'id_kegiatan' => $k->getKey(),
                'nama_kegiatan' => $k->nama_kegiatan,
                'nomor_sk' => $k->nomor_sk,
                'tanggal_sk' => $k->tanggal_sk,
                'status' => $status,
                'kategori' => $k->kategori?->nama_kategori,
            ], 'Surat berhasil dimuat.');
        }

        return $this->kirimSuratPdf($request, $id, $request->boolean('preview'));
    }

    public function exportPdfFinal(Request $request, int $id): Response|JsonResponse
    {
        return $this->kirimSuratPdf($request, $id, false);
    }

    public function bukaSurat(Request $request, int $id): Response|JsonResponse
    {
        $response = $this->kirimSuratPdf($request, $id, true);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }

    public function simpanTandaTangan(Request $request, int $id): JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401, 'Tidak terautentikasi.');

        $kegiatan = Kegiatan::untukUser($user)->findOrFail($id);
        abort_unless($this->userBerwenangTtd($user, $kegiatan), 403, 'Anda tidak berwenang menyimpan tanda tangan untuk surat ini.');

        $data = $request->validate([
            'tanda_tangan' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'file' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'tanda_tangan_base64' => 'nullable|string',
        ]);

        $file = $request->file('tanda_tangan') ?? $request->file('file');
        $base64 = $data['tanda_tangan_base64'] ?? null;

        if (! $file && ! $base64) {
            return ApiResponse::gagal('Unggah file gambar tanda tangan atau kirim tanda_tangan_base64.', 422);
        }

        $oldPath = $user->tanda_tangan_path;
        $newPath = null;

        if ($file) {
            $newPath = BerkasPublik::unggah($file, 'tanda_tangan');
        } elseif (is_string($base64)) {
            if (! preg_match('#^data:image/(png|jpe?g);base64,([A-Za-z0-9+/=]+)$#', trim($base64), $matches)) {
                return ApiResponse::gagal('Format tanda_tangan_base64 harus berupa gambar PNG atau JPG.', 422);
            }

            $binary = base64_decode($matches[2], true);
            if ($binary === false || strlen($binary) > 2 * 1024 * 1024) {
                return ApiResponse::gagal('Data tanda tangan tidak valid atau melebihi 2 MB.', 422);
            }

            $ext = $matches[1] === 'jpeg' ? 'jpg' : $matches[1];
            $newPath = 'tanda_tangan/'.Str::uuid().'.'.$ext;
            BerkasPublik::tulis($newPath, $binary);
        }

        $user->forceFill([
            'tanda_tangan_path' => $newPath,
        ])->save();

        if ($oldPath && $oldPath !== $newPath) {
            $cleanOld = ltrim((string) preg_replace('#^/?storage/#', '', $oldPath), '/');
            if ($cleanOld !== '' && ! str_contains($cleanOld, '..')) {
                DB::afterCommit(fn () => Storage::disk('public')->delete($cleanOld));
            }
        }

        return ApiResponse::ok([
            'tanda_tangan_path' => $newPath,
            'tanda_tangan_url' => $newPath ? Storage::disk('public')->url($newPath) : null,
        ], 'Tanda tangan berhasil disimpan.');
    }

    private function kirimSuratPdf(Request $request, int $id, bool $preview): Response|JsonResponse
    {
        $user = $request->user();
        abort_unless($user, 401, 'Tidak terautentikasi.');

        $k = Kegiatan::untukUser($user)->findOrFail($id);
        if (! in_array($k->statusTerkini?->status, ['diterima', 'selesai'], true) || ! $k->nomor_sk) {
            return ApiResponse::gagal('Surat belum diterbitkan.', 404);
        }

        $pdf = app(SuratHasilService::class)->ambilPdf($id);
        if ($pdf === null) {
            return ApiResponse::gagal('Arsip surat tidak tersedia. Hubungi admin untuk memulihkan PDF asli.', 404);
        }

        $nama = 'Surat-'.Str::slug($k->nama_kegiatan ?: 'kegiatan-'.$id).'.pdf';

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => ($preview ? 'inline' : 'attachment').'; filename="'.$nama.'"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    private function userBerwenangTtd(User $user, Kegiatan $kegiatan): bool
    {
        return (int) $user->getKey() === (int) $kegiatan->id_user;
    }

    private function dapatDiubah(Request $request, int $id): Kegiatan
    {
        $user = $request->user();
        abort_unless($user, 401, 'Tidak terautentikasi.');

        $k = Kegiatan::where('id_user', $user->getKey())->lockForUpdate()->findOrFail($id);
        $status = $k->timeline()->reorder()->orderByDesc('tanggal_status')->orderByDesc('id_timeline')->value('status');
        abort_unless($status === null || $status === 'direvisi', 403, 'Lampiran hanya dapat diubah sebelum diajukan atau saat direvisi.');

        return $k;
    }

    private function bentuk(Dokumen $dokumen): array
    {
        return $dokumen->toArray() + [
            'id' => $dokumen->getKey(),
            'jenis_dokumen' => $dokumen->jenisDokumen?->nama_jenis_dokumen,
            'file_path' => $dokumen->link_dokumen,
        ];
    }
}
