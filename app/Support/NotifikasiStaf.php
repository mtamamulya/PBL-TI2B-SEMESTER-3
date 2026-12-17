<?php

namespace App\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;

/** Data web berasal dari API notifikasi admin dan kaprodi. */
class NotifikasiStaf
{
    public const PERAN = ['admin', 'kaprodi'];

    /** @return list<array<string, mixed>> */
    public static function daftar(string $peran): array
    {
        self::pastikanPeran($peran);
        $respons = ApiClient::pengguna()->get('/'.$peran.'/notifikasi');
        $data = self::dataSukses($respons);

        if (! is_array($data)) {
            throw new ApiException(502, 'Respons daftar notifikasi dari API tidak valid.');
        }

        return array_slice(array_values($data), 0, 50);
    }

    /** Angka lonceng dari API. Null berarti angka belum tersedia. */
    public static function jumlahBelumDibaca(string $peran): ?int
    {
        $akunId = auth()->id();
        $token = session('api_token');
        if (! in_array($peran, self::PERAN, true) || $akunId === null || ((! is_string($token) || $token === '') && ! ApiLokal::aktif(config('api_client.base_url')))) {
            return null;
        }

        $cacheKey = self::kunciCacheJumlah($peran, $akunId);
        $gagalKey = self::kunciCacheGagal($peran, $akunId);
        if (Cache::has($gagalKey)) {
            return null;
        }
        $jumlahTersimpan = Cache::get($cacheKey);
        if (is_int($jumlahTersimpan)) {
            return $jumlahTersimpan;
        }

        try {
            $respons = ApiClient::pengguna()->get('/'.$peran.'/notifikasi/jumlah');
            $data = self::dataSukses($respons);
            $jumlah = is_array($data) ? ($data['belum_dibaca'] ?? null) : null;

            if (! is_int($jumlah) || $jumlah < 0) {
                throw new ApiException(502, 'Respons jumlah notifikasi dari API tidak valid.');
            }

            Cache::put($cacheKey, $jumlah, now()->addSeconds(60));

            return $jumlah;
        } catch (ApiException) {
            Cache::put($gagalKey, true, now()->addSeconds(30));

            return null;
        }
    }

    public static function lupakanCacheJumlah(string $peran, int|string|null $akunId = null): void
    {
        $akunId ??= auth()->id();
        if (! in_array($peran, self::PERAN, true) || $akunId === null) {
            return;
        }

        Cache::forget(self::kunciCacheJumlah($peran, $akunId));
        Cache::forget(self::kunciCacheGagal($peran, $akunId));
    }

    private static function kunciCacheJumlah(string $peran, int|string $akunId): string
    {
        return 'notifikasi_staf.jumlah.'.$peran.'.'.$akunId;
    }

    private static function kunciCacheGagal(string $peran, int|string $akunId): string
    {
        return 'notifikasi_staf.gagal.'.$peran.'.'.$akunId;
    }

    private static function pastikanPeran(string $peran): void
    {
        abort_unless(in_array($peran, self::PERAN, true), 404);
    }

    private static function dataSukses(array $respons): mixed
    {
        if (($respons['success'] ?? false) !== true || ! array_key_exists('data', $respons)) {
            throw new ApiException(502, 'Respons notifikasi dari API tidak valid.');
        }

        return $respons['data'];
    }

    public static function kelompokWaktu(?Carbon $waktu): string
    {
        if (! $waktu) {
            return 'Lebih lama';
        }
        if ($waktu->isToday()) {
            return 'Hari ini';
        }
        if ($waktu->isYesterday()) {
            return 'Kemarin';
        }

        return 'Lebih lama';
    }

    public static function formatWaktu(?Carbon $waktu): string
    {
        if (! $waktu) {
            return '-';
        }

        return ($waktu->isToday() || $waktu->isYesterday())
            ? $waktu->format('H.i')
            : $waktu->translatedFormat('j M Y');
    }
}
