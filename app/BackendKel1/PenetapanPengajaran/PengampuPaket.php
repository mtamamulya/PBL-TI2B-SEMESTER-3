<?php

namespace App\BackendKel1\PenetapanPengajaran;

use App\BackendKel1\Kurikulum\KurikulumAngkatan;
use App\Support\SemesterAkademik;
use Illuminate\Support\Facades\DB;

final class PengampuPaket
{
    // Berjalan di dalam transaksi penempatan kelas.
    public static function untukKelasBaru(int $kelas, int $periode, int $prodi, int $tingkat): void
    {
        $label = DB::table('tahun_akademik')->where('id_tahun_akademik', $periode)->value('tahun_akademik');
        $term = SemesterAkademik::parse((string) $label);
        if (! $term || $prodi !== KurikulumAngkatan::prodiProfil()) {
            return;
        }

        $paket = DB::table('paket_pengajaran as p')
            ->join('enrollment_mata_kuliah as e', 'e.id_enrollment_mk', '=', 'p.id_enrollment_mk')
            ->join('mata_kuliah as m', 'm.id_mk', '=', 'e.id_mk')
            ->join('kurikulum as k', 'k.id_kurikulum', '=', 'm.id_kurikulum')
            ->where('k.id_prodi', $prodi)->where('e.id_tahun_akademik', $periode)
            ->where('p.angkatan', $term['tahun_awal'] - $tingkat + 1)
            ->whereNull('p.deleted_at')->whereNotNull('p.id_dosen_utama')
            ->lockForUpdate()->get(['p.id_paket', 'p.id_enrollment_mk', 'p.id_dosen_utama']);

        foreach ($paket as $p) {
            self::tambahkan($p, $kelas, $p->id_dosen_utama);
        }
    }

    public static function tambahkan(object $paket, int $kelas, int $dosen): void
    {
        DB::table('enrollment_kelas_mata_kuliah')->insert([
            'id_paket' => $paket->id_paket,
            'id_enrollment_mk' => $paket->id_enrollment_mk,
            'id_enrollment_tingkat_kelas' => $kelas,
            'id_dosen' => $dosen,
            'ikuti_paket' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
