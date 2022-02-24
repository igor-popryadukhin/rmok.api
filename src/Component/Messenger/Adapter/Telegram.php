<?php

namespace App\Component\Messenger\Adapter;

use App\Component\Messenger\AbstractAdapter;
use App\Component\Messenger\MessengerInterface;
use Symfony\Component\HttpClient\HttpClient;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class Telegram extends AbstractAdapter implements MessengerInterface
{

    private HttpClientInterface $client;

    /**
     *
     */
    public function __construct()
    {
        $this->client = HttpClient::create();

    }

    /**
     * @param string $to
     * @param string $message
     *
     * @return void
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function send(string $to, string $message): mixed
    {
        $this->client->request(
            "POST",
            "https://a89a-188-235-16-198.ngrok.io/messages",
            [
                "json" => [
                    "entity" => $to,
                    "text" => $message
                ]
            ]
        );
    }
}