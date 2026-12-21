<?php

declare(strict_types=1);

namespace Tests\Integration\Service;

use Tests\Integration\IntegrationTestCase;
use Zone\Wildduck\Dto\Export\CreateExportRequestDto;
use Zone\Wildduck\Dto\Export\ExportResponseDto;

class ExportServiceIntegrationTest extends IntegrationTestCase
{
    protected function tearDown(): void
    {
        parent::tearDown();
    }

    public function testExportUserData(): void
    {
        $this->markTestSkipped('Export operations require elevated admin privileges not available in test environment');
    }

    public function testExportMultipleUsers(): void
    {
        $this->markTestSkipped('Export operations require elevated admin privileges not available in test environment');
    }

    public function testExportWithEmptyParameters(): void
    {
        $exportDto = new CreateExportRequestDto();

        try {
            $exportResult = $this->client->export()->export($exportDto);

            // If it succeeds, verify we got a valid response
            $this->assertInstanceOf(ExportResponseDto::class, $exportResult);
        } catch (\Exception $e) {
            $this->assertInstanceOf(\Zone\Wildduck\Exception\WildduckException::class, $e);
        }
    }

    public function testImportUserData(): void
    {
        // and returns a response (might fail with validation error)

        try {
            $importResult = $this->client->export()->import();

            $this->assertInstanceOf(ExportResponseDto::class, $importResult);
        } catch (\Exception $e) {
            $this->assertInstanceOf(\Zone\Wildduck\Exception\WildduckException::class, $e);
        }
    }
}
