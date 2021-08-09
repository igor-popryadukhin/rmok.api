<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Src\Service\SSEPublisher;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class StatusController
 *
 * @package Src\Controller\App
 * @Route("/sse")
 */
class SseTestController extends AbstractController
{


    /**
     *
     * Список всех статусов организации
     *
     * @Route(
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
}
