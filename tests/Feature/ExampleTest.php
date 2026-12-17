<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_application_returns_a_successful_response(): void
    {
        Http::preventStrayRequests();
        Http::fake(['*/api/v1/*' => Http::response(['success' => true, 'data' => []])]);

        $response = $this->get('/');
        $response->assertOk()->assertDontSee("\u{00C2}\u{00B7}")->assertDontSee("\u{FFFD}");
    }
}
