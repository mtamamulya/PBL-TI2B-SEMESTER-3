<?php

namespace App\BackendKel2\Prestasi;

use App\Http\Controllers\Controller;
use App\Models\AnggotaKegiatan;
use App\Models\Kegiatan;
use App\Models\Prestasi;
use App\Support\PencatatNotifikasiMahasiswa;
use App\Support\PrestasiPhotoStorage;
use App\Support\TautanBukti;
use App\Support\TingkatPrestasi;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PrestasiController extends Controller
{
    public function index(Request $request)
    {
        $userId = $request->user()?->getKey() ?? auth()->id();

        $prestasiList = DB::table('prestasi as p')
            ->leftJoin('kegiatan as k', 'k.id_kegiatan', '=', 'p.id_kegiatan')
            ->where('p.id_user', $userId)
            ->select([
                'p.id_prestasi',
                'p.id_kegiatan',
                'k.nama_kegiatan',
                'p.nama_lomba',
                'p.penyelenggara',
                'p.lokasi',
                'p.tingkat_kejuaraan',
                'p.capaian',
                'p.jenis_prestasi',
                'p.tanggal_mulai',
                'p.tanggal_selesai',
                'p.bentuk_partisipasi',
            ])
            ->orderByDesc('p.id_prestasi')
            ->get();

        $buktiMap = DB::table('bukti_prestasi as bp')
            ->leftJoin('jenis_dokumen as jd', 'jd.id_jenis_dokumen', '=', 'bp.id_jenis_dokumen')
            ->whereIn('bp.id_prestasi', $prestasiList->pluck('id_prestasi'))
            ->select([
                'bp.id_bukti_prestasi',
                'bp.id_prestasi',
                'bp.link',
                'bp.nama_file',
                'jd.nama_jenis_dokumen as jenis',
            ])
            ->get()
            ->groupBy('id_prestasi');

        $anggota = DB::table('anggota_kegiatan as a')
            ->join('mahasiswa as m', 'm.id_user', '=', 'a.id_user')
            ->whereIn('a.id_prestasi', $prestasiList->pluck('id_prestasi'))
            ->where('a.peran', 'anggota')
            ->get(['a.id_prestasi', 'a.id_user', 'm.nama', 'a.peran'])
            ->groupBy('id_prestasi');

        $data = $prestasiList->map(function ($row) use ($buktiMap, $anggota) {
            $tingkatLabel = TingkatPrestasi::label($row->tingkat_kejuaraan);

            $jenisLabel = strtolower((string) $row->jenis_prestasi) === 'non-akademik'
                ? 'Nonakademik'
                : 'Akademik';

            $tanggal = (string) ($row->tanggal_selesai ?: $row->tanggal_mulai ?: '');

            return [
                'id' => (int) $row->id_prestasi,
                'nama' => (string) $row->nama_lomba,
                'bidang' => (string) ($row->lokasi ?? '-'),
                'bentuk' => ucfirst(strtolower((string) $row->bentuk_partisipasi)),
                'capaian' => (string) $row->capaian,
                'tingkat' => $tingkatLabel,
                'jenis' => $jenisLabel,
                'penyelenggara' => (string) $row->penyelenggara,
                'tanggal' => $tanggal,
                'tahun' => strlen($tanggal) >= 4 ? substr($tanggal, 0, 4) : '',
                'kegiatan' => $row->nama_kegiatan,
                'anggota' => ($anggota->get($row->id_prestasi) ?? collect())->values()->all(),
                'bukti' => ($buktiMap->get($row->id_prestasi) ?? collect())->values()->all(),
            ];
        })->values();

        return response()->json([
            'status' => 'success',
            'data' => $data,
        ]);
    }

    public function simpan(Request $request)
    {
        $userId = $request->user()?->getKey() ?? auth()->id();

        $request->validate([
            'sumber' => 'required|in:sebelumnya,mandiri',
            'id_kegiatan' => 'exclude_unless:sumber,sebelumnya|required|integer|min:1',
            'kegiatan' => 'required_if:sumber,sebelumnya',
            'nama_lomba' => 'required|string|max:255',
            'penyelenggara' => 'required|string|max:150',
            'lokasi' => 'required|string|max:150',
            'tingkat' => ['required', Rule::in(TingkatPrestasi::pilihan())],
            'capaian' => 'required|string|max:100',
            'jenis' => 'required|in:Akademik,Nonakademik',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'bentuk' => 'required|in:Individu,Tim',
            'foto' => 'prohibited',
            'dokumen' => 'required|array|min:1|max:5',
            'dokumen.*.jenis' => 'required|string|max:100',
            'dokumen.*.url' => [
                'bail', 'required', 'string', 'url', 'max:2048',
                TautanBukti::validasi(...),
            ],
        ]);

        $this->validasiKegiatan($request);
        $this->validasiTautan(array_column($request->input('dokumen'), 'url'));

        DB::beginTransaction();
        try {
            $jenisPrestasi = $request->jenis === 'Nonakademik' ? 'non-akademik' : 'akademik';
            $tingkatKejuaraan = strtolower($request->tingkat);
            $bentukPartisipasi = strtolower($request->bentuk);

            $idPrestasi = DB::table('prestasi')->insertGetId([
                'id_user' => $userId,
                'created_by' => $userId,
                'id_kegiatan' => $request->sumber === 'sebelumnya' ? $request->id_kegiatan : null,
                'capaian' => $request->capaian,
                'jenis_prestasi' => $jenisPrestasi,
                'nama_lomba' => $request->nama_lomba,
                'penyelenggara' => $request->penyelenggara,
                'lokasi' => $request->lokasi,
                'tingkat_kejuaraan' => $tingkatKejuaraan,
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'bentuk_partisipasi' => $bentukPartisipasi,
                'created_at' => now(),
                'updated_at' => now(),
            ], 'id_prestasi');

            if ($request->sumber === 'mandiri' && $request->bentuk === 'Tim') {
                $this->sinkronkanTim($request, Prestasi::findOrFail($idPrestasi));
            }

            foreach ($request->dokumen as $dok) {
                $idJenisDokumen = DB::table('jenis_dokumen')
                    ->where('nama_jenis_dokumen', $dok['jenis'])
                    ->value('id_jenis_dokumen');

                if (! $idJenisDokumen) {
                    $idJenisDokumen = DB::table('jenis_dokumen')->insertGetId([
                        'nama_jenis_dokumen' => $dok['jenis'],
                    ], 'id_jenis_dokumen');
                }

                DB::table('bukti_prestasi')->insert([
                    'id_prestasi' => $idPrestasi,
                    'id_jenis_dokumen' => $idJenisDokumen,
                    'link' => $dok['url'],
                    'nama_file' => 'Bukti '.$dok['jenis'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            DB::commit();

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Prestasi berhasil disimpan.',
                    'id_prestasi' => $idPrestasi,
                ], 201);
            }

            return redirect()->route('mahasiswa.prestasi')->with('status', 'Prestasi berhasil disimpan.');
        } catch (ValidationException $e) {
            DB::rollBack();

            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);

            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Gagal menyimpan prestasi. Silakan coba lagi.',
                ], 500);
            }

            return back()->withInput()->withErrors(['error' => 'Gagal menyimpan prestasi. Silakan coba lagi.']);
        }
    }

    public function update(Request $request, string $prestasi)
    {
        $userId = $request->user()?->getKey() ?? auth()->id();

        $record = Prestasi::query()->whereKey($prestasi)
            ->where('created_by', $userId)
            ->first();

        if (! $record) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data prestasi tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        $request->validate([
            'sumber' => 'required|in:sebelumnya,mandiri',
            'id_kegiatan' => 'exclude_unless:sumber,sebelumnya|required|integer|min:1',
            'kegiatan' => 'required_if:sumber,sebelumnya',
            'nama_lomba' => 'required|string|max:255',
            'penyelenggara' => 'required|string|max:150',
            'lokasi' => 'required|string|max:150',
            'tingkat' => ['required', Rule::in(TingkatPrestasi::pilihan())],
            'capaian' => 'required|string|max:100',
            'jenis' => 'required|in:Akademik,Nonakademik',
            'tanggal_mulai' => 'required|date',
            'tanggal_selesai' => 'required|date|after_or_equal:tanggal_mulai',
            'bentuk' => 'required|in:Individu,Tim',
            'foto' => 'prohibited',
            'dokumen' => 'nullable|array|max:5',
            'dokumen.*' => 'array',
            'dokumen.*.jenis' => 'required|string|max:100',
            'dokumen.*.url' => [
                'bail', 'required', 'string', 'url', 'max:2048',
                TautanBukti::validasi(...),
            ],
            'dokumen_pertahankan' => 'nullable|array|max:5',
            'dokumen_pertahankan.*' => 'integer|distinct',
        ]);

        $this->validasiKegiatan($request);
        $pencatat = app(PencatatNotifikasiMahasiswa::class);
        $penerimaSebelum = $pencatat->penerimaPrestasi($record);

        DB::beginTransaction();
        try {
            DB::table('prestasi')
                ->where('id_prestasi', $prestasi)
                ->update([
                    'id_kegiatan' => $request->sumber === 'sebelumnya' ? $request->id_kegiatan : null,
                    'capaian' => $request->capaian,
                    'jenis_prestasi' => $request->jenis === 'Nonakademik' ? 'non-akademik' : 'akademik',
                    'nama_lomba' => $request->nama_lomba,
                    'penyelenggara' => $request->penyelenggara,
                    'lokasi' => $request->lokasi,
                    'tingkat_kejuaraan' => strtolower($request->tingkat),
                    'tanggal_mulai' => $request->tanggal_mulai,
                    'tanggal_selesai' => $request->tanggal_selesai,
                    'bentuk_partisipasi' => strtolower($request->bentuk),
                    'updated_at' => now(),
                ]);

            $this->sinkronkanTim($request, $record->refresh());
            $baru = $request->input('dokumen') ?? [];
            if ($request->hasAny(['dokumen', 'dokumen_pertahankan'])) {
                $dipertahankan = $request->input('dokumen_pertahankan') ?? [];
                $bukti = DB::table('bukti_prestasi')->where('id_prestasi', $prestasi);
                $lama = (clone $bukti)->whereIn('id_bukti_prestasi', $dipertahankan)->pluck('link');
                if ($lama->count() !== count($dipertahankan)) {
                    throw ValidationException::withMessages(['dokumen_pertahankan' => 'Dokumen yang dipertahankan tidak valid.']);
                }
                $jumlah = $lama->count() + count($baru);
                if ($jumlah < 1 || $jumlah > 5) {
                    throw ValidationException::withMessages(['dokumen' => 'Sertakan 1 sampai 5 bukti prestasi.']);
                }
                $this->validasiTautan([...$lama->all(), ...array_column($baru, 'url')]);
                $this->bersihkanFotoSetelahCommit($record);
                $bukti->whereNotIn('id_bukti_prestasi', $dipertahankan)->delete();
            }

            foreach ($baru as $dok) {
                $idJenisDokumen = DB::table('jenis_dokumen')
                    ->where('nama_jenis_dokumen', $dok['jenis'])
                    ->value('id_jenis_dokumen');

                if (! $idJenisDokumen) {
                    $idJenisDokumen = DB::table('jenis_dokumen')->insertGetId([
                        'nama_jenis_dokumen' => $dok['jenis'],
                    ], 'id_jenis_dokumen');
                }

                DB::table('bukti_prestasi')->insert([
                    'id_prestasi' => $prestasi,
                    'id_jenis_dokumen' => $idJenisDokumen,
                    'link' => $dok['url'],
                    'nama_file' => 'Bukti '.$dok['jenis'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $pencatat->prestasiDiperbarui($record->refresh(), $penerimaSebelum);
            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Prestasi berhasil diperbarui.',
            ]);
        } catch (ValidationException $e) {
            DB::rollBack();

            throw $e;
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal memperbarui prestasi. Silakan coba lagi.',
            ], 500);
        }
    }

    public function hapus(Request $request, string $prestasi)
    {
        $userId = $request->user()?->getKey() ?? auth()->id();

        $record = Prestasi::query()->whereKey($prestasi)
            ->where('created_by', $userId)
            ->first();

        if (! $record) {
            return response()->json([
                'status' => 'error',
                'message' => 'Data prestasi tidak ditemukan atau Anda tidak memiliki akses.',
            ], 404);
        }

        DB::beginTransaction();
        try {
            app(PencatatNotifikasiMahasiswa::class)->prestasiDihapus(
                (string) ($record->nama_lomba ?: 'Prestasi #'.$record->getKey()),
                (int) $record->getKey(),
                app(PencatatNotifikasiMahasiswa::class)->penerimaPrestasi($record)
            );
            $this->bersihkanFotoSetelahCommit($record);
            DB::table('anggota_kegiatan')->where('id_prestasi', $prestasi)->delete();
            DB::table('bukti_prestasi')->where('id_prestasi', $prestasi)->delete();
            DB::table('prestasi')->where('id_prestasi', $prestasi)->delete();

            DB::commit();

            return response()->json([
                'status' => 'success',
                'message' => 'Prestasi berhasil dihapus.',
            ]);
        } catch (\Exception $e) {
            DB::rollBack();
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Gagal menghapus prestasi. Silakan coba lagi.',
            ], 500);
        }
    }

    private function sinkronkanTim(Request $request, Prestasi $record): void
    {
        $form = $record->form_data ?? [];
        if ($request->sumber !== 'mandiri' || $request->bentuk !== 'Tim') {
            $record->anggota()->delete();
            if (isset($form['anggota'])) {
                unset($form['anggota']);
                $record->update(['form_data' => $form]);
            }

            return;
        }

        $data = $request->validate([
            'anggota' => ['required', 'array', 'min:1'],
            'anggota.*' => ['array'],
            'anggota.*.id_user' => ['nullable', 'integer', 'min:1'],
            'anggota.*.nama' => ['nullable', 'string', 'max:150'],
        ]);
        $pemilik = (int) $record->id_user;
        $daftar = [$pemilik => ['id_user' => $pemilik, 'peran' => 'ketua']];
        $form['anggota'] = [];
        foreach ($data['anggota'] as $i => $item) {
            $nama = trim($item['nama'] ?? '');
            $id = $item['id_user'] ?? null;
            $calon = DB::table('mahasiswa')
                ->when($id, fn ($q) => $q->where('id_user', $id))
                ->when($nama !== '', fn ($q) => $q->whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)]))
                ->limit(2)->get(['id_user', 'nama']);
            if ((! $id && $nama === '') || $calon->count() !== 1 || isset($daftar[$calon->first()->id_user])) {
                throw ValidationException::withMessages(["anggota.$i.nama" => 'Pilih mahasiswa terdaftar yang unik dan berbeda dari pengaju.']);
            }
            $m = $calon->first();
            $daftar[$m->id_user] = ['id_user' => $m->id_user, 'peran' => 'anggota'];
            $form['anggota'][] = ['nama' => $m->nama, 'peran' => 'Anggota'];
        }

        AnggotaKegiatan::simpanDaftar($record, array_values($daftar));
        $record->update(['form_data' => $form]);
    }

    private function validasiKegiatan(Request $request): void
    {
        if ($request->sumber === 'sebelumnya'
            && ! Kegiatan::untukPrestasi($request->user())->whereKey($request->integer('id_kegiatan'))->exists()) {
            throw ValidationException::withMessages([
                'kegiatan' => 'Pilih kegiatan yang sudah diterima dan Anda ikuti.',
            ]);
        }
    }

    private function validasiTautan(array $tautan): void
    {
        $kunci = array_map([TautanBukti::class, 'kunci'], $tautan);
        if (count($kunci) !== count(array_unique($kunci))) {
            throw ValidationException::withMessages(['dokumen' => 'Tautan dokumen tidak boleh duplikat.']);
        }
    }

    private function bersihkanFotoSetelahCommit(Prestasi $record): void
    {
        $paths = PrestasiPhotoStorage::localPaths($record);
        if ($paths !== []) {
            DB::afterCommit(fn () => PrestasiPhotoStorage::deleteUnreferenced($paths));
        }
    }
}
