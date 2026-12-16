<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use RuntimeException;

class BeritaSampul
{
    /**
     * @return array{sampul: null, sampul_data: string, sampul_mime: string}
     */
    public static function dariUpload(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $contents = $path ? file_get_contents($path) : false;

        if ($contents === false) {
            throw new RuntimeException('Gagal membaca berkas sampul berita yang diunggah.');
        }

        return [
            'sampul' => null,
            'sampul_data' => $contents,
            'sampul_mime' => $file->getMimeType() ?: 'application/octet-stream',
        ];
    }
}
