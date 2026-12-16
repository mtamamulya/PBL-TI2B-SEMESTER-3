<?php

namespace App\BackendKel3\Pengajaran;

use App\Http\Controllers\Controller;
use App\Models\Dokumen;
use App\Models\EnrollmentKelasMataKuliah;
use App\Models\JenisDokumen;
use App\Models\Kurikulum;
use App\Models\Pengajaran;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DosenPengajaranController extends Controller
{
    private const RELASI = [
        'dosen',
        'enrollmentMataKuliah.mataKuliah',
        'enrollmentMataKuliah.tahunAkademik',
        'enrollmentTingkatKelas.prodi',
        'enrollmentTingkatKelas.tingkat',
        'enrollmentTingkatKelas.kelas',
        'pengajaran.dokumen.jenisDokumen',
    ];

    // =================================================================
    // FUNGSI API UTAMA
    // =================================================================

    public function index(Request $request)
    {
        $dosen = $request->user()?->dosen;

        if (! $dosen) {
            return response()->json(['message' => 'Akun ini bukan akun dosen atau belum login.'], 403);
        }

        $pengajaran = $this->pengajaranDosen($dosen->id_dosen)
            ->get()
            ->map(fn (EnrollmentKelasMataKuliah $item) => $this->baris($item))
            ->sortByDesc('tahun')
            ->values()
            ->all();

        $kolom = collect($pengajaran);

        return response()->json([
            'status' => 'success',
            'data' => [
                'pengajaran' => $pengajaran,
                'daftarKelas' => $kolom->pluck('kelas')->unique()->sort()->values()->all(),
                'daftarTahun' => $kolom->pluck('tahun')->unique()->sortDesc()->values()->all(),
                'daftarSemester' => ['Ganjil', 'Genap'],
            ],
        ]);
    }

    public function opsiFormApi(Request $request)
    {
        return response()->json([
            'status' => 'success',
            'data' => [
                'dosen' => $request->user()?->dosen?->nama,
                'jenis_dokumen' => JenisDokumen::orderBy('nama_jenis_dokumen')->get()
                    ->map(fn (JenisDokumen $j) => [
                        'id' => $j->id_jenis_dokumen,
                        'nama' => $j->nama_jenis_dokumen,
                    ])->all(),
            ],
        ]);
    }

    public function store(Request $request)
    {
        $this->dosenLogin($request);

        return response()->json([
            'status' => 'error',
            'message' => 'Plotting mata kuliah dan kelas hanya dapat dilakukan oleh Admin.',
        ], 403);
    }

    public function show(Request $request, int $id)
    {
        try {
            $item = $this->pengajaranDosen($this->dosenLogin($request)->id_dosen)->findOrFail($id);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'detail' => $this->detail($item),
                    'dokumen' => $this->dokumen($item),
                ],
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Data tidak ditemukan atau bukan milik Anda.'], 404);
        }
    }

    public function update(Request $request, int $id)
    {
        try {
            $item = $this->milikDosen($request, $id);
            $data = $this->validasiDokumen($request);

            if (isset($data['dokumen'])) {
                DB::transaction(function () use ($item, $data) {
                    $this->simpanDokumen($item, $data['dokumen']);
                });
            }

            return response()->json([
                'status' => 'success',
                'message' => isset($data['dokumen'])
                    ? 'Dokumen pendukung pengajaran berhasil disimpan.'
                    : 'Dokumen pendukung pengajaran tidak diubah.',
                'data' => $item,
            ]);

        } catch (ValidationException $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validasi gagal',
                'errors' => $e->errors(),
            ], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => 'Data tidak ditemukan atau bukan milik Anda.'], 404);
        }
    }

    // =================================================================
    // FUNGSI HELPER
    // =================================================================

    private function dosenLogin(Request $request)
    {
        $dosen = $request->user()?->dosen;
        if (! $dosen) {
            abort(response()->json(['message' => 'Akun ini bukan akun dosen.'], 403));
        }

        return $dosen;
    }

    /** Akses baca mencakup penugasan pengganti, sedangkan perubahan dokumen hanya untuk pengampu utama. */
    private function pengajaranDosen(int $idDosen): Builder
    {
        return EnrollmentKelasMataKuliah::with(self::RELASI)
            ->with(['pengganti' => fn ($q) => $q->where('id_dosen', $idDosen)->orderBy('pertemuan_mulai')])
            ->where(fn ($q) => $q->where('id_dosen', $idDosen)
                ->orWhereHas('pengganti', fn ($g) => $g->where('id_dosen', $idDosen)));
    }

    private function milikDosen(Request $request, int $id): EnrollmentKelasMataKuliah
    {
        $dosen = $this->dosenLogin($request);

        return EnrollmentKelasMataKuliah::with(self::RELASI)
            ->where('id_dosen', $dosen->id_dosen)
            ->findOrFail($id);
    }

    private function validasiDokumen(Request $request): array
    {
        return $request->validate([
            'dokumen' => ['nullable', 'array'],
            'dokumen.*.nama' => ['required', 'string', 'max:255'],
            'dokumen.*.id_jenis_dokumen' => ['required', 'integer', 'exists:jenis_dokumen,id_jenis_dokumen'],
            'dokumen.*.tautan' => ['required', 'url', 'max:255'],
        ], [
            'dokumen.*.nama.required' => 'Nama dokumen wajib diisi.',
            'dokumen.*.id_jenis_dokumen.required' => 'Jenis dokumen wajib dipilih.',
            'dokumen.*.id_jenis_dokumen.exists' => 'Jenis dokumen tidak valid.',
            'dokumen.*.tautan.required' => 'Tautan dokumen wajib diisi.',
            'dokumen.*.tautan.url' => 'Format tautan dokumen harus berupa URL yang valid (contoh: https://...).',
        ]);
    }

    private function baris(EnrollmentKelasMataKuliah $item): array
    {
        $ta = $this->pecahTahun($item->enrollmentMataKuliah->tahunAkademik->tahun_akademik);

        return [
            'id' => $item->getKey(),
            'peran' => $item->pengganti->isEmpty() ? 'utama' : 'pengganti',
            'matkul' => $item->enrollmentMataKuliah->mataKuliah->nama_mk,
            'kelas' => $this->namaKelas($item),
            'tahun' => $ta['tahun'],
            'semester' => $ta['semester'],
            'jumlah_dokumen' => $item->pengajaran->filter(fn ($p) => $p->dokumen !== null)->count(),
        ];
    }

    private function detail(EnrollmentKelasMataKuliah $item): array
    {
        $mk = $item->enrollmentMataKuliah->mataKuliah;
        $ta = $item->enrollmentMataKuliah->tahunAkademik->tahun_akademik;
        $pecah = $this->pecahTahun($ta);

        $kurikulum = $mk?->id_kurikulum ? Kurikulum::find($mk->id_kurikulum) : null;
        $tahunTerbit = $kurikulum?->getAttribute('tahun_terbit');
        $namaKurikulum = $kurikulum
            ? $kurikulum->nama_kurikulum.($tahunTerbit ? ' ('.$tahunTerbit.')' : '')
            : '-';

        return [
            'tahun_akademik' => $pecah['tahun'].' '.$pecah['semester'],
            'tahun' => $pecah['tahun'],
            'semester' => $pecah['semester'],
            'prodi' => $item->enrollmentTingkatKelas->prodi->nama_prodi,
            'kelas' => 'Kelas '.$this->namaKelas($item),
            'kurikulum' => $namaKurikulum,
            'matkul' => $mk->nama_mk,
            'peran' => $item->pengganti->isEmpty() ? 'utama' : 'pengganti',
            'pertemuan_pengganti' => $item->pengganti->map(fn ($g) => $g->pertemuan_mulai === $g->pertemuan_sampai
                ? (string) $g->pertemuan_mulai
                : $g->pertemuan_mulai.'–'.$g->pertemuan_sampai)->all(),
            'dosen' => $item->dosen->nama.($item->pengganti->isEmpty() ? ' (akun Anda)' : ''),
            'kode' => $mk->kode_mk,
            'sks' => $mk->sks_teori + $mk->sks_praktik,
            'dosen_lengkap' => $item->dosen->nama,
        ];
    }

    private function dokumen(EnrollmentKelasMataKuliah $item): array
    {
        return $item->pengajaran
            ->filter(fn ($p) => $p->dokumen !== null)
            ->map(fn ($p) => [
                'id_dokumen' => $p->dokumen->id_dokumen,
                'id_jenis_dokumen' => $p->dokumen->id_jenis_dokumen,
                'nama' => $p->dokumen->nama_file,
                'jenis' => $p->dokumen->jenisDokumen?->nama_jenis_dokumen ?? '-',
                'keterangan' => '',
                'tautan' => $p->dokumen->link_dokumen,
            ])->values()->all();
    }

    private function simpanDokumen(EnrollmentKelasMataKuliah $item, array $daftarDokumen): void
    {
        $lama = Pengajaran::where('id_enrollment_kelas_mk', $item->getKey())->get();
        $dokumenIds = $lama->pluck('id_dokumen')->filter()->all();

        Pengajaran::where('id_enrollment_kelas_mk', $item->getKey())->delete();
        if (! empty($dokumenIds)) {
            Dokumen::whereIn('id_dokumen', $dokumenIds)->delete();
        }

        foreach ($daftarDokumen as $doc) {
            $dokumen = Dokumen::create([
                'id_jenis_dokumen' => $doc['id_jenis_dokumen'],
                'nama_file' => $doc['nama'],
                'tipe_dokumen' => 'link',
                'link_dokumen' => $doc['tautan'],
                'is_lampiran' => false,
            ]);

            Pengajaran::create([
                'id_enrollment_kelas_mk' => $item->getKey(),
                'id_dokumen' => $dokumen->id_dokumen,
            ]);
        }
    }

    private function namaKelas(EnrollmentKelasMataKuliah $item): string
    {
        return $item->enrollmentTingkatKelas->tingkat->tingkat.$item->enrollmentTingkatKelas->kelas->jenis_kelas;
    }

    private function pecahTahun(string $tahunAkademik): array
    {
        preg_match('~\d{4}\s*/\s*\d{4}~', $tahunAkademik, $tahun);
        preg_match('~ganjil|genap~i', $tahunAkademik, $semester);

        return [
            'tahun' => isset($tahun[0]) ? preg_replace('~\s+~', '', $tahun[0]) : $tahunAkademik,
            'semester' => isset($semester[0]) ? ucfirst(strtolower($semester[0])) : '-',
        ];
    }
}
