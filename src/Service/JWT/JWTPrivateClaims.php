<?php

namespace App\Service\JWT;

use JetBrains\PhpStorm\ArrayShape;

class JWTPrivateClaims implements JWTClaimsInterface
{
    public function __construct(
        private readonly int $iat,
        private readonly int $nbf,
        private readonly int $exp,
    ) {
    }

    public function getIat(): int
    {
        return $this->iat;
    }

    public function getNbf(): int
    {
        return $this->nbf;
    }

    public function getExp(): int
    {
        return $this->exp;
    }

    #[ArrayShape([
        'iat' => 'integer',
        'nbf' => 'integer',
        'exp' => 'integer',
    ])]
    public function toArray(): array
    {
        return [
            'iat' => $this->iat,
            'nbf' => $this->nbf,
            'exp' => $this->exp,
        ];
    }
}
