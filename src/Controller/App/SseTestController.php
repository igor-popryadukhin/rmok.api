<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mercure\Hub;
use Symfony\Component\Mercure\HubInterface;
use Symfony\Component\Mercure\Update;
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
    public function sse(HubInterface $hub): Response
    {
        $userId = 17;

        $topics = [
            "http://84.201.160.194:3000/user/{$userId}/event"
        ];

        $data = [
            "event" => "new-task",
            "state" => "my state",
        ];
        $update = new Update($topics, json_encode($data));
        // The Publisher service is an invokable object
        $hub->publish($update);

        return new Response('published!');
    }
}
