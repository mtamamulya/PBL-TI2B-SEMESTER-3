<?php

namespace App\BackendKel1\Kurikulum;

use App\BackendKel1\IsiKolomAda;
use App\BackendKel1\MataKuliah\MataKuliahController;
use App\Http\Controllers\Controller;
use App\Models\Kurikulum;
use App\Models\MataKuliah;
use App\Support\ApiResponse;
use App\Support\LinkFile;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Baca (tanpa token): GET /kurikulum, /kurikulum/{id}, /kurikulum/{id}/mata-kuliah.
 * Tulis (token, peran admin atau kaprodi): POST /kurikulum, PUT /kurikulum/{id}, DELETE /kurikulum/{id}, PATCH /kurikulum/{id}/status.
 */
class KurikulumController extends Controller
{
    use IsiKolomAda;

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'status' => ['nullable', 'in:aktif,nonaktif'],
            'angkatan' => ['nullable', 'integer', 'between:2000,2100'],
            'kode_prodi' => ['nullable', 'string', 'exists:prodi,kode_prodi'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'q' => ['nullable', 'string', 'max:100'],
        ]);

        $p = Kurikulum::query()
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->query('status') === 'aktif'))
            ->when($request->filled('kode_prodi'), fn ($q) => $q->whereHas('prodi', fn ($p) => $p->where('kode_prodi', $request->query('kode_prodi'))))
            ->when($request->filled('angkatan'), fn ($q) => KurikulumAngkatan::saring($q, (int) $request->query('angkatan'), kodeProdi: $request->query('kode_prodi')))
            ->when($request->filled('q'), fn ($q) => $q->where('nama_kurikulum', 'like', '%'.$request->query('q').'%'))
            ->orderByDesc('id_kurikulum')
            ->paginate((int) $request->query('per_page', 15));

        $relasi = DB::table('kurikulum_angkatan')->whereIn('id_kurikulum', $p->getCollection()->modelKeys())
            ->orderBy('angkatan')->get()->groupBy('id_kurikulum');

        return ApiResponse::paginated($p, $p->getCollection()->map(fn ($k) => self::bentuk($k,
            $relasi->get($k->getKey(), collect())->pluck('angkatan')->map(fn ($th) => (int) $th)->all()
        ))->all());
    }

    public function show(int $id): JsonResponse
    {
        $k = Kurikulum::query()->find($id);

        return $k ? ApiResponse::ok(self::bentuk($k)) : ApiResponse::gagal('Kurikulum tidak ditemukan');
    }

    /** Mata kuliah satu kurikulum, urut semester lalu kode. Filter opsional: ?semester=1..8 */
    public function mataKuliah(Request $request, int $id): JsonResponse
    {
        $request->validate(['semester' => ['nullable', 'integer', 'between:1,8']]);

        if (! Kurikulum::query()->whereKey($id)->exists()) {
            return ApiResponse::gagal('Kurikulum tidak ditemukan');
        }

        $rows = MataKuliah::query()
            ->where('id_kurikulum', $id)
            ->when($request->filled('semester'), fn ($q) => $q->where('semester', (int) $request->query('semester')))
            ->orderBy('semester')->orderBy('kode_mk')
            ->get()
            ->map(fn ($m) => MataKuliahController::bentuk($m))
            ->all();

        return ApiResponse::ok($rows);
    }

    public function opsiAngkatan(Request $request): JsonResponse
    {
        $data = $request->validate(['id_prodi' => ['nullable', 'integer', 'exists:prodi,id_prodi']]);
        $prodi = $data['id_prodi'] ?? KurikulumAngkatan::prodiProfil();
        if (! $prodi) {
            return ApiResponse::ok([]);
        }
        $pemilik = DB::table('kurikulum_angkatan as a')->join('kurikulum as k', 'k.id_kurikulum', '=', 'a.id_kurikulum')
            ->where('a.id_prodi', $prodi)->get(['a.angkatan', 'a.id_kurikulum', 'k.nama_kurikulum'])->keyBy('angkatan');
        $tersedia = KurikulumAngkatan::tersedia($prodi);
        $tahun = collect($tersedia)->merge($pemilik->keys())->unique()->sortDesc()->values();

        return ApiResponse::ok($tahun->map(fn ($th) => [
            'angkatan' => (int) $th,
            'terdaftar' => in_array((int) $th, $tersedia, true),
            'id_kurikulum' => $pemilik[$th]->id_kurikulum ?? null,
            'nama_kurikulum' => $pemilik[$th]->nama_kurikulum ?? null,
        ])->all());
    }

    public function store(Request $request): JsonResponse
    {
        return $this->simpan($request);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        return $this->simpan($request, $id);
    }

    private function simpan(Request $request, ?int $id = null): JsonResponse
    {
        if ($id && ! Kurikulum::whereKey($id)->exists()) {
            return ApiResponse::gagal('Kurikulum tidak ditemukan', 404);
        }
        $data = $this->validasi($request);
        if (! empty($data['pindah_dari']) && (! $id || empty($data['angkatan']))) {
            return ApiResponse::gagal('Pemindahan hanya tersedia saat mengedit kurikulum tujuan.', 422);
        }
        $prodi = KurikulumAngkatan::prodiProfil();
        if (! $prodi) {
            return ApiResponse::gagal('Data prodi belum ada di database.', 422);
        }

        $pdf = $request->file('pdf')?->store('kurikulum', 'public');
        try {
            [$k, $lama] = DB::transaction(function () use ($id, $data, $prodi, $pdf) {
                $k = $id === null ? new Kurikulum : Kurikulum::lockForUpdate()->findOrFail($id);
                if (! $k->exists) {
                    $k->id_prodi = $prodi;
                    $k->status = true;
                }
                $lama = $k->link;
                $k->nama_kurikulum = $data['nama_kurikulum'];
                $this->isiKolomAda($k, ['tahun_terbit' => $data['tahun_terbit'], 'deskripsi' => $data['deskripsi'] ?? null]);
                if ($pdf) {
                    $k->link = $pdf;
                }
                $k->save();
                if (isset($data['angkatan'])) {
                    KurikulumAngkatan::simpan($k, $data['angkatan'], $data['pindah_dari'] ?? [], $data['angkatan_awal'] ?? null);
                }

                return [$k, $lama];
            });
        } catch (\Throwable $e) {
            if ($pdf) {
                LinkFile::hapus($pdf);
            }
            if ($e instanceof UniqueConstraintViolationException) {
                return ApiResponse::gagal('Angkatan sudah ditetapkan. Muat ulang halaman.', 409);
            }
            throw $e;
        }
        if ($pdf) {
            LinkFile::hapus($lama);
        }

        return ApiResponse::ok(self::bentuk($k->refresh()), $id ? 'Kurikulum berhasil diperbarui.' : 'Kurikulum berhasil ditambahkan.', $id ? 200 : 201);
    }

    public function pindah(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'angkatan' => ['required', 'integer', 'between:2000,2100'],
            'id_kurikulum_asal' => ['required', 'integer', 'min:1'],
            'konfirmasi' => ['accepted'],
        ]);

        return DB::transaction(function () use ($data, $id) {
            $k = Kurikulum::lockForUpdate()->findOrFail($id);
            $tahun = (int) $data['angkatan'];
            $lama = KurikulumAngkatan::milik($id);
            KurikulumAngkatan::simpan($k, [...$lama, $tahun], [$tahun => $data['id_kurikulum_asal']], $lama);

            return ApiResponse::ok(self::bentuk($k), 'Angkatan berhasil dipindahkan.');
        });
    }

    public function status(int $id): JsonResponse
    {
        return DB::transaction(function () use ($id) {
            $k = Kurikulum::lockForUpdate()->find($id);
            if (! $k) {
                return ApiResponse::gagal('Kurikulum tidak ditemukan');
            }
            if ($k->status && KurikulumAngkatan::milik($id)) {
                return ApiResponse::gagal('Pindahkan atau lepaskan semua angkatan sebelum menonaktifkan kurikulum.', 409);
            }
            $k->status = ! $k->status;
            $k->save();

            return ApiResponse::ok(self::bentuk($k->refresh()), 'Status kurikulum berhasil diubah.');
        });
    }

    public function destroy(int $id): JsonResponse
    {
        try {
            $link = DB::transaction(function () use ($id) {
                $k = Kurikulum::lockForUpdate()->findOrFail($id);
                abort_if(KurikulumAngkatan::milik($id) !== [], 409, 'Pindahkan atau lepaskan semua angkatan sebelum menghapus kurikulum.');
                MataKuliah::query()->where('id_kurikulum', $id)->delete();
                $k->delete();

                return $k->link;
            });
        } catch (QueryException) {
            return ApiResponse::gagal('Kurikulum tidak dapat dihapus karena masih dipakai data lain.', 409);
        }
        LinkFile::hapus($link);

        return ApiResponse::ok(null, 'Kurikulum berhasil dihapus.');
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        // Multipart dengan PDF mengirim daftar sebagai JSON agar [] tetap berarti lepas semua.
        foreach (['angkatan', 'angkatan_awal', 'pindah_dari'] as $key) {
            if (is_string($request->input($key)) && is_array(json_decode($request->input($key), true))) {
                $request->merge([$key => json_decode($request->input($key), true)]);
            }
        }

        return $request->validate([
            'angkatan' => ['sometimes', 'array', 'list', 'max:101'],
            'angkatan.*' => ['integer', 'distinct', 'between:2000,2100'],
            'angkatan_awal' => ['sometimes', 'array', 'list', 'max:101'],
            'angkatan_awal.*' => ['integer', 'distinct', 'between:2000,2100'],
            'pindah_dari' => ['sometimes', 'array', 'max:101'],
            'pindah_dari.*' => ['integer', 'min:1'],
            'konfirmasi' => ['required_with:pindah_dari', 'in:1'],
            'nama_kurikulum' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:255'],
            'tahun_terbit' => ['required', 'integer', 'digits:4', 'between:1990,2100'],
            'pdf' => ['nullable', 'file', 'mimes:pdf', 'max:20480'],
        ], [
            'nama_kurikulum.required' => 'Nama kurikulum wajib diisi.',
            'tahun_terbit.required' => 'Tahun terbit wajib diisi.',
            'tahun_terbit.digits' => 'Tahun terbit harus 4 angka, mis. 2026.',
            'tahun_terbit.between' => 'Tahun terbit tidak valid.',
            'pdf.mimes' => 'Dokumen harus berformat PDF.',
            'pdf.max' => 'Ukuran PDF maksimal 20 MB.',
        ]);
    }

    /** Nama kunci mengikuti kolom database. Kolom tahun_terbit dan deskripsi bernilai null sampai migration usulan dipasang. */
    public static function bentuk(Kurikulum $k, ?array $angkatan = null): array
    {
        return [
            'id_kurikulum' => $k->id_kurikulum,
            'angkatan' => $angkatan ?? KurikulumAngkatan::milik($k->getKey()),
            'id_prodi' => $k->id_prodi,
            'nama_kurikulum' => $k->nama_kurikulum,
            'tahun_terbit' => $k->getAttribute('tahun_terbit'),
            'deskripsi' => $k->getAttribute('deskripsi'),
            'status' => (bool) $k->status,
            'link' => LinkFile::url($k->link),
        ];
    }
}
