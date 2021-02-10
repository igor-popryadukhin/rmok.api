<?php

namespace Src\Tests\Controller\App;

use Src\Tests\AppBaseController;

class UserControllerTest extends AppBaseController
{

		public function testGetUsers()
		{
				self::$client->request("GET", "/users", [], [], [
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

//		public function testUserCreate()
//		{
//				// See: https://github.com/igorpopryadukhin/Faker#fakerprovideren_usperson
//				$fakerFactory = FakerFactory::create();
//
//				self::$client->request("POST", "/users", [
//					"first_name" => $fakerFactory->firstName,
//					"last_name" => $fakerFactory->lastName,
//					"login" => $fakerFactory->userName,
//					"password" => $fakerFactory->password(8),
//					"email" => $fakerFactory->email,
//					"phone" => $fakerFactory->phoneNumber,
//					"status" => UserStatusType::DO_NOT_DISTURB,
//					"role" => RoleType::R_OPERATOR,
//				]);
//
//				self::assertEquals(200, self::$client->getResponse()->getStatusCode());
//				self::assertJson(self::$client->getResponse()->getContent());
//				$response = json_decode(self::$client->getResponse()->getContent());
//				self::assertIsObject($response);
//				self::assertObjectHasAttribute("destination_numbers", $response);
//
//				$destination_numbers = $response->destination_numbers;
//				self::assertIsArray($destination_numbers);
//		}
}
