<?php

namespace App\BackendKel2\PengajuanMahasiswa;

use App\BackendKel2\Support\RoleGuard;
use App\Http\Controllers\Controller;
use App\Models\Kegiatan;
use App\Models\User;
use App\Support\ApiResponse;
use App\Support\BerkasPublik;
use App\Support\PencatatNotifikasiMahasiswa;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PengajuanMahasiswaController extends Controller
{
    // =========================================================================
    // BAGIAN 1: ENDPOINT API (Untuk pengujian & konsumsi Web / Interoperabilitas)
    // =========================================================================

    public function apiIndex(Request $request)
    {
        $user = $this->apiUser($request);
        $query = Kegiatan::query();

        if (mb_strtolower((string) $user->role?->nama_role) !== 'admin') {
            if ($request->boolean('only_pengajuan')) {
                $query->where('id_user', $user->getKey());
            } else {
                $query->untukUser($user);
            }
        }

        if ($request->boolean('only_pengajuan')) {
            $query->has('timeline');
        }

        $data = $query
            ->with(['kategori', 'user', 'statusTerkini', 'timeline', 'detail.isianKategori', 'dokumen'])
            ->orderByDesc('id_kegiatan')
            ->get();

        return ApiResponse::ok($data, 'Daftar pengajuan kegiatan berhasil diambil');
    }

    public function apiStore(Request $request)
    {
        $user = $this->apiUser($request);
        RoleGuard::ensure($user, ['mahasiswa', 'dosen']);

        $validated = $request->validate($this->aturanValidasiPengajuan($request, false));

        return DB::transaction(function () use ($request, $validated, $user) {
            $kegiatan = Kegiatan::create([
                'id_kategori' => $validated['id_kategori'],
                'id_user' => $user->getKey(),
                'nama_kegiatan' => $validated['nama_kegiatan'],
                'dosen_pendamping' => $validated['dosen_pendamping'] ?? null,
            ]);

            $tanpaTimeline = $request->boolean('tanpa_timeline');
            if (! $tanpaTimeline) {
                DB::table('timeline')->insert([
                    'id_kegiatan' => $kegiatan->id_kegiatan,
                    'status' => 'diajukan',
                    'tanggal_status' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->simpanDetailDanBerkas($request, $kegiatan, $validated['detail'] ?? []);
            $this->simpanDokumenApi($request, $kegiatan, $validated['documents'] ?? [], false);
            $this->simpanAnggotaApi(
                (int) $kegiatan->id_kegiatan,
                (int) $user->getKey(),
                $validated['participation'] ?? 'Individu',
                $validated['member_ids'] ?? []
            );
            if ($tanpaTimeline) {
                app(PencatatNotifikasiMahasiswa::class)->kegiatanDitambahkan($kegiatan);
            }

            $kegiatan->load(['kategori', 'statusTerkini', 'timeline', 'dokumen', 'detail']);

            return ApiResponse::ok($kegiatan, 'Pengajuan kegiatan berhasil disimpan', 201);
        });
    }

    public function apiShow(Request $request, $id)
    {
        $user = $this->apiUser($request);
        $query = Kegiatan::query();

        if (mb_strtolower((string) $user->role?->nama_role) !== 'admin') {
            $query->untukUser($user);
        }

        $kegiatan = $query
            ->with(['kategori', 'user.mahasiswa', 'statusTerkini', 'timeline', 'dokumen.jenisDokumen', 'detail.isianKategori'])
            ->findOrFail($id);

        $owner = $kegiatan->user;
        $mhs = $owner?->mahasiswa;
        $penempatan = ($owner && $mhs && Schema::hasTable('enrollment_mahasiswa_tingkat_kelas'))
            ? DB::table('enrollment_mahasiswa_tingkat_kelas as emtk')
                ->join('enrollment_tingkat_kelas as etk', 'etk.id_enrollment_tingkat_kelas', '=', 'emtk.id_enrollment_tingkat_kelas')
                ->join('tahun_akademik as ta', 'ta.id_tahun_akademik', '=', 'etk.id_tahun_akademik')
                ->join('prodi as p', 'p.id_prodi', '=', 'etk.id_prodi')
                ->where('emtk.id_mahasiswa', $mhs->getKey())
                ->orderByDesc('ta.status')
                ->orderByDesc('ta.id_tahun_akademik')
                ->value('p.nama_prodi')
            : null;

        $payload = $kegiatan->toArray();
        $payload['student'] = [
            'name' => $mhs?->nama ?? $owner?->email ?? config('mahasiswa.nama'),
            'nim' => $mhs?->nim ?? ($owner ? '—' : config('mahasiswa.nim')),
            'prodi' => $penempatan ?? ($owner ? '—' : config('mahasiswa.prodi')),
            'angkatan' => $mhs?->tahun_masuk ?? ($owner ? '—' : config('mahasiswa.angkatan')),
        ];
        $payload['anggota'] = Schema::hasTable('anggota_kegiatan')
            ? DB::table('anggota_kegiatan')
                ->leftJoin('mahasiswa', 'anggota_kegiatan.id_user', '=', 'mahasiswa.id_user')
                ->leftJoin('dosen', 'anggota_kegiatan.id_user', '=', 'dosen.id_user')
                ->leftJoin('users', 'anggota_kegiatan.id_user', '=', 'users.id_user')
                ->where('anggota_kegiatan.id_kegiatan', $kegiatan->id_kegiatan)
                ->orderBy('anggota_kegiatan.id_anggota_kegiatan')
                ->select(
                    'anggota_kegiatan.id_user',
                    'anggota_kegiatan.peran',
                    DB::raw('COALESCE(mahasiswa.nama, dosen.nama, users.email) as nama'),
                    'mahasiswa.nim',
                    'users.email'
                )
                ->get()
                ->all()
            : [];

        return ApiResponse::ok($payload, 'Detail pengajuan kegiatan berhasil diambil');
    }

    public function apiUpdate(Request $request, $id)
    {
        $user = $this->apiUser($request);
        $query = Kegiatan::query();

        if (mb_strtolower((string) $user->role?->nama_role) !== 'admin') {
            $query->where('id_user', $user->getKey());
        }

        $kegiatan = $query->with(['statusTerkini', 'kategori'])->findOrFail($id);
        $status = mb_strtolower(trim((string) ($kegiatan->statusTerkini?->status ?? 'diajukan')));
        if (mb_strtolower((string) $user->role?->nama_role) !== 'admin') {
            abort_unless(
                in_array($status, ['diajukan', 'direview', 'direvisi', 'perlu revisi'], true),
                403,
                'Kegiatan dengan status '.$status.' tidak dapat diedit.'
            );
        }

        $validated = $request->validate($this->aturanValidasiPengajuan($request, true));

        return DB::transaction(function () use ($request, $kegiatan, $validated) {
            $statusSebelum = mb_strtolower(trim((string) ($kegiatan->statusTerkini?->status ?? '')));
            $pencatat = app(PencatatNotifikasiMahasiswa::class);
            $penerimaSebelum = $pencatat->penerimaKegiatan($kegiatan);

            $kegiatan->update(collect($validated)->only(['id_kategori', 'nama_kegiatan', 'dosen_pendamping'])->toArray());

            $this->simpanDetailDanBerkas($request, $kegiatan, $validated['detail'] ?? []);
            $this->simpanDokumenApi($request, $kegiatan, $validated['documents'] ?? [], $request->has('documents'));

            if (array_key_exists('participation', $validated) || array_key_exists('member_ids', $validated)) {
                $this->simpanAnggotaApi(
                    (int) $kegiatan->id_kegiatan,
                    (int) $kegiatan->id_user,
                    $validated['participation'] ?? 'Individu',
                    $validated['member_ids'] ?? []
                );
            }

            $dikirimUlang = in_array($statusSebelum, ['perlu revisi', 'direvisi'], true);
            if ($dikirimUlang) {
                DB::table('timeline')->insert([
                    'id_kegiatan' => $kegiatan->id_kegiatan,
                    'status' => 'diajukan',
                    'tanggal_status' => now(),
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $sumber = strtolower((string) $kegiatan->kategori?->kebutuhan) === 'kegiatan'
                ? 'kegiatan'
                : 'pengajuan';
            $pencatat->kegiatanDiperbarui($kegiatan, $penerimaSebelum, $sumber, $dikirimUlang);

            $kegiatan->load(['kategori', 'statusTerkini', 'timeline', 'dokumen', 'detail']);

            return ApiResponse::ok($kegiatan, 'Pengajuan kegiatan berhasil diperbarui');
        });
    }

    public function apiDestroy(Request $request, $id)
    {
        $user = $this->apiUser($request);
        $query = Kegiatan::query();

        if (mb_strtolower((string) $user->role?->nama_role) !== 'admin') {
            $query->where('id_user', $user->getKey());
        }

        $kegiatan = $query->with('dokumen')->findOrFail($id);
        $pencatat = app(PencatatNotifikasiMahasiswa::class);
        $sumber = $kegiatan->timeline()->exists() ? 'pengajuan' : 'kegiatan';

        $kegiatan->dokumen->each(function ($doc) {
            if ($doc->link_dokumen
                && ! preg_match('~^https?://~i', $doc->link_dokumen)
                && Storage::disk('public')->exists($doc->link_dokumen)) {
                Storage::disk('public')->delete($doc->link_dokumen);
            }
        });

        DB::transaction(function () use ($kegiatan, $pencatat, $sumber) {
            $pencatat->kegiatanDihapus($kegiatan, $sumber);
            $kegiatan->delete();
        });

        return ApiResponse::ok([], 'Pengajuan kegiatan berhasil dihapus');
    }

    /**
     * Aturan validasi bersama untuk store & update, termasuk validasi dinamis
     * untuk detail_files (mendukung single file maupun array file, max 10MB).
     */
    private function aturanValidasiPengajuan(Request $request, bool $isUpdate): array
    {
        $prefix = $isUpdate ? 'sometimes|' : 'required|';

        $rules = [
            'id_kategori' => $prefix.'exists:kategori,id_kategori',
            'nama_kegiatan' => $prefix.'string|max:255',
            'dosen_pendamping' => ($isUpdate ? 'sometimes|' : '').'nullable|string|max:255',
            'participation' => ($isUpdate ? 'sometimes|' : 'nullable|').'in:Individu,Tim',
            'member_ids' => 'nullable|array',
            'member_ids.*' => 'integer|distinct|exists:users,id_user',
            'detail' => 'nullable|array',
            'detail_files' => 'nullable|array',
            'documents' => 'nullable|array',
            'documents.*.name' => 'required_with:documents|string|max:255',
            'documents.*.type' => 'required_with:documents|string|max:100',
            'documents.*.url' => 'required_with:documents|url|max:500',
            'lampiran' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:10240',
        ];

        if (! $isUpdate) {
            $rules['tanpa_timeline'] = 'nullable|boolean';
        }

        // Validasi dinamis tiap kunci di detail_files (baik single file maupun multiple file)
        $detailFiles = $request->allFiles()['detail_files'] ?? [];
        if (is_array($detailFiles)) {
            foreach ($detailFiles as $key => $item) {
                if (is_array($item)) {
                    $rules["detail_files.{$key}"] = 'array';
                    $rules["detail_files.{$key}.*"] = 'file|mimes:pdf,jpg,jpeg,png|max:10240';
                } else {
                    $rules["detail_files.{$key}"] = 'file|mimes:pdf,jpg,jpeg,png|max:10240';
                }
            }
        }

        return $rules;
    }

    private function simpanDetailDanBerkas(Request $request, Kegiatan $kegiatan, array $detail): void
    {
        $uploadedFiles = $request->file('detail_files', []);
        if (is_array($uploadedFiles)) {
            foreach ($uploadedFiles as $idIsian => $fileOrList) {
                if (is_array($fileOrList)) {
                    $paths = [];
                    foreach ($fileOrList as $file) {
                        if ($file instanceof UploadedFile && $file->isValid()) {
                            $paths[] = BerkasPublik::unggah($file, 'lampiran-isian');
                        }
                    }
                    if ($paths !== []) {
                        $detail[$idIsian] = $paths;
                    }
                } elseif ($fileOrList instanceof UploadedFile && $fileOrList->isValid()) {
                    $detail[$idIsian] = BerkasPublik::unggah($fileOrList, 'lampiran-isian');
                }
            }
        }

        foreach ($detail as $idIsian => $nilai) {
            abort_unless(
                DB::table('isian_kategori')
                    ->where('id_isian_kategori', (int) $idIsian)
                    ->where('id_kategori', $kegiatan->id_kategori)
                    ->exists(),
                422,
                'Isian tidak sesuai dengan kategori kegiatan.'
            );

            DB::table('detail_kegiatan')
                ->where('id_kegiatan', $kegiatan->id_kegiatan)
                ->where('id_isian_kategori', (int) $idIsian)
                ->delete();

            $items = is_array($nilai) ? $nilai : [$nilai];

            foreach ($items as $val) {
                if ($val === null || trim((string) $val) === '') {
                    continue;
                }

                DB::table('detail_kegiatan')->insert([
                    'id_kegiatan' => $kegiatan->id_kegiatan,
                    'id_isian_kategori' => (int) $idIsian,
                    'isian' => (string) $val,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function simpanDokumenApi(Request $request, Kegiatan $kegiatan, array $documents, bool $replaceLinks): void
    {
        if ($request->hasFile('lampiran')) {
            $idJenisDokumen = DB::table('jenis_dokumen')
                ->where('nama_jenis_dokumen', 'Dokumentasi')
                ->value('id_jenis_dokumen');
            abort_if(! $idJenisDokumen, 422, 'Jenis dokumen belum tersedia.');

            $path = BerkasPublik::unggah($request->file('lampiran'), 'lampiran');
            DB::table('dokumen')->insert([
                'id_jenis_dokumen' => $idJenisDokumen,
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'nama_file' => $request->file('lampiran')->getClientOriginalName(),
                'tipe_dokumen' => $request->file('lampiran')->getClientMimeType(),
                'link_dokumen' => $path,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        if ($replaceLinks) {
            DB::table('dokumen')
                ->where('id_kegiatan', $kegiatan->id_kegiatan)
                ->where('link_dokumen', 'like', 'http%')
                ->delete();
        }

        foreach ($documents as $doc) {
            if (empty($doc['url'])) {
                continue;
            }

            DB::table('jenis_dokumen')->insertOrIgnore([
                'nama_jenis_dokumen' => $doc['type'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $idJenisDokumen = DB::table('jenis_dokumen')
                ->where('nama_jenis_dokumen', $doc['type'])
                ->value('id_jenis_dokumen');

            DB::table('dokumen')->insert([
                'id_jenis_dokumen' => $idJenisDokumen,
                'id_kegiatan' => $kegiatan->id_kegiatan,
                'nama_file' => $doc['name'],
                'tipe_dokumen' => $doc['type'] ?? 'Tautan',
                'link_dokumen' => $doc['url'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function simpanAnggotaApi(int $idKegiatan, int $leaderId, string $participation, array $memberIds): void
    {
        if (! Schema::hasTable('anggota_kegiatan')) {
            return;
        }

        DB::table('anggota_kegiatan')->where('id_kegiatan', $idKegiatan)->delete();

        if ($participation !== 'Tim') {
            return;
        }

        $uniqueMembers = collect($memberIds)
            ->map(fn ($id) => (int) $id)
            ->filter(fn ($id) => $id > 0 && $id !== $leaderId)
            ->unique()
            ->values();

        if ($leaderId > 0) {
            DB::table('anggota_kegiatan')->insert([
                'id_kegiatan' => $idKegiatan,
                'id_user' => $leaderId,
                'peran' => 'Ketua',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        foreach ($uniqueMembers as $memberUserId) {
            DB::table('anggota_kegiatan')->insert([
                'id_kegiatan' => $idKegiatan,
                'id_user' => $memberUserId,
                'peran' => 'Anggota',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function apiUser(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);
        RoleGuard::ensure($user, ['mahasiswa', 'dosen', 'admin']);

        return $user;
    }

    // =========================================================================
    // BAGIAN 2: PEMETAAN DATA UNTUK VIEW BLADE MAHASISWA
    // =========================================================================

    public function rows(): Collection
    {
        return Kegiatan::with('kategori')
            ->latest()
            ->get()
            ->map(function ($kegiatan) {
                $latestTimeline = DB::table('timeline')
                    ->where('id_kegiatan', $kegiatan->id_kegiatan)
                    ->latest('id_timeline')
                    ->first();

                $statusPengajuan = $latestTimeline ? ucfirst($latestTimeline->status) : 'Diajukan';

                return [
                    'id' => $kegiatan->id_kegiatan,
                    'title' => $kegiatan->nama_kegiatan,
                    'category' => $kegiatan->kategori->nama_kategori ?? 'Umum',
                    'type' => $kegiatan->kategori->nama_kategori ?? 'Umum',
                    'submitted_at' => $kegiatan->created_at ?? now(),
                    'status' => $statusPengajuan,
                    'deskripsi' => 'Pengajuan telah dikirim dan menunggu ditinjau.',
                    'editable' => in_array($statusPengajuan, ['Diajukan', 'Direvisi', 'Direview']),
                ];
            });
    }

    public function showDetailData(int $id): array
    {
        $item = Kegiatan::with(['kategori', 'user'])->findOrFail($id);

        $latestTimeline = DB::table('timeline')
            ->where('id_kegiatan', $id)
            ->latest('id_timeline')
            ->first();

        $statusLabel = $latestTimeline ? ucfirst($latestTimeline->status) : 'Diajukan';

        $details = DB::table('detail_kegiatan')
            ->join('isian_kategori', 'detail_kegiatan.id_isian_kategori', '=', 'isian_kategori.id_isian_kategori')
            ->where('detail_kegiatan.id_kegiatan', $id)
            ->select(
                'isian_kategori.id_isian_kategori',
                'isian_kategori.input',
                'isian_kategori.jenis_input',
                'detail_kegiatan.isian'
            )
            ->get();

        $row = collect([
            'id' => $item->id_kegiatan,
            'title' => $item->nama_kegiatan,
            'category' => $item->kategori->nama_kategori ?? 'Umum',
            'type' => $item->kategori->nama_kategori ?? 'Umum',
            'submitted_at' => $item->created_at ?? now(),
            'status' => $statusLabel,
            'editable' => in_array($statusLabel, ['Diajukan', 'Direvisi', 'Direview']),
            'details' => $details,
        ]);

        $student = [
            'name' => $item->user->name ?? 'Mahasiswa',
            'nim' => $item->user->nim ?? '-',
            'prodi' => $item->user->prodi ?? 'Teknologi Rekayasa Komputer',
        ];

        $files = DB::table('dokumen')
            ->where('id_kegiatan', $id)
            ->get()
            ->map(fn ($doc) => [
                'name' => $doc->nama_file,
                'meta' => $doc->tipe_dokumen ?? 'Dokumen',
                'url' => str_starts_with((string) $doc->link_dokumen, 'http')
                    ? $doc->link_dokumen
                    : ($doc->link_dokumen ? asset('storage/'.$doc->link_dokumen) : null),
            ])
            ->all();

        return compact('item', 'row', 'student', 'files', 'details');
    }
}
