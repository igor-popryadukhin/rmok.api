<?php

namespace App\Tests\Controller;

use App\Tests\BaseWebTestCase;

class UserControllerTest extends BaseWebTestCase
{
    public function testGetUsers()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', '/users');

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/list-users-json-schema.json'), true)
        );
    }
}
