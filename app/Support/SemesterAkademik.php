<?php

namespace App\Support;

/**
 * Semester reguler dihitung dari tahun awal periode akademik dan tahun masuk.
 * Angkatan 2025 berada di semester 3 pada Gasal 2026/2027 dan semester 4 pada Genap 2026/2027.
 */
class SemesterAkademik
{
    /** Nama lama tetap dikenali oleh penempatan kelas dan perhitungan riwayat cuti. */
    public static function label(string $nilai): string
    {
        return preg_replace('/\b(?:ganjil|gasal)\b/i', 'Gasal', $nilai);
    }

    public static function parse(string $tahunAkademik): ?array
    {
        $label = preg_replace('/^(\d{4}\/\d{4})\s+(Ganjil|Gasal|Genap)$/i', '$2 $1', trim($tahunAkademik));
        if (! preg_match('/^(Ganjil|Gasal|Genap)\s+(\d{4})\/(\d{4})$/i', $label, $m)) {
            return null;
        }
        if ((int) $m[3] !== (int) $m[2] + 1) {
            return null;
        }

        return ['jenis' => strtolower($m[1]) === 'genap' ? 'genap' : 'ganjil', 'tahun_awal' => (int) $m[2]];
    }

    /** Kalender cadangan jika admin belum mengaktifkan periode. */
    public static function berjalan(): array
    {
        $hari = now(config('app.display_timezone', 'Asia/Jakarta'));

        return [
            'jenis' => $hari->month >= 2 && $hari->month <= 7 ? 'genap' : 'ganjil',
            'tahun_awal' => $hari->year - ($hari->month < 8 ? 1 : 0),
        ];
    }

    /** Kunci kronologis lintas angkatan. Label lama yang tidak dikenali ditempatkan terakhir. */
    public static function urutan(string $label): int
    {
        $periode = self::parse($label);

        return $periode ? self::semester(0, $periode) : -1;
    }

    /** Semester ke-n (1 = Gasal tahun masuk). Nilai kurang dari 1 berarti belum masuk. $ta = hasil parse(). */
    public static function semester(int $tahunMasuk, array $ta): int
    {
        return ($ta['tahun_awal'] - $tahunMasuk) * 2 + ($ta['jenis'] === 'ganjil' ? 1 : 2);
    }

    public static function tingkat(int $semester): int
    {
        return intdiv($semester + 1, 2);
    }
}
