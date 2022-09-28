<?php

namespace App\Service\JWT;

class JWTPayload
{
    public function __construct(
        private readonly JWTPrivateClaims $privateClaims,
        private readonly JWTPublicClaims $publicClaims
    ) {
    }

    public function getPrivateClaims(): JWTPrivateClaims
    {
        return $this->privateClaims;
    }

    public function getPublicClaims(): JWTPublicClaims
    {
        return $this->publicClaims;
    }
}
