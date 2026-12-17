<?php

namespace App\BackendKel1\PenetapanPengajaran;

use App\BackendKel1\Kurikulum\KurikulumAngkatan;
use App\Models\Dosen;
use App\Models\EnrollmentMataKuliah;
use App\Models\MataKuliah;
use App\Support\ApiResponse;
use App\Support\SemesterAkademik;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PenetapanController
{
    private const PERIODE = 'required|integer|exists:tahun_akademik,id_tahun_akademik';

    private const ANGKATAN = 'required|integer|between:2000,2100';

    private const PERTEMUAN = 'required|integer|between:1,65535';

    private function paket(bool $staf = true, bool $arsip = false): Builder
    {
        $query = DB::table('paket_pengajaran as p')
            ->join('enrollment_mata_kuliah as e', 'e.id_enrollment_mk', '=', 'p.id_enrollment_mk')
            ->join('mata_kuliah as m', 'm.id_mk', '=', 'e.id_mk')
            ->when($arsip, fn ($q) => $q->whereNotNull('p.deleted_at'), fn ($q) => $q->whereNull('p.deleted_at'))
            ->select('p.id_paket as id', 'e.id_tahun_akademik', 'p.angkatan', 'm.id_mk', 'm.kode_mk', 'm.nama_mk', 'm.semester', 'm.sks_teori', 'm.sks_praktik', 'p.jumlah_pertemuan');

        if ($arsip) {
            $query->addSelect('p.deleted_at as diarsipkan');
        }

        return $staf ? $query->leftJoin('dosen as utama', 'utama.id_dosen', '=', 'p.id_dosen_utama')
            ->addSelect('p.id_dosen_utama', 'utama.nama as nama_dosen_utama') : $query;
    }

    private function daftar(int $periode, int $angkatan, bool $staf = true)
    {
        return ApiResponse::ok($this->paket($staf)->where('e.id_tahun_akademik', $periode)->where('p.angkatan', $angkatan)->orderBy('m.kode_mk')->get());
    }

    public function index(Request $r)
    {
        $d = $r->validate(['id_tahun_akademik' => self::PERIODE, 'angkatan' => self::ANGKATAN]);

        return $this->daftar($d['id_tahun_akademik'], $d['angkatan']);
    }

    public function mahasiswa(Request $r)
    {
        $d = $r->validate(['id_tahun_akademik' => self::PERIODE]);
        $mahasiswa = $r->user()->mahasiswa;
        abort_unless($mahasiswa, 403);

        $angkatanPaket = $this->angkatanPaketMahasiswa(
            (int) $mahasiswa->id_mahasiswa,
            (int) $mahasiswa->tahun_masuk,
            (int) $d['id_tahun_akademik']
        );

        return $this->daftar($d['id_tahun_akademik'], $angkatanPaket);
    }

    private function angkatanPaketMahasiswa(int $idMahasiswa, int $tahunMasuk, int $periode): int
    {
        $label = DB::table('tahun_akademik')->where('id_tahun_akademik', $periode)->value('tahun_akademik');
        $term = SemesterAkademik::parse((string) $label);
        if (! $term) {
            return $tahunMasuk;
        }

        $tingkat = DB::table('enrollment_mahasiswa_tingkat_kelas as emt')
            ->join('enrollment_tingkat_kelas as etk', 'etk.id_enrollment_tingkat_kelas', '=', 'emt.id_enrollment_tingkat_kelas')
            ->join('tingkat as t', 't.id_tingkat', '=', 'etk.id_tingkat')
            ->where('emt.id_mahasiswa', $idMahasiswa)
            ->where('etk.id_tahun_akademik', $periode)
            ->value('t.tingkat');

        if (! $tingkat) {
            return $tahunMasuk;
        }

        return $term['tahun_awal'] - ((int) $tingkat - 1);
    }

    private function kelas(int $periode, int $angkatan): Builder
    {
        $label = DB::table('tahun_akademik')->where('id_tahun_akademik', $periode)->value('tahun_akademik');
        $term = SemesterAkademik::parse((string) $label);
        $tingkat = $term ? SemesterAkademik::tingkat(SemesterAkademik::semester($angkatan, $term)) : 0;

        return DB::table('enrollment_tingkat_kelas as k')
            ->join('tingkat as t', 'k.id_tingkat', '=', 't.id_tingkat')
            ->join('kelas as c', 'c.id_kelas', '=', 'k.id_kelas')
            ->where('k.id_prodi', KurikulumAngkatan::prodiProfil())
            ->where('k.id_tahun_akademik', $periode)->where('t.tingkat', $tingkat)
            ->select('k.id_enrollment_tingkat_kelas', 'k.id_prodi', 'c.jenis_kelas as nama_kelas')->orderBy('c.jenis_kelas');
    }

    private function matkul(int $angkatan)
    {
        return KurikulumAngkatan::saring(MataKuliah::query(), $angkatan, 'id_kurikulum', KurikulumAngkatan::prodiProfil());
    }

    public function opsi(Request $r)
    {
        $d = $r->validate(['id_tahun_akademik' => 'sometimes|'.self::PERIODE, 'angkatan' => 'sometimes|'.self::ANGKATAN]);

        return ApiResponse::ok([
            'periode' => DB::table('tahun_akademik')->get(['id_tahun_akademik', 'tahun_akademik', 'status'])
                ->sortByDesc(fn ($ta) => [(bool) $ta->status, SemesterAkademik::urutan($ta->tahun_akademik), $ta->id_tahun_akademik])
                ->map(fn ($ta) => [
                    'id_tahun_akademik' => $ta->id_tahun_akademik,
                    'label' => SemesterAkademik::label($ta->tahun_akademik),
                ])->values(),
            'angkatan' => KurikulumAngkatan::tersedia(KurikulumAngkatan::prodiProfil() ?? 0),
            'id_kurikulum' => isset($d['angkatan']) ? KurikulumAngkatan::idUntukAngkatan($d['angkatan']) : null,
            'mata_kuliah' => isset($d['angkatan']) ? $this->matkul($d['angkatan'])->orderBy('kode_mk')->get(['id_mk', 'kode_mk', 'nama_mk']) : [],
            'kelas' => isset($d['angkatan'], $d['id_tahun_akademik']) ? $this->kelas($d['id_tahun_akademik'], $d['angkatan'])->get() : [],
            'dosen' => Dosen::whereHas('user', fn ($q) => $q->where('status', true))->orderBy('nama')->get(['id_dosen', 'nama as nama_dosen']),
        ]);
    }

    public function store(Request $r)
    {
        $d = $r->validate(['id_tahun_akademik' => self::PERIODE, 'angkatan' => self::ANGKATAN, 'id_mk' => 'required|integer', 'jumlah_pertemuan' => self::PERTEMUAN]);

        return DB::transaction(function () use ($d) {
            $periode = DB::table('tahun_akademik')->where('id_tahun_akademik', $d['id_tahun_akademik'])->lockForUpdate()->firstOrFail();
            $term = SemesterAkademik::parse($periode->tahun_akademik);
            if (! $term || SemesterAkademik::semester($d['angkatan'], $term) < 1) {
                throw ValidationException::withMessages(['angkatan' => 'Angkatan belum berjalan pada periode ini.']);
            }
            if (! $this->matkul($d['angkatan'])->whereKey($d['id_mk'])->exists()) {
                throw ValidationException::withMessages(['id_mk' => 'Mata kuliah di luar kurikulum angkatan.']);
            }
            $enrollment = EnrollmentMataKuliah::firstOrCreate(['id_mk' => $d['id_mk'], 'id_tahun_akademik' => $d['id_tahun_akademik']]);
            $key = ['id_enrollment_mk' => $enrollment->getKey(), 'angkatan' => $d['angkatan']];
            if (DB::table('paket_pengajaran')->where($key)->whereNull('deleted_at')->exists()) {
                return ApiResponse::gagal('Mata kuliah sudah ada dalam paket.', 409);
            }
            $id = DB::table('paket_pengajaran')->insertGetId($key + ['jumlah_pertemuan' => $d['jumlah_pertemuan'], 'created_at' => now(), 'updated_at' => now()]);
            $kelas = $this->kelas($d['id_tahun_akademik'], $d['angkatan'])->reorder()->select('k.id_enrollment_tingkat_kelas');
            DB::table('enrollment_kelas_mata_kuliah')->whereNull('id_paket')->whereNull('deleted_at')
                ->where('id_enrollment_mk', $enrollment->getKey())->whereIn('id_enrollment_tingkat_kelas', $kelas)
                ->update(['id_paket' => $id, 'updated_at' => now()]);

            return ApiResponse::ok($this->paket()->where('p.id_paket', $id)->first(), 'Paket ditambahkan', 201);
        });
    }

    private function kunciPaket(int $id): object
    {
        return DB::table('paket_pengajaran')->where('id_paket', $id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
    }

    public function update(Request $r, int $id)
    {
        $d = $r->validate(['jumlah_pertemuan' => self::PERTEMUAN]);

        return DB::transaction(function () use ($id, $d) {
            $p = $this->kunciPaket($id);
            if ($d['jumlah_pertemuan'] < $p->jumlah_pertemuan) {
                $bentrok = DB::table('pengganti_pengajaran as g')->join('enrollment_kelas_mata_kuliah as k', 'k.id_enrollment_kelas_mk', '=', 'g.id_penugasan')
                    ->where('k.id_paket', $id)->whereNull('k.deleted_at')->whereNull('g.deleted_at')->where('g.pertemuan_sampai', '>', $d['jumlah_pertemuan'])
                    ->lockForUpdate()->first(['g.id_pengganti']);
                if ($bentrok) {
                    return ApiResponse::gagal('Sesuaikan rentang pengganti sebelum mengurangi jumlah pertemuan.', 409);
                }
            }
            DB::table('paket_pengajaran')->where('id_paket', $id)->update($d + ['updated_at' => now()]);

            return ApiResponse::ok($this->paket()->where('p.id_paket', $id)->first());
        });
    }

    private function tandaArsip(): array
    {
        return ['aktif' => null, 'deleted_at' => now(), 'updated_at' => now()];
    }

    public function arsip(int $id)
    {
        return DB::transaction(function () use ($id) {
            $this->kunciPaket($id);
            $arsip = $this->tandaArsip();
            $kelas = DB::table('enrollment_kelas_mata_kuliah')->where('id_paket', $id);
            // Presisi kolom hanya detik. Pisahkan pelepasan kelas pada detik yang sama.
            while ((clone $kelas)->where('deleted_at', $arsip['deleted_at'])->exists()) {
                $arsip['deleted_at'] = $arsip['deleted_at']->addSecond();
            }
            $kelas->whereNull('deleted_at')->update($arsip);
            DB::table('paket_pengajaran')->where('id_paket', $id)->update($arsip);

            return ApiResponse::ok(null, 'Paket dan penugasan diarsipkan.');
        });
    }

    public function daftarArsip(Request $request)
    {
        $d = $request->validate(['id_tahun_akademik' => self::PERIODE, 'angkatan' => self::ANGKATAN]);

        return ApiResponse::ok($this->paket(arsip: true)
            ->where('e.id_tahun_akademik', $d['id_tahun_akademik'])->where('p.angkatan', $d['angkatan'])
            ->orderByDesc('p.deleted_at')->orderByDesc('p.id_paket')->get());
    }

    public function detailArsip(int $id)
    {
        $p = $this->paket(arsip: true)->where('p.id_paket', $id)->firstOrFail();
        $kelas = $this->penugasan($p->diarsipkan)->where('k.id_paket', $id)->orderBy('c.jenis_kelas')->get();
        $pengganti = DB::table('pengganti_pengajaran as g')->join('dosen as d', 'd.id_dosen', '=', 'g.id_dosen')
            ->whereIn('g.id_penugasan', $kelas->pluck('id'))->whereNull('g.deleted_at')
            ->orderBy('g.pertemuan_mulai')->get(['g.id_penugasan', 'd.nama as nama_dosen', 'g.pertemuan_mulai', 'g.pertemuan_sampai'])
            ->groupBy('id_penugasan');
        foreach ($kelas as $row) {
            $row->pengganti = $pengganti->get($row->id, []);
        }
        $p->kelas = $kelas;

        return ApiResponse::ok($p);
    }

    public function hapusArsip(int $id)
    {
        return DB::transaction(function () use ($id) {
            $paket = DB::table('paket_pengajaran')->where('id_paket', $id)->whereNotNull('deleted_at')->whereNull('aktif');
            (clone $paket)->lockForUpdate()->firstOrFail();

            $kelas = DB::table('enrollment_kelas_mata_kuliah')->where('id_paket', $id);
            $baris = (clone $kelas)->lockForUpdate()->get(['id_enrollment_kelas_mk', 'deleted_at', 'aktif']);
            if ($baris->contains(fn ($k) => ! $k->deleted_at || $k->aktif)) {
                return ApiResponse::gagal('Paket masih memiliki penugasan aktif.', 409);
            }

            // Pertahankan riwayat yang menjadi induk dokumen pengajaran.
            $ids = $baris->pluck('id_enrollment_kelas_mk');
            $tertaut = DB::table('pengajaran')->whereIn('id_enrollment_kelas_mk', $ids)
                ->lockForUpdate()->pluck('id_enrollment_kelas_mk');
            (clone $kelas)->whereIn('id_enrollment_kelas_mk', $tertaut)->update(['id_paket' => null, 'updated_at' => now()]);
            DB::table('pengganti_pengajaran')->whereIn('id_penugasan', $ids->diff($tertaut))->delete();
            $kelas->delete();
            $paket->delete();

            return ApiResponse::ok(null, 'Paket dihapus permanen dari arsip.');
        }, 3);
    }

    public function pulihkan(int $id)
    {
        try {
            return DB::transaction(function () use ($id) {
                $p = DB::table('paket_pengajaran')->where('id_paket', $id)->whereNotNull('deleted_at')->lockForUpdate()->firstOrFail();
                $mk = EnrollmentMataKuliah::with('mataKuliah.kurikulum')->findOrFail($p->id_enrollment_mk);
                $duplikat = DB::table('paket_pengajaran')->where('id_enrollment_mk', $p->id_enrollment_mk)
                    ->where('angkatan', $p->angkatan)->whereNull('deleted_at')->lockForUpdate()->first();
                if ($duplikat) {
                    return ApiResponse::gagal('Mata kuliah ini sudah aktif untuk periode dan angkatan yang sama.', 409);
                }

                $arsip = DB::table('enrollment_kelas_mata_kuliah')->where('id_paket', $id)->where('deleted_at', $p->deleted_at);
                $kelas = (clone $arsip)->lockForUpdate()->get();
                $lama = $kelas->pluck('id_enrollment_tingkat_kelas');
                $tersedia = $this->kelas($mk->id_tahun_akademik, $p->angkatan)
                    ->where('k.id_prodi', $mk->mataKuliah->kurikulum->id_prodi)
                    ->lockForUpdate()->pluck('k.id_enrollment_tingkat_kelas');
                if ($lama->diff($tersedia)->isNotEmpty() || $lama->duplicates()->isNotEmpty()) {
                    return ApiResponse::gagal('Kelas arsip tidak sesuai atau memiliki penugasan ganda. Periksa detail arsip.', 409);
                }
                $target = $p->id_dosen_utama ? $tersedia : $lama;
                if (DB::table('enrollment_kelas_mata_kuliah')->where('id_enrollment_mk', $p->id_enrollment_mk)
                    ->whereIn('id_enrollment_tingkat_kelas', $target)->whereNull('deleted_at')->lockForUpdate()->first()) {
                    return ApiResponse::gagal('Salah satu kelas sudah memiliki pengampu aktif untuk mata kuliah ini.', 409);
                }

                $pengganti = DB::table('pengganti_pengajaran')->whereIn('id_penugasan', $kelas->pluck('id_enrollment_kelas_mk'))
                    ->whereNull('deleted_at')->lockForUpdate()->pluck('id_dosen');
                $dosen = $kelas->pluck('id_dosen')->concat($pengganti)->push($p->id_dosen_utama)->filter()->unique();
                if (Dosen::whereKey($dosen->all())->whereHas('user', fn ($q) => $q->where('status', true))->count() !== $dosen->count()) {
                    return ApiResponse::gagal('Ada dosen pengampu atau pengganti yang sudah tidak aktif.', 409);
                }

                $aktif = ['aktif' => true, 'deleted_at' => null, 'updated_at' => now()];
                DB::table('paket_pengajaran')->where('id_paket', $id)->update($aktif);
                // ID lama menjaga keterkaitan pengganti dan dokumen dengan penugasan.
                $arsip->update($aktif);
                foreach ($target->diff($lama) as $kelasId) {
                    PengampuPaket::tambahkan($p, $kelasId, $p->id_dosen_utama);
                }

                return ApiResponse::ok($this->paket()->where('p.id_paket', $id)->first(), 'Paket dan penugasan berhasil dipulihkan.');
            }, 3);
        } catch (UniqueConstraintViolationException) {
            return ApiResponse::gagal('Paket atau penugasan sudah aktif. Muat ulang daftar.', 409);
        }
    }

    private function penugasan(?string $waktuArsip = null): Builder
    {
        return DB::table('enrollment_kelas_mata_kuliah as k')
            ->join('enrollment_tingkat_kelas as t', 'k.id_enrollment_tingkat_kelas', '=', 't.id_enrollment_tingkat_kelas')
            ->join('kelas as c', 'c.id_kelas', '=', 't.id_kelas')->join('dosen as d', 'd.id_dosen', '=', 'k.id_dosen')
            ->where('k.deleted_at', $waktuArsip)->select('k.id_enrollment_kelas_mk as id', 'k.id_paket', 'k.id_enrollment_tingkat_kelas', 'c.jenis_kelas as nama_kelas', 'k.id_dosen', 'd.nama as nama_dosen');
    }

    public function pengampu(Request $r)
    {
        $d = $r->validate(['id_paket' => 'required|integer']);
        $this->paket()->where('p.id_paket', $d['id_paket'])->firstOrFail();

        return ApiResponse::ok($this->penugasan()->where('k.id_paket', $d['id_paket'])->orderBy('c.jenis_kelas')->get());
    }

    private function dosenAktif(Request $r): int
    {
        $d = $r->validate(['id_dosen' => 'required|integer']);
        if (! Dosen::whereKey($d['id_dosen'])->whereHas('user', fn ($q) => $q->where('status', true))->exists()) {
            throw ValidationException::withMessages(['id_dosen' => 'Pilih dosen aktif.']);
        }

        return (int) $d['id_dosen'];
    }

    public function tetapkanPengampuPaket(Request $r, int $id)
    {
        $dosen = $this->dosenAktif($r);

        return DB::transaction(function () use ($id, $dosen) {
            $p = $this->kunciPaket($id);
            $mk = EnrollmentMataKuliah::with('mataKuliah.kurikulum')->findOrFail($p->id_enrollment_mk);
            $kelas = $this->kelas($mk->id_tahun_akademik, $p->angkatan)
                ->where('k.id_prodi', $mk->mataKuliah->kurikulum->id_prodi)
                ->lockForUpdate()->pluck('k.id_enrollment_tingkat_kelas');

            $aktif = DB::table('enrollment_kelas_mata_kuliah')->where('id_paket', $id)->whereNull('deleted_at');
            $terisi = (clone $aktif)->lockForUpdate()->pluck('id_enrollment_tingkat_kelas');
            $otomatis = $aktif->where('ikuti_paket', true);
            if (DB::table('pengganti_pengajaran')->whereNull('deleted_at')->where('id_dosen', $dosen)
                ->whereIn('id_penugasan', (clone $otomatis)->select('id_enrollment_kelas_mk'))
                ->lockForUpdate()->first()) {
                return ApiResponse::gagal('Dosen masih menjadi pengganti di salah satu kelas. Sesuaikan pengganti terlebih dahulu.', 409);
            }

            DB::table('paket_pengajaran')->where('id_paket', $id)->update(['id_dosen_utama' => $dosen, 'updated_at' => now()]);
            $otomatis->update(['id_dosen' => $dosen, 'updated_at' => now()]);
            foreach ($kelas->diff($terisi) as $kelasId) {
                PengampuPaket::tambahkan($p, $kelasId, $dosen);
            }

            return ApiResponse::ok($this->paket()->where('p.id_paket', $id)->first(), 'Pengampu paket tersimpan.');
        }, 3);
    }

    public function tambahPengampu(Request $r)
    {
        $d = $r->validate(['id_paket' => 'required|integer', 'id_enrollment_tingkat_kelas' => 'required|integer']);
        $dosen = $this->dosenAktif($r);

        return DB::transaction(function () use ($d, $dosen) {
            $p = $this->kunciPaket($d['id_paket']);
            $mk = EnrollmentMataKuliah::with('mataKuliah.kurikulum')->findOrFail($p->id_enrollment_mk);
            $kelas = $this->kelas($mk->id_tahun_akademik, $p->angkatan)->where('k.id_prodi', $mk->mataKuliah->kurikulum->id_prodi)->where('k.id_enrollment_tingkat_kelas', $d['id_enrollment_tingkat_kelas'])->exists();
            if (! $kelas) {
                throw ValidationException::withMessages(['id_enrollment_tingkat_kelas' => 'Kelas tidak sesuai periode, prodi, atau tingkat angkatan.']);
            }
            $key = ['id_enrollment_tingkat_kelas' => $d['id_enrollment_tingkat_kelas'], 'id_enrollment_mk' => $p->id_enrollment_mk];
            $table = DB::table('enrollment_kelas_mata_kuliah');
            $lama = (clone $table)->where($key)->whereNull('deleted_at')->lockForUpdate()->first();
            if ($lama && ($lama->id_paket !== null || (int) $lama->id_dosen !== $dosen)) {
                return ApiResponse::gagal('Kelas sudah memiliki pengampu untuk mata kuliah ini.', 409);
            }
            if ($lama) {
                $id = $lama->id_enrollment_kelas_mk;
                $table->where('id_enrollment_kelas_mk', $id)->update(['id_paket' => $p->id_paket, 'updated_at' => now()]);
            } else {
                $id = $table->insertGetId($key + ['id_paket' => $p->id_paket, 'id_dosen' => $dosen, 'created_at' => now(), 'updated_at' => now()]);
            }

            return ApiResponse::ok($this->penugasan()->where('k.id_enrollment_kelas_mk', $id)->first(), 'Pengampu ditetapkan', 201);
        });
    }

    private function kunciPenugasan(int $id): array
    {
        $q = DB::table('enrollment_kelas_mata_kuliah')->where('id_enrollment_kelas_mk', $id)->whereNotNull('id_paket')->whereNull('deleted_at');
        $paket = $this->kunciPaket((clone $q)->firstOrFail()->id_paket);
        $q->where('id_paket', $paket->id_paket);
        (clone $q)->lockForUpdate()->firstOrFail();

        return [$q, $paket];
    }

    public function ubahPengampu(Request $r, int $id)
    {
        $dosen = $this->dosenAktif($r);

        return DB::transaction(function () use ($id, $dosen) {
            [$q, $paket] = $this->kunciPenugasan($id);
            if (DB::table('pengganti_pengajaran')->where('id_penugasan', $id)
                ->where('id_dosen', $dosen)->whereNull('deleted_at')->lockForUpdate()->first(['id_pengganti'])) {
                return ApiResponse::gagal('Dosen masih tercatat sebagai pengganti.', 409);
            }
            $q->update(['id_dosen' => $dosen, 'ikuti_paket' => (int) $paket->id_dosen_utama === $dosen, 'updated_at' => now()]);

            return ApiResponse::ok($this->penugasan()->where('k.id_enrollment_kelas_mk', $id)->first());
        });
    }

    public function lepasPengampu(int $id)
    {
        return DB::transaction(function () use ($id) {
            [$q, $paket] = $this->kunciPenugasan($id);
            if ($paket->id_dosen_utama !== null) {
                return ApiResponse::gagal('Gunakan Ubah untuk mengganti pengampu kelas pada paket ini.', 409);
            }
            $q->update($this->tandaArsip());

            return ApiResponse::ok(null, 'Penugasan diarsipkan.');
        });
    }
}
