<?php

namespace App\Support;

use App\Models\BuktiPrestasi;
use App\Models\Prestasi;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class PrestasiPhotoStorage
{
    public static function relasiBukti(): array
    {
        $relasi = ['buktiPrestasi.jenisDokumen:id_jenis_dokumen,nama_jenis_dokumen'];
        if (Schema::hasTable('prestasi_foto_salinan')) {
            $relasi[] = 'buktiPrestasi.fotoSalinan:id_bukti_prestasi,link_hash,siap';
        }

        return $relasi;
    }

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
            if (! is_string($path) || ! str_starts_with($path, 'bukti-prestasi/') || str_contains($path, '..')) {
                continue;
            }

            // Perubahan data sudah tersimpan. Gagal menghapus berkas tidak membatalkan transaksi.
            try {
                if (! DB::table('bukti_prestasi')->where('link', $path)->exists()
                    && ! Storage::disk('public')->delete($path)) {
                    report(new \RuntimeException('Berkas bukti prestasi lama gagal dihapus: '.$path));
                }
            } catch (\Throwable $e) {
                report($e);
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
        $sharedPhoto = null;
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
            $host = strtolower((string) parse_url($link, PHP_URL_HOST));
            if ($host === 'drive.google.com') {
                if ($proof instanceof BuktiPrestasi && $proof->relationLoaded('fotoSalinan') && $proof->fotoSalinan?->siap
                    && $proof->fotoSalinan->link_hash === hash('sha256', $link)
                    && self::driveDownloadUrl($link, $proof) !== null) {
                    $sharedPhoto ??= route('publik.prestasi.foto', $proof->getKey(), false);
                }

                continue;
            }

            if (in_array($host, ['1drv.ms', 'onedrive.live.com'], true) || str_ends_with($host, '.sharepoint.com')) {
                $sharedPhoto ??= self::oneDrivePhotoUrl($link, $proof);

                continue;
            }

            if (in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)) {
                return self::url($link);
            }
        }

        return $sharedPhoto;
    }

    public static function driveDownloadUrl(string $link, object $proof): ?string
    {
        $parts = self::photoLinkParts($link, $proof);
        if ($parts === null || strtolower($parts['host'] ?? '') !== 'drive.google.com') {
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

        // Periksa berkas asli agar thumbnail PDF tidak keliru disimpan sebagai foto.
        $parameters = ['id' => $id, 'export' => 'download'];
        $resourceKey = $query['resourcekey'] ?? null;
        if (is_string($resourceKey) && preg_match('/^[A-Za-z0-9_-]+$/D', $resourceKey)) {
            $parameters['resourcekey'] = $resourceKey;
        }

        return 'https://drive.usercontent.google.com/download?'.http_build_query($parameters);
    }

    private static function oneDrivePhotoUrl(string $link, object $proof): ?string
    {
        $parts = self::photoLinkParts($link, $proof);
        if ($parts === null) {
            return null;
        }

        $host = strtolower($parts['host']);
        $path = $parts['path'] ?? '/';
        // Tautan bertipe file non-gambar atau folder tetap menjadi tautan bukti.
        if (preg_match('~^/:([a-z]):/~i', $path, $type)
            || ($host === '1drv.ms' && preg_match('~^/([a-z])/~i', $path, $type))) {
            if (! in_array(strtolower($type[1]), ['i', 'u'], true)) {
                return null;
            }
        }

        parse_str($parts['query'] ?? '', $query);
        if ($host === 'onedrive.live.com' && is_string($query['resid'] ?? null) && $query['resid'] !== '') {
            $path = '/download';
        }

        // Minta berkas asli agar PDF tanpa ekstensi pun tidak tampil sebagai thumbnail.
        $query['download'] = '1';

        return 'https://'.$host.$path.'?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986);
    }

    private static function photoLinkParts(string $link, object $proof): ?array
    {
        $parts = parse_url($link);
        if (($parts['scheme'] ?? null) !== 'https' || isset($parts['user']) || isset($parts['pass']) || isset($parts['port'])) {
            return null;
        }

        $type = (string) (($proof->jenisDokumen ?? null)?->nama_jenis_dokumen ?? '');
        $nameExtension = strtolower(pathinfo((string) ($proof->nama_file ?? ''), PATHINFO_EXTENSION));
        $pathExtension = strtolower(pathinfo(rawurldecode($parts['path'] ?? ''), PATHINFO_EXTENSION));
        if (in_array('pdf', [$nameExtension, $pathExtension], true) || stripos($type, 'sertifikat') !== false) {
            return null;
        }

        $imageExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $namedPhoto = in_array($nameExtension, $imageExtensions, true) || in_array($pathExtension, $imageExtensions, true);

        return $namedPhoto || preg_match('/\b(?:foto|dokumentasi)\b/i', $type) ? $parts : null;
    }
}
