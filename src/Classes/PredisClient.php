<?php

namespace App\Classes;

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
                "host" => $_ENV["REDIS_HOST"] ?? "127.0.0.1",
                "port" => $_ENV["REDIS_PORT"] ?? 6379,
            ]);
        }

        return self::$client;
    }
}