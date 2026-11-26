<?php

declare(strict_types=1);

namespace Zone\Wildduck\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Zone\Wildduck\ApiResponse;
use Zone\Wildduck\Dto\Authentication\VerifyLoginResponseDto;
use Zone\Wildduck\Service\AuthenticationService;
use Zone\Wildduck\Util\RequestOptions;
use Zone\Wildduck\WildduckClientInterface;

/**
 * Wire-shape checks for AuthenticationService::verifyLogin: the request
 * is captured at the client boundary instead of hitting a live server.
 */
class AuthenticationServiceVerifyLoginTest extends TestCase
{
    private const string USER_ID = '6b06d7d1276cbc02ebdae048';

    private const string PASSWORD = 'Correct-Horse-Battery-9';

    /**
     * @param array<string, mixed> $jsonBody
     * @param array{method: string|null, path: string|null, params: array|string|null, fileUpload: bool|null} $captured
     */
    private function recordingClient(array $jsonBody, array &$captured): WildduckClientInterface
    {
        $client = $this->createStub(WildduckClientInterface::class);
        $client->method('request')->willReturnCallback(
            static function (string $method, string $path, array|string|null $params, array|RequestOptions|null $opts, bool $fileUpload) use (&$captured, $jsonBody): ApiResponse {
                $captured = [
                    'method' => $method,
                    'path' => $path,
                    'params' => $params,
                    'fileUpload' => $fileUpload,
                ];

                return new ApiResponse(
                    json_encode($jsonBody),
                    200,
                    [],
                    $jsonBody
                );
            }
        );

        return $client;
    }

    public function testVerifyLoginPostsPasswordToUserScopedPath(): void
    {
        $captured = ['method' => null, 'path' => null, 'params' => null, 'fileUpload' => null];
        $client = $this->recordingClient(['success' => true, 'require2fa' => []], $captured);

        $result = (new AuthenticationService($client))->verifyLogin(self::USER_ID, self::PASSWORD);

        $this->assertSame('post', $captured['method']);
        $this->assertSame('/users/' . self::USER_ID . '/verify-login', $captured['path']);
        $this->assertSame(['password' => self::PASSWORD], $captured['params']);
        $this->assertFalse($captured['fileUpload']);
        $this->assertInstanceOf(VerifyLoginResponseDto::class, $result);
        $this->assertTrue($result->success);
        $this->assertSame([], $result->require2fa);
    }

    public function testVerifyLoginMapsPendingSecondFactorResponse(): void
    {
        $captured = ['method' => null, 'path' => null, 'params' => null, 'fileUpload' => null];
        $client = $this->recordingClient([
            'success' => true,
            'require2fa' => ['webauthn', 'totp'],
            'twoFactorNonce' => '8f4c2d61e9a04b7c',
            'totpNonce' => '8f4c2d61e9a04b7c',
            'requirePasswordChange' => true,
        ], $captured);

        $result = (new AuthenticationService($client))->verifyLogin(self::USER_ID, self::PASSWORD);

        $this->assertInstanceOf(VerifyLoginResponseDto::class, $result);
        $this->assertTrue($result->success);
        $this->assertSame(['webauthn', 'totp'], $result->require2fa);
        $this->assertSame('8f4c2d61e9a04b7c', $result->twoFactorNonce);
        $this->assertSame('8f4c2d61e9a04b7c', $result->totpNonce);
        $this->assertTrue($result->requirePasswordChange);
        $this->assertNull($result->passwordPwned);
    }

    public function testVerifyLoginUrlencodesTheUserId(): void
    {
        $captured = ['method' => null, 'path' => null, 'params' => null, 'fileUpload' => null];
        $client = $this->recordingClient(['success' => true, 'require2fa' => []], $captured);

        (new AuthenticationService($client))->verifyLogin('user name@example.com', self::PASSWORD);

        $this->assertSame('/users/user+name%40example.com/verify-login', $captured['path']);
    }
}
