<?php

declare(strict_types=1);

namespace Tests\Unit\Dto\Authentication;

use PHPUnit\Framework\TestCase;
use Zone\Wildduck\Dto\Authentication\VerifyLoginRequestDto;
use Zone\Wildduck\Dto\Authentication\VerifyLoginResponseDto;
use Zone\Wildduck\Exception\DtoValidationException;

class VerifyLoginDtoTest extends TestCase
{
    private const string PASSWORD = 'Correct-Horse-Battery-9';

    public function testRequestToArraySendsPassword(): void
    {
        $dto = new VerifyLoginRequestDto(self::PASSWORD);

        $this->assertSame(['password' => self::PASSWORD], $dto->toArray());
    }

    public function testResponseFromArrayMapsVerifiedLoginWithoutSecondFactor(): void
    {
        $dto = VerifyLoginResponseDto::fromArray(['success' => true, 'require2fa' => []]);

        $this->assertTrue($dto->success);
        $this->assertSame([], $dto->require2fa);
        $this->assertNull($dto->twoFactorNonce);
        $this->assertNull($dto->totpNonce);
        $this->assertNull($dto->requirePasswordChange);
        $this->assertNull($dto->passwordPwned);
    }

    public function testResponseFromArrayMapsPendingSecondFactorWithNonces(): void
    {
        $dto = VerifyLoginResponseDto::fromArray([
            'success' => true,
            'require2fa' => ['webauthn', 'totp'],
            'twoFactorNonce' => '8f4c2d61e9a04b7c',
            'totpNonce' => '8f4c2d61e9a04b7c',
            'requirePasswordChange' => true,
            'passwordPwned' => true,
        ]);

        $this->assertTrue($dto->success);
        $this->assertSame(['webauthn', 'totp'], $dto->require2fa);
        $this->assertSame('8f4c2d61e9a04b7c', $dto->twoFactorNonce);
        $this->assertSame('8f4c2d61e9a04b7c', $dto->totpNonce);
        $this->assertTrue($dto->requirePasswordChange);
        $this->assertTrue($dto->passwordPwned);
    }

    public function testResponseFromArrayTreatsAbsentOptionalFlagsAsNull(): void
    {
        $dto = VerifyLoginResponseDto::fromArray([
            'success' => true,
            'require2fa' => ['totp'],
            'totpNonce' => '5a1e0c9d3b2f4687',
        ]);

        $this->assertSame(['totp'], $dto->require2fa);
        $this->assertNull($dto->twoFactorNonce);
        $this->assertSame('5a1e0c9d3b2f4687', $dto->totpNonce);
        $this->assertNull($dto->requirePasswordChange);
        $this->assertNull($dto->passwordPwned);
    }

    public function testResponseFromArrayRejectsMissingSuccess(): void
    {
        $this->expectException(DtoValidationException::class);

        VerifyLoginResponseDto::fromArray(['require2fa' => []]);
    }

    public function testResponseFromArrayRejectsMissingRequire2fa(): void
    {
        $this->expectException(DtoValidationException::class);

        VerifyLoginResponseDto::fromArray(['success' => true]);
    }
}
