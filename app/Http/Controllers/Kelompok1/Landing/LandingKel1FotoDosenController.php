<?php

namespace App\Http\Controllers\Kelompok1\Landing;

use App\Http\Controllers\Controller;
use App\Models\Dosen;
use App\Models\DosenFotoPublik;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

class LandingKel1FotoDosenController extends Controller
{
    public function __invoke(int $id)
    {
        $dosen = Dosen::query()->whereHas('user', fn ($q) => $q->where('status', true))->findOrFail($id);
        $foto = Schema::hasTable('dosen_foto_publik') ? $dosen->fotoPublik()->first() : null;
        $headers = ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'no-cache'];

        if ($foto !== null) {
            abort_unless(in_array($foto->mime_type, DosenFotoPublik::MIME, true), 404);

            return response($foto->image_data, 200, $headers + ['Content-Type' => $foto->mime_type]);
        }

        // Foto unggahan lama hanya dapat dibaca jika berkasnya masih ada.
        $path = ltrim((string) $dosen->foto_publik, '/');
        $path = str_starts_with($path, 'storage/') ? substr($path, strlen('storage/')) : $path;
        abort_unless(preg_match('~^foto-dosen-publik/[A-Za-z0-9_-]+\.(?:jpe?g|png|webp)$~iD', $path), 404);
        $disk = Storage::disk('public');
        abort_unless($disk->exists($path), 404);
        $mime = $disk->mimeType($path);
        abort_unless(in_array($mime, DosenFotoPublik::MIME, true), 404);

        return $disk->response($path, null, $headers + ['Content-Type' => $mime]);
    }
}
