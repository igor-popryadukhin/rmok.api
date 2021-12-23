<?php

namespace App\MessageHandler;

use App\Message\SSEPublisher;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
use Symfony\Component\Messenger\Handler\MessageHandlerInterface;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
final class SSEPublisherHandler implements MessageHandlerInterface
{
    /**
     * @param \Symfony\Component\Mercure\HubInterface $hub
     */
    public function __construct(
        private HubInterface $hub
    )
    {}

    /**
     * @param SSEPublisher $message
     *
     * @throws \Exception
     */
    public function __invoke(SSEPublisher $message)
    {
        $this->hub->publish(
            new Update($message->getTopics(),
                json_encode($message->getPayload()),
                false,
                null,
                $message->getType()
            ));
    }
}
