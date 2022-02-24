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
class Whatsapp extends AbstractAdapter implements MessengerInterface
{
    public function __construct(
        private string $endpoint
    )
    {
    }

    /**
     * @param string $to
     * @param string $message
     *
     * @return mixed
     * @throws \Symfony\Contracts\HttpClient\Exception\ClientExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\RedirectionExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\ServerExceptionInterface
     * @throws \Symfony\Contracts\HttpClient\Exception\TransportExceptionInterface
     */
    public function send(string $to, string $message): mixed
    {
       $response = HttpClient::create()->request(
            "POST",
            "$this->endpoint/messages",
            [
                "json" => [
                    "to" => $to,
                    "text" => $message
                ]
            ]
        );

       return json_decode($response->getContent(), true);
    }
}