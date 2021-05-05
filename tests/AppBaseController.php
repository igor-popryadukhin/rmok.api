<?php


namespace Src\Tests;


use Src\AppKernel;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\HttpFoundation\Response;

/**
 * Class AppBaseController
 *
 * @package Src\Tests
 */
class AppBaseController extends WebTestCase
{
    public static KernelBrowser $client;
    static string $access_token = "";

    /**
     * AppBaseController constructor.
     *
     * @param null   $name
     * @param array  $data
     * @param string $dataName
     */
    public function __construct($name = null, array $data = [], $dataName = '')
    {
        parent::__construct($name, $data, $dataName);

        if (static::$access_token == "") {
            self::login();
        }
    }

    static public function login()
    {
        self::$client = self::createClient();
        self::$client->request("POST", "/account/authorization", [
            "login" => "igor.popryadukhin",
            "password" => "iZhJVgw5YstBWp8"
        ]);



        self::assertIsObject(self::$client->getResponse());
        self::assertContains(self::$client->getResponse()->getStatusCode(), [Response::HTTP_OK]);
        self::assertJson(self::$client->getResponse()->getContent());
        $object = json_decode(self::$client->getResponse()->getContent());
        self::assertIsObject($object);

        self::assertObjectHasAttribute("access_token", $object);
        self::assertObjectHasAttribute("expires_in", $object);
        self::assertObjectHasAttribute("refresh_token", $object);
        self::assertObjectHasAttribute("token_type", $object);

        self::assertIsString($object->access_token);
        self::assertIsInt($object->expires_in);
        self::assertIsString($object->refresh_token);
        self::assertIsString($object->token_type);

        self::$access_token = $object->access_token;
				self::$client->getRequest()->headers->set("Authorization", sprintf("Bearer %s", $object->access_token));
    }

		/**
		 * @return string
		 */
		protected static function getKernelClass(): string
		{
				return AppKernel::class;
		}

		protected function tearDown(): void
		{
				parent::tearDown();
				static::$class = null;
		}

}