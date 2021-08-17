<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Message\SystemNotification;
use Src\Service\SSEPublisher;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Messenger\MessageBusInterface;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class StatusController
 *
 * @package Src\Controller\App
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
    public function sse(SSEPublisher $SSEPublisher): Response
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
        $userId = $this->getUser()->getId();

        $projectDir = $this->getParameter("app.project_dir");

        // will cause the SmsNotificationHandler to be called
        $message = new SystemNotification(17, "Тестовое уведомление");
        $message->setUrl("/url/to");

        $bus->dispatch($message);

        return new Response('published!');
    }
}
