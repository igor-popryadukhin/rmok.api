<?php

namespace App\Tests\Controller;

use App\Tests\BaseWebTestCase;

class ProjectControllerTest extends BaseWebTestCase
{
    private static int $project_id = 0;

    public function testGetProjects()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', '/projects');

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/list-projects-json-schema.json'), true)
        );

        $array = json_decode($client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('meta', $array);
        $this->assertArrayHasKey('count', $array['meta']);

        $this->assertArrayHasKey('data', $array);
        $data = $array['data'];
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);

        self::$project_id = $data['0']['id'];
    }

    /** @depends testGetProjects */
    public function testGetProjectById()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', sprintf('/projects/%d', self::$project_id));

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/project-get-by-id-json-schema.json'), true)
        );
    }
}
