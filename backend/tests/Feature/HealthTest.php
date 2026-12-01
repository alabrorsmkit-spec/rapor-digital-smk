<?php

namespace Tests\Feature;

use Tests\TestCase;

class HealthTest extends TestCase
{
    public function test_health_endpoint_mengembalikan_format_bab_8(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['status', 'app', 'version', 'database', 'timestamp'],
                'meta',
            ])
            ->assertJsonMissingPath('success');
    }
}
