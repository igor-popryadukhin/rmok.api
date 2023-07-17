<?php

namespace App\Tests\Controller\Database;

use App\Tests\BaseWebTestCase;

class TimezoneControllerTest extends BaseWebTestCase
{
    public function testGetTimezones()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', '/database/time-zones');

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/time-zones-json-schema.json'), true)
        );
    }
}
