<?php

namespace App\BackendKel2\Berita;

use App\BackendKel2\Support\RoleGuard;
use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Kategori;
use App\Models\Kegiatan;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\BeritaContentSanitizer;
use App\Support\BeritaSampul;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class BeritaController extends Controller
{
    private const EDITABLE_STATUSES = ['draft', 'revisi', 'direvisi'];

    public function categories()
    {
        return ApiResponse::ok(
            Kategori::query()->orderBy('nama_kategori')->get(['id_kategori', 'nama_kategori']),
            'Kategori berita berhasil diambil.'
        );
    }

    public function index(Request $request)
    {
        $user = $this->user($request);
        RoleGuard::ensure($user, ['dosen', 'mahasiswa']);

        $filters = $request->validate([
            'status' => ['nullable', Rule::in(Berita::STATUSES)],
            'q' => ['nullable', 'string', 'max:255'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);
        $items = Berita::query()
            ->with(['kategori', 'kegiatan'])
            ->where('id_user', $user->getKey())
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['q'] ?? null, fn ($query, $term) => $query->where('judul_berita', 'like', '%'.$term.'%'))
            ->latest('created_at')
            ->paginate($filters['per_page'] ?? 15);
        $counts = Berita::query()
            ->where('id_user', $user->getKey())
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return response()->json([
            'success' => true,
            'message' => 'Daftar berita berhasil diambil.',
            'data' => $items->items(),
            'meta' => [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
                'counts' => $counts,
            ],
        ]);
    }

    public function show(Request $request, Berita $berita)
    {
        $user = $this->user($request);
        RoleGuard::ensure($user, ['dosen', 'mahasiswa']);
        abort_unless((int) $berita->id_user === (int) $user->getKey(), 404);

        return ApiResponse::ok($berita->load(['kategori', 'kegiatan']), 'Detail berita berhasil diambil.');
    }

    public function store(Request $request)
    {
        $user = $this->user($request);
        RoleGuard::ensure($user, ['dosen', 'mahasiswa']);
        $data = $this->validated($request);
        $this->authorizeActivity($user, $data['_activity_id'] ?? null);
        $berita = Berita::create($this->attributes($data, $user, $request));

        return ApiResponse::ok($berita->load(['kategori', 'kegiatan']), 'Berita berhasil disimpan.', 201);
    }

    public function update(Request $request, Berita $berita)
    {
        $user = $this->user($request);
        RoleGuard::ensure($user, ['dosen', 'mahasiswa']);
        abort_unless((int) $berita->id_user === (int) $user->getKey(), 404);
        abort_unless(in_array($berita->status, self::EDITABLE_STATUSES, true), 403, 'Berita tidak dapat diedit pada status ini.');

        $data = $this->validated($request, $berita);
        $this->authorizeActivity($user, $data['_activity_id'] ?? null);
        $oldCover = $berita->sampul;
        DB::transaction(fn () => $berita->update($this->attributes($data, $user, $request, $berita)));

        if ($request->hasFile('cover') && $oldCover) {
            Storage::disk('public')->delete($oldCover);
        }

        return ApiResponse::ok($berita->refresh()->load(['kategori', 'kegiatan']), 'Berita berhasil diperbarui.');
    }

    public function destroy(Request $request, Berita $berita)
    {
        $user = $this->user($request);
        RoleGuard::ensure($user, ['mahasiswa', 'dosen']);
        abort_unless((int) $berita->id_user === (int) $user->getKey(), 404);
        abort_unless(in_array($berita->status, ['draft', 'revisi'], true), 403, 'Berita tidak dapat dihapus pada status ini.');

        $cover = $berita->sampul;
        $berita->delete();
        if ($cover) {
            Storage::disk('public')->delete($cover);
        }

        return ApiResponse::ok([], 'Berita berhasil dihapus.');
    }

    private function validated(Request $request, ?Berita $berita = null): array
    {
        if (! $request->hasFile('cover') && $request->hasFile('foto')) {
            $request->files->set('cover', $request->file('foto'));
        }

        $intent = $request->input('intent', 'draft');
        $status = mb_strtolower((string) $request->input('status', ''));
        $submitting = $intent === 'submit' || in_array($status, ['publish', 'diajukan'], true);

        $legacyActivityId = $request->input('id_kegiatan', $request->input('kegiatan_id'));
        if (! $request->has('source_type')) {
            $request->merge(['source_type' => $legacyActivityId ? 'previous' : 'new']);
        }
        if (! $request->has('previous_activity') && $legacyActivityId) {
            $request->merge([
                'previous_activity' => Kegiatan::query()->whereKey($legacyActivityId)->value('nama_kegiatan'),
            ]);
        }
        $request->merge([
            'title' => $request->input('title', $request->input('judul')),
            'content' => $request->input('content', $request->input('isi')),
            'category' => $request->input('category', $request->input('kategori')),
        ]);
        if (is_string($request->input('content'))) {
            $request->merge([
                'content' => app(BeritaContentSanitizer::class)->sanitize($request->input('content')),
            ]);
        }

        $data = $request->validate([
            'intent' => ['nullable', Rule::in(['draft', 'submit'])],
            'status' => ['nullable', Rule::in(['draft', 'Draft', 'diajukan', 'Diajukan', 'publish', 'Publish'])],
            'id_kegiatan' => ['nullable', 'integer', 'exists:kegiatan,id_kegiatan'],
            'kegiatan_id' => ['nullable', 'integer', 'exists:kegiatan,id_kegiatan'],
            'id_kategori' => ['nullable', 'integer', 'exists:kategori,id_kategori'],
            'source_type' => ['required', Rule::in(['previous', 'new'])],
            'previous_activity' => [$submitting ? 'required_if:source_type,previous' : 'nullable', 'nullable', 'string', 'max:255'],
            'activity_name' => [$submitting ? 'required_if:source_type,new' : 'nullable', 'nullable', 'string', 'max:255'],
            'category' => [$submitting ? 'required' : 'nullable', 'string', 'max:100'],
            'title' => [$submitting ? 'required' : 'nullable', 'string', 'max:255'],
            'content' => [
                $submitting ? 'required' : 'nullable',
                'string',
                'max:100000',
                function ($attribute, $value, $fail) {
                    $plainText = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                    if (mb_strlen(str_replace("\xC2\xA0", ' ', $plainText)) > 5000) {
                        $fail('Isi berita maksimal 5.000 karakter.');
                    }
                },
            ],
            'cover' => [
                $submitting && ! $berita?->sampul && $berita?->sampul_data === null ? 'required' : 'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp',
                'max:5120',
            ],
        ]);

        $categoryName = $data['category'] ?? null;
        $categoryId = $data['id_kategori'] ?? null;
        if (! $categoryId && is_numeric($categoryName)) {
            $categoryId = (int) $categoryName;
            $categoryName = Kategori::query()->whereKey($categoryId)->value('nama_kategori');
            if (! $categoryName) {
                throw ValidationException::withMessages(['category' => 'Kategori tidak tersedia.']);
            }
        } elseif (! $categoryId && filled($categoryName)) {
            $categoryId = Kategori::query()
                ->where('nama_kategori', $categoryName)
                ->value('id_kategori');
        }

        $activityId = $data['id_kegiatan'] ?? $data['kegiatan_id'] ?? null;
        if ($data['source_type'] === 'previous' && filled($data['previous_activity'] ?? null)) {
            $activityId = Kegiatan::query()
                ->untukUser($this->user($request))
                ->where('nama_kegiatan', $data['previous_activity'])
                ->value('id_kegiatan');
            if (! $activityId) {
                throw ValidationException::withMessages([
                    'previous_activity' => 'Kegiatan yang dipilih bukan milik Anda atau tidak diikuti.',
                ]);
            }
        } elseif ($data['source_type'] === 'new') {
            $activityId = null;
        }

        return $data + [
            '_activity_id' => $activityId,
            '_activity_name' => $data['source_type'] === 'new' ? ($data['activity_name'] ?? null) : null,
            '_category_id' => $categoryId,
            '_category_name' => $categoryName,
            '_submitting' => $submitting,
        ];
    }

    private function authorizeActivity(User $user, ?int $activityId): void
    {
        if ($activityId !== null && ! Kegiatan::query()->untukUser($user)->whereKey($activityId)->exists()) {
            throw ValidationException::withMessages(['kegiatan_id' => 'Kegiatan yang dipilih bukan milik Anda atau tidak diikuti.']);
        }
    }

    private function attributes(array $data, User $user, Request $request, ?Berita $berita = null): array
    {
        $attributes = [
            'id_user' => $user->getKey(),
            'id_kegiatan' => $data['_activity_id'] ?? null,
            'sumber_kegiatan' => $data['source_type'] ?? null,
            'nama_kegiatan_terkait' => $data['_activity_name'] ?? null,
            'id_kategori' => $data['_category_id'] ?? null,
            'kategori_berita' => $data['_category_name'] ?? $berita?->kategori_berita,
            'judul_berita' => $data['title'] ?? $berita?->judul_berita ?? '',
            'isi_berita' => $data['content'] ?? $berita?->isi_berita ?? '',
            'status' => ($data['_submitting'] ?? false) ? 'diajukan' : 'draft',
            'tanggal_publish' => null,
            'catatan_revisi' => null,
        ];

        if ($request->hasFile('cover')) {
            $attributes = array_merge($attributes, BeritaSampul::dariUpload($request->file('cover')));
        }

        return $attributes;
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
