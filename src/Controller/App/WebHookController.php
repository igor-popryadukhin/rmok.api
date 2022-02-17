<?php

namespace App\Controller\App;

use App\Classes\AbstractController;
use App\Service\SSEPublisherService;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

/**
 *
 * @author Igor Popryadukhin <igorpopryadukhin@gmail.com>
 */
class WebHookController extends AbstractController
{

    /**
     *
     * @Route(
     *     path="/webhook/ms.telegram",
     *     methods={"POST"}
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
        return new Response("OK", Response::HTTP_NO_CONTENT);
    }
}
