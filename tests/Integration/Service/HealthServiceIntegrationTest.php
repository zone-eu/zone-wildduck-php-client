<?php

declare(strict_types=1);

namespace Tests\Integration\Service;

use Tests\Integration\IntegrationTestCase;
use Zone\Wildduck\Dto\Health\HealthCheckResponseDto;

class HealthServiceIntegrationTest extends IntegrationTestCase
{
    public function testHealthCheck(): void
    {
        // Check health status
        $health = $this->client->health()->check();

        $this->assertInstanceOf(HealthCheckResponseDto::class, $health);
        $this->assertTrue($health->success);
        $this->assertIsString($health->version);
    }

    public function testHealthCheckMultipleTimes(): void
    {
        for ($i = 0; $i < 3; $i++) {
            $health = $this->client->health()->check();

            $this->assertInstanceOf(HealthCheckResponseDto::class, $health);
            $this->assertTrue($health->success);
        }
    }
}
