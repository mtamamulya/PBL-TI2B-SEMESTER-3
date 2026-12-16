<?php

namespace App\Support;

use App\Models\JenisDokumen;
use App\Models\Prestasi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class PrestasiPhotoStorage
{
    public static function store(Prestasi $prestasi, array $photos): array
    {
        $paths = [];

        try {
            foreach ($photos as $photo) {
                if (! $photo instanceof UploadedFile) {
                    continue;
                }

                $path = $photo->store('bukti-prestasi', 'public');
                if (! is_string($path) || $path === '') {
                    throw new RuntimeException('Foto prestasi gagal disimpan.');
                }

                $paths[] = $path;
                $jenis = JenisDokumen::firstOrCreate([
                    'nama_jenis_dokumen' => 'Dokumentasi kegiatan',
                ]);

                $prestasi->buktiPrestasi()->create([
                    'id_jenis_dokumen' => $jenis->getKey(),
                    'link' => $path,
                    'nama_file' => mb_substr($photo->getClientOriginalName(), 0, 255),
                ]);
            }
        } catch (Throwable $exception) {
            Storage::disk('public')->delete($paths);
            throw $exception;
        }

        return $paths;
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
