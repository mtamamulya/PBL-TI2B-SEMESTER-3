<?php

namespace App\Support;

final class TingkatPrestasi
{
    // Nilai penyimpanan dan API dosen => label form admin dan mahasiswa.
    public const OPSI = [
        'internal' => 'Internal',
        'kabupaten/kota' => 'Kabupaten/Kota',
        'provinsi' => 'Provinsi',
        'nasional' => 'Nasional',
        'internasional' => 'Internasional',
        'tidak berlaku' => 'Tidak Berlaku',
    ];

    public static function pilihan(): array
    {
        return array_values(self::OPSI);
    }

    public static function label(?string $nilai): string
    {
        return self::OPSI[strtolower(trim((string) $nilai))] ?? '';
    }
}
