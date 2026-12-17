<?php

namespace App\Support;

use App\Models\BuktiPrestasi;
use App\Models\PrestasiFotoSalinan;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;

class SalinFotoPrestasi
{
    private const MAX_BYTES = 5 * 1024 * 1024;

    public function jalankan(int $batas): int
    {
        $diproses = 0;
        $buktiDrive = BuktiPrestasi::query()
            ->where('link', 'like', 'https://drive.google.com/%')
            ->where(fn ($q) => $q->whereDoesntHave('fotoSalinan')
                ->orWhereHas('fotoSalinan', fn ($foto) => $foto->where('coba_lagi_pada', '<=', now())))
            ->with(['jenisDokumen', 'fotoSalinan:id_bukti_prestasi,percobaan'])
            ->lazyById(100, 'id_bukti_prestasi');

        foreach ($buktiDrive as $bukti) {
            $url = PrestasiPhotoStorage::driveDownloadUrl($bukti->link, $bukti);
            if ($url === null) {
                continue;
            }

            $this->salin($bukti, $url);
            if (++$diproses >= $batas) {
                break;
            }
        }

        return $diproses;
    }

    private function salin(BuktiPrestasi $bukti, string $url): void
    {
        $gambar = null;
        $ulang = false;
        try {
            $respons = $this->unduh($url);
            if ($respons?->successful()) {
                $gambar = $this->perkecil($this->bacaBerkas($respons));
            } elseif ($respons !== null) {
                // Izin atau ketersediaan tautan bisa berubah setelah bukti disimpan.
                $ulang = in_array($respons->status(), [401, 403, 404, 429], true) || $respons->serverError();
            }
        } catch (ConnectionException|\RuntimeException) {
            $ulang = true;
        }

        $percobaan = min(7, ($bukti->fotoSalinan?->percobaan ?? 0) + 1);
        $jedaMenit = min(60, 2 ** $percobaan);

        // Bukti mungkin diubah atau dihapus selama unduhan berlangsung.
        DB::transaction(function () use ($bukti, $url, $gambar, $ulang, $percobaan, $jedaMenit) {
            $terkini = BuktiPrestasi::query()->lockForUpdate()->find($bukti->getKey());
            if ($terkini === null || $terkini->link !== $bukti->link
                || PrestasiPhotoStorage::driveDownloadUrl($terkini->link, $terkini) !== $url) {
                return;
            }

            $hash = hash('sha256', $terkini->link);
            if ($gambar === null && $terkini->fotoSalinan()->where('siap', true)->where('link_hash', $hash)->exists()) {
                return;
            }

            PrestasiFotoSalinan::upsert([[
                'id_bukti_prestasi' => $terkini->getKey(),
                'link_hash' => $hash,
                'image_data' => $gambar,
                'siap' => $gambar !== null,
                'percobaan' => $percobaan,
                'coba_lagi_pada' => $ulang ? now()->addMinutes($jedaMenit) : null,
            ]], ['id_bukti_prestasi'], ['link_hash', 'image_data', 'siap', 'percobaan', 'coba_lagi_pada']);
        });
    }

    private function unduh(string $url): ?Response
    {
        for ($i = 0; $i < 3; $i++) {
            $tujuan = new Uri($url);
            $host = strtolower($tujuan->getHost());
            if ($tujuan->getScheme() !== 'https' || $tujuan->getUserInfo() !== '' || $tujuan->getPort() !== null
                || (! in_array($host, ['drive.google.com', 'drive.usercontent.google.com'], true)
                    && ! str_ends_with($host, '.googleusercontent.com'))) {
                return null;
            }

            $respons = Http::withoutRedirecting()->connectTimeout(3)->timeout(8)
                ->withOptions(['stream' => true, 'read_timeout' => 5])->get((string) $tujuan);
            if (! $respons->redirect()) {
                return $respons;
            }

            $lokasi = $respons->header('Location');
            $respons->toPsrResponse()->getBody()->close();
            if ($lokasi === '') {
                return null;
            }
            try {
                $url = (string) UriResolver::resolve($tujuan, new Uri($lokasi));
            } catch (\InvalidArgumentException) {
                return null;
            }
        }

        return null;
    }

    private function bacaBerkas(Response $respons): string
    {
        $stream = $respons->toPsrResponse()->getBody();
        try {
            if ((int) $respons->header('Content-Length') > self::MAX_BYTES) {
                return '';
            }

            $data = '';
            while (! $stream->eof() && strlen($data) <= self::MAX_BYTES) {
                $bagian = $stream->read(65536);
                if ($bagian === '' && ! $stream->eof()) {
                    throw new \RuntimeException('Unduhan foto Prestasi terputus.');
                }
                $data .= $bagian;
            }

            return strlen($data) <= self::MAX_BYTES ? $data : '';
        } finally {
            $stream->close();
        }
    }

    private function perkecil(string $data): ?string
    {
        $info = $data !== '' ? @getimagesizefromstring($data) : false;
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $info[0] * $info[1] > 12000000) {
            return null;
        }

        $foto = @imagecreatefromstring($data);
        if ($foto === false) {
            return null;
        }

        $skala = min(1, 1000 / max($info[0], $info[1]));
        $kartu = imagecreatetruecolor(max(1, (int) ($info[0] * $skala)), max(1, (int) ($info[1] * $skala)));
        imagefill($kartu, 0, 0, 0xFFFFFF);
        imagecopyresampled($kartu, $foto, 0, 0, 0, 0, imagesx($kartu), imagesy($kartu), $info[0], $info[1]);

        ob_start();
        try {
            return imagejpeg($kartu, null, 85) ? ob_get_contents() : null;
        } finally {
            ob_end_clean();
        }
    }
}
