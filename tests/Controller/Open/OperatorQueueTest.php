<?php

namespace Src\Tests\Controller\Open;

use Src\Tests\OpenBaseController;

class OperatorQueueTest extends OpenBaseController
{

		public function testOperatorsFree()
		{
				self::setName("Тестирую метод получения свободного оператора");
				$client = self::createClient();

				$client->request("POST", "/operators/free", [
					"number_source" => "+79256041055"
				]);

				self::assertEquals(200, $client->getResponse()->getStatusCode());
				self::assertJson($client->getResponse()->getContent());
				$response = json_decode($client->getResponse()->getContent());
				self::assertIsObject($response);
				self::assertObjectHasAttribute("destination_numbers", $response);

				$destination_numbers = $response->destination_numbers;
				self::assertIsArray($destination_numbers);

		}
}
