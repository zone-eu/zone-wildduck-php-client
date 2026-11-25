<?php

declare(strict_types=1);

namespace Tests\Unit\Dto\Authentication;

use PHPUnit\Framework\TestCase;
use Zone\Wildduck\Dto\Authentication\RevokeAuthTokenRequestDto;
use Zone\Wildduck\Dto\Authentication\RevokeAuthTokenResponseDto;
use Zone\Wildduck\Exception\DtoValidationException;

class RevokeAuthTokenDtoTest extends TestCase
{
    private const string TOKEN_HASH = '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';

    public function testRequestToArraySendsTokenHash(): void
    {
        $dto = new RevokeAuthTokenRequestDto(self::TOKEN_HASH);

        $this->assertSame(['tokenHash' => self::TOKEN_HASH], $dto->toArray());
    }

    public function testResponseFromArrayMapsRevokedCredential(): void
    {
        $dto = RevokeAuthTokenResponseDto::fromArray(['success' => true, 'revoked' => true]);

        $this->assertTrue($dto->success);
        $this->assertTrue($dto->revoked);
    }

    public function testResponseFromArrayMapsAlreadyAbsentCredentialAsSuccess(): void
    {
        $dto = RevokeAuthTokenResponseDto::fromArray(['success' => true, 'revoked' => false]);

        $this->assertTrue($dto->success);
        $this->assertFalse($dto->revoked);
    }

    public function testResponseFromArrayRejectsMissingSuccess(): void
    {
        $this->expectException(DtoValidationException::class);

        RevokeAuthTokenResponseDto::fromArray(['revoked' => true]);
    }

    public function testResponseFromArrayRejectsMissingRevoked(): void
    {
        $this->expectException(DtoValidationException::class);

        RevokeAuthTokenResponseDto::fromArray(['success' => true]);
    }
}
