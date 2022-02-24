<?php

namespace App\Component\Messenger\Adapter;

use App\Component\Messenger\AbstractAdapter;
use App\Component\Messenger\MessengerInterface;
use GuzzleHttp as GuzzleHttp;

/**
 * @see https://www.infobip.com/ru
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WhatsAppInfobip extends AbstractAdapter implements MessengerInterface
{
    public function __construct(
        private string $endpoint,
        private string $api_key,
        private string $api_from
    )
    {}

    /**
     * @param string $to
     * @param string $message
     *
     * @return void
     * @throws \GuzzleHttp\Exception\GuzzleException
     */
    public function send(string $to, string $message): mixed
    {
        $client = new GuzzleHttp\Client([
            "base_uri" => $this->endpoint,
            "headers" => [
                "Authorization" => $this->api_key,
                "Content-Type" => "application/json",
                "Accept" => "application/json",
            ]
        ]);

        $response = $client->request(
            "POST",
            "whatsapp/1/message/text",
            [
                GuzzleHttp\RequestOptions::JSON => [
                    "from" => $this->api_from,
                    "to" => $to,
                    "content" => [
                        "text" => $message
                    ],
                ],
            ]
        );

        if ($response->getStatusCode() !== 200) {
            throw new \Exception($response->getBody()->getContents());
        }
    }
}