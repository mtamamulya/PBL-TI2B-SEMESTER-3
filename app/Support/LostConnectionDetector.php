<?php

namespace App\Support;

use Illuminate\Database\LostConnectionDetector as LaravelLostConnectionDetector;
use Throwable;

class LostConnectionDetector extends LaravelLostConnectionDetector
{
    public function causedByLostConnection(Throwable $e): bool
    {
        return parent::causedByLostConnection($e)
            || str_contains($e->getMessage(), 'SSL: An existing connection was forcibly closed by the remote host');
    }
}
