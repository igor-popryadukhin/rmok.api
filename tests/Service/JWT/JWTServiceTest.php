<?php

namespace App\Tests\Service\JWT;

use App\Service;
use App\Tests\BaseWebTestCase;
use Ramsey\Uuid\Uuid;

class JWTServiceTest extends BaseWebTestCase
{
    private static string $jwt_token = '';

    public function testEncode()
    {
        $service = new Service\JWT\JWTService();
        self::$jwt_token = $service->encode(new Service\JWT\JWTPublicClaims(
            user_uuid: Uuid::uuid4()->toString(),
            organization_uuid: Uuid::uuid4()->toString()
        ));

        self::assertMatchesRegularExpression('/(\w+)\.(\w+)\.(\w+)/s', self::$jwt_token);
    }

    /**
     * @depends testEncode
     */
    public function testDecode()
    {
        $service = new Service\JWT\JWTService();
        $payload = $service->decode(self::$jwt_token);

        self::assertInstanceOf(Service\JWT\JWTPayload::class, $payload);
        self::assertInstanceOf(Service\JWT\JWTPublicClaims::class, $payload->getPublicClaims());
        self::assertInstanceOf(Service\JWT\JWTPrivateClaims::class, $payload->getPrivateClaims());

        self::assertArrayHasKey('iat', $payload->getPrivateClaims()->toArray());
        self::assertArrayHasKey('nbf', $payload->getPrivateClaims()->toArray());
        self::assertArrayHasKey('exp', $payload->getPrivateClaims()->toArray());

        self::assertArrayHasKey('user_uuid', $payload->getPublicClaims()->toArray());
        self::assertArrayHasKey('organization_uuid', $payload->getPublicClaims()->toArray());
    }
}
