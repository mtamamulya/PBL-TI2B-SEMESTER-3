<?php

namespace Tests\Unit;

use App\Support\LostConnectionDetector;
use Illuminate\Contracts\Database\LostConnectionDetector as LostConnectionDetectorContract;
use PDOException;
use Tests\TestCase;

class LostConnectionDetectorTest extends TestCase
{
    public function test_it_detects_windows_ssl_connections_closed_by_the_remote_host(): void
    {
        $detector = app(LostConnectionDetectorContract::class);

        $this->assertInstanceOf(LostConnectionDetector::class, $detector);
        $this->assertTrue($detector->causedByLostConnection(new PDOException(
            'PDO::prepare(): SSL: An existing connection was forcibly closed by the remote host'
        )));
    }

    public function test_it_preserves_laravels_existing_lost_connection_detection(): void
    {
        $detector = app(LostConnectionDetectorContract::class);

        $this->assertTrue($detector->causedByLostConnection(new PDOException('MySQL server has gone away')));
        $this->assertFalse($detector->causedByLostConnection(new PDOException('Invalid database credentials')));
    }
}
