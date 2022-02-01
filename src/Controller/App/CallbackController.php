<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Entity\Notification;
use App\Message\SystemNotification;
use App\Service\SSEPublisherService;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 * Class ContactController
 *
 * @package App\Controller\App
 */
class CallbackController extends AbstractController
{

    /**
     *
     * @Route(
     *     path="/callback/madeline",
     *     methods={"POST", "PUT"}
     * )
     * @param Request                          $request
     * @param \App\Service\SSEPublisherService $SSEPublisherService
     *
     * @return Response
     */
    public function sendMessage(
        Request    $request,
        SSEPublisherService $SSEPublisherService
    ): Response
    {
        $SSEPublisherService->emit("madeline", $request->request->all(), 19);
        return new Response("", Response::HTTP_NO_CONTENT);
    }
}
