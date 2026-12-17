<?php

namespace App\BackendKel1\TahunAkademik;

use App\Http\Controllers\Controller;
use App\Models\TahunAkademik;
use App\Support\SemesterAkademik;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TahunAkademikController extends Controller
{
    /**
     * GET /api/v1/tahun-akademik
     */
    public function index(): JsonResponse
    {
        $rows = TahunAkademik::query()
            ->get()
            ->sortByDesc(fn (TahunAkademik $ta) => [
                (bool) $ta->status,
                SemesterAkademik::urutan($ta->tahun_akademik),
                $ta->getKey(),
            ])
            ->map(fn (TahunAkademik $ta) => $this->formatItem($ta))
            ->values()
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Data tahun akademik berhasil diambil.',
            'meta' => [
                'total' => count($rows),
            ],
            'data' => $rows,
        ], 200);
    }

    /**
     * GET /api/v1/tahun-akademik/aktif
     */
    public function aktif(): JsonResponse
    {
        $aktif = TahunAkademik::query()
            ->where('status', true)
            ->orderByDesc('id_tahun_akademik')
            ->first();

        if (! $aktif) {
            return response()->json([
                'success' => false,
                'message' => 'Belum ada tahun akademik yang aktif.',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Tahun akademik aktif berhasil diambil.',
            'data' => $this->formatItem($aktif),
        ], 200);
    }

    /**
     * POST /api/v1/tahun-akademik (Khusus Admin)
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        $isAdmin = ($user?->role?->nama_role ?? $user?->role ?? '') === 'admin'
            || (int) ($user?->id_role ?? 0) === 1;

        if (! $isAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya Admin yang dapat menambahkan tahun akademik.',
            ], 403);
        }

        $validated = $request->validate([
            'semester' => ['required', Rule::in(['Gasal', 'Ganjil', 'Genap'])],
            'aktifkan' => ['sometimes', 'boolean'],
            'tahun_ajaran' => [
                'bail',
                'required',
                'regex:/^\d{4}\/\d{4}$/',
                function (string $attr, mixed $value, \Closure $fail) {
                    [$awal, $akhir] = array_map('intval', explode('/', (string) $value));
                    if ($akhir !== $awal + 1) {
                        $fail('Tahun ajaran harus berurutan 1 tahun (contoh: 2027/2028).');
                    }
                },
            ],
        ], [
            'semester.required' => 'Semester wajib dipilih.',
            'semester.in' => 'Semester harus Gasal atau Genap.',
            'tahun_ajaran.required' => 'Tahun ajaran wajib diisi.',
            'tahun_ajaran.regex' => 'Format tahun ajaran harus YYYY/YYYY (contoh: 2027/2028).',
        ]);

        // Pertahankan nama yang dipakai seeder dan integrasi lama di database.
        $semester = $validated['semester'] === 'Genap' ? 'Genap' : 'Ganjil';
        $label = "{$semester} {$validated['tahun_ajaran']}";
        $tampilan = SemesterAkademik::label($label);

        $urutan = SemesterAkademik::urutan($label);
        if (TahunAkademik::pluck('tahun_akademik')->contains(fn ($nama) => SemesterAkademik::urutan($nama) === $urutan)) {
            return response()->json([
                'success' => false,
                'message' => "Tahun akademik {$tampilan} sudah terdaftar.",
                'errors' => [
                    'tahun_ajaran' => ["Tahun akademik {$tampilan} sudah terdaftar."],
                ],
            ], 422);
        }

        // Klien lama membuat dan mengaktifkan periode dalam satu permintaan.
        $aktifkan = $request->boolean('aktifkan', true);
        $baru = $aktifkan
            ? TahunAkademik::buatDanAktifkan($label)
            : TahunAkademik::create(['tahun_akademik' => $label, 'status' => false]);

        return response()->json([
            'success' => true,
            'message' => $aktifkan ? "Periode {$tampilan} ditambahkan dan diaktifkan." : "Periode {$tampilan} disimpan. Periode aktif tetap sama.",
            'data' => $this->formatItem($baru),
        ], 201);
    }

    public function aktifkan(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user?->role?->nama_role === 'admin' || (int) $user?->id_role === 1, 403);
        $data = $request->validate(['id_tahun_akademik' => ['required', 'integer', 'exists:tahun_akademik,id_tahun_akademik']]);

        $aktif = DB::transaction(function () use ($data) {
            $periode = TahunAkademik::orderBy('id_tahun_akademik')->lockForUpdate()->get();
            $pilihan = $periode->find($data['id_tahun_akademik']);
            abort_unless($pilihan, 404);
            TahunAkademik::where('status', true)->whereKeyNot($pilihan->getKey())->update(['status' => false]);
            $pilihan->update(['status' => true]);

            return $pilihan;
        });

        return response()->json([
            'success' => true,
            'message' => 'Periode '.SemesterAkademik::label($aktif->tahun_akademik).' sekarang aktif.',
            'data' => $this->formatItem($aktif),
        ]);
    }

    private function formatItem(TahunAkademik $ta): array
    {
        return [
            'id_tahun_akademik' => (int) $ta->id_tahun_akademik,
            'tahun_akademik' => $ta->tahun_akademik,
            'status' => (bool) $ta->status,
        ];
    }
}
