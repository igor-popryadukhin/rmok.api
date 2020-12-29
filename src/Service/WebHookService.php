<?php
/**
 * Created by PhpStorm.
 * User: Алина
 * Date: 24.12.2020
 * Time: 13:10
 */

namespace Src\Service;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Component\HttpClient\HttpClient;
class WebHookService
{
    /** @var HttpClientInterface */
    private $client;

    public function __construct() {

        $this->client = HttpClient::create();
    }


    /**
     * MinerleadSendSkoroZvonCommand constructor.
     * @param string $url
     * @param array  $params
     */
    public function sendContactHistory($url,$params)
    {
        $response = $this->client->request(
            'POST',
            $url,
            [
                'headers' => [
                    'content-type' => 'application/json'
                ],
                'body' =>$params
            ]
        );
    }
}