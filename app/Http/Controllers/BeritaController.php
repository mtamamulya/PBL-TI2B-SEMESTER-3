<?php

namespace App\Http\Controllers;

use App\Models\Berita;
use App\Support\BeritaContentSanitizer;
use App\Support\PanggilApiWeb;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;

class BeritaController extends Controller
{
    use PanggilApiWeb;

    private const CATEGORIES = [
        'Prestasi Mahasiswa',
        'Prestasi Dosen',
        'Kunjungan Industri',
        'Info Akademik',
        'Lomba',
        'Magang',
    ];

    private function listData(): array
    {
        $result = $this->apiGet('/mahasiswa/berita', ['per_page' => 100]);
        $items = $result['data'] ?? null;
        abort_unless(is_array($items), 502, 'Respons API berita tidak valid.');

        $mappedItems = collect($items)->map(fn (array $item) => $this->mapItem($item))
            ->sortByDesc('submitted_at')
            ->values();
        $rawCounts = $result['meta']['counts'] ?? [];
        $counts = collect([
            'Draft' => (int) ($rawCounts['draft'] ?? 0),
            'Diajukan' => (int) ($rawCounts['diajukan'] ?? 0),
            'Direvisi' => (int) ($rawCounts['revisi'] ?? 0) + (int) ($rawCounts['direvisi'] ?? 0),
            'Dipublikasikan' => (int) ($rawCounts['publish'] ?? 0),
            'Ditolak' => (int) ($rawCounts['ditolak'] ?? 0),
        ]);
        if ($counts->sum() === 0 && $mappedItems->isNotEmpty()) {
            $counts = $mappedItems->countBy('status');
        }

        return ['items' => $mappedItems, 'counts' => $counts];
    }

    private function find(int $id): array
    {
        $result = $this->apiGet('/mahasiswa/berita/'.$id);
        $item = $result['data'] ?? null;
        abort_unless(is_array($item), 502, 'Respons detail API berita tidak valid.');

        return $this->mapItem($item);
    }

    private function mapItem(array $item): array
    {
        $status = match (mb_strtolower((string) ($item['status'] ?? 'draft'))) {
            'diajukan' => 'Diajukan',
            'revisi', 'direvisi' => 'Direvisi',
            'publish' => 'Dipublikasikan',
            'ditolak' => 'Ditolak',
            default => 'Draft',
        };
        $activity = $item['kegiatan']['nama_kegiatan'] ?? null;
        $cover = $item['sampul_url'] ?? $item['sampul'] ?? null;
        $storedCover = $item['sampul'] ?? null;

        if (filled($cover) && (! is_string($storedCover) || ! preg_match('#^https?://#i', $storedCover))) {
            $cover = route('berita.sampul', ['berita' => (int) ($item['id_berita'] ?? 0)], false);
        }

        return [
            'id' => (int) ($item['id_berita'] ?? 0),
            'source_type' => $item['sumber_kegiatan'] ?? (! empty($item['id_kegiatan']) ? 'previous' : 'new'),
            'previous_activity' => $activity ?? '',
            'activity_name' => $item['nama_kegiatan_terkait'] ?? '',
            'category' => $item['kategori_berita'] ?? $item['kategori']['nama_kategori'] ?? '',
            'title' => (string) ($item['judul_berita'] ?? ''),
            'content' => (string) ($item['isi_berita'] ?? ''),
            'cover' => $cover,
            'status' => $status,
            'submitted_at' => $item['created_at'] ?? $item['updated_at'] ?? now()->toIso8601String(),
        ];
    }

    private function formData(?array $item = null): array
    {
        if ($item) {
            $item['content'] = app(BeritaContentSanitizer::class)->sanitize($item['content']);
        }

        return [
            'item' => $item,
            'categories' => self::CATEGORIES,
            'activities' => app(PengajuanController::class)->activityOptions(),
        ];
    }

    public function index(Request $request)
    {
        $status = $request->string('status')->toString();
        $query = trim($request->string('q')->toString());
        $listData = $this->listData();
        $allItems = $listData['items'];
        $items = $allItems
            ->when($status, fn (Collection $items) => $items->where('status', $status))
            ->when($query, fn (Collection $items) => $items->filter(fn ($item) => str_contains(
                mb_strtolower($item['title'].' '.$item['category']),
                mb_strtolower($query)
            )))
            ->values();

        return view('mahasiswa.pengajuan.berita.index', [
            'items' => $items,
            'status' => $status,
            'query' => $query,
            'counts' => $listData['counts'],
        ]);
    }

    public function create()
    {
        return view('mahasiswa.pengajuan.berita.form', $this->formData());
    }

    public function store(Request $request)
    {
        return $this->save($request);
    }

    public function show(int $id)
    {
        $item = $this->find($id);

        return view('mahasiswa.pengajuan.berita.show', [
            'item' => $item,
            'safeContent' => app(BeritaContentSanitizer::class)->sanitize($item['content']),
        ]);
    }

    public function sampul(Request $request, Berita $berita)
    {
        $user = $request->user();
        $role = mb_strtolower((string) $user?->role?->nama_role);
        $canView = mb_strtolower((string) $berita->status) === 'publish'
            || ($user && (
                (int) $berita->id_user === (int) $user->getKey()
                || in_array($role, ['admin', 'kaprodi'], true)
            ));

        abort_unless($canView, 404);

        $contents = $berita->sampul_data;
        $mime = $berita->sampul_mime;

        if ($contents === null && $berita->sampul && ! preg_match('#^https?://#i', $berita->sampul)) {
            $path = preg_replace('#^/?storage/#', '', $berita->sampul) ?? $berita->sampul;
            $disk = Storage::disk('public');
            if ($disk->exists($path)) {
                $contents = $disk->get($path);
                $mime = $disk->mimeType($path);
            }
        }

        if (is_resource($contents)) {
            $contents = stream_get_contents($contents);
        }
        abort_unless(is_string($contents) && $contents !== '', 404);

        return response($contents, 200, [
            'Content-Type' => $mime ?: 'application/octet-stream',
            'Content-Length' => (string) strlen($contents),
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function edit(int $id)
    {
        $item = $this->find($id);
        abort_unless(in_array($item['status'], ['Draft', 'Direvisi'], true), 403);

        return view('mahasiswa.pengajuan.berita.form', $this->formData($item));
    }

    public function update(Request $request, int $id)
    {
        $item = $this->find($id);
        abort_unless(in_array($item['status'], ['Draft', 'Direvisi'], true), 403);

        return $this->save($request, $id);
    }

    private function save(Request $request, ?int $id = null)
    {
        $data = $request->only([
            'intent', 'source_type', 'previous_activity', 'activity_name',
            'category', 'title', 'content',
        ]);
        if (is_string($data['content'] ?? null)) {
            $data['content'] = app(BeritaContentSanitizer::class)->sanitize($data['content']);
        }

        $files = $request->hasFile('cover') ? ['cover' => $request->file('cover')] : [];
        $path = $id === null ? '/mahasiswa/berita' : '/mahasiswa/berita/'.$id;
        $result = $this->apiPost($path, $data, $files);
        $item = $result['data'] ?? null;
        abort_unless(is_array($item), 502, 'Respons penyimpanan API berita tidak valid.');

        return redirect()->route('pengajuan.berita.show', (int) $item['id_berita'])
            ->with('success', $result['message'] ?? 'Berita berhasil disimpan.');
    }
}
