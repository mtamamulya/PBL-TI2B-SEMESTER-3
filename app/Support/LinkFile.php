<?php

namespace App\Support;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

/**
 * Mengubah isi kolom `link` (file PDF) menjadi URL yang bisa dibuka.
 *  - "dokumen/..."  : berkas contoh di folder public/
 *  - "http(s)://..." : sudah berupa URL
 *  - lainnya        : path di disk "public" (hasil upload, storage/app/public)
 */
class LinkFile
{
    public static function simpanPdf(Model $model, ?UploadedFile $pdf, string $folder): void
    {
        DB::transaction(function () use ($model, $pdf, $folder) {
            if ($pdf) {
                $lama = $model->exists
                    ? $model->newQuery()->lockForUpdate()->findOrFail($model->getKey())->link
                    : null;
                $baru = $pdf->store($folder, 'public');
                if (! $baru) {
                    throw new RuntimeException('PDF gagal disimpan.');
                }
                $model->link = $baru;
                if ($baru !== $lama) {
                    DB::afterRollBack(fn () => self::hapus($baru));
                    self::hapusSetelahCommit($model, $lama, $folder);
                }
            }
            if (! $model->save()) {
                throw new RuntimeException('Data dokumen gagal disimpan.');
            }
        });
    }

    public static function hapusSetelahCommit(Model $model, ?string $path, string $folder): void
    {
        if ($path && str_starts_with($path, $folder.'/')) {
            DB::afterCommit(function () use ($model, $path) {
                if (! $model->newQuery()->where('link', $path)->exists()) {
                    self::hapus($path);
                }
            });
        }
    }

    public static function url(?string $link): ?string
    {
        if (empty($link)) {
            return null;
        }
        if (str_starts_with($link, 'http://') || str_starts_with($link, 'https://')) {
            return $link;
        }
        if (str_starts_with($link, 'dokumen/')) {
            return asset($link);
        }

        return Storage::disk('public')->url($link);
    }

    /** Hapus berkas upload (berkas contoh di public/ tidak pernah dihapus). */
    public static function hapus(?string $link): void
    {
        if ($link && ! str_starts_with($link, 'dokumen/') && ! str_starts_with($link, 'http')) {
            Storage::disk('public')->delete($link);
        }
    }
}
