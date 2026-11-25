<?php

declare(strict_types=1);

namespace Zone\Wildduck\Dto\Authentication;

use Zone\Wildduck\Dto\RequestDtoInterface;

/**
 * Request DTO for revoking an authentication token by its SHA-256 hash
 */
class RevokeAuthTokenRequestDto implements RequestDtoInterface
{
    /**
     * @param string $tokenHash SHA-256 hash (64 hex chars) identifying the credential
     */
    public function __construct(
        public string $tokenHash,
    ) {
    }

    public function toArray(): array
    {
        return [
            'tokenHash' => $this->tokenHash,
        ];
    }
}
