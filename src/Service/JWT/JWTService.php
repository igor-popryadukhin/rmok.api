<?php

namespace App\Service\JWT;

use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class JWTService
{
    public static string $ALG = 'HS256';
    public static int $EXP = 3600;

    public function encode(JWTPublicClaims $payload): string
    {
        return JWT::encode(array_merge($payload->toArray(), $this->getPrivateClaims()->toArray()), $this->getKey(), self::$ALG);
    }

    public function decode(string $jwt)
    {
        $data = JWT::decode($jwt, new Key($this->getKey(), self::$ALG));

        return new JWTPayload(
            privateClaims: new JWTPrivateClaims(
                iat: $data->iat,
                nbf: $data->nbf,
                exp: $data->exp,
            ),
            publicClaims: new JWTPublicClaims(
                user_uuid: $data->user_uuid,
                organization_uuid: $data->organization_uuid,
            )
        );
    }

    private function getKey(): string
    {
        return '!change-me!';
    }

    private function getPrivateClaims(): JWTPrivateClaims
    {
        $iat = time();
        $nbf = $iat;
        $exp = $iat + self::$EXP;

        return new JWTPrivateClaims(
            iat: $iat,
            nbf: $nbf,
            exp: $exp,
        );
    }
}
