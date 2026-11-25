<?php

declare(strict_types=1);

namespace Zone\Wildduck\Dto\Authentication;

use Zone\Wildduck\Dto\ResponseDtoInterface;
use Zone\Wildduck\Exception\DtoValidationException;

/**
 * Response DTO for revoking an authentication token by its SHA-256 hash.
 * revoked=false reports an already-absent credential, which is still a success.
 */
readonly class RevokeAuthTokenResponseDto implements ResponseDtoInterface
{
    public function __construct(
        public bool $success,
        public bool $revoked,
    ) {
    }

    public static function fromArray(array $data): self
    {
        if (!isset($data['success'])) {
            throw DtoValidationException::missingRequiredField('success', 'bool');
        }
        if (!isset($data['revoked'])) {
            throw DtoValidationException::missingRequiredField('revoked', 'bool');
        }

        return new self(
            success: $data['success'],
            revoked: $data['revoked'],
        );
    }
}
