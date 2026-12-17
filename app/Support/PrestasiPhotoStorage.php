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
        $drivePhoto = null;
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
            if (strtolower((string) parse_url($link, PHP_URL_HOST)) === 'drive.google.com') {
                $drivePhoto ??= self::drivePhotoUrl($link, $proof);

                continue;
            }

            if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return self::url($link);
            }
        }

        return $drivePhoto;
    }

    private static function drivePhotoUrl(string $link, object $proof): ?string
    {
        $parts = parse_url($link);
        if (($parts['scheme'] ?? null) !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $name = (string) ($proof->nama_file ?? '');
        $type = (string) (($proof->jenisDokumen ?? null)?->nama_jenis_dokumen ?? '');
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $isPhotoName = in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true);
        if ($extension === 'pdf' || stripos($type, 'sertifikat') !== false
            || (! $isPhotoName && ! preg_match('/\b(?:foto|dokumentasi)\b/i', $type))) {
            return null;
        }

        parse_str($parts['query'] ?? '', $query);
        $path = $parts['path'] ?? '';
        if (preg_match('~^/file/d/([A-Za-z0-9_-]+)(?:/(?:view|preview|edit))?/?$~D', $path, $match)) {
            $id = $match[1];
        } else {
            $id = in_array($path, ['/open', '/uc'], true) ? ($query['id'] ?? null) : null;
        }
        if (! is_string($id) || ! preg_match('/^[A-Za-z0-9_-]+$/D', $id)) {
            return null;
        }

        // Ambil berkas asli. Thumbnail Drive juga bisa berupa gambar halaman PDF.
        $parameters = ['id' => $id, 'export' => 'download'];
        $resourceKey = $query['resourcekey'] ?? null;
        if (is_string($resourceKey) && preg_match('/^[A-Za-z0-9_-]+$/D', $resourceKey)) {
            $parameters['resourcekey'] = $resourceKey;
        }

        return 'https://drive.usercontent.google.com/download?'.http_build_query($parameters);
    }
}
