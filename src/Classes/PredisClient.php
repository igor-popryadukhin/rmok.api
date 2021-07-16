<?php

namespace Src\Classes;

use Predis\Client;

/**
 *
 */
class PredisClient
{

    static private ?Client $client = null;

    /**
     * @return Client
     */
    public static function getInstance(): Client
    {
        if (!self::$client instanceof Client) {
            self::$client = new Client([
                "scheme" => "redis",
                "host" => "127.0.0.1",
                "port" => 6379,
            ]);
        }

        return self::$client;
    }
}