<?php

declare(strict_types=1);

namespace Zone\Wildduck\Tests\Unit\Service;

use PHPUnit\Framework\TestCase;
use Zone\Wildduck\ApiResponse;
use Zone\Wildduck\Dto\Authentication\RevokeAuthTokenResponseDto;
use Zone\Wildduck\Service\AuthenticationService;
use Zone\Wildduck\Util\RequestOptions;
use Zone\Wildduck\WildduckClientInterface;

/**
 * Wire-shape checks for AuthenticationService::revokeAuthToken: the request
 * is captured at the client boundary instead of hitting a live server.
 */
class AuthenticationServiceRevokeAuthTokenTest extends TestCase
{
    private const string USER_ID = '6b06d7d1276cbc02ebdae048';

    private const string TOKEN_HASH = '9f86d081884c7d659a2feaa0c55ad015a3bf4f1b2b0b822cd15d6c15b0f00a08';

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

    public function testRevokeAuthTokenPostsTokenHashToUserScopedPath(): void
    {
        $captured = ['method' => null, 'path' => null, 'params' => null, 'fileUpload' => null];
        $client = $this->recordingClient(['success' => true, 'revoked' => true], $captured);

        $result = (new AuthenticationService($client))->revokeAuthToken(self::USER_ID, self::TOKEN_HASH);

        $this->assertSame('post', $captured['method']);
        $this->assertSame('/users/' . self::USER_ID . '/revoke-auth-token', $captured['path']);
        $this->assertSame(['tokenHash' => self::TOKEN_HASH], $captured['params']);
        $this->assertFalse($captured['fileUpload']);
        $this->assertInstanceOf(RevokeAuthTokenResponseDto::class, $result);
        $this->assertTrue($result->success);
        $this->assertTrue($result->revoked);
    }

    public function testRevokeAuthTokenMapsAlreadyAbsentCredentialAsSuccess(): void
    {
        $captured = ['method' => null, 'path' => null, 'params' => null, 'fileUpload' => null];
        $client = $this->recordingClient(['success' => true, 'revoked' => false], $captured);

        $result = (new AuthenticationService($client))->revokeAuthToken(self::USER_ID, self::TOKEN_HASH);

        $this->assertTrue($result->success);
        $this->assertFalse($result->revoked);
    }

    public function testRevokeAuthTokenUrlencodesTheUserId(): void
    {
        $captured = ['method' => null, 'path' => null, 'params' => null, 'fileUpload' => null];
        $client = $this->recordingClient(['success' => true, 'revoked' => true], $captured);

        (new AuthenticationService($client))->revokeAuthToken('user name@example.com', self::TOKEN_HASH);

        $this->assertSame('/users/user+name%40example.com/revoke-auth-token', $captured['path']);
    }
}
