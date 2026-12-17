<?php

namespace App\Support;

use App\Models\Prestasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PrestasiPhotoStorage
{
    public static function localPaths(Prestasi $prestasi): array
    {
        return $prestasi->buktiPrestasi()
            ->where('link', 'like', 'bukti-prestasi/%')
            ->pluck('link')
            ->all();
    }

    public static function deleteUnreferenced(array $paths): void
    {
        foreach (array_unique($paths) as $path) {
            if (! DB::table('bukti_prestasi')->where('link', $path)->exists()) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    public static function url(string $link): string
    {
        return str_starts_with($link, 'bukti-prestasi/')
            && ! str_contains($link, '..')
            ? Storage::disk('public')->url($link)
            : $link;
    }

    public static function firstPhotoUrl(iterable $proofs): ?string
    {
        foreach ($proofs as $proof) {
            $link = $proof->link ?? null;
            if (! is_string($link) || $link === '') {
                continue;
            }

            $isLocalPhoto = str_starts_with($link, 'bukti-prestasi/')
                && ! str_contains($link, '..');
            if (! $isLocalPhoto && ! preg_match('~^https?://~i', $link)) {
                continue;
            }

            $path = parse_url($link, PHP_URL_PATH) ?: $link;
            $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));
            if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return self::url($link);
            }
        }

        return null;
    }
}
