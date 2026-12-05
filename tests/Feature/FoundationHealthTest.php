<?php

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class FoundationHealthTest extends TestCase
{
    public function test_api_health_reports_database_connectivity_without_session_cookie(): void
    {
        $this->getJson('/api/v1/health')->assertOk()
            ->assertExactJson(['status' => 'ok'])
            ->assertHeaderMissing('Set-Cookie');
    }

    public function test_api_health_does_not_expose_database_failure_details(): void
    {
        DB::shouldReceive('select')->with('SELECT 1')
            ->andThrow(new QueryException('mysql', 'SELECT 1', [], new RuntimeException('sensitive marker')));

        $this->getJson('/api/v1/health')->assertStatus(503)
            ->assertExactJson(['status' => 'unavailable']);
    }
}
