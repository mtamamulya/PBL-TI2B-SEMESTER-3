<?php

namespace App\BackendKel2\Akademik;

use App\Support\SemesterAkademik;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class PeriodeAkademik
{
    public readonly string $tahunAkademik;

    public readonly string $semester;

    public function __construct(string $tahunAkademik, string $semester = 'Gasal')
    {
        $this->tahunAkademik = $tahunAkademik;
        $this->semester = SemesterAkademik::label($semester);
    }

    /**
     * Mendapatkan periode akademik yang sedang aktif saat ini.
     * Mengambil dari tabel 'tahun_akademik' yang status-nya true,
     * atau fallback otomatis berdasarkan tanggal sistem jika tabel kosong.
     */
    public static function sekarang()
    {
        $label = DB::table('tahun_akademik')->where('status', true)
            ->orderByDesc('id_tahun_akademik')->value('tahun_akademik');
        $term = SemesterAkademik::parse((string) $label) ?? SemesterAkademik::berjalan();
        $tahun = $term['tahun_awal'];

        return new static($tahun.'/'.($tahun + 1), $term['jenis'] === 'genap' ? 'Genap' : 'Gasal');
    }

    /**
     * Mengembalikan label lengkap, contoh: "2026/2027 Gasal"
     */
    public function label()
    {
        return "{$this->tahunAkademik} {$this->semester}";
    }

    /**
     * Menghitung semester ke berapa suatu angkatan saat ini.
     * Contoh: Angkatan 2024 pada periode Gasal 2026/2027 adalah semester 5.
     */
    public function semesterKe($angkatan)
    {
        return SemesterAkademik::semester((int) $angkatan, [
            'tahun_awal' => (int) $this->tahunAkademik,
            'jenis' => $this->semester === 'Genap' ? 'genap' : 'ganjil',
        ]);
    }

    /**
     * Tanggal mulai periode (untuk fungsi pencarian/filter tanggal).
     */
    public function mulai()
    {
        [$tahunMulai] = explode('/', $this->tahunAkademik);
        if ($this->semester === 'Gasal') {
            return Carbon::createFromDate($tahunMulai, 8, 1)->startOfDay(); // 1 Agustus
        } else {
            [, $tahunSelesai] = explode('/', $this->tahunAkademik);

            return Carbon::createFromDate($tahunSelesai, 2, 1)->startOfDay(); // 1 Februari
        }
    }

    /**
     * Tanggal selesai periode.
     */
    public function selesai()
    {
        [, $tahunSelesai] = explode('/', $this->tahunAkademik);
        if ($this->semester === 'Gasal') {
            return Carbon::createFromDate($tahunSelesai, 1, 31)->endOfDay(); // 31 Januari
        } else {
            return Carbon::createFromDate($tahunSelesai, 7, 31)->endOfDay(); // 31 Juli
        }
    }

    /**
     * Daftar pilihan untuk mengisi dropdown Tahun Akademik.
     */
    public static function daftarTahun()
    {
        return DB::table('tahun_akademik')->pluck('tahun_akademik')->map(SemesterAkademik::label(...));
    }
}
