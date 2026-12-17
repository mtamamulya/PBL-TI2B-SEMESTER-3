<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

final class BerkasPublik
{
    public static function unggah(UploadedFile $file, string $folder): string
    {
        return self::periksa($file->store($folder, 'public'));
    }

    public static function tulis(string $path, string $isi): string
    {
        return self::periksa(Storage::disk('public')->put($path, $isi) ? $path : false);
    }

    private static function periksa(string|false $path): string
    {
        abort_unless($path && Storage::disk('public')->exists($path), 503, 'Berkas gagal disimpan. Silakan coba lagi.');

        return $path;
    }
}
