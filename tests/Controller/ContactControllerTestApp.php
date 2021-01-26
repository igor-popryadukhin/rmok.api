<?php

namespace Src\Tests\Controller;

use Src\Tests\AppBaseController;

class ContactControllerTestApp extends AppBaseController
{

//    public function testPostContacts()
//    {
//
//    }
//
//    public function testGetHistory()
//    {
//
//    }
//
//    public function testGetById()
//    {
//
//    }
//
    public function testGetLabels()
    {
        self::$client->request("GET", "/contacts/labels", [], [], [
            "HTTP_Authorization" => sprintf("Bearer %s", self::$access_token)
        ]);

        self::assertEquals(200, self::$client->getResponse()->getStatusCode());
        self::assertJson(self::$client->getResponse()->getContent());
        $array = json_decode(self::$client->getResponse()->getContent());
        self::assertIsArray($array);

        foreach ($array as $item) {
            self::assertIsString($item);
        }
    }
//
//    public function testDelete()
//    {
//
//    }
//
//    public function testPostHistory()
//    {
//
//    }

    public function testGetContacts()
    {
        self::$client->request("GET", "/contacts", [], [], [
            "HTTP_Authorization" => sprintf("Bearer %s", self::$access_token)
        ]);

        self::assertEquals(200, self::$client->getResponse()->getStatusCode());
        self::assertJson(self::$client->getResponse()->getContent());
        $object = json_decode(self::$client->getResponse()->getContent());
        self::assertIsObject($object);
        self::assertObjectHasAttribute("count", $object);
        self::assertObjectHasAttribute("items", $object);

        self::assertIsArray($object->items);
        foreach ($object->items as $item) {
            self::assertIsObject($item);
            self::assertObjectHasAttribute("id", $item);
            self::assertObjectHasAttribute("first_name", $item);
            self::assertObjectHasAttribute("last_name", $item);
            self::assertObjectHasAttribute("middle_name", $item);
            self::assertObjectHasAttribute("phone_number_default", $item);

            // The owner is the user
            self::assertObjectHasAttribute("owner", $item);
            self::assertIsObject($item->owner);
            self::assertObjectHasAttribute("id", $item->owner);
            self::assertObjectHasAttribute("first_name", $item->owner);
            self::assertObjectHasAttribute("last_name", $item->owner);
            self::assertObjectHasAttribute("middle_name", $item->owner);

            self::assertIsInt($item->id);
            self::assertIsString($item->first_name);
            self::assertIsString($item->last_name);
            self::assertIsString($item->middle_name);
            self::assertIsObject($item->owner);
        }
    }
}
