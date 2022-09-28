<?php

namespace App\Tests\Controller;

use App\DBAL\ContactCallDirectionType;
use App\DBAL\ContactCallOriginatorType;
use App\DBAL\ContactHistoryType;
use App\Tests\BaseWebTestCase;
use Faker;

class ContactHistoryControllerTest extends BaseWebTestCase
{
    public function testCreateContactHistory()
    {
        $faker = Faker\Factory::create();

        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('POST', '/contacts/1/history', [
            'cause' => $faker->text(10),
            'direction' => ContactCallDirectionType::toArray()[array_rand(ContactCallDirectionType::toArray())],
            'type' => ContactHistoryType::CALL,
            'originator' => ContactCallOriginatorType::toArray()[array_rand(ContactCallOriginatorType::toArray())],
            'call_start_time' => $faker->dateTimeBetween('1 minutes', '4 minutes')->format('Y-m-d\TH:i:s'),
            'call_end_time' => $faker->dateTimeBetween('4 minutes', '8 minutes')->format('Y-m-d\TH:i:s'),
            'audio_record_id' => $faker->uuid(),
            'target' => $faker->phoneNumber(),
        ]);

        $this->assertResponseIsSuccessful();
    }

    public function testPatchContactsHistory()
    {
        $faker = Faker\Factory::create();

        $jwtToken = $this->authorize('admin');

        self::ensureKernelShutdown();

        $client = static::createClient([], [
            'HTTP_Authorization' => "Bearer $jwtToken",
        ]);
        $client->request('PATCH', '/contacts/history/1', [
            'comment' => $faker->text(),
            'status_id' => 1,
        ]);

        $this->assertResponseIsSuccessful();
    }
}
