<?php

namespace App\Support;

final class TautanBukti
{
    // ID file dan kunci berbagi dapat membedakan huruf besar dan kecil.
    public static function kunci(string $url): string
    {
        return preg_replace_callback('~^https://[^/?#]+~i', fn ($m) => strtolower($m[0]), trim($url));
    }
}
