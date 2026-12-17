<?php

namespace App\Console\Commands;

use App\Support\ApiLokal;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class PeriksaProduksi extends Command
{
    protected $signature = 'sikap:periksa-produksi';

    protected $description = 'Periksa konfigurasi dan akses berkas SIKAP tanpa menampilkan rahasia';

    public function handle(): int
    {
        $url = (string) config('app.url');
        $host = parse_url($url, PHP_URL_HOST);
        $port = parse_url($url, PHP_URL_PORT);
        $domain = $host.($port ? ':'.$port : '');
        $api = config('api_client.base_url');
        $mailer = config('mail.default');
        $transport = config("mail.mailers.{$mailer}.transport");
        $checks = [
            'APP_ENV=production dan APP_DEBUG=false' => app()->isProduction() && ! config('app.debug'),
            'APP_KEY tersedia' => filled(config('app.key')),
            'APP_URL HTTPS pada root domain situs' => $host && parse_url($url, PHP_URL_SCHEME) === 'https'
                && in_array(parse_url($url, PHP_URL_PATH), [null, '/'], true),
            'Domain APP_URL terdaftar di Sanctum' => in_array($domain, config('sanctum.stateful', []), true),
            'DATA_SOURCE=database' => config('admin.data_source') === 'database',
            'API internal atau token sesi untuk HTTP' => ApiLokal::aktif($api) || config('api_client.token_sesi'),
            'Transport email OTP aktif' => filled($transport) && ! in_array($transport, ['log', 'array', 'failover', 'roundrobin'], true),
            'Manifest frontend produksi' => is_file(public_path('build/manifest.json')) && ! file_exists(public_path('hot')),
            'Tautan public/storage' => is_dir(public_path('storage'))
                && realpath(public_path('storage')) === realpath(storage_path('app/public')),
            'Cache Laravel dapat ditulis' => is_writable(base_path('bootstrap/cache')) && is_writable(storage_path('framework')),
        ];

        foreach (['zip', 'gd', 'mbstring', 'dom', 'fileinfo', 'pdo_mysql'] as $extension) {
            $checks["PHP {$extension}"] = extension_loaded($extension);
        }

        foreach (['local', 'public'] as $name) {
            $checks["Simpan dan hapus berkas sementara di disk {$name}"] = $this->ujiDisk($name);
        }

        foreach ($checks as $label => $ok) {
            $this->line(($ok ? '[OK] ' : '[PERIKSA] ').$label);
        }

        $this->comment('Hasil berlaku untuk PHP CLI dan pengguna ini. Uji SMTP, sesi browser dan PHP-FPM secara terpisah.');

        return in_array(false, $checks, true) ? self::FAILURE : self::SUCCESS;
    }

    private function ujiDisk(string $name): bool
    {
        $path = '.sikap-'.Str::uuid().'.tmp';
        try {
            $disk = Storage::disk($name);
            if (! $disk->put($path, 'ok')) {
                return false;
            }
            try {
                $read = $disk->get($path) === 'ok';
            } finally {
                $deleted = $disk->delete($path);
            }

            return $read && $deleted;
        } catch (Throwable) {
            return false;
        }
    }
}
