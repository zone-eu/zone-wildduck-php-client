<?php

declare(strict_types=1);

namespace Zone\Wildduck\Dto\Authentication;

use Zone\Wildduck\Dto\ResponseDtoInterface;
use Zone\Wildduck\Exception\DtoValidationException;

/**
 * Response DTO for verifying a user's password without issuing a credential.
 * An empty require2fa list reports a fully verified login; nonces and the
 * optional flags are present only when a second factor or a password
 * replacement is in play.
 */
readonly class VerifyLoginResponseDto implements ResponseDtoInterface
{
    /**
     * @param string[] $require2fa 2FA mechanisms to complete, empty when none is required
     */
    public function __construct(
        public bool $success,
        public array $require2fa,
        public ?string $twoFactorNonce = null,
        public ?string $totpNonce = null,
        public ?bool $requirePasswordChange = null,
        public ?bool $passwordPwned = null,
    ) {
    }

    public static function fromArray(array $data): self
    {
        if (!isset($data['success'])) {
            throw DtoValidationException::missingRequiredField('success', 'bool');
        }
        if (!isset($data['require2fa'])) {
            throw DtoValidationException::missingRequiredField('require2fa', 'array');
        }

        return new self(
            success: $data['success'],
            require2fa: $data['require2fa'],
            twoFactorNonce: $data['twoFactorNonce'] ?? null,
            totpNonce: $data['totpNonce'] ?? null,
            requirePasswordChange: $data['requirePasswordChange'] ?? null,
            passwordPwned: $data['passwordPwned'] ?? null,
        );
    }
}
