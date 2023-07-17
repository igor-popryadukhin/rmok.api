<?php

namespace App\Tests\Controller;

use App\Tests\BaseWebTestCase;

class AccountControllerTest extends BaseWebTestCase
{
    private static string $refreshToken = '';

    public function testGetProfile()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', '/account/profile');

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/profile-json-schema.json'), true)
        );
    }

    public function testAuthorization()
    {
        self::ensureKernelShutdown();

        $client = static::createClient();
        $client->request('POST', '/account/authorization', [
            'login' => 'admin',
            'password' => 'admin',
            'meta' => [
                'browser' => [
                    'name' => 'Chrome',
                    'version' => '96.0.4664.45',
                ],
                'os' => [
                    'name' => 'Windows',
                    'version' => 'NT 10.0',
                    'versionName' => '10',
                ],
                'platform' => [
                    'type' => 'desktop',
                ],
                'engine' => [
                    'name' => 'Blink',
                ],
            ],
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/account-authorization-json-schema.json'), true)
        );

        $data = json_decode($client->getResponse()->getContent(), true);

        self::$refreshToken = $data['refresh_token'];
    }

    /** @depends testAuthorization */
    public function testAuthorizationRefreshToken()
    {
        self::ensureKernelShutdown();

        $client = static::createClient();
        $client->request('POST', '/account/authorization/refresh-token', [
            'refresh_token' => self::$refreshToken,
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/account-authorization-json-schema.json'), true)
        );
    }
}
