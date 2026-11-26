<?php

declare(strict_types=1);

namespace Zone\Wildduck\Service;

use Zone\Wildduck\Dto\Authentication\AuthenticateRequestDto;
use Zone\Wildduck\Dto\Authentication\AuthenticationResponseDto;
use Zone\Wildduck\Dto\Authentication\PreauthRequestDto;
use Zone\Wildduck\Dto\Authentication\PreauthResponseDto;
use Zone\Wildduck\Dto\Authentication\RevokeAuthTokenRequestDto;
use Zone\Wildduck\Dto\Authentication\RevokeAuthTokenResponseDto;
use Zone\Wildduck\Dto\Authentication\VerifyLoginRequestDto;
use Zone\Wildduck\Dto\Authentication\VerifyLoginResponseDto;
use Zone\Wildduck\Dto\Shared\SuccessResponseDto;
use Zone\Wildduck\Dto\User\UserInfoResponseDto;
use Zone\Wildduck\Exception\ApiConnectionException;
use Zone\Wildduck\Exception\AuthenticationFailedException;
use Zone\Wildduck\Exception\InvalidAccessTokenException;
use Zone\Wildduck\Exception\RequestFailedException;
use Zone\Wildduck\Exception\ValidationException;

/**
 * Authentication service for user authentication
 */
class AuthenticationService extends AbstractService
{
    /**
     * Authenticate a user
     *
     * @param array|null $opts
     * @return SuccessResponseDto
     * @throws ApiConnectionException
     * @throws AuthenticationFailedException
     * @throws InvalidAccessTokenException
     * @throws RequestFailedException
     * @throws ValidationException
     */
    public function isAuthenticated(array|null $opts = null): SuccessResponseDto
    {
        return $this->requestDto('get', '/authenticated', null, SuccessResponseDto::class, $opts);
    }
    /**
     * Authenticate a user
     *
     * @param AuthenticateRequestDto $params
     * @param array|null $opts
     * @return AuthenticationResponseDto
     * @throws ApiConnectionException
     * @throws AuthenticationFailedException
     * @throws InvalidAccessTokenException
     * @throws RequestFailedException
     * @throws ValidationException
     */
    public function authenticate(AuthenticateRequestDto $params, array|null $opts = null): AuthenticationResponseDto
    {
        return $this->requestDto('post', '/authenticate', $params, AuthenticationResponseDto::class, $opts);
    }

    /**
     * Invalidate authentication token
     *
     * @param array|null $opts
     * @return SuccessResponseDto
     * @throws ApiConnectionException
     * @throws AuthenticationFailedException
     * @throws InvalidAccessTokenException
     * @throws RequestFailedException
     * @throws ValidationException
     */
    public function invalidateToken(array|null $opts = null): SuccessResponseDto
    {
        return $this->requestDto('delete', '/authenticate', null, SuccessResponseDto::class, $opts);
    }

    /**
     * Pre-authenticate for token generation
     *
     * @param PreauthRequestDto $params
     * @param array|null $opts
     * @return PreauthResponseDto
     * @throws ApiConnectionException
     * @throws AuthenticationFailedException
     * @throws InvalidAccessTokenException
     * @throws RequestFailedException
     * @throws ValidationException
     */
    public function preauth(PreauthRequestDto $params, array|null $opts = null): PreauthResponseDto
    {
        return $this->requestDto('post', '/preauth', $params, PreauthResponseDto::class, $opts);
    }

    /**
     * Revoke an authentication token by its SHA-256 hash
     *
     * @param string $userId
     * @param string $tokenHash
     * @param array|null $opts
     * @return RevokeAuthTokenResponseDto
     * @throws ApiConnectionException
     * @throws AuthenticationFailedException
     * @throws InvalidAccessTokenException
     * @throws RequestFailedException
     * @throws ValidationException
     */
    public function revokeAuthToken(string $userId, string $tokenHash, array|null $opts = null): RevokeAuthTokenResponseDto
    {
        return $this->requestDto(
            'post',
            $this->buildPath('/users/%s/revoke-auth-token', $userId),
            new RevokeAuthTokenRequestDto($tokenHash),
            RevokeAuthTokenResponseDto::class,
            $opts
        );
    }

    /**
     * Verify a user's password without issuing a credential
     *
     * @param string $userId
     * @param string $password
     * @param array|null $opts
     * @return VerifyLoginResponseDto
     * @throws ApiConnectionException
     * @throws AuthenticationFailedException
     * @throws InvalidAccessTokenException
     * @throws RequestFailedException
     * @throws ValidationException
     */
    public function verifyLogin(string $userId, string $password, array|null $opts = null): VerifyLoginResponseDto
    {
        return $this->requestDto(
            'post',
            $this->buildPath('/users/%s/verify-login', $userId),
            new VerifyLoginRequestDto($password),
            VerifyLoginResponseDto::class,
            $opts
        );
    }
}
