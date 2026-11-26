<?php

declare(strict_types=1);

namespace Zone\Wildduck\Dto\Authentication;

use Zone\Wildduck\Dto\RequestDtoInterface;

/**
 * Request DTO for verifying a user's password without issuing a credential
 */
class VerifyLoginRequestDto implements RequestDtoInterface
{
    public function __construct(
        public string $password,
    ) {
    }

    public function toArray(): array
    {
        return [
            'password' => $this->password,
        ];
    }
}
