<?php
/**
 * Created by PhpStorm.
 * User: Алина
 * Date: 24.12.2020
 * Time: 13:10
 */

namespace App\Service;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

class WebHookService
{
    /** @var HttpClientInterface */
    private $client;

    public function __construct()
    {

        $this->client = HttpClient::create();
    }


    /**
     * @param string $url
     * @param array          $params
     */
    public function sendContactHistory($url, $params)
    {
        $response = $this->client->request(
            'POST',
            $url,
            [
                'headers' => [
                    'Content-Type' => 'application/json'
                ],
                'json' => $params
            ]
        );
    }
}