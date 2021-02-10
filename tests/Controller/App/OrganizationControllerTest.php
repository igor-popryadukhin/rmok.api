<?php

namespace Src\Tests\Controller\App;

use Faker\Factory;
use Src\Tests\AppBaseController;

class OrganizationControllerTest extends AppBaseController
{
		public function testCreate()
		{
				$faker = Factory::create();

				self::$client->request("POST", "/organizations", [
					"name" => $faker->name(),
					"cpp" => $faker->numerify('##########'),
					"inn" => $faker->numerify('##########'),
					"sphere_activity" => $faker->numerify('##########'),
					"site" => $faker->domainName,
					"phone" => $faker->numerify('+7925#######'),
					"email" => $faker->companyEmail,
					"city" => $faker->city,
					"address" => $faker->address
				], [], [ "HTTP_Authorization" => sprintf("Bearer %s", static::$access_token) ]);

				self::assertEquals(201, self::$client->getResponse()->getStatusCode());
				self::assertJson(self::$client->getResponse()->getContent());

				$response = json_decode(self::$client->getResponse()->getContent());
				self::assertObjectHasAttribute("id", $response);
				self::assertIsInt($response->id);
		}

		/**
		 * Поиск организаций
		 */
		public function testFind()
		{
				self::$client->request("GET", "/organizations", [
				], [], [ "HTTP_Authorization" => sprintf("Bearer %s", static::$access_token) ]);

				self::assertEquals(200, self::$client->getResponse()->getStatusCode());
				self::assertJson(self::$client->getResponse()->getContent());

				$response = json_decode(self::$client->getResponse()->getContent());

				self::assertObjectHasAttribute("meta", $response);
				self::assertObjectHasAttribute("data", $response);

				self::assertIsObject($response->meta);
				self::assertIsArray($response->data);

				self::assertObjectHasAttribute("type", $response->meta);
				self::assertObjectHasAttribute("count", $response->meta);

				foreach ($response->data as $item) {
						self::assertObjectHasAttribute("id", $item);
						self::assertObjectHasAttribute("name", $item);
						self::assertObjectHasAttribute("cpp", $item);
						self::assertObjectHasAttribute("inn", $item);
						self::assertObjectHasAttribute("sphere_activity", $item);
						self::assertObjectHasAttribute("email", $item);
						self::assertObjectHasAttribute("phone", $item);
						self::assertObjectHasAttribute("region", $item);
						self::assertObjectHasAttribute("city", $item);
						self::assertObjectHasAttribute("address", $item);
						self::assertObjectHasAttribute("description", $item);
						self::assertObjectHasAttribute("responsible", $item);

						break;
				}
		}
}
