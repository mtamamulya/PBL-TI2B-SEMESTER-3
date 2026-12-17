<?php

namespace App\Support;

final class TautanBukti
{
    // ID file dan kunci berbagi dapat membedakan huruf besar dan kecil.
    public static function kunci(string $url): string
    {
        return preg_replace_callback('~^https://[^/?#]+~i', fn ($m) => strtolower($m[0]), trim($url));
    }

    public static function validasi(string $attribute, mixed $value, \Closure $fail): void
    {
        $parts = parse_url($value);
        $host = strtolower($parts['host'] ?? '');
        $diizinkan = in_array($host, ['drive.google.com', 'docs.google.com', '1drv.ms', 'onedrive.live.com'], true)
            || str_ends_with($host, '.sharepoint.com');

        if (! $diizinkan || strtolower($parts['scheme'] ?? '') !== 'https'
            || isset($parts['user']) || isset($parts['pass']) || ($parts['port'] ?? 443) !== 443) {
            $fail('Gunakan tautan berbagi HTTPS Google Drive atau OneDrive tanpa kredensial atau port khusus.');
        }
    }
}
