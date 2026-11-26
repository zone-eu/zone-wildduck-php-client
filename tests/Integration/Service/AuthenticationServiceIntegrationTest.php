<?php

declare(strict_types=1);

namespace Tests\Integration\Service;

use Tests\Integration\IntegrationTestCase;
use Zone\Wildduck\Dto\Authentication\AuthenticateRequestDto;
use Zone\Wildduck\Dto\Authentication\RevokeAuthTokenResponseDto;
use Zone\Wildduck\Exception\AuthenticationFailedException;
use Zone\Wildduck\Exception\InvalidAccessTokenException;
use Zone\Wildduck\Exception\RequestFailedException;
use Zone\Wildduck\WildduckClient;
use Zone\Wildduck\Dto\User\CreateUserRequestDto;
use Zone\Wildduck\Dto\Authentication\VerifyLoginResponseDto;
use Zone\Wildduck\Dto\User\CreatedUserResponseDto;

class AuthenticationServiceIntegrationTest extends IntegrationTestCase
{
    private ?string $createdUserId = null;

    protected function tearDown(): void
    {
        if ($this->createdUserId !== null) {
            $this->cleanupUser($this->createdUserId);
            $this->createdUserId = null;
        }

        parent::tearDown();
    }

    public function testAuthenticate(): void
    {
        // Create a user
        $username = $this->generateUniqueUsername();
        $password = 'TestPassword123!';
        $email = $this->generateUniqueEmail();

        $createUserDto = new CreateUserRequestDto(
            username: $username,
            password: $password,
            address: $email
        );

        $userResult = $this->client->users()->create($createUserDto);
        $this->createdUserId = $userResult->id;

        // Authenticate with username
        $authDto = new AuthenticateRequestDto(
            username: $username,
            password: $password,
            scope: 'master'
        );

        $authResult = $this->client->authentication()->authenticate($authDto);

        $this->assertTrue($authResult->success);
        $this->assertEquals($this->createdUserId, $authResult->id);
        $this->assertEquals($username, $authResult->username);
        $this->assertEquals('master', $authResult->scope);
        $this->assertFalse($authResult->requirePasswordChange);

        // Authenticate with email
        $authDtoEmail = new AuthenticateRequestDto(
            username: $email,
            password: $password,
            scope: 'master'
        );

        $authResultEmail = $this->client->authentication()->authenticate($authDtoEmail);

        $this->assertTrue($authResultEmail->success);
        $this->assertEquals($this->createdUserId, $authResultEmail->id);
    }

    public function testAuthenticationFailure(): void
    {
        // Create a user
        $username = $this->generateUniqueUsername();

        $createUserDto = new CreateUserRequestDto(
            username: $username,
            password: 'TestPassword123!',
            address: $this->generateUniqueEmail()
        );

        $userResult = $this->client->users()->create($createUserDto);
        $this->createdUserId = $userResult->id;

        // Try to authenticate with wrong password - should throw exception
        $authDto = new AuthenticateRequestDto(
            username: $username,
            password: 'WrongPassword123!',
            scope: 'master'
        );

        $this->expectException(\Zone\Wildduck\Exception\AuthenticationFailedException::class);
        $this->client->authentication()->authenticate($authDto);
    }

    public function testInvalidateToken(): void
    {
        // Create a user
        $username = $this->generateUniqueUsername();
        $password = 'TestPassword123!';

        $createUserDto = new CreateUserRequestDto(
            username: $username,
            password: $password,
            address: $this->generateUniqueEmail()
        );

        $userResult = $this->client->users()->create($createUserDto);
        $this->createdUserId = $userResult->id;

        // Authenticate to get a token
        $authDto = new AuthenticateRequestDto(
            username: $username,
            password: $password,
            scope: 'master',
            token: true
        );

        $authResult = $this->client->authentication()->authenticate($authDto);
        $this->assertTrue($authResult->success);
        $this->assertNotEmpty($authResult->token);

        // Create a new client with the user's token
        $userClient = new \Zone\Wildduck\WildduckClient([
            'api_base' => self::apiBaseUrl(),
            'access_token' => $authResult->token,
        ]);

        // Invalidate the token
        $invalidateResult = $userClient->authentication()->invalidateToken();

        $this->assertInstanceOf(\Zone\Wildduck\Dto\Shared\SuccessResponseDto::class, $invalidateResult);
        $this->assertTrue($invalidateResult->success);
    }

    public function testPreauth(): void
    {
        // Create a user
        $username = $this->generateUniqueUsername();
        $password = 'TestPassword123!';

        $createUserDto = new CreateUserRequestDto(
            username: $username,
            password: $password,
            address: $this->generateUniqueEmail()
        );

        $userResult = $this->client->users()->create($createUserDto);
        $this->createdUserId = $userResult->id;

        // Generate preauth token
        $preauthDto = new \Zone\Wildduck\Dto\Authentication\PreauthRequestDto(
            username: $username,
            scope: 'master'
        );

        $preauthResult = $this->client->authentication()->preauth($preauthDto);

        $this->assertInstanceOf(\Zone\Wildduck\Dto\Authentication\PreauthResponseDto::class, $preauthResult);
        $this->assertTrue($preauthResult->success);
        $this->assertEquals($username, $preauthResult->username);
    }

    /**
     * The revoke-auth-token route only exists on WildDuck built for
     * active-sessions/03a. Point WILDDUCK_API_URL at such a stack and set
     * WILDDUCK_HAS_REVOKE_AUTH_TOKEN=1 to run these tests; against any other
     * stack they skip with that reason.
     */
    private function requireRevokeAuthTokenEndpoint(): void
    {
        if (getenv('WILDDUCK_HAS_REVOKE_AUTH_TOKEN') !== '1') {
            $this->markTestSkipped(
                'Requires a WildDuck running the revoke-auth-token endpoint (active-sessions/03a): '
                . 'point WILDDUCK_API_URL at that stack and set WILDDUCK_HAS_REVOKE_AUTH_TOKEN=1.'
            );
        }
    }

    public function testRevokeAuthToken(): void
    {
        $this->requireRevokeAuthTokenEndpoint();

        $username = $this->generateUniqueUsername();
        $password = 'TestPassword123!';

        $userResult = $this->client->users()->create(new CreateUserRequestDto(
            username: $username,
            password: $password,
            address: $this->generateUniqueEmail()
        ));
        $this->createdUserId = $userResult->id;

        $authResult = $this->client->authentication()->authenticate(new AuthenticateRequestDto(
            username: $username,
            password: $password,
            scope: 'master',
            token: true
        ));
        $this->assertTrue($authResult->success);
        $this->assertNotEmpty($authResult->token);

        $tokenHash = hash('sha256', $authResult->token);

        $revoked = $this->client->authentication()->revokeAuthToken($this->createdUserId, $tokenHash);

        $this->assertInstanceOf(RevokeAuthTokenResponseDto::class, $revoked);
        $this->assertTrue($revoked->success);
        $this->assertTrue($revoked->revoked);

        // The revoked credential no longer authenticates
        $tokenClient = new WildduckClient([
            'api_base' => self::apiBaseUrl(),
            'access_token' => $authResult->token,
        ]);
        $this->expectException(InvalidAccessTokenException::class);
        $tokenClient->authentication()->isAuthenticated();
    }

    public function testRevokeAuthTokenReportsAlreadyAbsentCredentialAsSuccess(): void
    {
        $this->requireRevokeAuthTokenEndpoint();

        $userResult = $this->client->users()->create(new CreateUserRequestDto(
            username: $this->generateUniqueUsername(),
            password: 'TestPassword123!',
            address: $this->generateUniqueEmail()
        ));
        $this->createdUserId = $userResult->id;

        $tokenHash = hash('sha256', 'a-credential-that-never-existed');

        $result = $this->client->authentication()->revokeAuthToken($this->createdUserId, $tokenHash);

        $this->assertTrue($result->success);
        $this->assertFalse($result->revoked);
    }

    public function testRevokeAuthTokenRejectsCredentialOwnedByAnotherMailbox(): void
    {
        $this->requireRevokeAuthTokenEndpoint();

        $ownerUsername = $this->generateUniqueUsername();
        $ownerResult = $this->client->users()->create(new CreateUserRequestDto(
            username: $ownerUsername,
            password: 'TestPassword123!',
            address: $this->generateUniqueEmail()
        ));
        $this->createdUserId = $ownerResult->id;

        $strangerResult = $this->client->users()->create(new CreateUserRequestDto(
            username: $this->generateUniqueUsername(),
            password: 'TestPassword123!',
            address: $this->generateUniqueEmail()
        ));

        try {
            $authResult = $this->client->authentication()->authenticate(new AuthenticateRequestDto(
                username: $ownerUsername,
                password: 'TestPassword123!',
                scope: 'master',
                token: true
            ));
            $this->assertTrue($authResult->success);
            $this->assertNotEmpty($authResult->token);

            try {
                $this->client->authentication()->revokeAuthToken(
                    $strangerResult->id,
                    hash('sha256', $authResult->token)
                );
                $this->fail('Expected the ownership mismatch to be refused');
            } catch (RequestFailedException $exception) {
                $this->assertSame(403, $exception->getCode());
                $this->assertSame('TokenOwnershipMismatch', $exception->getErrorCode());
            }

            // The foreign credential survives the refused revocation
            $tokenClient = new WildduckClient([
                'api_base' => self::apiBaseUrl(),
                'access_token' => $authResult->token,
            ]);
            $this->assertTrue($tokenClient->authentication()->isAuthenticated()->success);
        } finally {
            $this->cleanupUser($strangerResult->id);
        }
    }

    public function testRevokeAuthTokenReportsUnknownUser(): void
    {
        $this->requireRevokeAuthTokenEndpoint();

        try {
            $this->client->authentication()->revokeAuthToken(
                'ffffffffffffffffffffffff',
                hash('sha256', 'irrelevant')
            );
            $this->fail('Expected the unknown user to be reported');
        } catch (RequestFailedException $exception) {
            $this->assertSame(404, $exception->getCode());
            $this->assertSame('UserNotFound', $exception->getErrorCode());
        }
    }


    /**
     * The verify-login route only exists on WildDuck built for
     * active-sessions/04a. Point WILDDUCK_API_URL at such a stack and set
     * WILDDUCK_HAS_VERIFY_LOGIN=1 to run these tests; against any other
     * stack they skip with that reason.
     */
    private function requireVerifyLoginEndpoint(): void
    {
        if (getenv('WILDDUCK_HAS_VERIFY_LOGIN') !== '1') {
            $this->markTestSkipped(
                'Requires a WildDuck running the verify-login endpoint (active-sessions/04a): '
                . 'point WILDDUCK_API_URL at that stack and set WILDDUCK_HAS_VERIFY_LOGIN=1.'
            );
        }
    }

    public function testVerifyLoginWithoutSecondFactor(): void
    {
        $this->requireVerifyLoginEndpoint();

        $userResult = $this->client->users()->create(new CreateUserRequestDto(
            username: $this->generateUniqueUsername(),
            password: 'TestPassword123!',
            address: $this->generateUniqueEmail()
        ));
        $this->createdUserId = $userResult->id;

        $result = $this->client->authentication()->verifyLogin($this->createdUserId, 'TestPassword123!');

        $this->assertInstanceOf(VerifyLoginResponseDto::class, $result);
        $this->assertTrue($result->success);
        $this->assertSame([], $result->require2fa);
        $this->assertNull($result->twoFactorNonce);
        $this->assertNull($result->totpNonce);
        $this->assertNull($result->requirePasswordChange);
        $this->assertNull($result->passwordPwned);
    }

    public function testVerifyLoginRejectsWrongPassword(): void
    {
        $this->requireVerifyLoginEndpoint();

        $userResult = $this->client->users()->create(new CreateUserRequestDto(
            username: $this->generateUniqueUsername(),
            password: 'TestPassword123!',
            address: $this->generateUniqueEmail()
        ));
        $this->createdUserId = $userResult->id;

        // Same exception vocabulary a failed authenticate() call carries
        $this->expectException(AuthenticationFailedException::class);
        $this->client->authentication()->verifyLogin($this->createdUserId, 'WrongPassword123!');
    }

    public function testVerifyLoginReportsUnknownUser(): void
    {
        $this->requireVerifyLoginEndpoint();

        try {
            $this->client->authentication()->verifyLogin(
                'ffffffffffffffffffffffff',
                'irrelevant'
            );
            $this->fail('Expected the unknown user to be reported');
        } catch (RequestFailedException $exception) {
            $this->assertSame(404, $exception->getCode());
            $this->assertSame('UserNotFound', $exception->getErrorCode());
        }
    }
}
