<?php

namespace App\Tests\Controller;

use App\DBAL\TaskStateType;
use App\DBAL\TaskType;
use App\Tests\BaseWebTestCase;
use DateTimeInterface;
use Faker;

class TaskControllerTest extends BaseWebTestCase
{
    public function testCreateTasks()
    {
        $faker = Faker\Factory::create();

        $jwtToken = $this->authorize('operator');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('POST', '/tasks', [
            'type' => TaskType::toArray()[array_rand(TaskType::toArray())],
            'description' => $faker->text(),
            'planned_for' => $faker->date(DateTimeInterface::ATOM),
            'contact_id' => $faker->numberBetween(1, 50),
        ]);

        $this->assertResponseIsSuccessful();
        $this->assertJson($client->getResponse()->getContent());
        $this->assertJsonDocumentMatchesSchema(
            jsonDocument: $client->getResponse()->getContent(),
            schema: '{"$schema": "http://json-schema.org/draft-04/schema#","type": "object","properties": {"id": {"type": "integer"}},"required": ["id"]}'
        );
    }

    public function testSetTaskState()
    {
        $jwtToken = $this->authorize('operator');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('GET', sprintf('/tasks/1/%s', TaskStateType::toArray()[rand(0, 1)]));

        $this->assertResponseIsSuccessful();
    }

    public function testEditTask()
    {
        $faker = Faker\Factory::create();
        $jwtToken = $this->authorize('operator');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('PATCH', '/tasks/1', [
            'type' => TaskType::toArray()[array_rand(TaskType::toArray())],
            'description' => $faker->text(),
            'planned_for' => $faker->date(DateTimeInterface::ATOM),
        ]);
        $this->assertResponseIsSuccessful();
    }
}
