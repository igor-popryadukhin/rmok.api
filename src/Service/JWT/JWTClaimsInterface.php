<?php

namespace App\Service\JWT;

interface JWTClaimsInterface
{
    public function toArray(): array;
}
