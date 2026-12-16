<?php

namespace App\BackendKel3\Kegiatan;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKegiatan;
use App\Models\DetailKegiatan;
use App\Models\JenisDokumen;
use App\Models\Kegiatan;
use App\Models\Skim;
use App\Support\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

abstract class KegiatanRisetController extends Controller
{
    /** Setiap modul menentukan awalan nama kategori yang boleh dikelola. */
    protected const KATEGORI_LIKE = '';

    protected const LABEL = 'Kegiatan';

    /** Kegiatan yang sudah diterima tidak boleh diubah oleh pengaju. */
    private const STATUS_TERKUNCI = ['diterima', 'selesai'];

    /** Isian yang juga disalin ke kolom umum kegiatan (hanya bila kolomnya ada). */
    private const KOLOM_UMUM = [
        'lokasi' => 'lokasi',
        'tanggal mulai' => 'tanggal_mulai',
        'tanggal selesai' => 'tanggal_selesai',
    ];

    /** GET /dosen/pengabdian: milik atau diikuti dosen yang login. */
    public function index(Request $request): JsonResponse
    {
        $uid = $request->user()->getKey();

        $statusValid = ['draft', 'diajukan', 'direview', 'direvisi', 'ditolak', 'diterima', 'selesai'];
        $v = Validator::make($request->all(), [
            'q' => ['nullable', 'string', 'max:255'],
            'tahun' => ['nullable', 'integer', 'between:1900,2100'],
            'status' => ['nullable', 'string', Rule::in($statusValid)],
            'per_page' => ['nullable', 'integer', 'between:1,100'],
        ]);
        if ($v->fails()) {
            return $this->gagal('Validasi gagal', 422, $v->errors()->toArray());
        }

        $tahun = $request->filled('tahun') ? (int) $request->input('tahun') : null;
        $status = $request->filled('status') ? mb_strtolower(trim((string) $request->input('status'))) : null;

        $p = $this->dapatDiakses($uid)
            ->when($request->filled('q'), fn ($q) => $q->where('nama_kegiatan', 'like', '%'.$request->input('q').'%'))
            ->when($tahun !== null, function ($q) use ($tahun) {
                $q->where(function ($tahunQuery) use ($tahun) {
                    $tahunQuery->whereExists(function ($sub) use ($tahun) {
                        $sub->select(DB::raw(1))
                            ->from('detail_kegiatan as dt')
                            ->join('isian_kategori as ik', 'ik.id_isian_kategori', '=', 'dt.id_isian_kategori')
                            ->whereColumn('dt.id_kegiatan', 'kegiatan.id_kegiatan')
                            ->where('ik.input', 'tanggal_mulai')
                            ->whereRaw('SUBSTR(COALESCE(dt.isian, \'\'), 1, 4) = ?', [(string) $tahun]);
                    });
                    if (Schema::hasColumn('kegiatan', 'tanggal_mulai')) {
                        $tahunQuery->orWhereBetween('tanggal_mulai', [
                            sprintf('%04d-01-01', $tahun),
                            sprintf('%04d-12-31', $tahun),
                        ]);
                    }
                });
            })
            ->when($status !== null, function ($q) use ($status) {
                if ($status === 'draft') {
                    $q->whereDoesntHave('timeline');
                } else {
                    $q->whereHas('statusTerkini', fn ($timeline) => $timeline->where('status', $status));
                }
            })
            ->orderByDesc('id_kegiatan')
            ->paginate(max(1, min((int) $request->input('per_page', 15), 100)));

        $status = $this->statusTerkini($p->getCollection()->pluck('id_kegiatan')->all());

        $items = $p->getCollection()->map(fn ($k) => [
            'id_kegiatan' => $k->id_kegiatan,
            'nama_kegiatan' => $k->nama_kegiatan,
            'tanggal_mulai' => $this->tgl($this->attr($k, 'tanggal_mulai')),
            'tanggal_selesai' => $this->tgl($this->attr($k, 'tanggal_selesai')),
            'peran' => (int) $k->id_user === (int) $uid ? 'ketua' : 'anggota',
            'status' => $status[$k->id_kegiatan] ?? 'draft',
        ])->values()->all();

        return ApiResponse::paginated($p, $items);
    }

    /** GET /dosen/pengabdian/{id} */
    public function show(Request $request, int $id): JsonResponse
    {
        $k = $this->dapatDiakses($request->user()->getKey())->where('id_kegiatan', $id)->first();

        if (! $k) {
            return $this->gagal('Data tidak ditemukan', 404);
        }

        return ApiResponse::ok($this->bentuk($k));
    }

    /** POST /dosen/pengabdian */
    public function store(Request $request): JsonResponse
    {
        $uid = $request->user()->getKey();

        $v = Validator::make(
            $this->masukan($request),
            $this->aturan() + ['id_kategori' => ['required', 'integer', Rule::in($this->kategoriIds())]],
            ['id_kategori.in' => 'Kategori tidak sesuai modul '.static::LABEL.'.']
        );
        if ($v->fails()) {
            return $this->gagal('Validasi gagal', 422, $v->errors()->toArray());
        }
        $data = $v->validated();

        [$bersih, $salah] = $this->siapkanDetail((int) $data['id_kategori'], $data['detail'] ?? []);
        if ($salah) {
            return $this->gagal('Validasi gagal', 422, $salah);
        }

        $id = DB::transaction(function () use ($data, $bersih, $uid) {
            $k = new Kegiatan;
            $k->forceFill($this->kolomAda([
                'id_kategori' => $data['id_kategori'],
                'id_user' => $uid,
                'id_skim' => $data['id_skim'] ?? null,
                'id_kelompok_bidang' => $data['id_kelompok_bidang'] ?? null,
                'id_kegiatan_sebelumnya' => $data['id_kegiatan_sebelumnya'] ?? null,
                'nama_kegiatan' => $data['nama_kegiatan'],
                'lokasi' => $data['lokasi'] ?? null,
                'deskripsi' => $data['deskripsi'] ?? null,
                'nomor_sk' => $data['nomor_sk'] ?? null,
                'tanggal_sk' => $data['tanggal_sk'] ?? null,
                'tanggal_mulai' => $data['tanggal_mulai'] ?? null,
                'tanggal_selesai' => $data['tanggal_selesai'] ?? null,
            ]))->save();

            $this->tulisDetail($k, $bersih);
            $this->sinkronKolomUmum($k, $bersih, $data);
            $this->tulisAnggota($k, $data['anggota'] ?? [], true);
            foreach ($data['dokumen'] ?? [] as $document) {
                $jenis = JenisDokumen::firstOrCreate(['nama_jenis_dokumen' => $document['jenis']]);
                $k->dokumen()->create([
                    'id_jenis_dokumen' => $jenis->getKey(), 'nama_file' => $document['nama'],
                    'tipe_dokumen' => 'tautan', 'link_dokumen' => $document['tautan'], 'is_lampiran' => false,
                ]);
            }

            return $k->getKey();
        });

        return ApiResponse::ok([
            'id_kegiatan' => $id,
            'belum_lengkap' => $this->belumLengkap((int) $data['id_kategori'], $id),
        ], static::LABEL.' berhasil disimpan', 201);
    }

    /** PATCH /dosen/pengabdian/{id}: hanya pemilik. */
    public function update(Request $request, int $id): JsonResponse
    {
        $uid = $request->user()->getKey();

        $k = $this->dapatDiakses($uid)->where('id_kegiatan', $id)->first();
        if (! $k) {
            return $this->gagal('Data tidak ditemukan', 404);
        }
        if ((int) $k->id_user !== (int) $uid) {
            return $this->gagal('Hanya pemilik kegiatan yang dapat mengubah data ini', 403);
        }

        $status = $this->statusTerkini([$id])[$id] ?? null;
        if (in_array($status, self::STATUS_TERKUNCI, true)) {
            return $this->gagal("Kegiatan berstatus {$status} dan tidak dapat diubah", 403);
        }

        $aturan = $this->aturan();
        $aturan['nama_kegiatan'] = ['sometimes', 'required', 'string', 'max:255'];

        $v = Validator::make($this->masukan($request, (int) $k->id_kategori), $aturan);
        if ($v->fails()) {
            return $this->gagal('Validasi gagal', 422, $v->errors()->toArray());
        }
        $data = $v->validated();

        [$bersih, $salah] = $this->siapkanDetail((int) $k->id_kategori, $data['detail'] ?? []);
        if ($salah) {
            return $this->gagal('Validasi gagal', 422, $salah);
        }

        DB::transaction(function () use ($k, $data, $bersih) {
            $k = Kegiatan::whereKey($k->getKey())->lockForUpdate()->firstOrFail();
            abort_if(in_array($this->statusTerkini([$k->getKey()])[$k->getKey()] ?? null, self::STATUS_TERKUNCI, true), 403, 'Kegiatan sudah dikunci.');
            $umum = ['nama_kegiatan', 'lokasi', 'deskripsi', 'nomor_sk', 'tanggal_sk',
                'tanggal_mulai', 'tanggal_selesai', 'id_kegiatan_sebelumnya', 'id_skim', 'id_kelompok_bidang'];
            $k->forceFill($this->kolomAda(array_intersect_key($data, array_flip($umum))))->save();

            if (array_key_exists('detail', $data)) {
                // jawaban untuk isian yang disebut di payload diganti seluruhnya
                $ids = array_values(array_unique(array_column($data['detail'] ?? [], 'id_isian_kategori')));
                DetailKegiatan::query()
                    ->where('id_kegiatan', $k->getKey())
                    ->whereIn('id_isian_kategori', $ids)
                    ->whereDoesntHave('dokumen')
                    ->get()->each->delete();

                $this->tulisDetail($k, $bersih);
                $this->sinkronKolomUmum($k, $bersih, $data);
            }

            if (array_key_exists('anggota', $data)) {
                AnggotaKegiatan::query()
                    ->where('id_kegiatan', $k->getKey())
                    ->where('id_user', '!=', $k->id_user)
                    ->get()->each->delete();

                $this->tulisAnggota($k, $data['anggota'] ?? [], false);
            }
        });

        return ApiResponse::ok($this->bentuk($k->refresh()), static::LABEL.' berhasil diperbarui');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        return DB::transaction(function () use ($request, $id) {
            $k = $this->dapatDiakses($request->user()->getKey())->whereKey($id)->lockForUpdate()->firstOrFail();
            abort_unless((int) $k->id_user === (int) $request->user()->getKey(), 403);
            abort_if($k->timeline()->exists(), 403, 'Kegiatan yang sudah diajukan tidak dapat dihapus.');
            $k->delete();

            return ApiResponse::ok(null, static::LABEL.' berhasil dihapus');
        });
    }

    /* ---------- validasi ---------- */

    private function aturan(): array
    {
        return [
            'nama_kegiatan' => ['required', 'string', 'max:255'],
            'id_skim' => ['nullable', 'integer', static::LABEL === 'Pengabdian'
                ? Rule::exists('skim', 'id_skim')->where(fn ($query) => Skim::untukPengabdian($query))
                : Rule::exists('skim', 'id_skim')],
            'id_kelompok_bidang' => ['nullable', 'integer', 'exists:kelompok_bidang,id_kelompok_bidang'],
            'lokasi' => ['nullable', 'string', 'max:150'],
            'deskripsi' => ['nullable', 'string'],
            'nomor_sk' => ['nullable', 'string', 'max:100'],
            'tanggal_sk' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_mulai' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'id_kegiatan_sebelumnya' => ['nullable', 'integer', 'exists:kegiatan,id_kegiatan'],
            'detail' => ['nullable', 'array'],
            'dokumen' => ['nullable', 'array'],
            'dokumen.*.nama' => ['required', 'string', 'max:255'],
            'dokumen.*.jenis' => ['required', 'string', 'max:100'],
            'dokumen.*.tautan' => ['required', 'url:http,https', 'max:2048'],
            'detail.*.id_isian_kategori' => ['required', 'integer'],
            'detail.*.isian' => ['nullable'],
            'anggota' => ['nullable', 'array'],
            'anggota.*.id_user' => ['required', 'integer', 'exists:users,id_user'],
            'anggota.*.peran' => ['nullable', Rule::in(['ketua', 'anggota'])],
        ];
    }

    /**
     * Cocokkan jawaban dengan definisi isian kategori (jenis, batas jumlah).
     * Jawaban kosong tidak disimpan. Aturan wajib TIDAK memblokir (lihat belumLengkap).
     *
     * @return array{0: array, 1: array} [jawaban bersih, error]
     */
    private function siapkanDetail(int $idKategori, array $detail): array
    {
        $isian = DB::table('isian_kategori')->where('id_kategori', $idKategori)->get()->keyBy('id_isian_kategori');
        $bersih = [];
        $errors = [];
        $hitung = [];

        foreach ($detail as $i => $d) {
            $row = $isian->get($d['id_isian_kategori']);
            if (! $row) {
                $errors["detail.$i.id_isian_kategori"][] = 'Isian bukan milik kategori ini.';

                continue;
            }

            $nilai = $d['isian'] ?? null;
            if ($nilai === null || ! is_scalar($nilai)) {
                if ($nilai !== null) {
                    $errors["detail.$i.isian"][] = 'Harus berupa nilai tunggal.';
                }

                continue;
            }
            $nilai = trim((string) $nilai);
            if ($nilai === '' || $row->jenis_input === 'berkas') {
                continue; // kosong tidak disimpan; berkas ditangani modul Dokumen
            }

            if ($row->jenis_input === 'rupiah') {
                $nilai = preg_replace('/\D/', '', $nilai); // titik ribuan dibuang
            }

            $salah = match ($row->jenis_input) {
                'angka' => is_numeric($nilai) ? null : 'Harus berupa angka.',
                'rupiah' => $nilai !== '' ? null : 'Harus berupa nominal rupiah.',
                'tanggal' => $this->tanggalValid($nilai) ? null : 'Format tanggal harus YYYY-MM-DD.',
                'skim' => DB::table('skim')->where('nama_skim', $nilai)->exists()
                    || (is_numeric($nilai) && DB::table('skim')->where('id_skim', (int) $nilai)->exists())
                    ? null : 'Pilih skim yang tersedia.',
                'kelompok_bidang' => ! DB::table('kelompok_bidang')->exists()
                    || DB::table('kelompok_bidang')->where('nama_kelompok_bidang', $nilai)->exists()
                    || (is_numeric($nilai) && DB::table('kelompok_bidang')->where('id_kelompok_bidang', (int) $nilai)->exists())
                    ? null : 'Pilih kelompok bidang yang tersedia.',
                'penelitian_sebelumnya' => is_numeric($nilai) ? null : 'Pilih penelitian sebelumnya yang tersedia.',
                default => null,
            };
            if ($salah) {
                $errors["detail.$i.isian"][] = $salah;

                continue;
            }

            $hitung[$row->id_isian_kategori] = ($hitung[$row->id_isian_kategori] ?? 0) + 1;
            if ($row->jumlah_isian !== null && (int) $row->jumlah_isian > 0
                && $hitung[$row->id_isian_kategori] > (int) $row->jumlah_isian) {
                $errors["detail.$i.id_isian_kategori"][] = "Jawaban '{$row->input}' maksimal {$row->jumlah_isian}.";

                continue;
            }

            $bersih[] = [
                'id_isian_kategori' => (int) $row->id_isian_kategori,
                'input' => $row->input,
                'isian' => $nilai,
            ];
        }

        return [$bersih, $errors];
    }

    private function tanggalValid(string $v): bool
    {
        $d = \DateTime::createFromFormat('Y-m-d', $v);

        return $d && $d->format('Y-m-d') === $v;
    }

    /* ---------- tulis ---------- */

    /** Lewat model supaya validasi DetailKegiatan (event model) ikut jalan. */
    private function tulisDetail(Kegiatan $k, array $bersih): void
    {
        foreach ($bersih as $b) {
            (new DetailKegiatan)->forceFill([
                'id_kegiatan' => $k->getKey(),
                'id_isian_kategori' => $b['id_isian_kategori'],
                'isian' => $b['isian'],
            ])->save();
        }
    }

    /** Samakan kolom umum kegiatan dengan jawaban dinamis, kecuali sudah dikirim langsung. */
    private function sinkronKolomUmum(Kegiatan $k, array $bersih, array $data): void
    {
        foreach ($bersih as $b) {
            $kolom = self::KOLOM_UMUM[mb_strtolower($b['input'])] ?? null;
            if ($kolom && empty($data[$kolom]) && $this->kolomAda([$kolom => 1]) !== []) {
                $k->{$kolom} = $b['isian'];
            }
        }
        if ($k->isDirty()) {
            $k->save();
        }
    }

    private function tulisAnggota(Kegiatan $k, array $anggota, bool $ketuaBaru): void
    {
        if ($ketuaBaru) {
            (new AnggotaKegiatan)->forceFill([
                'id_kegiatan' => $k->getKey(),
                'id_user' => $k->id_user,
                'peran' => 'ketua',
            ])->save();
        }

        $sudah = [(int) $k->id_user];
        foreach ($anggota as $a) {
            $u = (int) $a['id_user'];
            if (in_array($u, $sudah, true)) {
                continue;
            }
            $sudah[] = $u;

            (new AnggotaKegiatan)->forceFill([
                'id_kegiatan' => $k->getKey(),
                'id_user' => $u,
                'peran' => $a['peran'] ?? 'anggota',
            ])->save();
        }
    }

    /* ---------- baca ---------- */

    private function kategoriIds(): array
    {
        return DB::table('kategori')
            ->join('jenis_kegiatan', 'jenis_kegiatan.id_jenis_kegiatan', '=', 'kategori.id_jenis_kegiatan')
            ->where('jenis_kegiatan.nama_jenis_kegiatan', 'Kegiatan Dosen')
            ->where('kategori.nama_kategori', 'like', static::KATEGORI_LIKE)
            ->pluck('kategori.id_kategori')->all();
    }

    /** Pengabdian milik dosen ini atau yang dia ikuti. Penelitian dan kategori lain otomatis tersaring. */
    private function dapatDiakses($uid)
    {
        return Kegiatan::query()
            ->whereIn('id_kategori', $this->kategoriIds())
            ->where(function ($q) use ($uid) {
                $q->where('id_user', $uid)
                    ->orWhereIn('id_kegiatan', DB::table('anggota_kegiatan')->select('id_kegiatan')->where('id_user', $uid));
            });
    }

    /** Status terkini = baris timeline terakhir. */
    private function statusTerkini(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return DB::table('timeline')
            ->whereIn('id_kegiatan', $ids)
            ->orderBy('tanggal_status')->orderBy('id_timeline')
            ->get(['id_kegiatan', 'status'])
            ->groupBy('id_kegiatan')
            ->map(fn ($g) => $g->last()->status)
            ->all();
    }

    /** Isian wajib (aturan tidak NULL) yang belum terjawab. Dipakai saat pengiriman. */
    private function belumLengkap(int $idKategori, int $idKegiatan): array
    {
        $terjawab = DB::table('detail_kegiatan')
            ->where('id_kegiatan', $idKegiatan)
            ->whereNotNull('isian')->where('isian', '!=', '')
            ->pluck('id_isian_kategori')->all();

        return DB::table('isian_kategori')
            ->where('id_kategori', $idKategori)
            ->whereNotNull('aturan')->where('aturan', '!=', 'NULL')->where('aturan', '!=', '')
            ->where('jenis_input', '!=', 'berkas')
            ->whereNotIn('id_isian_kategori', $terjawab)
            ->orderBy('id_isian_kategori')
            ->get(['id_isian_kategori', 'input'])
            ->all();
    }

    private function bentuk(Kegiatan $k): array
    {
        $id = $k->getKey();

        return [
            'id_kegiatan' => $id,
            'id_kategori' => (int) $k->id_kategori,
            'id_skim' => $k->id_skim,
            'skim' => $k->skim?->nama_skim,
            'kelompok_bidang' => $k->kelompokBidang?->nama_kelompok_bidang,
            'id_kelompok_bidang' => $k->id_kelompok_bidang,
            'kategori' => DB::table('kategori')->where('id_kategori', $k->id_kategori)->value('nama_kategori'),
            'nama_kegiatan' => $k->nama_kegiatan,
            'lokasi' => $this->attr($k, 'lokasi'),
            'deskripsi' => $this->attr($k, 'deskripsi'),
            'nomor_sk' => $this->attr($k, 'nomor_sk'),
            'tanggal_sk' => $this->tgl($this->attr($k, 'tanggal_sk')),
            'tanggal_mulai' => $this->tgl($this->attr($k, 'tanggal_mulai')),
            'tanggal_selesai' => $this->tgl($this->attr($k, 'tanggal_selesai')),
            'id_kegiatan_sebelumnya' => $this->attr($k, 'id_kegiatan_sebelumnya'),
            'status' => $this->statusTerkini([$id])[$id] ?? 'draft',
            // jawaban dinamis, termasuk mitra bila ada. Isian yang boleh berulang muncul sebagai beberapa baris.
            'detail' => DB::table('detail_kegiatan as d')
                ->join('isian_kategori as i', 'i.id_isian_kategori', '=', 'd.id_isian_kategori')
                ->where('d.id_kegiatan', $id)
                ->orderBy('i.id_isian_kategori')->orderBy('d.id_detail_kegiatan')
                ->get(['d.id_detail_kegiatan', 'd.id_isian_kategori', 'i.input', 'i.jenis_input', 'd.isian']),
            'belum_lengkap' => $this->belumLengkap((int) $k->id_kategori, $id),
            'anggota' => DB::table('anggota_kegiatan as a')
                ->leftJoin('dosen as d', 'd.id_user', '=', 'a.id_user')
                ->leftJoin('mahasiswa as m', 'm.id_user', '=', 'a.id_user')
                ->where('a.id_kegiatan', $id)
                ->get(['a.id_user', 'a.peran', DB::raw('COALESCE(d.nama, m.nama) as nama')]),
            'dokumen' => DB::table('dokumen')
                ->where('id_kegiatan', $id)
                ->get(['id_dokumen', 'id_detail_kegiatan', 'nama_file', 'tipe_dokumen', 'link_dokumen']),
            'timeline' => DB::table('timeline')
                ->where('id_kegiatan', $id)
                ->orderBy('tanggal_status')->orderBy('id_timeline')
                ->get(['id_timeline', 'status', 'tanggal_status', 'catatan_revisi']),
        ];
    }

    /** Peran anggota disamakan ke huruf kecil (model hanya menerima "ketua" dan "anggota"). */
    private function masukan(Request $request, ?int $kategoriTersimpan = null): array
    {
        $in = $request->all();
        if (! isset($in['id_kategori']) && isset($in['kategori']) && $request->isMethod('post')) {
            $categories = DB::table('kategori')
                ->whereIn('id_kategori', $this->kategoriIds())
                ->where('nama_kategori', $in['kategori'])->pluck('id_kategori');
            if ($categories->count() !== 1) {
                throw ValidationException::withMessages(['kategori' => 'Pilih ID kategori yang sesuai dari master kategori.']);
            }
            $in['id_kategori'] = $categories->first();
        }
        $idKategori = $kategoriTersimpan ?? $in['id_kategori'] ?? null;
        $legacy = $in['detail'] ?? [];
        if (is_array($legacy) && ! array_is_list($legacy)) {
            $fields = DB::table('isian_kategori')->where('id_kategori', $idKategori ?? 0)->get();
            $in['detail'] = [];
            foreach ($legacy as $key => $value) {
                if ($value === null || $value === '' || $value === []) {
                    continue;
                }

                $namaNormal = $this->normalisasiInputKategori((string) $key);
                $nilai = is_array($value) && array_is_list($value) ? ($value[0] ?? null) : $value;
                if ($nilai !== null) {
                    if ($namaNormal === 'skim') {
                        $in['id_skim'] = $this->idMaster($nilai, 'skim', 'id_skim', 'nama_skim', "detail.$key");
                    } elseif ($namaNormal === 'kelompok_bidang') {
                        if (DB::table('kelompok_bidang')->exists()) {
                            $in['id_kelompok_bidang'] = $this->idMaster($nilai, 'kelompok_bidang', 'id_kelompok_bidang', 'nama_kelompok_bidang', "detail.$key");
                        }
                    } elseif ($namaNormal === 'penelitian_sebelumnya') {
                        $in['id_kegiatan_sebelumnya'] = $this->idPenelitianSebelumnya($nilai, "detail.$key");
                    } elseif (in_array($namaNormal, ['nomor_sk', 'nomor_sk_penugasan'], true)) {
                        $in['nomor_sk'] = $nilai;
                    } elseif (in_array($namaNormal, ['tanggal_sk', 'tanggal_sk_penugasan'], true)) {
                        $in['tanggal_sk'] = $nilai;
                    }
                }

                $aliases = [
                    'lama_kegiatan' => 'lama_kegiatan_tahun',
                    'lama_kegiatan_tahun' => 'lama_kegiatan',
                    'nomor_sk' => 'nomor_sk_penugasan',
                    'nomor_sk_penugasan' => 'nomor_sk',
                    'tanggal_sk' => 'tanggal_sk_penugasan',
                    'tanggal_sk_penugasan' => 'tanggal_sk',
                    'dana_perguruan_tinggi' => 'dana_pt',
                    'dana_pt' => 'dana_perguruan_tinggi',
                    'jumlah_dana_rp' => 'jumlah_dana',
                ];
                $namaCari = $aliases[$namaNormal] ?? $namaNormal;
                $field = $fields->first(fn ($candidate) => $this->normalisasiInputKategori($candidate->input) === $namaNormal
                    || $this->normalisasiInputKategori($candidate->input) === $namaCari);
                if (! $field) {
                    if (in_array($namaNormal, [
                        'skim', 'kelompok_bidang', 'penelitian_sebelumnya',
                        'nomor_sk', 'nomor_sk_penugasan', 'tanggal_sk', 'tanggal_sk_penugasan',
                    ], true)) {
                        continue;
                    }

                    throw ValidationException::withMessages(["detail.$key" => 'Isian belum tersedia pada kategori ini. Perbarui definisi kategori terlebih dahulu.']);
                }
                $jawaban = is_array($value) && array_is_list($value) ? $value : [$value];
                foreach ($jawaban as $nilai) {
                    if ($nilai !== null && $nilai !== '') {
                        $in['detail'][] = ['id_isian_kategori' => $field->id_isian_kategori, 'isian' => $nilai];
                    }
                }
            }
            foreach ([
                'penyelenggara' => ['penyelenggara', 'afiliasi'],
                'tahun_penyelenggaraan' => ['tahun_penyelenggaraan'],
                'tanggal_mulai' => ['tanggal_mulai'],
                'tanggal_selesai' => ['tanggal_selesai'],
            ] as $key => $namaIsian) {
                if (! isset($in[$key])) {
                    continue;
                }

                foreach ($namaIsian as $nama) {
                    if ($field = $fields->first(fn ($candidate) => $this->normalisasiInputKategori($candidate->input) === $nama)) {
                        $in['detail'][] = ['id_isian_kategori' => $field->id_isian_kategori, 'isian' => $in[$key]];
                    }
                }
            }
        }
        foreach ($in['anggota'] ?? [] as $i => $member) {
            if (is_array($member) && ! isset($member['id_user']) && isset($member['nama'])) {
                $table = ($member['status'] ?? '') === 'Mahasiswa' ? 'mahasiswa' : 'dosen';
                $users = DB::table($table)->where('nama', $member['nama'])->whereNotNull('id_user')->pluck('id_user');
                if ($users->count() !== 1) {
                    throw ValidationException::withMessages(["anggota.$i.id_user" => 'Anggota harus cocok dengan satu akun terdaftar.']);
                }
                $in['anggota'][$i]['id_user'] = $users->first();
            }
        }
        $details = $in['detail'] ?? [];
        if (is_array($details) && array_is_list($details) && $idKategori) {
            $provided = array_column($details, 'id_isian_kategori');
            $sumberIsian = [
                'penyelenggara' => 'penyelenggara',
                'afiliasi' => 'penyelenggara',
                'tahun_penyelenggaraan' => 'tahun_penyelenggaraan',
                'tanggal_mulai' => 'tanggal_mulai',
                'tanggal mulai' => 'tanggal_mulai',
                'tanggal_selesai' => 'tanggal_selesai',
                'tanggal selesai' => 'tanggal_selesai',
                'lokasi' => 'lokasi',
                'deskripsi' => 'deskripsi',
                'nomor_sk' => 'nomor_sk',
                'tanggal_sk' => 'tanggal_sk',
            ];
            foreach (DB::table('isian_kategori')->where('id_kategori', $idKategori)->get() as $field) {
                $nama = mb_strtolower(trim($field->input));
                $sumber = $sumberIsian[$nama] ?? null;
                if ($sumber !== null && array_key_exists($sumber, $in) && ! in_array($field->id_isian_kategori, $provided)) {
                    $details[] = ['id_isian_kategori' => $field->id_isian_kategori, 'isian' => $in[$sumber]];
                }
            }
            if ($details !== [] || array_key_exists('detail', $in)) {
                $in['detail'] = $details;
            }
        }

        if (isset($in['anggota']) && is_array($in['anggota'])) {
            foreach ($in['anggota'] as $i => $a) {
                if (is_array($a) && isset($a['peran']) && is_string($a['peran'])) {
                    $in['anggota'][$i]['peran'] = mb_strtolower(trim($a['peran']));
                }
            }
        }

        return $in;
    }

    private function normalisasiInputKategori(string $nama): string
    {
        $nama = mb_strtolower(trim($nama));

        return trim((string) preg_replace('/[^a-z0-9]+/u', '_', $nama), '_');
    }

    private function idMaster(mixed $nilai, string $table, string $idColumn, string $nameColumn, string $errorKey): int
    {
        $id = is_numeric($nilai)
            ? DB::table($table)->where($idColumn, (int) $nilai)->value($idColumn)
            : DB::table($table)->where($nameColumn, (string) $nilai)->value($idColumn);

        if (! $id) {
            throw ValidationException::withMessages([$errorKey => 'Pilihan tidak ditemukan pada data master.']);
        }

        return (int) $id;
    }

    private function idPenelitianSebelumnya(mixed $nilai, string $errorKey): int
    {
        $id = is_numeric($nilai) ? (int) $nilai : 0;
        $ada = $id > 0 && Kegiatan::untukUser(request()->user())
            ->whereKey($id)
            ->whereIn('id_kategori', $this->kategoriIds())
            ->exists();

        if (! $ada) {
            throw ValidationException::withMessages([$errorKey => 'Pilih penelitian sebelumnya yang tersedia.']);
        }

        return $id;
    }

    /** Hanya kolom yang ada di tabel kegiatan (skema bisa berbeda antar versi migration). */
    private function kolomAda(array $nilai): array
    {
        return array_intersect_key($nilai, array_flip(Schema::getColumnListing('kegiatan')));
    }

    /** Baca atribut model tanpa error bila kolomnya tidak ada. */
    private function attr(Kegiatan $k, string $kolom): mixed
    {
        return $k->getAttribute($kolom) ?? $k->nilaiIsian($kolom);
    }

    private function tgl($nilai): ?string
    {
        return $nilai === null ? null : substr((string) $nilai, 0, 10);
    }

    private function gagal(string $pesan, int $status, array $errors = []): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $pesan, 'errors' => (object) $errors], $status);
    }
}
