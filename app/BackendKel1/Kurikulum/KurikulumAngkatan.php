<?php

namespace App\BackendKel1\Kurikulum;

use App\Models\Kurikulum;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class KurikulumAngkatan
{
    public static function prodiProfil(): ?int
    {
        return DB::table('prodi')->orderBy('id_prodi')->value('id_prodi');
    }

    public static function idUntukAngkatan(int $angkatan, ?int $idProdi = null, ?string $kodeProdi = null): ?int
    {
        if ($idProdi === null && $kodeProdi === null) {
            $idProdi = self::prodiProfil();
        }

        return DB::table('kurikulum_angkatan as ka')
            ->join('prodi as p', 'p.id_prodi', '=', 'ka.id_prodi')
            ->where('ka.angkatan', $angkatan)
            ->when($idProdi !== null, fn ($q) => $q->where('ka.id_prodi', $idProdi))
            ->when($kodeProdi !== null, fn ($q) => $q->where('p.kode_prodi', $kodeProdi))
            ->value('ka.id_kurikulum');
    }

    public static function tersedia(int $prodi): array
    {
        $tahun = DB::table('mahasiswa as m')->whereBetween('m.tahun_masuk', [2000, 2100]);
        if (DB::table('prodi')->count() > 1) {
            $tahun->join('enrollment_mahasiswa_tingkat_kelas as em', 'em.id_mahasiswa', '=', 'm.id_mahasiswa')
                ->join('enrollment_tingkat_kelas as ek', 'ek.id_enrollment_tingkat_kelas', '=', 'em.id_enrollment_tingkat_kelas')
                ->where('ek.id_prodi', $prodi);
        }

        return $tahun->distinct()->orderByDesc('m.tahun_masuk')->pluck('m.tahun_masuk')->map(fn ($th) => (int) $th)->all();
    }

    public static function milik(int $id): array
    {
        return DB::table('kurikulum_angkatan')->where('id_kurikulum', $id)
            ->orderBy('angkatan')->pluck('angkatan')->map(fn ($th) => (int) $th)->all();
    }

    /** Pemanggil mengunci kurikulum tujuan dalam transaksi sebelum mengubah relasi. */
    public static function simpan(Kurikulum $k, array $pilihan, array $pindah = [], ?array $awal = null): void
    {
        $id = (int) $k->getKey();
        $prodi = (int) $k->id_prodi;
        $pilihan = array_map('intval', $pilihan);
        $relasi = DB::table('kurikulum_angkatan')->where('id_prodi', $prodi);
        $pemilik = (clone $relasi)->where(function ($q) use ($pilihan, $id) {
            $q->where('id_kurikulum', $id)->orWhereIn('angkatan', $pilihan);
        })->orderBy('angkatan')->lockForUpdate()->pluck('id_kurikulum', 'angkatan');
        $lama = $pemilik->filter(fn ($kunci) => (int) $kunci === $id)->keys()->all();
        if ($awal !== null && array_map('intval', $awal) !== $lama) {
            abort(409, 'Penetapan telah berubah. Muat ulang halaman sebelum menyimpan.');
        }
        $baru = array_diff($pilihan, $lama);
        if ($baru && ! $k->status) {
            throw ValidationException::withMessages(['angkatan' => 'Aktifkan kurikulum sebelum menambahkan angkatan.']);
        }
        if ($baru && array_diff($baru, self::tersedia($prodi))) {
            throw ValidationException::withMessages(['angkatan' => 'Pilih tahun masuk mahasiswa yang terdaftar di prodi ini.']);
        }
        if (array_diff(array_keys($pindah), $baru)) {
            abort(409, 'Pilihan pemindahan sudah berubah. Muat ulang halaman.');
        }
        foreach ($baru as $tahun) {
            $asal = (int) ($pemilik[$tahun] ?? 0);
            if ($asal !== (int) ($pindah[$tahun] ?? 0)) {
                abort(409, "Penetapan angkatan {$tahun} tidak sesuai. Muat ulang dan konfirmasi pemindahan.");
            }
            if ($asal) {
                (clone $relasi)->where('angkatan', $tahun)->where('id_kurikulum', $asal)
                    ->update(['id_kurikulum' => $id, 'updated_at' => now()]);
            } else {
                DB::table('kurikulum_angkatan')->insert([
                    'id_prodi' => $prodi, 'id_kurikulum' => $id, 'angkatan' => $tahun,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }
        (clone $relasi)->where('id_kurikulum', $id)->whereIn('angkatan', array_diff($lama, $pilihan))->delete();
    }

    /**
     * Batasi query ke kurikulum angkatan itu. Angkatan tanpa kurikulum -> query tanpa hasil,
     * jadi respons tetap 200 dengan data kosong dan format paginasi yang sama.
     *
     * @param  Builder  $query  query Kurikulum, atau query MataKuliah (kolom id kurikulumnya = $kolomId)
     */
    public static function saring(
        Builder $query,
        int $angkatan,
        string $kolomId = 'id_kurikulum',
        ?int $idProdi = null,
        ?string $kodeProdi = null,
    ): Builder {
        $id = self::idUntukAngkatan($angkatan, $idProdi, $kodeProdi);

        return $id === null ? $query->whereRaw('1 = 0') : $query->where($kolomId, $id);
    }
}
