<?php

namespace Src\Controller\App;

use Src\Classes\AbstractController;
use Symfony\Component\HttpFoundation\Response;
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
     * @param \Symfony\Component\Mercure\Hub $hub
     *
     * @return \Symfony\Component\HttpFoundation\Response
     */
    public function sse(HubInterface $hub): Response
    {
        $topics = ["foo"];
        $update = new Update($topics, json_encode(['status' => 'OutOfStock']));

        // The Publisher service is an invokable object
        $hub->publish($update);

        return new Response('published!');
    }
}
