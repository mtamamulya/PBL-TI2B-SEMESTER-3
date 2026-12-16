<?php

namespace App\Console\Commands;

use App\Models\Berita;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class SinkronkanSampulBerita extends Command
{
    protected $signature = 'berita:sinkronkan-sampul';

    protected $description = 'Pindahkan sampul berita lama dari storage lokal ke database bersama';

    public function handle(): int
    {
        $disk = Storage::disk('public');
        $berhasil = 0;
        $tidakDitemukan = [];

        Berita::query()
            ->whereNotNull('sampul')
            ->whereNull('sampul_data')
            ->orderBy('id_berita')
            ->chunkById(25, function ($beritaList) use ($disk, &$berhasil, &$tidakDitemukan) {
                foreach ($beritaList as $berita) {
                    $path = $this->pathLokal($berita->sampul);
                    if ($path === null || ! $disk->exists($path)) {
                        $tidakDitemukan[] = $berita->id_berita;

                        continue;
                    }

                    $berita->sampul_data = $disk->get($path);
                    $berita->sampul_mime = $disk->mimeType($path) ?: 'application/octet-stream';
                    $berita->sampul = null;
                    $berita->save();
                    $berhasil++;
                }
            }, 'id_berita');

        $this->info("Sampul berhasil disinkronkan: {$berhasil}.");

        if ($tidakDitemukan !== []) {
            $ids = implode(', ', $tidakDitemukan);
            $this->warn("Berkas lokal tidak ditemukan untuk ID berita: {$ids}.");

            return self::FAILURE;
        }

        return self::SUCCESS;
    }

    private function pathLokal(string $sampul): ?string
    {
        $parsedPath = parse_url($sampul, PHP_URL_PATH);
        $path = is_string($parsedPath) && $parsedPath !== '' ? $parsedPath : $sampul;
        $path = preg_replace('#^/?storage/#', '', $path) ?? $path;
        $path = ltrim($path, '/');

        if ($path === '' || in_array('..', explode('/', $path), true)) {
            return null;
        }

        return $path;
    }
}
