<?php

namespace App\Support;

use GuzzleHttp\Psr7\Response as PsrResponse;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Facade;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

/** Jalankan rute API dalam instalasi Laravel yang sama, termasuk middleware dan kebijakan aksesnya. */
final class ApiLokal
{
    public static function aktif(?string $url): bool
    {
        if (! config('api_client.internal')) {
            return false;
        }

        return blank($url)
            || rtrim($url, '/') === rtrim((string) config('app.url'), '/').'/api/v1'
            || preg_match('~^https?://(?:127\.0\.0\.1|localhost|\[::1\])(?::\d+)?/api/v1/?$~iD', $url) === 1;
    }

    public static function kirim(string $method, string $path, array $data, array $files, ?string $token, bool $pengguna): Response
    {
        $asli = request();
        $guard = auth()->getDefaultDriver();
        $web = auth('web')->user();
        $guards = config('sanctum.guard');
        $headers = ['HTTP_ACCEPT' => 'application/json', 'REMOTE_ADDR' => $asli->ip() ?? '127.0.0.1'];
        if (filled($token)) {
            $headers['HTTP_AUTHORIZATION'] = 'Bearer '.$token;
        }

        $request = Request::create($asli->getSchemeAndHttpHost().'/api/v1/'.ltrim($path, '/'),
            strtoupper($method), self::input($data), [], self::input($files), $headers);
        // Router terpisah menjaga rute halaman web saat merender menu dan tautan.
        $router = clone app('router');
        try {
            auth()->forgetGuards();
            // Jangan mewariskan identitas web untuk akses publik, layanan atau token kedaluwarsa.
            $pakaiSesi = $pengguna && blank($token) && $web !== null;
            config(['sanctum.guard' => $pakaiSesi ? ['web'] : []]);
            if ($pakaiSesi) {
                auth('web')->setUser($web);
            }
            app()->instance('request', $request);
            Facade::clearResolvedInstance('request');
            try {
                $hasil = $router->dispatch($request);
            } catch (Throwable $e) {
                $handler = app(ExceptionHandler::class);
                $handler->report($e);
                $hasil = $handler->render($request, $e);
            }

            if ($hasil instanceof StreamedResponse) {
                ob_start();
                try {
                    $hasil->sendContent();
                    $isi = ob_get_contents();
                } finally {
                    ob_end_clean();
                }
            } else {
                $isi = $hasil->getContent();
            }

            return new Response(new PsrResponse($hasil->getStatusCode(), $hasil->headers->all(), $isi));
        } finally {
            config(['sanctum.guard' => $guards]);
            app()->instance('request', $asli);
            Facade::clearResolvedInstance('request');
            auth()->forgetGuards();
            auth()->shouldUse($guard);
            if ($web !== null) {
                auth('web')->setUser($web);
            }
        }
    }

    // Nama multipart seperti detail[12][0] harus menjadi larik seperti pada HTTP.
    private static function input(array $values): array
    {
        $hasil = [];
        foreach ($values as $key => $value) {
            if (str_contains((string) $key, '[')) {
                Arr::set($hasil, str_replace(['[', ']'], ['.', ''], $key), $value);
            } else {
                $hasil[$key] = $value;
            }
        }

        return $hasil;
    }
}
