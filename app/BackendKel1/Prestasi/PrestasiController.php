<?php

namespace App\BackendKel1\Prestasi;

use App\Http\Controllers\Controller;
use App\Models\Prestasi;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\PrestasiPhotoStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PrestasiController extends Controller
{
    private const RELASI = [
        'user.dosen',
        'user.mahasiswa',
        'user.role',
        'creator.dosen',
        'creator.mahasiswa',
        'creator.role',
        'kegiatan.user.dosen',
        'kegiatan.user.mahasiswa',
        'kegiatan.user.role',
        'kegiatan.kategori',
        'kegiatan.anggota.user.dosen',
        'kegiatan.anggota.user.mahasiswa',
        'anggota.user.dosen',
        'anggota.user.mahasiswa',
    ];

    public function index(Request $request): JsonResponse
    {
        $request->validate([
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $prestasi = Prestasi::query()
            ->with(self::RELASI)
            ->latest('id_prestasi')
            ->paginate((int) $request->query('per_page', 15));

        return response()->json([
            'success' => true,
            'message' => 'Daftar prestasi berhasil diambil',
            'data' => $prestasi->getCollection()->map(fn (Prestasi $item) => self::bentuk($item))->all(),
            'meta' => [
                'current_page' => $prestasi->currentPage(),
                'per_page' => $prestasi->perPage(),
                'total' => $prestasi->total(),
                'last_page' => $prestasi->lastPage(),
            ],
        ], 200);
    }

    public function show(int $id): JsonResponse
    {
        $m = Prestasi::query()
            ->with(array_merge(self::RELASI, ['buktiPrestasi.jenisDokumen']))
            ->find($id);

        return $m ? ApiResponse::ok(self::bentuk($m, true)) : ApiResponse::gagal('Prestasi tidak ditemukan', 404);
    }

    /** Nama kunci mengikuti kolom database. */
    public static function bentuk(Prestasi $k, bool $denganDetail = false): array
    {
        $formData = is_array($k->form_data) ? $k->form_data : [];

        $relasiAnggota = $k->id_kegiatan
            ? ($k->kegiatan && $k->kegiatan->relationLoaded('anggota') ? $k->kegiatan->anggota : collect())
            : ($k->relationLoaded('anggota') ? $k->anggota : collect());

        $anggota = $relasiAnggota
            ->map(function ($a) {
                $u = $a->user ?? null;
                if (! $u) {
                    return null;
                }

                return [
                    'id_user' => $u->id_user,
                    'nama' => self::namaUser($u),
                    'peran' => $a->peran ?? null,
                ];
            })
            ->filter(fn ($row) => is_array($row) && ! empty($row['nama']))
            ->values()
            ->all();

        if ($anggota === [] && is_array($formData['anggota'] ?? null)) {
            $anggota = $formData['anggota'];
        }

        $data = [
            'id_prestasi' => $k->id_prestasi,
            'id_user' => $k->id_user,
            'created_by' => $k->created_by,
            'id_kegiatan' => $k->id_kegiatan,
            'id_prodi' => $k->id_prodi,
            'nama_lomba' => $k->nama_lomba ?: ($formData['nama_lomba'] ?? null),
            'jenis_prestasi' => $k->jenis_prestasi,
            'bidang_lomba' => $k->bidang_lomba,
            'capaian' => $k->capaian,
            'penyelenggara' => $k->penyelenggara,
            'lokasi' => $k->lokasi,
            'dosen_pembimbing' => $k->dosen_pembimbing,
            'tingkat_kejuaraan' => $k->tingkat_kejuaraan,
            'tanggal_mulai' => $k->tanggal_mulai?->toDateString(),
            'tanggal_selesai' => $k->tanggal_selesai?->toDateString(),
            'bentuk_partisipasi' => $k->bentuk_partisipasi,
            'deskripsi' => $k->deskripsi,
            'catatan' => $k->deskripsi ?? $k->getAttribute('catatan'),
            'form_data' => $formData,
            'created_at' => $k->getAttribute('created_at'),
            'updated_at' => $k->getAttribute('updated_at'),
            'user' => $k->relationLoaded('user') ? self::formatUser($k->user) : null,
            'creator' => $k->relationLoaded('creator') ? self::formatUser($k->creator) : null,
            'anggota' => $anggota,
            'kegiatan' => $k->relationLoaded('kegiatan') && $k->kegiatan ? [
                'id_kegiatan' => $k->kegiatan->id_kegiatan,
                'nama_kegiatan' => $k->kegiatan->nama_kegiatan,
                'tanggal_mulai' => $k->kegiatan->tanggal_mulai?->toDateString(),
                'tanggal_selesai' => $k->kegiatan->tanggal_selesai?->toDateString(),
                'tempat' => $k->kegiatan->lokasi ?? $k->kegiatan->tempat ?? null,
                'deskripsi' => $k->kegiatan->deskripsi ?? null,
                'user' => $k->kegiatan->relationLoaded('user') ? self::formatUser($k->kegiatan->user) : null,
            ] : null,
        ];

        if ($denganDetail) {
            $data['bukti_prestasi'] = $k->relationLoaded('buktiPrestasi')
                ? $k->buktiPrestasi->map(function ($b) {
                    $link = $b->link ?? ($b->file_path ? asset('storage/'.$b->file_path) : null);

                    return [
                        'id_bukti_prestasi' => $b->id_bukti_prestasi ?? null,
                        'nama_file' => $b->nama_file ?? $b->file_path ?? null,
                        'file_path' => $b->file_path ?? $b->nama_file ?? null,
                        'link' => is_string($link) ? PrestasiPhotoStorage::url($link) : null,
                        'keterangan' => $b->keterangan ?? null,
                        'jenis_dokumen' => $b->relationLoaded('jenisDokumen') && $b->jenisDokumen ? [
                            'id_jenis_dokumen' => $b->jenisDokumen->id_jenis_dokumen,
                            'nama_jenis' => $b->jenisDokumen->nama_jenis ?? $b->jenisDokumen->nama_jenis_dokumen ?? null,
                            'nama_jenis_dokumen' => $b->jenisDokumen->nama_jenis_dokumen ?? $b->jenisDokumen->nama_jenis ?? null,
                        ] : null,
                    ];
                })->all()
                : [];
        }

        return $data;
    }

    private static function formatUser(?User $user): ?array
    {
        if (! $user) {
            return null;
        }

        $role = match ((int) ($user->id_role ?? 0)) {
            3 => 'dosen',
            4 => 'mahasiswa',
            default => $user->relationLoaded('role') ? strtolower((string) ($user->role?->nama_role ?? '')) : null,
        };

        return [
            'id_user' => $user->id_user,
            'nama' => self::namaUser($user),
            'role' => $role,
            'is_dosen' => (int) ($user->id_role ?? 0) === 3,
        ];
    }

    private static function namaUser(?User $user): ?string
    {
        if (! $user) {
            return null;
        }

        return $user->dosen?->nama
            ?? $user->mahasiswa?->nama
            ?? $user->email;
    }
}
