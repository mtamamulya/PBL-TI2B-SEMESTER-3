<?php

namespace App\BackendKel1\PenetapanPengajaran;

use App\Models\Dosen;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenggantiPengajaranController
{
    private const PERIODE = 'required|integer|exists:tahun_akademik,id_tahun_akademik';

    public function index(int $idPenugasan): JsonResponse
    {
        $this->cariPenugasanAktif($idPenugasan);

        $rows = $this->queryPenggantiAktif()
            ->where('g.id_penugasan', $idPenugasan)
            ->orderBy('g.pertemuan_mulai')
            ->orderBy('g.id_pengganti')
            ->get()
            ->map(fn (object $row) => $this->formatPengganti($row))
            ->values()
            ->all();

        return ApiResponse::ok($rows, 'Daftar dosen pengganti berhasil dimuat.');
    }

    public function store(Request $request, int $idPenugasan): JsonResponse
    {
        $data = $this->validasiInput($request);

        return DB::transaction(function () use ($idPenugasan, $data) {
            [$paket, $penugasan] = $this->kunciIndukAktif($idPenugasan);

            $this->validasiBisnis($paket, $penugasan, $data);

            $id = DB::table('pengganti_pengajaran')->insertGetId([
                'id_penugasan' => $idPenugasan,
                'id_dosen' => (int) $data['id_dosen'],
                'pertemuan_mulai' => (int) $data['pertemuan_mulai'],
                'pertemuan_sampai' => (int) $data['pertemuan_sampai'],
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $item = $this->queryPenggantiAktif()
                ->where('g.id_pengganti', $id)
                ->first();

            return ApiResponse::ok(
                $this->formatPengganti($item),
                'Dosen pengganti berhasil ditambahkan.',
                201
            );
        });
    }

    public function update(Request $request, int $idPenugasan, int $idPengganti): JsonResponse
    {
        $data = $this->validasiInput($request);

        return DB::transaction(function () use ($idPenugasan, $idPengganti, $data) {
            [$paket, $penugasan] = $this->kunciIndukAktif($idPenugasan);

            $target = DB::table('pengganti_pengajaran')
                ->where('id_pengganti', $idPengganti)
                ->where('id_penugasan', $idPenugasan)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (! $target) {
                abort(404, 'Data dosen pengganti tidak ditemukan.');
            }

            $this->validasiBisnis($paket, $penugasan, $data, $idPengganti);

            DB::table('pengganti_pengajaran')
                ->where('id_pengganti', $idPengganti)
                ->update([
                    'id_dosen' => (int) $data['id_dosen'],
                    'pertemuan_mulai' => (int) $data['pertemuan_mulai'],
                    'pertemuan_sampai' => (int) $data['pertemuan_sampai'],
                    'updated_at' => now(),
                ]);

            $item = $this->queryPenggantiAktif()
                ->where('g.id_pengganti', $idPengganti)
                ->first();

            return ApiResponse::ok(
                $this->formatPengganti($item),
                'Dosen pengganti berhasil diperbarui.'
            );
        });
    }

    public function destroy(int $idPenugasan, int $idPengganti): JsonResponse
    {
        return DB::transaction(function () use ($idPenugasan, $idPengganti) {
            $this->kunciIndukAktif($idPenugasan);

            $target = DB::table('pengganti_pengajaran')
                ->where('id_pengganti', $idPengganti)
                ->where('id_penugasan', $idPenugasan)
                ->whereNull('deleted_at')
                ->lockForUpdate()
                ->first();

            if (! $target) {
                abort(404, 'Data dosen pengganti tidak ditemukan.');
            }

            DB::table('pengganti_pengajaran')
                ->where('id_pengganti', $idPengganti)
                ->update([
                    'deleted_at' => now(),
                    'updated_at' => now(),
                ]);

            return ApiResponse::ok(null, 'Dosen pengganti berhasil dihapus.');
        });
    }

    public function dosen(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'id_tahun_akademik' => self::PERIODE,
        ]);

        $dosen = $request->user()?->dosen;
        abort_unless($dosen, 403, 'Akun ini bukan akun dosen.');

        $idDosenLogin = (int) $dosen->id_dosen;
        $idPeriode = (int) $validated['id_tahun_akademik'];

        $penugasanList = DB::table('enrollment_kelas_mata_kuliah as k')
            ->join('enrollment_mata_kuliah as em', 'em.id_enrollment_mk', '=', 'k.id_enrollment_mk')
            ->join('mata_kuliah as mk', 'mk.id_mk', '=', 'em.id_mk')
            ->join('tahun_akademik as ta', 'ta.id_tahun_akademik', '=', 'em.id_tahun_akademik')
            ->join('enrollment_tingkat_kelas as etk', 'etk.id_enrollment_tingkat_kelas', '=', 'k.id_enrollment_tingkat_kelas')
            ->join('kelas as c', 'c.id_kelas', '=', 'etk.id_kelas')
            ->join('dosen as du', 'du.id_dosen', '=', 'k.id_dosen')
            ->leftJoin('paket_pengajaran as p', 'p.id_paket', '=', 'k.id_paket')
            ->where('em.id_tahun_akademik', $idPeriode)
            ->whereNull('k.deleted_at')
            ->where(function ($q) {
                $q->whereNull('k.id_paket')
                    ->orWhereNull('p.deleted_at');
            })
            ->where(function ($q) use ($idDosenLogin) {
                $q->where('k.id_dosen', $idDosenLogin)
                    ->orWhereExists(function ($sub) use ($idDosenLogin) {
                        $sub->select(DB::raw(1))
                            ->from('pengganti_pengajaran as g')
                            ->whereColumn('g.id_penugasan', 'k.id_enrollment_kelas_mk')
                            ->where('g.id_dosen', $idDosenLogin)
                            ->whereNull('g.deleted_at');
                    });
            })
            ->orderBy('mk.kode_mk')
            ->orderBy('c.jenis_kelas')
            ->orderBy('k.id_enrollment_kelas_mk')
            ->get([
                'k.id_enrollment_kelas_mk as id_penugasan',
                'k.id_paket',
                'ta.id_tahun_akademik',
                'ta.tahun_akademik as periode',
                'p.angkatan',
                'mk.id_mk',
                'mk.kode_mk',
                'mk.nama_mk',
                'etk.id_enrollment_tingkat_kelas',
                'c.jenis_kelas as nama_kelas',
                'p.jumlah_pertemuan',
                'du.id_dosen as id_dosen_utama',
                'du.nama as nama_dosen_utama',
            ]);

        if ($penugasanList->isEmpty()) {
            return ApiResponse::ok([], 'Pengajaran berhasil dimuat.');
        }

        $penugasanIds = $penugasanList->pluck('id_penugasan')->all();

        $penggantiByPenugasan = $this->queryPenggantiAktif()
            ->whereIn('g.id_penugasan', $penugasanIds)
            ->orderBy('g.pertemuan_mulai')
            ->orderBy('g.id_pengganti')
            ->get()
            ->groupBy('id_penugasan');

        $hasil = $penugasanList->map(function (object $row) use ($idDosenLogin, $penggantiByPenugasan) {
            $isUtama = (int) $row->id_dosen_utama === $idDosenLogin;
            $semuaPengganti = $penggantiByPenugasan->get($row->id_penugasan, collect());

            $daftarPengganti = ($isUtama
                ? $semuaPengganti
                : $semuaPengganti->filter(fn (object $g) => (int) $g->id_dosen === $idDosenLogin)
            )
                ->map(fn (object $g) => $this->formatPengganti($g))
                ->values()
                ->all();

            return [
                'id_penugasan' => (int) $row->id_penugasan,
                'id_paket' => $row->id_paket !== null ? (int) $row->id_paket : null,
                'id_tahun_akademik' => (int) $row->id_tahun_akademik,
                'periode' => $row->periode,
                'angkatan' => $row->angkatan !== null ? (int) $row->angkatan : null,
                'id_mk' => (int) $row->id_mk,
                'kode_mk' => $row->kode_mk,
                'nama_mk' => $row->nama_mk,
                'id_enrollment_tingkat_kelas' => (int) $row->id_enrollment_tingkat_kelas,
                'nama_kelas' => $row->nama_kelas,
                'jumlah_pertemuan' => $row->jumlah_pertemuan !== null ? (int) $row->jumlah_pertemuan : null,
                'id_dosen_utama' => (int) $row->id_dosen_utama,
                'nama_dosen_utama' => $row->nama_dosen_utama,
                'peran' => $isUtama ? 'utama' : 'pengganti',
                'pengganti' => $daftarPengganti,
            ];
        })->values()->all();

        return ApiResponse::ok($hasil, 'Pengajaran berhasil dimuat.');
    }

    private function validasiInput(Request $request): array
    {
        return $request->validate([
            'id_dosen' => ['required', 'integer'],
            'pertemuan_mulai' => ['required', 'integer', 'min:1'],
            'pertemuan_sampai' => ['required', 'integer', 'gte:pertemuan_mulai'],
        ], [
            'id_dosen.required' => 'Dosen pengganti wajib dipilih.',
            'pertemuan_mulai.min' => 'Pertemuan mulai minimal 1.',
            'pertemuan_sampai.gte' => 'Pertemuan sampai tidak boleh sebelum pertemuan mulai.',
        ]);
    }

    private function cariPenugasanAktif(int $idPenugasan): object
    {
        $row = DB::table('enrollment_kelas_mata_kuliah as k')
            ->join('paket_pengajaran as p', 'p.id_paket', '=', 'k.id_paket')
            ->where('k.id_enrollment_kelas_mk', $idPenugasan)
            ->whereNull('k.deleted_at')
            ->whereNull('p.deleted_at')
            ->select('k.*', 'p.jumlah_pertemuan')
            ->first();

        if (! $row) {
            abort(404, 'Penugasan pengajaran aktif tidak ditemukan.');
        }

        return $row;
    }

    /**
     * Kunci baris paket terlebih dahulu, baru baris penugasan sesuai urutan kontrak.
     *
     * @return array{0: object, 1: object}
     */
    private function kunciIndukAktif(int $idPenugasan): array
    {
        $idPaket = DB::table('enrollment_kelas_mata_kuliah')
            ->where('id_enrollment_kelas_mk', $idPenugasan)
            ->whereNotNull('id_paket')
            ->whereNull('deleted_at')
            ->value('id_paket');

        if (! $idPaket) {
            abort(404, 'Penugasan pengajaran aktif tidak ditemukan.');
        }

        $paket = DB::table('paket_pengajaran')
            ->where('id_paket', $idPaket)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        if (! $paket) {
            abort(404, 'Paket pengajaran aktif tidak ditemukan.');
        }

        $penugasan = DB::table('enrollment_kelas_mata_kuliah')
            ->where('id_enrollment_kelas_mk', $idPenugasan)
            ->whereNull('deleted_at')
            ->lockForUpdate()
            ->first();

        if (! $penugasan) {
            abort(404, 'Penugasan pengajaran aktif tidak ditemukan.');
        }

        return [$paket, $penugasan];
    }

    private function validasiBisnis(object $paket, object $penugasan, array $data, ?int $kecualiId = null): void
    {
        $idDosen = (int) $data['id_dosen'];
        $mulai = (int) $data['pertemuan_mulai'];
        $sampai = (int) $data['pertemuan_sampai'];
        $maksPertemuan = (int) $paket->jumlah_pertemuan;

        if ($sampai > $maksPertemuan) {
            throw ValidationException::withMessages([
                'pertemuan_sampai' => "Pertemuan sampai tidak boleh melebihi jumlah pertemuan paket ({$maksPertemuan}).",
            ]);
        }

        $dosenAktif = Dosen::whereKey($idDosen)
            ->whereHas('user', fn ($q) => $q->where('status', true))
            ->exists();

        if (! $dosenAktif) {
            throw ValidationException::withMessages([
                'id_dosen' => 'Pilih dosen aktif.',
            ]);
        }

        if ($idDosen === (int) $penugasan->id_dosen) {
            abort(ApiResponse::gagal('Dosen pengganti tidak boleh sama dengan pengampu utama.', 409));
        }

        $bentrok = DB::table('pengganti_pengajaran')
            ->where('id_penugasan', (int) $penugasan->id_enrollment_kelas_mk)
            ->whereNull('deleted_at')
            ->when($kecualiId !== null, fn ($q) => $q->where('id_pengganti', '!=', $kecualiId))
            ->where('pertemuan_mulai', '<=', $sampai)
            ->where('pertemuan_sampai', '>=', $mulai)
            ->exists();

        if ($bentrok) {
            abort(ApiResponse::gagal('Rentang pertemuan beririsan dengan jadwal pengganti lain pada kelas ini.', 409));
        }
    }

    private function queryPenggantiAktif()
    {
        return DB::table('pengganti_pengajaran as g')
            ->join('dosen as d', 'd.id_dosen', '=', 'g.id_dosen')
            ->whereNull('g.deleted_at')
            ->select(
                'g.id_pengganti as id',
                'g.id_penugasan',
                'g.id_dosen',
                'd.nama as nama_dosen',
                'g.pertemuan_mulai',
                'g.pertemuan_sampai'
            );
    }

    private function formatPengganti(object $row): array
    {
        return [
            'id' => (int) $row->id,
            'id_penugasan' => (int) $row->id_penugasan,
            'id_dosen' => (int) $row->id_dosen,
            'nama_dosen' => $row->nama_dosen,
            'pertemuan_mulai' => (int) $row->pertemuan_mulai,
            'pertemuan_sampai' => (int) $row->pertemuan_sampai,
        ];
    }
}
