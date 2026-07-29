<?php

declare(strict_types=1);

namespace Tests\Feature\Health;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Tests\TestCase;

class HealthCheckTest extends TestCase
{
    public function test_livez_endpoint_returns_liveness_status(): void
    {
        $response = $this->getJson('/livez');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'healthy',
                'liveness' => 'alive',
            ])
            ->assertJsonStructure(['status', 'liveness', 'timestamp']);
    }

    public function test_healthz_endpoint_returns_service_readiness_status(): void
    {
        $response = $this->getJson('/healthz');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'healthy',
                'services' => [
                    'database' => 'connected',
                ],
            ])
            ->assertJsonStructure([
                'status',
                'timestamp',
                'services' => [
                    'database',
                    'redis',
                ],
            ]);
    }

    public function test_healthcheck_endpoint_alias_returns_status(): void
    {
        $response = $this->getJson('/healthcheck');

        $response->assertStatus(200)
            ->assertJson([
                'status' => 'healthy',
            ]);
    }

    public function test_api_healthz_and_livez_endpoints_are_accessible(): void
    {
        $this->getJson('/api/healthz')->assertStatus(200);
        $this->getJson('/api/livez')->assertStatus(200);
        $this->getJson('/api/healthcheck')->assertStatus(200);
    }

    public function test_security_txt_is_accessible_and_rfc9116_compliant(): void
    {
        $response = $this->get('/.well-known/security.txt');

        $response->assertStatus(200);
        $this->assertStringContainsString('Contact:', $response->getContent());
        $this->assertStringContainsString('Expires:', $response->getContent());
        $this->assertStringContainsString('Preferred-Languages:', $response->getContent());
    }
}
