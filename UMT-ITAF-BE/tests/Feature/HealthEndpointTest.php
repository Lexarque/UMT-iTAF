<?php

declare(strict_types=1);

namespace Tests\Feature;

use Tests\TestCase;

final class HealthEndpointTest extends TestCase
{
    public function test_health_endpoint_returns_expected_contract(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response->assertOk()
            ->assertJsonStructure([
                'status',
                'service',
                'version',
                'database',
                'timestamp',
            ])
            ->assertJsonPath('status', 'ok')
            ->assertJsonPath('service', 'umt-itaf-api')
            ->assertJsonPath('version', 'v2.0');
    }
}
