<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Message\SystemNotification;
use App\Service\SSEPublisherService;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class StatusController
 *
 * @package App\Controller\App
 * @Route("/test")
 */
class TestController extends AbstractController
{


    /**
     *
     * Список всех статусов организации
     *
     * @Route(
     *     path="/sse",
     *     methods={"GET"}
     * )
     *
     * @param Hub $hub
     *
     * @return Response
     */
    public function sse(SSEPublisherService $SSEPublisher): Response
    {
        $userId = 18;

        $SSEPublisher->publishEvent("new-tasks", [
            "message" => "Hi"
        ], $userId);

        return new Response('published!');
    }

    /**
     *
     * Список всех статусов организации
     *
     * @Route(
     *     path="/message",
     *     methods={"GET"}
     * )
     *
     * @param MessageBusInterface $bus
     *
     * @return Response
     */
    public function message(MessageBusInterface $bus): Response
    {
        // will cause the SmsNotificationHandler to be called
        $message = new SystemNotification("Поздравляю с покупкой микроволновки!", 17);
        $message->setUrl("/url/to");

        $bus->dispatch($message);

        return new Response('published!');
    }
}
