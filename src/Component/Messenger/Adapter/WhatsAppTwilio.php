<?php

namespace App\Component\Messenger\Adapter;

use App\Component\Messenger\AbstractAdapter;
use App\Component\Messenger\MessengerInterface;
use Twilio\Rest\Client;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WhatsAppTwilio extends AbstractAdapter implements MessengerInterface
{
    public function __construct(
        private string $sid,
        private string $token,
        private string $phone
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

        $token = $this->token;
        $client = new Client($this->sid, $token);

        $client->messages->create(
        // the number you'd like to send the message to
            to: $to,
            options: [
                // A Twilio phone number you purchased at twilio.com/console
                'from' => $this->phone,
                // the body of the text message you'd like to send
                'body' => $message
            ]
        );
    }
}