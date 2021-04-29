<?php

namespace Src\Controller\App;

use PHPUnit\Framework\TestCase;
use Src\Tests\AppBaseController;

class ContactTagControllerTest extends AppBaseController
{

    public function testGetTags()
    {
        self::$client->request("GET", "/contacts/tags", [], [], [
            "HTTP_Authorization" => sprintf("Bearer %s", static::$access_token)
        ]);

        self::assertEquals(200, self::$client->getResponse()->getStatusCode());
        self::assertJson(self::$client->getResponse()->getContent());
        $response = json_decode(self::$client->getResponse()->getContent());

        self::assertIsObject($response);
        self::assertObjectHasAttribute("meta", $response);
        self::assertObjectHasAttribute("data", $response);

        $meta = $response->meta;
        $data = $response->data;

        // Meta
        self::assertObjectHasAttribute("type", $meta);
        self::assertObjectHasAttribute("count", $meta);
        self::assertEquals('array', $meta->type);
        self::assertIsNumeric($meta->count);

        // Data
        self::assertIsArray($data);
        foreach ($data as $item) {
            self::assertIsObject($item);
            self::assertObjectHasAttribute("id", $item);
            self::assertObjectHasAttribute("login", $item);
            self::assertObjectHasAttribute("email", $item);
            self::assertObjectHasAttribute("first_name", $item);
            self::assertObjectHasAttribute("last_name", $item);
            self::assertObjectHasAttribute("middle_name", $item);
            self::assertObjectHasAttribute("role", $item);
            self::assertObjectHasAttribute("group", $item);
            self::assertObjectHasAttribute("organization", $item);
            self::assertObjectHasAttribute("created_at", $item);
            break;
        }
    }
}
