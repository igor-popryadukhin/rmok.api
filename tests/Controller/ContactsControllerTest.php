<?php

namespace App\Tests\Controller;

use App\Tests\BaseWebTestCase;
use Faker;

class ContactsControllerTest extends BaseWebTestCase
{
    private static int $contactId = 0;

    public function testGetContacts()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', '/contacts');

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $array = json_decode($client->getResponse()->getContent(), true);

        $this->assertArrayHasKey('meta', $array);
        $this->assertArrayHasKey('count', $array['meta']);

        $this->assertArrayHasKey('data', $array);
        $data = $array['data'];
        $this->assertIsArray($data);
        $this->assertNotEmpty($data);

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/contacts-json-schema.json'), true)
        );

        self::$contactId = $data[0]['id'];
    }

    /** @depends testGetContacts */
    public function testGetContactById()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', sprintf('/contacts/%d', self::$contactId));

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/contact-json-schema.json'), true)
        );
    }

    /** @depends testGetContacts */
    public function testGetContactHistory()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', sprintf('/contacts/%d/history', self::$contactId));

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/contact-history-items-json-schema.json'), true)
        );
    }

    /** @depends testGetContacts */
    public function testGetContactTasks()
    {
        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', sprintf('/contacts/%d/tasks', self::$contactId));

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());

        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: json_decode(file_get_contents(self::$kernel->getProjectDir().'/tests/expect-data/json-schema/tasks-items-json-schema.json'), true)
        );
    }

    public function testPatchContacts()
    {
        $faker = Faker\Factory::create();
        $jwtToken = $this->authorize('operator');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('PATCH', '/contacts/1', [
            'first_name' => $faker->firstName(),
            'last_name' => $faker->lastName(),
            'middle_name' => $faker->lastName(),
            'city' => $faker->city(),
            'region' => $faker->country(),
        ]);

        $this->assertResponseIsSuccessful();
    }

    public function testPatchContactDetails()
    {
        $faker = Faker\Factory::create();
        $jwtToken = $this->authorize('operator');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('PATCH', '/contacts/contact-details/1', [
            'label' => $faker->text(9),
            'value' => $faker->phoneNumber(),
        ]);

        $this->assertResponseIsSuccessful();
    }
}
