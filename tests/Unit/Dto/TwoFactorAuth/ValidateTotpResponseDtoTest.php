<?php

declare(strict_types=1);

namespace Tests\Unit\Dto\TwoFactorAuth;

use PHPUnit\Framework\TestCase;
use Zone\Wildduck\Dto\TwoFactorAuth\ValidateTotpResponseDto;
use Zone\Wildduck\Exception\DtoValidationException;

class ValidateTotpResponseDtoTest extends TestCase
{
    public function testResponseFromArrayMapsSuccessWithToken(): void
    {
        $dto = ValidateTotpResponseDto::fromArray(['success' => true, 'token' => 'wd-token']);

        $this->assertTrue($dto->success);
        $this->assertSame('wd-token', $dto->token);
    }

    public function testResponseFromArrayToleratesMissingToken(): void
    {
        $dto = ValidateTotpResponseDto::fromArray(['success' => true]);

        $this->assertTrue($dto->success);
        $this->assertNull($dto->token);
    }

    public function testResponseFromArrayRejectsMissingSuccess(): void
    {
        $this->expectException(DtoValidationException::class);

        ValidateTotpResponseDto::fromArray(['token' => 'wd-token']);
    }
}
