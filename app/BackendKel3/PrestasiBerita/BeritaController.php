<?php

namespace App\BackendKel3\PrestasiBerita;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\Prestasi;
use App\Support\BeritaSampul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BeritaController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();
        $query = Berita::where('berita.id_user', $user->id_user)
            ->with(['kegiatan.kategori', 'kategori'])
            ->when($request->filled('status'), function ($q) use ($request) {
                $status = $request->input('status');
                $q->whereIn('status', match ($status) {
                    'direvisi' => ['revisi', 'direvisi'],
                    'dipublikasikan' => ['publish'],
                    default => [$status],
                });
            })
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%'.$request->input('search').'%';
                $q->where(fn ($rows) => $rows->where('judul_berita', 'like', $term)
                    ->orWhereHas('kategori', fn ($category) => $category->where('nama_kategori', 'like', $term))
                    ->orWhereHas('kegiatan.kategori', fn ($category) => $category->where('nama_kategori', 'like', $term)));
            });

        $arah = $request->input('arah') === 'asc' ? 'asc' : 'desc';
        $kolom = $request->input('urut');
        if ($kolom === 'kategori') {
            $query->select('berita.*')
                ->leftJoin('kategori as langsung', 'langsung.id_kategori', '=', 'berita.id_kategori')
                ->leftJoin('kegiatan as sumber', 'sumber.id_kegiatan', '=', 'berita.id_kegiatan')
                ->leftJoin('kategori as terkait', 'terkait.id_kategori', '=', 'sumber.id_kategori')
                ->orderByRaw("COALESCE(langsung.nama_kategori, terkait.nama_kategori, CASE WHEN berita.id_prestasi IS NULL THEN 'Mandiri' ELSE 'Prestasi' END) ".$arah);
        } elseif ($kolom === 'status') {
            $query->orderByRaw("CASE berita.status WHEN 'publish' THEN 'dipublikasikan' WHEN 'revisi' THEN 'direvisi' ELSE berita.status END ".$arah);
        } elseif ($kolom === 'judul') {
            $query->orderBy('judul_berita', $arah);
        } else {
            $query->orderBy('berita.created_at', $kolom === 'tanggal' ? $arah : 'desc');
        }

        $data = $query->orderByDesc('berita.id_berita')
            ->paginate(max(1, min(100, $request->integer('per_page', 10))));

        return response()->json([
            'success' => true,
            'message' => 'Daftar berita berhasil diambil.',
            'data' => $data->items(),
            'meta' => [
                'current_page' => $data->currentPage(),
                'last_page' => $data->lastPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
            ],
        ]);
    }

    public function opsi(Request $request)
    {
        $user = $request->user();
        $kegiatan = Kegiatan::untukUser($user)
            ->orderBy('nama_kegiatan')
            ->get()
            ->map(fn ($k) => [
                'id' => $k->id_kegiatan,
                'nama' => $k->nama_kegiatan,
            ]);

        return response()->json(['success' => true, 'message' => 'Opsi form berita berhasil diambil.', 'data' => [
            'kegiatan' => $kegiatan,
            'prestasi' => Prestasi::where('id_user', $user->getKey())->orderBy('nama_lomba')->get(['id_prestasi', 'nama_lomba']),
            'kategori' => Kategori::orderBy('nama_kategori')
                ->orderByRaw("CASE WHEN kebutuhan = 'kegiatan' THEN 0 ELSE 1 END")
                ->orderBy('id_kategori')
                ->get(['id_kategori', 'nama_kategori']),
            'status' => ['draft', 'diajukan'],
        ]]);
    }

    public function store(BeritaRequest $request)
    {
        $user = $request->user();
        $validated = $request->validated();

        $this->periksaSumber($request, $validated);

        $this->periksaIsi($validated);
        $sampul = $request->hasFile('sampul')
            ? BeritaSampul::dariUpload($request->file('sampul'))
            : [];

        $berita = Berita::create([
            'id_user' => $user->id_user,
            'id_kegiatan' => $validated['id_kegiatan'] ?? null,
            'id_prestasi' => $validated['id_prestasi'] ?? null,
            'id_kategori' => $validated['id_kategori'] ?? null,
            'judul_berita' => $validated['judul_berita'],
            'isi_berita' => $validated['isi_berita'] ?? '',
            'status' => $validated['status'] ?? 'draft',
            'tanggal_publish' => null,
        ] + $sampul);

        return response()->json([
            'success' => true,
            'message' => 'Berita berhasil disimpan.',
            'data' => $berita,
        ], 201);
    }

    public function show(Request $request, int $id)
    {
        $user = $request->user();
        $berita = Berita::where('id_user', $user->id_user)
            ->with(['kegiatan.kategori', 'kategori'])
            ->findOrFail($id);

        return response()->json([
            'success' => true,
            'message' => 'Detail berita berhasil diambil.',
            'data' => [
                'id_berita' => $berita->id_berita,
                'id' => $berita->id_berita,
                'judul_berita' => $berita->judul_berita,
                'isi_berita' => $berita->isi_berita,
                'status' => $berita->status,
                'sampul' => $berita->sampul,
                'sampul_url' => $berita->sampul_url,
                'id_prestasi' => $berita->id_prestasi,
                'catatan_revisi' => $berita->catatan_revisi,
                'created_at' => $berita->created_at,
                'id_kegiatan' => $berita->id_kegiatan,
                'id_kategori' => $berita->id_kategori,
                'kategori' => $berita->kategori ? [
                    'id_kategori' => $berita->kategori->id_kategori,
                    'nama_kategori' => $berita->kategori->nama_kategori,
                ] : null,
                'kegiatan' => $berita->kegiatan ? [
                    'id_kegiatan' => $berita->kegiatan->id_kegiatan,
                    'nama_kegiatan' => $berita->kegiatan->nama_kegiatan,
                    'kategori' => $berita->kegiatan->kategori ? [
                        'nama_kategori' => $berita->kegiatan->kategori->nama_kategori,
                    ] : null,
                ] : null,
            ],
        ]);
    }

    public function update(BeritaRequest $request, int $id)
    {
        $berita = DB::transaction(function () use ($request, $id) {
            $user = $request->user();
            $berita = Berita::where('id_user', $user->id_user)->lockForUpdate()->findOrFail($id);
            abort_unless(in_array($berita->status, ['draft', 'direvisi', 'revisi'], true), 403, 'Berita ini tidak dapat diubah.');
            $validated = $request->validated();
            $this->periksaSumber($request, $validated);

            if (array_key_exists('id_prestasi', $validated) && $validated['id_prestasi']) {
                $validated['id_kegiatan'] = null;
            } elseif (! empty($validated['id_kegiatan'])) {
                $validated['id_prestasi'] = null;
            }
            if (array_key_exists('isi_berita', $validated)) {
                $validated['isi_berita'] ??= '';
            }
            $this->periksaIsi($validated, $berita);

            unset($validated['sampul']);
            if ($request->hasFile('sampul')) {
                $oldPath = preg_replace('#^/?storage/#', '', (string) $berita->sampul);
                $validated += BeritaSampul::dariUpload($request->file('sampul'));
                if (str_starts_with($oldPath, 'berita/sampul/') && ! str_contains($oldPath, '..')) {
                    DB::afterCommit(fn () => Storage::disk('public')->delete($oldPath));
                }
            }
            $berita->update($validated);

            return $berita;
        });

        return response()->json([
            'success' => true,
            'message' => 'Berita berhasil diperbarui.',
            'data' => $berita->fresh(),
        ]);
    }

    private function periksaIsi(array $data, ?Berita $berita = null): void
    {
        $isi = $data['isi_berita'] ?? $berita?->isi_berita ?? '';
        $teks = html_entity_decode(strip_tags($isi), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (($data['status'] ?? null) === 'diajukan' && ! preg_match('/[^\s\p{Z}\p{Cf}]/u', $teks)) {
            throw ValidationException::withMessages(['isi_berita' => 'Isi berita sebelum mengajukan.']);
        }
    }

    private function periksaSumber(Request $request, array $validated): void
    {
        if (! empty($validated['id_prestasi'])) {
            Prestasi::where('id_user', $request->user()->getKey())->findOrFail($validated['id_prestasi']);
        }
        if (! empty($validated['id_kegiatan'])) {
            Kegiatan::untukUser($request->user())->findOrFail($validated['id_kegiatan']);
        }
    }

    public function destroy(Request $request, int $id)
    {
        $user = $request->user();
        $berita = Berita::where('id_user', $user->id_user)->findOrFail($id);

        abort_unless(in_array($berita->status, ['draft', 'direvisi', 'revisi'], true), 403, 'Berita ini tidak dapat dihapus.');
        $path = preg_replace('#^/?storage/#', '', (string) $berita->sampul);
        if (! $berita->delete()) {
            throw new \RuntimeException('Berita gagal dihapus.');
        }
        if (str_starts_with($path, 'berita/sampul/') && ! str_contains($path, '..')) {
            DB::afterCommit(function () use ($path) {
                if (! Berita::whereIn('sampul', [$path, 'storage/'.$path, '/storage/'.$path])->exists()) {
                    Storage::disk('public')->delete($path);
                }
            });
        }

        return response()->json(['success' => true, 'message' => 'Berita berhasil dihapus.']);
    }
}
