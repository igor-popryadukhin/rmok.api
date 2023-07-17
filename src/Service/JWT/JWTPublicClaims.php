<?php

namespace App\Service\JWT;

use JetBrains\PhpStorm\ArrayShape;

class JWTPublicClaims implements JWTClaimsInterface
{
    public function __construct(
        private readonly string $user_uuid,
        private readonly string $organization_uuid,
    ) {
    }

    public function getUserUuid(): string
    {
        return $this->user_uuid;
    }

    public function getOrganizationUuid(): string
    {
        return $this->organization_uuid;
    }

    #[ArrayShape([
        'user_uuid' => 'string',
        'organization_uuid' => 'string',
    ])]
    public function toArray(): array
    {
        return [
            'user_uuid' => $this->user_uuid,
            'organization_uuid' => $this->organization_uuid,
        ];
    }
}
